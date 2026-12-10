<?php

namespace App\Services\Hr\PayrollExports;

use App\Models\Bank;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Support\Xls\XlsCompoundFileRewriter;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class ImBankSalaryUploadExport
{
    /**
     * @param  array<int, int>|null  $recordIds  When provided, only these payroll records are exported.
     */
    public function export(PayrollPeriod $period, string $disk = 'local', ?array $recordIds = null): ExportResult
    {
        $period->loadMissing(['records.staff.bank', 'records.staff.bankBranch']);

        $periodLabel = $this->periodLabel($period);
        $description = $this->salaryDescription($periodLabel);
        $rows = $this->buildRows($period, $recordIds);
        if ($recordIds !== null && $rows['record_count'] === 0) {
            throw new \RuntimeException('None of the selected staff can be paid through I&M Bank. Check their payment method and bank account.');
        }

        $spreadsheet = $this->createCleanSpreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $this->writeHeader($sheet, $periodLabel);
        $this->writeDataRows($sheet, $rows['items'], $description);

        $filename = sprintf('Salary Upload %s%s.xls', $periodLabel, $recordIds !== null ? ' - Selected Staff' : '');
        $path = sprintf('payroll/exports/%d/%s', $period->id, $this->safeFilename($filename));

        Storage::disk($disk)->makeDirectory(dirname($path));

        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xls');
        $full = Storage::disk($disk)->path($path);
        $writer->save($full);
        $this->repairXlsContainer($full);

        $sha = ExportUtil::sha256ForDiskPath($disk, $path);

        return new ExportResult(
            disk: $disk,
            path: $path,
            filename: $filename,
            sha256: $sha,
            meta: [
                'record_count' => $rows['record_count'],
                'total_amount' => $rows['total_amount'],
                'excluded_mpesa_count' => $rows['excluded_mpesa_count'],
                'excluded_mpesa_total' => $rows['excluded_mpesa_total'],
                'template_source' => (string) config('payroll_exports.imbank_template_path'),
                'payment_description' => $description,
                'debit_account' => (string) config('payroll_exports.imbank_debit_account'),
            ],
        );
    }

    /**
     * Build a clean workbook from scratch matching the official I&M Bank Template layout.
     * Avoids round-tripping the 1.6 MB bank template through PhpSpreadsheet's BIFF8 writer,
     * which corrupts legacy Excel records and triggers Office Protected View / recovery warnings.
     */
    private function createCleanSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template');

        // Header labels (matching official I&M Salary Upload Template cell coordinates)
        $sheet->setCellValue('B3', "Salary\nBatch");
        $sheet->getStyle('B3')->getAlignment()
            ->setWrapText(true)
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('B3')->getFont()->setBold(true)->setSize(12);

        $sheet->setCellValue('C2', 'File Name');
        $sheet->setCellValue('C3', 'Account to Debit');
        $sheet->setCellValue('C4', 'Execution Date');
        $sheet->setCellValue('C5', 'Who to Pay Charges');
        $sheet->setCellValue('C6', 'Account to Pay Charges');

        $sheet->setCellValue('F3', 'Currency');
        $sheet->setCellValue('F4', 'Total Amount');
        $sheet->setCellValue('F5', 'No. of Records');

        $sheet->getStyle('C2:C6')->getFont()->setBold(true);
        $sheet->getStyle('F3:F5')->getFont()->setBold(true);

        // Table headers on row 8
        $headers = [
            'A8' => 'Employee Number',
            'B8' => 'Employee Name',
            'C8' => 'Account Number',
            'D8' => 'Bank Name or Bank Code',
            'E8' => 'Amount',
            'F8' => 'Payment Description (Max 50 characters)',
            'G8' => 'Payment Mode',
            'H8' => 'Branch Name or Code',
        ];
        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }

        $sheet->getStyle('A8:H8')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F4E78'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'BFBFBF']],
            ],
        ]);
        $sheet->getRowDimension(8)->setRowHeight(26);

        $widths = [
            'A' => 20,
            'B' => 30,
            'C' => 20,
            'D' => 32,
            'E' => 16,
            'F' => 36,
            'G' => 18,
            'H' => 28,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        return $spreadsheet;
    }

    /**
     * PhpSpreadsheet's bundled OLE writer produces an inconsistent compound-file FAT for
     * workbooks larger than 4 KB, which Excel reports as corrupt. Rewrap the BIFF stream
     * in a spec-correct container so the file opens cleanly.
     */
    private function repairXlsContainer(string $fullPath): void
    {
        $original = (string) file_get_contents($fullPath);
        $repaired = XlsCompoundFileRewriter::repair($original);

        if (XlsCompoundFileRewriter::extractWorkbookStream($repaired) === null) {
            throw new \RuntimeException('Could not build a valid .xls file for this export. Please try again.');
        }

        if ($repaired !== $original) {
            file_put_contents($fullPath, $repaired);
        }
    }

    private function writeHeader(Worksheet $sheet, string $periodLabel): void
    {
        // Match official I&M template field semantics exactly.
        $sheet->setCellValue('D2', $periodLabel);
        $sheet->setCellValueExplicit(
            'D3',
            (string) config('payroll_exports.imbank_debit_account', '03604799316350'),
            DataType::TYPE_STRING
        );
        $sheet->setCellValue('D4', ExcelDate::PHPToExcel(now()->startOfDay()));
        $sheet->getStyle('D4')->getNumberFormat()->setFormatCode('DD-MMM-YYYY');

        $charges = (string) config('payroll_exports.imbank_charges_payer', 'Company To Pay');
        if (in_array($charges, ['Company To Pay', 'Beneficiary To Pay'], true)) {
            $sheet->setCellValue('D5', $charges);
        }

        $chargesAccount = trim((string) config('payroll_exports.imbank_charges_account', ''));
        $sheet->setCellValueExplicit('D6', $chargesAccount, DataType::TYPE_STRING);

        $sheet->setCellValue('G3', (string) config('payroll_exports.imbank_currency', 'KES'));

        // Official template formulas
        $sheet->setCellValue('G4', '=SUM(E9:E65536)');
        $sheet->getStyle('G4')->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->setCellValue('G5', '=COUNT(E9:E65536)');
        $sheet->getStyle('G5')->getNumberFormat()->setFormatCode('0');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function writeDataRows(Worksheet $sheet, array $items, string $description): void
    {
        $startRow = 9;
        foreach ($items as $idx => $item) {
            $r = $startRow + $idx;
            $sheet->setCellValueExplicit("A{$r}", (string) ($item['employee_number'] ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue("B{$r}", (string) ($item['employee_name'] ?? ''));
            $sheet->setCellValueExplicit("C{$r}", (string) ($item['account_number'] ?? ''), DataType::TYPE_STRING);
            // Must match I&M bank format exactly, e.g. "EQUITY BANK - 68"
            $sheet->setCellValue("D{$r}", (string) ($item['bank_name_or_code'] ?? ''));
            $sheet->setCellValue("E{$r}", (float) ($item['amount'] ?? 0));
            $sheet->getStyle("E{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->setCellValue("F{$r}", $description);
            $sheet->setCellValue("G{$r}", (string) ($item['payment_mode'] ?? 'PesaLink'));
            // Branch required for EFT; optional for PesaLink / Within I&M
            if (! empty($item['branch_name_or_code'])) {
                $sheet->setCellValue("H{$r}", (string) $item['branch_name_or_code']);
            }
        }
    }

    private function periodLabel(PayrollPeriod $period): string
    {
        $label = strtoupper((string) ($period->period_name ?? $period->name));
        $label = preg_replace('/\s+/', ' ', $label) ?? $label;
        $label = trim($label);
        if (! str_starts_with($label, 'SALARY')) {
            $label = 'SALARY '.$label;
        }

        return $label;
    }

    private function salaryDescription(string $periodLabel): string
    {
        return mb_substr($periodLabel, 0, 50);
    }

    /**
     * @param  array<int, int>|null  $recordIds
     * @return array{record_count:int,total_amount:float,excluded_mpesa_count:int,excluded_mpesa_total:float,items:array<int,array<string,mixed>>}
     */
    private function buildRows(PayrollPeriod $period, ?array $recordIds = null): array
    {
        $items = [];
        $total = 0.0;
        $excludedMpesaCount = 0;
        $excludedMpesaTotal = 0.0;
        $allowed = $recordIds !== null ? array_flip(array_map('intval', $recordIds)) : null;

        foreach ($period->records as $record) {
            if (! $record instanceof PayrollRecord) {
                continue;
            }
            if ($allowed !== null && ! isset($allowed[(int) $record->id])) {
                continue;
            }
            if (! in_array($record->status, ['approved', 'paid'], true)) {
                continue;
            }
            $staff = $record->staff;
            if (! $staff) {
                continue;
            }

            $amount = round((float) $record->net_salary, 2);
            if ($amount <= 0) {
                continue;
            }

            $account = $staff->bank_account ?: null;
            $paymentMethod = strtolower((string) ($staff->payment_method ?? ''));

            $isMpesa = $paymentMethod === 'mpesa' || ! $account || trim((string) $account) === '';
            if ($isMpesa) {
                $excludedMpesaCount++;
                $excludedMpesaTotal += $amount;
                continue;
            }

            $bankDisplay = $staff->imBankDisplayName();
            $bank = $staff->bank ?: $this->resolveBank($bankDisplay);
            $paymentMode = $bank?->defaultPaymentMode() ?? $this->defaultPaymentMode($bankDisplay);

            $items[] = [
                'employee_number' => $staff->staff_id ?: (string) $staff->id,
                'employee_name' => strtoupper(trim($staff->full_name)),
                'account_number' => $account,
                'bank_name_or_code' => $bank?->display_name ?: $bankDisplay,
                'amount' => $amount,
                'payment_mode' => $paymentMode,
                'branch_name_or_code' => $staff->imBankBranchLabel(),
            ];

            $total += $amount;
        }

        return [
            'record_count' => count($items),
            'total_amount' => round($total, 2),
            'items' => $items,
            'excluded_mpesa_count' => $excludedMpesaCount,
            'excluded_mpesa_total' => round($excludedMpesaTotal, 2),
        ];
    }

    private function resolveBank(?string $nameOrCode): ?Bank
    {
        $s = trim((string) $nameOrCode);
        if ($s === '') {
            return null;
        }

        $code = preg_replace('/\D+/', '', $s);

        return Bank::query()
            ->where(function ($q) use ($s, $code) {
                $q->where('display_name', $s)
                    ->orWhere('name', $s)
                    ->orWhereRaw('LOWER(display_name) = ?', [strtolower($s)])
                    ->orWhereRaw('LOWER(name) = ?', [strtolower($s)]);
                if ($code !== '') {
                    $q->orWhere('code', $code);
                }
            })
            ->first();
    }

    private function defaultPaymentMode(?string $bankNameOrCode): string
    {
        $s = strtolower((string) $bankNameOrCode);
        if (
            str_contains($s, 'i & m')
            || str_contains($s, 'i&m')
            || str_contains($s, 'i and m')
            || preg_match('/\b57\b/', $s)
        ) {
            return 'Within I&M';
        }

        return 'PesaLink';
    }

    private function safeFilename(string $name): string
    {
        $name = preg_replace('/[\\\\\\/\\:\\*\\?\"\\<\\>\\|]+/', '-', $name) ?? $name;
        $name = preg_replace('/\s+/', ' ', $name) ?? $name;

        return trim($name);
    }
}
