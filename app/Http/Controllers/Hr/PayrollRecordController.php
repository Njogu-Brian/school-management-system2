<?php

namespace App\Http\Controllers\Hr;

use App\Exports\PayrollRecordsExport;
use App\Http\Controllers\Controller;
use App\Models\CustomDeduction;
use App\Models\PayrollRecord;
use App\Models\PayrollPeriod;
use App\Models\SalaryHistory;
use App\Models\StaffAdvance;
use App\Services\PayrollCalculationService;
use App\Services\ReceiptService;
use App\Services\Pdf\ChunkedDompdfExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class PayrollRecordController extends Controller
{
    /**
     * Display payroll records for a period
     */
    public function index(Request $request)
    {
        $periods = PayrollPeriod::orderBy('year', 'desc')->orderBy('month', 'desc')->get();
        $defaultPeriod = $this->previousMonthPeriod($periods);
        $selectedPeriodId = $this->resolveSelectedPeriodId($request, $defaultPeriod);

        $records = $this->filteredRecordsQuery($request, $selectedPeriodId)
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('hr.payroll.records.index', compact('records', 'periods', 'defaultPeriod', 'selectedPeriodId'));
    }

    /**
     * Export the filtered payroll records to Excel.
     */
    public function exportExcel(Request $request)
    {
        $periods = PayrollPeriod::orderBy('year', 'desc')->orderBy('month', 'desc')->get();
        $selectedPeriodId = $this->resolveSelectedPeriodId($request, $this->previousMonthPeriod($periods));
        $records = $this->filteredRecordsQuery($request, $selectedPeriodId)->orderBy('created_at', 'desc')->get();
        $filename = 'payroll-records-'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new PayrollRecordsExport($records), $filename);
    }

    /**
     * Export the filtered payroll records to a branded PDF report.
     */
    public function exportPdf(Request $request, ReceiptService $receiptService, ChunkedDompdfExporter $pdfExporter)
    {
        $periods = PayrollPeriod::orderBy('year', 'desc')->orderBy('month', 'desc')->get();
        $selectedPeriodId = $this->resolveSelectedPeriodId($request, $this->previousMonthPeriod($periods));
        $records = $this->filteredRecordsQuery($request, $selectedPeriodId)->orderBy('created_at', 'desc')->get();
        $branding = $receiptService->getDocumentBranding();
        $filtersSummary = $this->filtersSummary($request, $selectedPeriodId);
        $printedBy = optional($request->user())->name ?? 'System';
        $printedAt = now();

        try {
            return $pdfExporter->download($records, function (Collection $chunk) use (
                $pdfExporter,
                $branding,
                $filtersSummary,
                $printedBy,
                $printedAt
            ) {
                return $pdfExporter->renderView('hr.payroll.records.pdf', [
                    'records' => $chunk,
                    'branding' => $branding,
                    'filtersSummary' => $filtersSummary,
                    'printedBy' => $printedBy,
                    'printedAt' => $printedAt,
                ], 'a4', 'landscape');
            }, [
                'filename' => 'payroll-records-'.now()->format('Ymd_His').'.pdf',
                'chunk_size' => 40,
                // Already chunked; allow large sync runs under long_pdf_export middleware.
                'allow_over_sync' => true,
            ]);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Shared filter query for the records index and exports.
     */
    private function filteredRecordsQuery(Request $request, ?int $selectedPeriodId = null)
    {
        $query = PayrollRecord::with(['staff', 'payrollPeriod', 'salaryStructure']);

        if ($selectedPeriodId) {
            $query->where('payroll_period_id', $selectedPeriodId);
        }

        if ($request->filled('staff_q')) {
            $term = trim((string) $request->input('staff_q'));
            $like = '%'.$term.'%';
            $query->whereHas('staff', function ($staffQuery) use ($like, $term) {
                $staffQuery->where(function ($q) use ($like, $term) {
                    $q->where('staff_id', 'like', $like)
                        ->orWhere('first_name', 'like', $like)
                        ->orWhere('middle_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('work_email', 'like', $like)
                        ->orWhere('kra_pin', 'like', $like)
                        ->orWhereRaw("CONCAT_WS(' ', first_name, middle_name, last_name) LIKE ?", [$like]);

                    if (ctype_digit($term)) {
                        $q->orWhere('id', (int) $term);
                    }
                });
            });
        } elseif ($request->filled('staff_id')) {
            // Legacy deep-links that still pass staff_id.
            $query->where('staff_id', $request->staff_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $query;
    }

    /**
     * First visit (no period query key) → previous month.
     * Explicit empty payroll_period_id → all months.
     */
    private function resolveSelectedPeriodId(Request $request, ?PayrollPeriod $defaultPeriod): ?int
    {
        if ($request->exists('payroll_period_id')) {
            return $request->filled('payroll_period_id')
                ? (int) $request->input('payroll_period_id')
                : null;
        }

        return $defaultPeriod?->id;
    }

    private function previousMonthPeriod($periods): ?PayrollPeriod
    {
        $prev = now()->startOfMonth()->subMonth();

        $match = $periods->first(function (PayrollPeriod $period) use ($prev) {
            if ((int) $period->year === (int) $prev->year && (int) $period->month === (int) $prev->month) {
                return true;
            }

            if ($period->start_date) {
                return $period->start_date->year === (int) $prev->year
                    && $period->start_date->month === (int) $prev->month;
            }

            return false;
        });

        return $match instanceof PayrollPeriod ? $match : null;
    }

    private function filtersSummary(Request $request, ?int $selectedPeriodId = null): string
    {
        $parts = [];

        if ($selectedPeriodId) {
            $period = PayrollPeriod::find($selectedPeriodId);
            $parts[] = 'Period: '.($period->period_name ?? '#'.$selectedPeriodId);
        } else {
            $parts[] = 'Period: All';
        }

        if ($request->filled('staff_q')) {
            $parts[] = 'Staff: '.$request->string('staff_q');
        } elseif ($request->filled('staff_id')) {
            $parts[] = 'Staff #'.$request->input('staff_id');
        }

        if ($request->filled('status')) {
            $parts[] = 'Status: '.ucfirst((string) $request->string('status'));
        }

        return implode(' | ', $parts) ?: 'All records';
    }

    /**
     * Show a specific payroll record
     */
    public function show($id)
    {
        $record = PayrollRecord::with(['staff', 'payrollPeriod', 'salaryStructure', 'createdBy'])->findOrFail($id);
        return view('hr.payroll.records.show', compact('record'));
    }

    /**
     * Update payroll record (adjustments)
     */
    public function update(Request $request, $id, PayrollCalculationService $payrollCalc)
    {
        $record = PayrollRecord::with('payrollPeriod')->findOrFail($id);

        if (!$record->canEdit()) {
            return back()->with('error', 'This payroll record cannot be edited.');
        }

        $validated = $request->validate([
            'gross_salary' => 'nullable|numeric|min:0',
            'nssf_deduction' => 'nullable|numeric|min:0',
            'nhif_deduction' => 'nullable|numeric|min:0',
            'shif_deduction' => 'nullable|numeric|min:0',
            'paye_deduction' => 'nullable|numeric|min:0',
            'housing_levy_deduction' => 'nullable|numeric|min:0',
            'other_deductions' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'advance_deduction' => 'nullable|numeric|min:0',
            'custom_deductions_total' => 'nullable|numeric|min:0',
            'adjustments_notes' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:2000',
            'use_suggested_statutory_deductions' => 'nullable|boolean',
        ]);

        if (array_key_exists('gross_salary', $validated)) {
            $record->gross_salary_override = $validated['gross_salary'];
        }
        $useSuggestedStatutory = (bool) ($validated['use_suggested_statutory_deductions'] ?? false);
        if ($useSuggestedStatutory && $record->gross_salary_override !== null) {
            $suggested = $payrollCalc->calculateAllDeductions(
                (float) $record->gross_salary_override,
                $record->staff?->payrollExemptionCodes() ?? [],
                $record->payrollPeriod->statutoryRuleset,
            );
            $record->nssf_deduction = $suggested['nssf'];
            $record->nhif_deduction = $suggested['nhif'];
            $record->shif_deduction = $suggested['shif'];
            $record->paye_deduction = $suggested['paye'];
            $record->housing_levy_deduction = $suggested['housing_levy'];
            $record->employer_nssf_contribution = $suggested['nssf'];
            $record->employer_housing_levy_contribution = $suggested['housing_levy'];
        }
        if (! $useSuggestedStatutory) {
            foreach (['nssf_deduction', 'nhif_deduction', 'shif_deduction', 'paye_deduction', 'housing_levy_deduction', 'other_deductions'] as $field) {
                if (array_key_exists($field, $validated)) {
                    $record->{$field} = $validated[$field] ?? 0;
                }
            }
        }
        $record->bonus = $validated['bonus'] ?? 0;
        $record->advance_deduction = $validated['advance_deduction'] ?? 0;
        $record->custom_deductions_total = $validated['custom_deductions_total'] ?? 0;
        $record->adjustments_notes = $validated['adjustments_notes'] ?? null;
        $record->notes = $validated['notes'] ?? null;
        $record->calculateTotals();
        $record->save();

        SalaryHistory::where('payroll_record_id', $record->id)->update([
            'gross_salary' => $record->gross_salary,
            'total_deductions' => $record->total_deductions,
            'net_salary' => $record->net_salary,
        ]);

        $period = $record->payrollPeriod;
        $period->load('payrollRecords');
        $period->calculateTotals();
        $period->save();

        return back()->with('success', 'Payroll record updated successfully.');
    }

    /**
     * Reject/cancel a single staff payslip without wiping the period.
     */
    public function cancel(Request $request, $id)
    {
        $record = PayrollRecord::with(['payrollPeriod', 'staff'])->findOrFail($id);

        if (! $record->canCancel()) {
            return back()->with('error', 'This payroll record cannot be cancelled. Unlock the period first if needed.');
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($record, $validated) {
                $this->reverseAppliedDeductions($record);

                $note = 'Cancelled'.($validated['reason'] ? ': '.$validated['reason'] : '').' by '.auth()->user()?->name.' on '.now()->format('Y-m-d H:i');
                $record->notes = trim(($record->notes ? $record->notes."\n" : '').$note);
                $record->status = 'cancelled';
                $record->save();

                SalaryHistory::where('payroll_record_id', $record->id)->delete();

                $period = $record->payrollPeriod;
                $period->load('payrollRecords');
                $period->calculateTotals();
                $period->save();
            });
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to cancel payroll record: '.$e->getMessage());
        }

        return redirect()->route('hr.payroll.records.show', $record->id)
            ->with('success', 'Payroll record cancelled. Staff is excluded from this period\'s pay totals. You can re-process the period later to regenerate their slip if needed.');
    }

    /**
     * Reverse advance repayments and custom deduction progress applied when the slip was generated.
     */
    private function reverseAppliedDeductions(PayrollRecord $record): void
    {
        $totalAdvanceAmount = (float) $record->advance_deduction;
        $reversedViaInstallments = app(\App\Services\StaffAdvancePayrollService::class)->reverseForRecord($record);
        $legacyAdvanceAmount = max(0, round($totalAdvanceAmount - $reversedViaInstallments, 2));

        // Legacy advances without installment rows
        if ($legacyAdvanceAmount > 0) {
            $remaining = $legacyAdvanceAmount;
            $advances = StaffAdvance::where('staff_id', $record->staff_id)
                ->where('amount_repaid', '>', 0)
                ->whereDoesntHave('installments')
                ->orderByDesc('updated_at')
                ->get();

            foreach ($advances as $advance) {
                if ($remaining <= 0) {
                    break;
                }
                $reverse = min((float) $advance->amount_repaid, $remaining);
                $advance->reverseRepayment($reverse);
                $remaining -= $reverse;
            }
        }

        $breakdown = $record->custom_deductions_breakdown;
        if (is_array($breakdown) && $breakdown !== []) {
            foreach ($breakdown as $typeId => $amount) {
                $remaining = (float) $amount;
                if ($remaining <= 0) {
                    continue;
                }

                $deductions = CustomDeduction::where('staff_id', $record->staff_id)
                    ->where('deduction_type_id', $typeId)
                    ->where('amount_deducted', '>', 0)
                    ->orderByDesc('updated_at')
                    ->get();

                foreach ($deductions as $deduction) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $reverse = min((float) $deduction->amount_deducted, $remaining);
                    $deduction->reverseDeduction($reverse);
                    $remaining -= $reverse;
                }
            }
        } elseif ((float) $record->custom_deductions_total > 0) {
            $remaining = (float) $record->custom_deductions_total;
            $deductions = CustomDeduction::where('staff_id', $record->staff_id)
                ->where('amount_deducted', '>', 0)
                ->orderByDesc('updated_at')
                ->get();

            foreach ($deductions as $deduction) {
                if ($remaining <= 0) {
                    break;
                }
                $reverse = min((float) $deduction->amount_deducted, $remaining);
                $deduction->reverseDeduction($reverse);
                $remaining -= $reverse;
            }
        }
    }
}
