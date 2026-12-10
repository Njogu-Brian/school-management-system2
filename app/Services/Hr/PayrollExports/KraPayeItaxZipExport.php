<?php

namespace App\Services\Hr\PayrollExports;

use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Builds the iTax-ready PAYE.zip produced by P10_Return_Simplified validation.
 *
 * Zip layout (current simplified template v30.0.3):
 *   {dd-mm-yyyy_G-i-s}_{PIN}_PAYE.zip
 *     ├── {dd-mm-yyyy_G-i-s}_{PIN}_PAYE.xml
 *     └── B_Employees_Dtls_Simp.csv   (29 columns, no header)
 */
final class KraPayeItaxZipExport
{
    public function export(PayrollPeriod $period, string $disk = 'local'): ExportResult
    {
        $period->loadMissing('records.staff');

        $pin = $this->employerPin();
        if ($pin === '') {
            throw new \RuntimeException(
                'Employer KRA PIN is not configured. Set KRA_EMPLOYER_PIN or Setting kra_employer_pin.'
            );
        }

        $generatedAt = now();
        $stamp = $generatedAt->format('d-m-Y_G-i-s');
        $baseName = sprintf('%s_%s_PAYE', $stamp, $pin);
        $zipFilename = $baseName.'.zip';
        $xmlFilename = $baseName.'.xml';

        $employeeRows = $this->buildEmployeeRows($period->records);
        if ($employeeRows === []) {
            throw new \RuntimeException('No payroll rows with employee KRA PINs to include in the PAYE return.');
        }

        $totals = $this->summarize($employeeRows);
        $returnMeta = $this->returnMeta($period);
        $xmlBody = $this->buildXml($pin, $returnMeta, $totals);
        $csvBody = $this->buildCsv($employeeRows);

        $dir = sprintf('payroll/exports/%d', $period->id);
        Storage::disk($disk)->makeDirectory($dir);
        $zipPath = $dir.'/'.$this->safeFilename($zipFilename);
        $fullZip = Storage::disk($disk)->path($zipPath);

        $zip = new ZipArchive;
        if ($zip->open($fullZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Failed to create PAYE zip archive.');
        }
        $zip->addFromString($xmlFilename, $xmlBody);
        $zip->addFromString('B_Employees_Dtls_Simp.csv', $csvBody);
        $zip->close();

        $sha = ExportUtil::sha256ForDiskPath($disk, $zipPath);

        return new ExportResult(
            disk: $disk,
            path: $zipPath,
            filename: $zipFilename,
            sha256: $sha,
            meta: [
                'row_count' => $totals['emp_count'],
                'employer_pin' => $pin,
                'rtn_prd_from' => $returnMeta['from']->format('d/m/Y'),
                'rtn_prd_to' => $returnMeta['to']->format('d/m/Y'),
                'tot_tax_pybl' => $totals['tax_pybl'],
                'tot_housing' => $totals['housing_both'],
                'tot_nita' => $totals['nita'],
                'tot_pybl' => $totals['tot_pybl'],
                'template_version' => (string) config('payroll_exports.kra_paye_template_version', '30.0.3'),
                'xml_filename' => $xmlFilename,
            ],
        );
    }

    /**
     * @return array<int, array<int, string|float>>
     */
    private function buildEmployeeRows(Collection $records): array
    {
        $personalRelief = (float) config('payroll_exports.kra_paye_personal_relief', 2400);

        return $records
            ->filter(function (PayrollRecord $r) {
                if ($r->status === 'cancelled') {
                    return false;
                }

                return trim((string) ($r->staff?->kra_pin ?? '')) !== '';
            })
            ->sortBy(fn (PayrollRecord $r) => strtoupper((string) ($r->staff?->full_name ?? '')))
            ->map(function (PayrollRecord $r) use ($personalRelief) {
                $staff = $r->staff;
                $name = trim((string) ($staff?->full_name ?? ''));
                if ($name === '') {
                    $name = trim((string) ($staff?->first_name ?? '').' '.(string) ($staff?->last_name ?? ''));
                }

                $gross = round((float) $r->gross_salary, 2);
                $shif = round((float) ($r->shif_deduction ?? 0), 2);
                $nssf = round((float) ($r->nssf_deduction ?? 0), 2);
                $housing = round((float) ($r->housing_levy_deduction ?? 0), 2);
                $paye = round((float) ($r->paye_deduction ?? 0), 2);
                // Cash pay / chargeable income for basic salaries with no benefits/mortgage.
                $cashPay = $gross;
                $chargeable = round($gross - $shif - $nssf - $housing, 2);
                // Tax after relief (X keeps full precision when available; Y is 2dp display).
                $taxAfter = $paye;

                return [
                    strtoupper(trim((string) $staff->kra_pin)), // A
                    $name,                                      // B
                    'Resident',                                 // C
                    'Primary Employee',                         // D
                    'No',                                       // E
                    '',                                         // F
                    $gross,                                     // G basic salary
                    0.0,                                        // H
                    0.0,                                        // I
                    0.0,                                        // J
                    'Benefit not given',                        // K
                    '',                                         // L
                    0.0,                                        // M
                    $cashPay,                                   // N cash pay
                    $shif,                                      // O SHIF
                    $nssf,                                      // P NSSF
                    0.0,                                        // Q
                    0.0,                                        // R
                    0.0,                                        // S
                    $housing,                                   // T housing levy (employee)
                    $chargeable,                                // U chargeable income
                    $personalRelief,                            // V
                    0.0,                                        // W
                    $taxAfter,                                  // X tax after relief (detail)
                    $taxAfter,                                  // Y tax payable
                    'PRMEMP',                                   // Z
                    '0',                                        // AA
                    'RES',                                      // AB
                    'DTEMP',                                    // AC
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<int, string|float>>  $rows
     * @return array{emp_count:int,tax_pybl:float,tax_detail:float,housing_emp:float,housing_both:float,nita:float,tot_pybl:float}
     */
    private function summarize(array $rows): array
    {
        $empCount = count($rows);
        $taxPybl = 0.0;
        $taxDetail = 0.0;
        $housingEmp = 0.0;

        foreach ($rows as $row) {
            $taxDetail += (float) $row[23];
            $taxPybl += (float) $row[24];
            $housingEmp += (float) $row[19];
        }

        $taxPybl = round($taxPybl, 2);
        $taxDetail = round($taxDetail, 4);
        $housingEmp = round($housingEmp, 2);
        $housingBoth = round($housingEmp * 2, 2); // employee + employer
        $nitaRate = (float) config('payroll_exports.kra_paye_nita_per_employee', 50);
        $nita = round($empCount * $nitaRate, 2);
        $totPybl = round($taxPybl + $housingBoth + $nita, 2);

        return [
            'emp_count' => $empCount,
            'tax_pybl' => $taxPybl,
            'tax_detail' => $taxDetail,
            'housing_emp' => $housingEmp,
            'housing_both' => $housingBoth,
            'nita' => $nita,
            'tot_pybl' => $totPybl,
        ];
    }

    /**
     * @return array{from:Carbon,to:Carbon,year:int,month:int,month_name:string,month_code:string}
     */
    private function returnMeta(PayrollPeriod $period): array
    {
        $from = $period->start_date ? Carbon::parse($period->start_date)->startOfDay() : null;
        $to = $period->end_date ? Carbon::parse($period->end_date)->startOfDay() : null;

        if (! $from || ! $to) {
            $year = (int) ($period->year ?: now()->year);
            $month = (int) ($period->month ?: now()->month);
            $from = Carbon::create($year, $month, 1)->startOfDay();
            $to = $from->copy()->endOfMonth()->startOfDay();
        }

        return [
            'from' => $from,
            'to' => $to,
            'year' => (int) $from->year,
            'month' => (int) $from->month,
            'month_name' => $from->format('F'),
            'month_code' => $from->format('n'), // no leading zero, matches iTax MonthCode
        ];
    }

    /**
     * @param  array{from:Carbon,to:Carbon,year:int,month:int,month_name:string,month_code:string}  $meta
     * @param  array{emp_count:int,tax_pybl:float,tax_detail:float,housing_emp:float,housing_both:float,nita:float,tot_pybl:float}  $totals
     */
    private function buildXml(string $pin, array $meta, array $totals): string
    {
        $fields = [
            'ClcTaxDue.EmpTO' => $this->fmt($totals['tax_pybl']),
            'ClcTaxDue.FringeBenfTO' => '0',
            'ClcTaxDue.LumpSumTO' => '0',
            'ClcTaxDue.TaxDedEmpWithoutPin' => '',
            'ClcTaxDue.totalHousingContribution' => $this->fmt($totals['housing_both']),
            'ClcTaxDue.totalNITAContribution' => $this->fmt($totals['nita']),
            'ClcTaxDue.TotEmpRcrds' => (string) $totals['emp_count'],
            'ClcTaxDue.TotNITALevyMemb' => (string) $totals['emp_count'],
            'ClcTaxDue.TotPybl' => $this->fmt($totals['tot_pybl']),
            'ClcTaxDue.TotTaxPybl' => $this->fmt($totals['tax_pybl']),
            'DtlsArrSalPdBftsPayeDedFrmEmpListTO' => '0',
            'DtlsSalPdBftsPayeDedFrmEmpListTO' => $this->fmt($totals['tax_detail'], 4),
            'DtlsSalPdBftsSelfPayTaxListTO' => $this->fmt($totals['tax_pybl']),
            'FringeBenfTaxCalcListTO' => '0',
            'labelForYearChangeSecB' => 'Mortgage Interest (M)',
            'RetInf.arrearStartDate' => (string) config('payroll_exports.kra_paye_arrear_start_date', '01/11/2021'),
            'RetInf.DatePaymentStartDate' => sprintf('01/01/%d', $meta['year']),
            'RetInf.DepositStartDate' => $this->depositStartDate($meta['from']),
            'RtnInf.EntityCode' => (string) config('payroll_exports.kra_paye_entity_code', 'HOET'),
            'RtnInf.EntityType' => (string) config('payroll_exports.kra_paye_entity_type', 'Head Office'),
            'RtnInf.isAddAssmt' => 'N',
            'RtnInf.Month' => $meta['month_name'],
            'RtnInf.MonthCode' => $meta['month_code'],
            'RtnInf.ReturnType' => 'Original',
            'RtnInf.ReturnTypeCd' => '1',
            'RtnInf.RtnMonth' => $meta['month_code'],
            'RtnInf.RtnPrdFrom' => $meta['from']->format('d/m/Y'),
            'RtnInf.RtnPrdTo' => $meta['to']->format('d/m/Y'),
            'RtnInf.RtnPrdToAct' => $meta['to']->format('d/m/Y'),
            'RtnInf.RtnPrdToActStart' => $meta['from']->format('d/m/Y'),
            'RtnInf.RtnYear' => (string) $meta['year'],
            'RtnInf.TaxPayersPIN' => $pin,
            'TaxPdOnLumpSumPdAftrTrmtnListTO' => '0',
            'templateInfo.formId' => '60',
            'templateInfo.moduleId' => '2',
            'templateInfo.obligId' => '7',
            'templateInfo.ofcVrsn' => 'EXCEL 1997-2003',
            'templateInfo.tempType' => 'XLS',
            'templateInfo.tempVrsn' => (string) config('payroll_exports.kra_paye_template_version', '30.0.3'),
        ];

        $parts = [];
        foreach ($fields as $key => $value) {
            $parts[] = $key.'%V_@'.$value;
        }
        $singleCellValue = implode('@P_@', $parts);

        $singleHash = hash('sha256', $singleCellValue);
        $multiHash = hash('sha256', ''); // empty MultiCellValue

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<Sheet>'."\n"
            .'<SingleCellValue>'.$singleCellValue.'</SingleCellValue>'."\n"
            .'<MultiCellValue></MultiCellValue>'."\n"
            .'<SingleCellHash>'.$singleHash.'</SingleCellHash>'."\n"
            .'<MultiCellHash>'.$multiHash.'</MultiCellHash>'."\n"
            .'<SheetCode>PAYE_RET</SheetCode>'."\n"
            .'</Sheet>';
    }

    /**
     * @param  array<int, array<int, string|float>>  $rows
     */
    private function buildCsv(array $rows): string
    {
        $fh = fopen('php://temp', 'r+b');
        if (! $fh) {
            throw new \RuntimeException('Failed to allocate CSV buffer.');
        }

        foreach ($rows as $row) {
            $out = [];
            foreach ($row as $i => $cell) {
                if (is_float($cell) || is_int($cell)) {
                    // Text codes stay as-is; numeric cols use compact decimal formatting.
                    $out[] = in_array($i, [25, 26, 27, 28], true) ? (string) $cell : $this->fmt((float) $cell);
                } else {
                    $out[] = (string) $cell;
                }
            }
            // Keep AA as literal 0 string already.
            fputcsv($fh, $out);
        }

        rewind($fh);
        $csv = stream_get_contents($fh) ?: '';
        fclose($fh);

        return $csv;
    }

    private function depositStartDate(Carbon $periodFrom): string
    {
        $configured = trim((string) config('payroll_exports.kra_paye_deposit_start_date', ''));
        if ($configured !== '') {
            return $configured;
        }

        return $periodFrom->copy()->subYear()->format('d/m/Y');
    }

    private function employerPin(): string
    {
        $fromConfig = trim((string) config('payroll_exports.kra_employer_pin', ''));
        if ($fromConfig !== '') {
            return strtoupper($fromConfig);
        }

        $fromSettings = trim((string) Setting::get('kra_employer_pin', ''));

        return strtoupper($fromSettings);
    }

    private function fmt(float $v, int $maxDecimals = 2): string
    {
        $formatted = number_format($v, $maxDecimals, '.', '');
        $formatted = rtrim(rtrim($formatted, '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }

    private function safeFilename(string $name): string
    {
        $name = preg_replace('/[\\\\\\/\\:\\*\\?\"\\<\\>\\|]+/', '-', $name) ?? $name;
        $name = preg_replace('/\\s+/', ' ', $name) ?? $name;

        return trim($name);
    }
}
