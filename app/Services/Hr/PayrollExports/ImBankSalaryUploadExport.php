<?php

namespace App\Services\Hr\PayrollExports;

use App\Models\Bank;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class ImBankSalaryUploadExport
{
    public function export(PayrollPeriod $period, string $disk = 'local'): ExportResult
    {
        $period->loadMissing(['records.staff.bank', 'records.staff.bankBranch']);

        $periodLabel = $this->periodLabel($period);
        $description = $this->salaryDescription($periodLabel);
        $rows = $this->buildRows($period);

        $spreadsheet = $this->loadOrCreateSpreadsheet();
        $sheet = $spreadsheet->getSheetByName('Template') ?? $spreadsheet->getSheet(0);

        $this->writeHeader($sheet, $periodLabel);
        $this->clearDataRows($sheet);
        $this->writeDataRows($sheet, $rows['items'], $description);

        $filename = sprintf('Salary Upload %s.xls', $periodLabel);
        $path = sprintf('payroll/exports/%d/%s', $period->id, $this->safeFilename($filename));

        Storage::disk($disk)->makeDirectory(dirname($path));

        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xls');
        $full = Storage::disk($disk)->path($path);
        $writer->save($full);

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

    private function loadOrCreateSpreadsheet(): Spreadsheet
    {
        $templatePath = (string) config('payroll_exports.imbank_template_path');
        if (! $templatePath || ! is_file($templatePath)) {
            throw new \RuntimeException('The I&M Bank salary upload template is not installed.');
        }

        return \PhpOffice\PhpSpreadsheet\IOFactory::load($templatePath);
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

        // Official template formulas — restore if a previous export overwrote them.
        $sheet->setCellValue('G4', '=SUM(E9:E65536)');
        $sheet->setCellValue('G5', '=COUNT(E9:E65536)');
    }

    private function clearDataRows(Worksheet $sheet): void
    {
        $highest = max(50, (int) $sheet->getHighestDataRow());
        for ($r = 9; $r <= $highest; $r++) {
            foreach (range('A', 'H') as $col) {
                $sheet->setCellValue($col.$r, null);
            }
        }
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
            // Must match StpBankLIst dropdown exactly, e.g. "EQUITY BANK - 68"
            $sheet->setCellValue("D{$r}", (string) ($item['bank_name_or_code'] ?? ''));
            $sheet->setCellValue("E{$r}", (float) ($item['amount'] ?? 0));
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
     * @return array{record_count:int,total_amount:float,excluded_mpesa_count:int,excluded_mpesa_total:float,items:array<int,array<string,mixed>>}
     */
    private function buildRows(PayrollPeriod $period): array
    {
        $items = [];
        $total = 0.0;
        $excludedMpesaCount = 0;
        $excludedMpesaTotal = 0.0;

        foreach ($period->records as $record) {
            if (! $record instanceof PayrollRecord) {
                continue;
            }
            if (in_array($record->status, ['cancelled'], true)) {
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
