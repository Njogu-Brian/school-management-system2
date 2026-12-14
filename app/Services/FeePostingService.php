<?php

namespace App\Services;

use App\Models\{
    Student, Votehead, FeeStructure, FeeCharge, OptionalFee, InvoiceItem,
    Invoice, FeePostingRun, PostingDiff, AcademicYear, Term, FeeConcession, User,
    ExtraIncomeItem, FeePostingDismissal
};
use App\Services\{DiscountService, InvoiceService, TransportFeeService};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Enhanced Fee Posting Service
 * Handles posting pending fees with diff calculation, idempotency, and reversal
 */
class FeePostingService
{
    /** @var array<string, list<int>> */
    private array $extraIncomeVoteheadCache = [];

    /**
     * Build preview with diff calculation
     */
    public function previewWithDiffs(array $filters): array
    {
        $year = (int)$filters['year'];
        $term = (int)$filters['term'];
        
        $students = $this->getFilteredStudents($filters);
        $diffs = collect();
        $billingErrors = [];
        $usesNextClass = $this->isFutureBillingYear($year);
        
        foreach ($students as $student) {
            // Future-year posting bills the mapped next class; leavers (no next class / alumni) are skipped quietly.
            try {
                $placement = $this->resolveBillingPlacement($student, $year);
            } catch (\InvalidArgumentException $e) {
                $msg = $e->getMessage();
                $isLeaver = str_contains($msg, 'no next class mapped')
                    || str_contains($msg, 'already alumni')
                    || str_contains($msg, 'no current class assigned');
                if ($usesNextClass && $isLeaver) {
                    continue;
                }
                $billingErrors[] = $msg;
                continue;
            }

            // Get existing invoice items for this student/year/term
            $existingItems = $this->getExistingInvoiceItems($student->id, $year, $term);
            
            // Get proposed items from structures/optional fees
            $proposedItems = $this->getProposedItems($student, $year, $term, $filters, $placement);

            // Handle transport diffs explicitly so we only show real changes
            $transportVotehead = TransportFeeService::transportVotehead();
            $transportVoteheadId = $transportVotehead?->id;
            $existingTransport = null;
            if ($transportVoteheadId) {
                $transportInvoice = Invoice::where('student_id', $student->id)
                    ->where('year', $year)
                    ->where('term', $term)
                    ->first();
                if ($transportInvoice) {
                    $transportItem = InvoiceItem::where('invoice_id', $transportInvoice->id)
                        ->where('votehead_id', $transportVoteheadId)
                        ->where('status', 'active')
                        ->first();
                    if ($transportItem) {
                        // Compare the pre-credit charge. A credit note lowers amount but must not look like a fee increase.
                        $transportItem->loadMissing(['creditNotes', 'debitNotes']);
                        $existingTransport = [
                            'id' => $transportItem->id,
                            'votehead_id' => $transportItem->votehead_id,
                            'amount' => $this->getOriginalAmountBeforeNotes($transportItem),
                            'current_amount' => (float) $transportItem->amount,
                            'source' => $transportItem->source ?? 'transport',
                        ];
                    }
                }
            }
            
            // Calculate diffs
            $extraIncomeVoteheadIds = $this->extraIncomeVoteheadIds($year, $term);

            foreach ($proposedItems as $proposed) {
                $voteheadId = $proposed['votehead_id'];
                if (in_array((int) $voteheadId, $extraIncomeVoteheadIds, true)) {
                    continue;
                }
                if (($proposed['origin'] ?? '') === 'transport') {
                    // The invoice line may already equal the transport fee while original_amount
                    // still holds the first posted figure. That is not a new change.
                    // A credit or debit note can also move the line without a fee change;
                    // leave those alone when the fee still matches the pre-note amount.
                    if ($existingTransport) {
                        $currentAmount = (float) ($existingTransport['current_amount'] ?? $existingTransport['amount']);
                        $originalAmount = (float) $existingTransport['amount'];
                        $proposedAmount = (float) ($proposed['amount'] ?? 0);
                        $alreadyBilled = abs($currentAmount - $proposedAmount) < 0.01;
                        $notesOnly = abs($originalAmount - $proposedAmount) < 0.01;
                        if ($alreadyBilled || $notesOnly) {
                            continue;
                        }
                        $existingTransport['amount'] = $currentAmount;
                    }
                    $diff = $this->calculateDiff($student, $voteheadId, $existingTransport, $proposed);
                    if ($diff) {
                        $diff['billing_classroom_id'] = $placement['classroom_id'];
                        $diff['billing_stream_id'] = $placement['stream_id'] ?? null;
                        $diff['billing_classroom_name'] = $placement['classroom_name'];
                        $diff['used_next_class'] = $placement['used_next_class'];
                        $diffs->push($diff);
                    }
                    continue;
                }
                $existing = $existingItems->firstWhere('votehead_id', $voteheadId);
                
                $diff = $this->calculateDiff($student, $voteheadId, $existing, $proposed);
                if ($diff) {
                    $diff['billing_classroom_id'] = $placement['classroom_id'];
                    $diff['billing_stream_id'] = $placement['stream_id'] ?? null;
                    $diff['billing_classroom_name'] = $placement['classroom_name'];
                    $diff['used_next_class'] = $placement['used_next_class'];
                    $diffs->push($diff);
                }
            }
            
            // If transport exists on invoice but no transport fee proposed, mark as removed
            if ($transportVoteheadId
                && empty($proposedItems->firstWhere('votehead_id', $transportVoteheadId))
                && $existingTransport
                && (empty($filters['votehead_id']) || (int) $filters['votehead_id'] === (int) $transportVoteheadId)
            ) {
                $diffs->push([
                    'action' => 'removed',
                    'student_id' => $student->id,
                    'votehead_id' => $transportVoteheadId,
                    'old_amount' => $existingTransport['amount'],
                    'new_amount' => 0,
                    'invoice_item_id' => $existingTransport['id'],
                    'origin' => $existingTransport['source'] ?? 'transport',
                ]);
            }

            // Check for removed items (existing but not in proposed)
            // Only mark items as removed if they came from fee structure (source='structure')
            // AND they're not in the proposed items from fee structure
            // Items with other sources (optional, manual, journal) are managed separately
            // BUT if they're also in the fee structure, they should be updated to match, not removed
            // CRITICAL: Respect votehead types - once_annually fees already charged this year should not be removed
            // CRITICAL: For optional fees (source='optional'), check if they still exist in OptionalFee table
            // If an optional fee was previously billed but is no longer in OptionalFee table, mark it for removal
            // CRITICAL: If votehead_id filter is applied, only check removal for that votehead
            foreach ($existingItems as $existing) {
                $source = $existing['source'] ?? 'structure';
                $voteheadId = $existing['votehead_id'];

                if ($source === 'extra_income' || in_array((int) $voteheadId, $extraIncomeVoteheadIds, true)) {
                    continue;
                }
                
                // If votehead filter is applied, only process this existing item if it matches the filter
                if (!empty($filters['votehead_id']) && $voteheadId != (int)$filters['votehead_id']) {
                    continue;
                }
                
                // Get the votehead to check its charge type
                $votehead = \App\Models\Votehead::find($voteheadId);
                
                // Check if this votehead is in the proposed items (from fee structure)
                $proposedItem = $proposedItems->firstWhere('votehead_id', $voteheadId);
                
                // If the votehead is in proposed items (fee structure), it should be updated, not removed
                // This handles cases where school diary/textbook fees exist with source='optional' or 'manual'
                // but are also in the fee structure - they should match the fee structure
                if ($proposedItem) {
                    // The item exists and is also in fee structure - it will be handled by the diff calculation above
                    // No need to mark as removed
                    continue;
                }
                
                // For optional fees (source='optional'), check if they still exist in OptionalFee table
                // If an optional fee was previously billed but is no longer in OptionalFee table, mark it for removal
                if ($source === 'optional') {
                    $optionalFeeExists = OptionalFee::where('student_id', $student->id)
                        ->where('votehead_id', $voteheadId)
                        ->where('year', $year)
                        ->where('term', $term)
                        ->where('status', 'billed')
                        ->exists();
                    
                    // If optional fee no longer exists, mark the invoice item for removal
                    if (!$optionalFeeExists) {
                        $diff = $this->calculateDiff($student, $voteheadId, $existing, [
                            'votehead_id' => $voteheadId,
                            'amount' => 0,
                            'origin' => 'optional',
                        ]);
                        if ($diff && isset($diff['action'])) {
                            $diff['action'] = 'removed';
                            $diffs->push($diff);
                        }
                        continue;
                    }
                }
                
                // CRITICAL: For once_annually voteheads, check if they should be removed
                // once_annually fees should persist throughout the year if:
                // 1. They're in the current fee structure for the student's class, AND
                // 2. They were already charged this year
                // They should only be removed if they're NOT in the current fee structure (e.g., student changed grade)
                if ($votehead && $votehead->charge_type === 'once_annually') {
                    // Check if this votehead is in the fee structure for the billing classroom
                    // (current class, or next class when posting a future academic year)
                    $structureQuery = FeeStructure::where('classroom_id', $placement['classroom_id'])
                        ->where('is_active', true);
                    
                    // Try to match academic_year_id first, fallback to year column
                    $academicYear = \App\Models\AcademicYear::where('year', $year)->first();
                    if ($academicYear) {
                        $structureQuery->where(function($q) use ($academicYear, $year) {
                            $q->where('academic_year_id', $academicYear->id)
                              ->orWhere('year', $year);
                        });
                    } else {
                        $structureQuery->where('year', $year);
                    }
                    
                    // Match student category
                    if ($student->category_id === null) {
                        $structureQuery->whereNull('student_category_id');
                    } else {
                        $structureQuery->where('student_category_id', $student->category_id);
                    }
                    
                    // Match stream from billing placement
                    $billingStreamId = $placement['stream_id'] ?? null;
                    if ($billingStreamId) {
                        $structureQuery->where(function ($q) use ($billingStreamId) {
                            $q->where('stream_id', $billingStreamId)
                              ->orWhereNull('stream_id');
                        });
                    } else {
                        $structureQuery->whereNull('stream_id');
                    }
                    
                    $structure = $structureQuery->first();
                    $inFeeStructure = false;
                    
                    if ($structure) {
                        // Check if votehead exists in this fee structure (any term, since once_annually applies to all terms)
                        $inFeeStructure = FeeCharge::where('fee_structure_id', $structure->id)
                            ->where('votehead_id', $voteheadId)
                            ->exists();
                    }
                    
                    // Check if it was already charged this year
                    $existsThisYear = \App\Models\InvoiceItem::whereHas('invoice', function ($q) use ($student, $year) {
                        $q->where('student_id', $student->id)->where('year', $year);
                    })
                    ->where('votehead_id', $voteheadId)
                    ->where('status', 'active')
                    ->exists();
                    
                    // If it's in the fee structure AND was already charged this year, keep it
                    // (once_annually fees persist throughout the year if still in fee structure)
                    if ($inFeeStructure && $existsThisYear) {
                        continue; // Don't remove once_annually fees that are in fee structure and already charged
                    }
                    
                    // If it's NOT in the fee structure, it should be removed (e.g., student changed grade)
                    // This will proceed to the removal check below
                }
                
                // CRITICAL: For 'once' type voteheads (one-time fees), if already charged, don't remove them
                // They should remain permanently once charged, as they are one-time charges
                // This is because once fees are charged only once (typically at admission) and should persist
                if ($votehead && $votehead->charge_type === 'once') {
                    // Check if this votehead exists in any invoice for this student (ever, not just this year)
                    // If it exists, it means it was already charged, so don't remove it
                    $existsEver = \App\Models\InvoiceItem::whereHas('invoice', function ($q) use ($student) {
                        $q->where('student_id', $student->id);
                    })
                    ->where('votehead_id', $voteheadId)
                    ->where('status', 'active')
                    ->exists();
                    
                    // If it exists, don't remove it - once fees persist permanently once charged
                    if ($existsEver) {
                        continue; // Don't remove once fees that have been charged
                    }
                }
                
                // Skip items that are not from fee structure - they're managed separately
                // - 'optional': managed via OptionalFee table (unless also in fee structure, handled above)
                // - 'manual': manually added, shouldn't be removed by posting (unless also in fee structure, handled above)
                // - 'journal': added via credit/debit adjustments, shouldn't be removed
                // - 'transport': managed via TransportFeeService
                // - 'balance_brought_forward': managed separately
                if ($source !== 'structure') {
                    continue;
                }
                
                // Only mark as removed if:
                // 1. It came from fee structure (source='structure')
                // 2. It's not in the proposed items (not in current fee structure)
                // 3. It's not a once_annually fee already charged this year (handled above)
                // 4. It's not a once fee already charged (handled above)
                $diffs->push([
                    'action' => 'removed',
                    'student_id' => $student->id,
                    'votehead_id' => $voteheadId,
                    'old_amount' => $existing['amount'],
                    'new_amount' => 0,
                    'invoice_item_id' => $existing['id'],
                    'origin' => $source,
                ]);
            }
        }
        
        // Filter out unchanged items and changes already rejected for this term.
        $diffs = $diffs->filter(function ($diff) use ($year, $term) {
            if (!isset($diff['action']) || $diff['action'] === 'unchanged') {
                return false;
            }

            return !$this->isDismissed($diff, $year, $term);
        })->values();
        
        return [
            'diffs' => $diffs,
            'summary' => $this->calculateSummary($diffs),
            'billing_errors' => $billingErrors,
            'uses_next_class' => $usesNextClass,
        ];
    }
    
    /**
     * Create posting run and commit with idempotency
     */
    public function commitWithTracking(
        Collection $diffs,
        int $year,
        int $term,
        bool $activateNow,
        ?string $effectiveDate = null,
        array $filters = []
    ): FeePostingRun {
        return DB::transaction(function () use ($diffs, $year, $term, $activateNow, $effectiveDate, $filters) {
            // Future-year posts must resolve each student's continuing next class before commit.
            if ($this->isFutureBillingYear($year)) {
                $studentIds = $diffs->pluck('student_id')->unique()->filter();
                foreach ($studentIds as $studentId) {
                    $student = Student::with('classroom.nextClass')->find($studentId);
                    if (! $student) {
                        throw new \InvalidArgumentException("Student #{$studentId} not found for future-year posting.");
                    }
                    $this->resolveBillingPlacement($student, $year);
                }
            }

            // Include inactive academic years so posting works for any configured year/term
            $academicYear = AcademicYear::where('year', $year)->first();
            $termModel = null;
            if ($academicYear) {
                $termModel = Term::where('academic_year_id', $academicYear->id)
                    ->where(function ($q) use ($term) {
                        $q->where('name', 'like', "%Term {$term}%")
                          ->orWhere('name', 'like', "% {$term}");
                    })
                    ->first();
                if (!$termModel) {
                    // Fallback: match term number via regex (e.g. "Term 2", "Term 2 2026")
                    $termModel = Term::where('academic_year_id', $academicYear->id)
                        ->whereRaw("name REGEXP ?", ["Term[[:space:]]*{$term}([^0-9]|$)"])
                        ->first();
                }
                if (!$termModel) {
                    // Fallback: Nth term by opening_date/name (1-based)
                    $termModel = Term::where('academic_year_id', $academicYear->id)
                        ->orderBy('opening_date')
                        ->orderBy('name')
                        ->skip($term - 1)
                        ->first();
                }
            }
            if (!$academicYear) {
                throw new \InvalidArgumentException(
                    "Academic year {$year} was not found. Create it under Settings > Academic (inactive years are fine)."
                );
            }
            if (!$termModel) {
                $termCount = Term::where('academic_year_id', $academicYear->id)->count();
                throw new \InvalidArgumentException(
                    $termCount === 0
                        ? "Academic year {$year} exists but has no terms yet. Add Term {$term} (and the other terms) under Settings > Academic → Add Term."
                        : "Could not find Term {$term} under academic year {$year} ({$termCount} term(s) exist). Add or rename it under Settings > Academic → Add Term."
                );
            }
            $run = FeePostingRun::create([
                'academic_year_id' => $academicYear->id,
                'term_id' => $termModel->id,
                'run_type' => 'commit',
                'status' => 'pending',
                'posted_by' => auth()->id(),
                'posted_at' => now(),
                'filters_applied' => $filters,
                'items_posted_count' => 0,
            ]);
            
            $count = 0;
            $extraIncomeVoteheadIds = $this->extraIncomeVoteheadIds($year, $term);
            
            foreach ($diffs as $diff) {
                // Skip unchanged items
                if (isset($diff['action']) && $diff['action'] === 'unchanged') {
                    continue;
                }
                
                // Skip if votehead_id is missing
                if (!isset($diff['votehead_id']) || empty($diff['votehead_id'])) {
                    continue;
                }
                
                $source = $diff['origin'] ?? 'structure';

                if (in_array((int) $diff['votehead_id'], $extraIncomeVoteheadIds, true)
                    || $source === 'extra_income'
                    || str_contains($source, 'extra_income')) {
                    continue;
                }

                // Handle removals (for optional, structure, and transport)
                if (isset($diff['action']) && $diff['action'] === 'removed') {
                    $invoice = Invoice::where('student_id', $diff['student_id'])
                        ->where('year', $year)
                        ->where('term', $term)
                        ->first();

                    if ($invoice) {
                        // Transport removal: delete transport item directly
                        if ($source === 'transport') {
                            $existingItem = InvoiceItem::where('invoice_id', $invoice->id)
                                ->where('votehead_id', $diff['votehead_id'])
                                ->where('source', 'transport')
                                ->first();

                            if ($existingItem) {
                                $paymentIds = $existingItem->allocations()->pluck('payment_id')->unique();
                                PostingDiff::create([
                                    'posting_run_id' => $run->id,
                                    'student_id' => $diff['student_id'],
                                    'votehead_id' => $diff['votehead_id'],
                                    'action' => 'removed',
                                    'old_amount' => $existingItem->amount,
                                    'new_amount' => 0,
                                    'invoice_item_id' => $existingItem->id,
                                    'source' => 'transport',
                                ]);

                                $existingItem->allocations()->delete();
                                $existingItem->delete();
                                InvoiceService::recalc($invoice);
                                InvoiceService::allocateUnallocatedPaymentsForStudent($invoice->student_id);
                                foreach ($paymentIds as $paymentId) {
                                    if ($payment = \App\Models\Payment::find($paymentId)) {
                                        $payment->updateAllocationTotals();
                                    }
                                }
                                $count++;
                            }
                        } else {
                            // Find the existing item - check by votehead_id and source
                            $existingItem = InvoiceItem::where('invoice_id', $invoice->id)
                                ->where('votehead_id', $diff['votehead_id'])
                                ->where('source', $source)
                                ->first();

                            // If not found by source, try finding by votehead_id only (for structure fees that might have been changed)
                            if (!$existingItem && $source === 'structure') {
                                $existingItem = InvoiceItem::where('invoice_id', $invoice->id)
                                    ->where('votehead_id', $diff['votehead_id'])
                                    ->where('source', 'structure')
                                    ->first();
                            }

                            if ($existingItem) {
                                $paymentIds = $existingItem->allocations()->pluck('payment_id')->unique();
                                
                                PostingDiff::create([
                                    'posting_run_id' => $run->id,
                                    'student_id' => $diff['student_id'],
                                    'votehead_id' => $diff['votehead_id'],
                                    'action' => 'removed',
                                    'old_amount' => $existingItem->amount,
                                    'new_amount' => 0,
                                    'invoice_item_id' => $existingItem->id,
                                    'source' => $source,
                                ]);
                                
                                // Remove allocations and item so it disappears from statements
                                $existingItem->allocations()->delete();
                                $existingItem->delete();

                                // Recalculate invoice and update payments
                                InvoiceService::recalc($invoice);
                                InvoiceService::allocateUnallocatedPaymentsForStudent($invoice->student_id);
                                foreach ($paymentIds as $paymentId) {
                                    if ($payment = \App\Models\Payment::find($paymentId)) {
                                        $payment->updateAllocationTotals();
                                    }
                                }
                                $count++;
                            }
                        }
                    }
                    continue; // Skip to next diff
                }

                // Transport: sync from TransportFee table to invoice (no InvoiceItem create here)
                if ($source === 'transport') {
                    $transportFee = \App\Models\TransportFee::where('student_id', $diff['student_id'])
                        ->where('year', $year)
                        ->where('term', $term)
                        ->first();
                    if ($transportFee) {
                        TransportFeeService::syncInvoice($transportFee);
                        $count++;
                    }
                    continue;
                }
                // Balance brought forward and swimming daily attendance — managed separately
                if ($source === 'balance_brought_forward' || $source === 'swimming_attendance') {
                    continue;
                }

                // Additional safeguard: check votehead code for balance brought forward
                $votehead = \App\Models\Votehead::find($diff['votehead_id']);
                if ($votehead && ($votehead->code === 'BAL_BF' || strtoupper($votehead->code) === 'TRANSPORT')) {
                    continue;
                }
                
                // Idempotency check: skip only if item already exists, is active, and fee-structure amount already matches.
                // Compare original_amount (fee structure) so we don't skip when only credit/debit notes differ.
                if (isset($diff['invoice_item_id']) && $diff['invoice_item_id']) {
                    $existingItem = InvoiceItem::find($diff['invoice_item_id']);
                    if ($existingItem && in_array($existingItem->source, ['transport', 'balance_brought_forward', 'swimming_attendance', 'extra_income'])) {
                        continue;
                    }
                    $newAmount = (float)($diff['new_amount'] ?? 0);
                    $currentOriginal = $existingItem ? (float)($existingItem->original_amount ?? $existingItem->amount) : 0;
                    if ($existingItem && $existingItem->status === 'active' && abs($currentOriginal - $newAmount) < 0.01) {
                        continue;
                    }
                }

                $studentForPlacement = Student::with('classroom.nextClass')->find($diff['student_id']);
                $placement = $studentForPlacement
                    ? $this->resolveBillingPlacement($studentForPlacement, $year)
                    : null;
                $invoice = InvoiceService::ensure($diff['student_id'], $year, $term, $placement);
                // Note: InvoiceService::ensure() adds legacy BBF on Term 1 (2026+) and prior-term arrears on Term 2+ when applicable
                
                // Check if item already exists (check ALL sources first to avoid unique constraint violation)
                // The unique constraint is on invoice_id + votehead_id, so we need to check all items
                $existingItem = InvoiceItem::where('invoice_id', $invoice->id)
                    ->where('votehead_id', $diff['votehead_id'])
                    ->first();
                
                // Skip if item exists and is transport, BBF, or swimming daily attendance (managed separately)
                if ($existingItem && in_array($existingItem->source, ['transport', 'balance_brought_forward', 'swimming_attendance', 'extra_income'])) {
                    continue;
                }

                // Also check for soft-deleted items to avoid duplicate constraint failures
                $trashedItem = null;
                if (!$existingItem) {
                    $trashedItem = InvoiceItem::withTrashed()
                        ->where('invoice_id', $invoice->id)
                        ->where('votehead_id', $diff['votehead_id'])
                        ->first();
                }

                // Get existing credit/debit notes if item exists
                $existingCreditNotes = 0;
                $existingDebitNotes = 0;
                $notesItem = $existingItem ?: $trashedItem;
                if ($notesItem) {
                    $existingCreditNotes = (float)$notesItem->creditNotes()->sum('amount');
                    $existingDebitNotes = (float)$notesItem->debitNotes()->sum('amount');
                }
                
                // Calculate the final amount: new fee structure amount - credit notes + debit notes
                // This preserves existing credit/debit notes when updating the fee structure
                $newFeeStructureAmount = (float)($diff['new_amount'] ?? 0);
                $finalAmount = max(0, $newFeeStructureAmount - $existingCreditNotes + $existingDebitNotes);
                
                // original_amount should always represent the current fee structure amount (before credit notes)
                // This allows proper comparison in future postings
                $originalAmount = $newFeeStructureAmount;
                
                // If a soft-deleted item exists, restore and update it
                if ($trashedItem && $trashedItem->trashed()) {
                    $trashedItem->restore();
                    $trashedItem->update([
                        'amount' => $finalAmount,
                        'original_amount' => $originalAmount,
                        'status' => $activateNow ? 'active' : 'pending',
                        'effective_date' => $activateNow ? null : ($effectiveDate ?? null),
                        'source' => $diff['origin'] ?? 'structure',
                        'posting_run_id' => $run->id,
                        'posted_at' => now(),
                    ]);
                    $item = $trashedItem;
                } else {
                    // Use updateOrCreate with proper error handling for race conditions
                    try {
                        $item = InvoiceItem::updateOrCreate(
                            ['invoice_id' => $invoice->id, 'votehead_id' => $diff['votehead_id']],
                            [
                                'amount' => $finalAmount, // Set to fee structure amount minus credit notes
                                'original_amount' => $originalAmount, // Store current fee structure amount (before credit notes)
                                'status' => $activateNow ? 'active' : 'pending',
                                'effective_date' => $activateNow ? null : ($effectiveDate ?? null),
                                'source' => $diff['origin'] ?? 'structure',
                                'posting_run_id' => $run->id,
                                'posted_at' => now(),
                            ]
                        );
                    } catch (\Illuminate\Database\QueryException $e) {
                        // Handle unique constraint violation (race condition or soft-deleted row)
                        if ($e->getCode() == 23000 || str_contains($e->getMessage(), 'Duplicate entry') || str_contains($e->getMessage(), 'unique_invoice_votehead')) {
                            // Another request created the item, fetch it (including trashed)
                            $item = InvoiceItem::withTrashed()
                                ->where('invoice_id', $invoice->id)
                                ->where('votehead_id', $diff['votehead_id'])
                                ->first();
                            
                            if (!$item) {
                                // Item still not found, log and skip
                                \Log::warning("Invoice item not found after unique constraint violation", [
                                    'invoice_id' => $invoice->id,
                                    'votehead_id' => $diff['votehead_id'],
                                    'error' => $e->getMessage()
                                ]);
                                continue;
                            }
                            
                            if ($item->trashed()) {
                                $item->restore();
                            }
                            
                            // Update the existing item
                            $item->update([
                                'amount' => $finalAmount,
                                'original_amount' => $originalAmount,
                                'status' => $activateNow ? 'active' : 'pending',
                                'effective_date' => $activateNow ? null : ($effectiveDate ?? null),
                                'source' => $diff['origin'] ?? 'structure',
                                'posting_run_id' => $run->id,
                                'posted_at' => now(),
                            ]);
                        } else {
                            // Re-throw if it's not a unique constraint violation
                            throw $e;
                        }
                    }
                }
                
                // Create diff record
                PostingDiff::create([
                    'posting_run_id' => $run->id,
                    'student_id' => $diff['student_id'],
                    'votehead_id' => $diff['votehead_id'],
                    'action' => $diff['action'] ?? 'added',
                    'old_amount' => $diff['old_amount'] ?? null,
                    'new_amount' => $diff['new_amount'] ?? 0,
                    'invoice_item_id' => $item->id,
                    'source' => $diff['origin'] ?? 'structure',
                ]);
                
                // Apply discounts
                $discountService = new DiscountService();
                $discountService->applyDiscountsToInvoice($invoice);
                
                \App\Services\InvoiceService::recalc($invoice);
                // Auto-allocate any unallocated payments so student balance and statements update
                \App\Services\InvoiceService::allocateUnallocatedPaymentsForStudent($invoice->student_id);
                $count++;
            }
            
            // Final pass: recalc and auto-allocate for all affected students so invoices, payments, receipts and statements are in sync
            $affectedStudentIds = $diffs->pluck('student_id')->unique()->filter()->values();
            foreach ($affectedStudentIds as $studentId) {
                try {
                    \App\Services\InvoiceService::allocateUnallocatedPaymentsForStudent((int) $studentId);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Posting run: auto-allocate after run failed for student', [
                        'student_id' => $studentId,
                        'run_id' => $run->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
            
            $run->update([
                'status' => 'completed',
                'items_posted_count' => $count,
                'total_amount_posted' => $diffs->sum('new_amount'),
                'total_students_affected' => $diffs->pluck('student_id')->unique()->count(),
                'is_active' => true, // Mark as active when completed
            ]);
            
            // Log audit
            if (class_exists(\App\Models\AuditLog::class)) {
                \App\Models\AuditLog::log(
                    'posted',
                    $run,
                    null,
                    [
                        'run_id' => $run->id,
                        'year' => $year,
                        'term' => $term,
                        'items_posted' => $count,
                        'total_amount' => $run->total_amount_posted,
                    ],
                    ['fee_posting', 'commit']
                );
            }

            // Parent WhatsApp/SMS/in-app notify happens only when staff publish invoices
            // (Finance → Publish Invoices). Posting creates draft invoices that stay hidden
            // from the parent mobile app until published.
            
            return $run;
        });
    }

    /**
     * Reject selected pending diffs.
     * The invoice is left as it is. The pending change is removed so the next
     * preview does not show the same student, votehead, and amount again.
     */
    public function rejectPendingDiffs(Collection $diffs, int $year, int $term, array $rejectedIndices): void
    {
        if (empty($rejectedIndices)) {
            return;
        }

        $rejected = $diffs->filter(function ($diff) use ($rejectedIndices) {
            return isset($diff['_preview_index']) && in_array((int) $diff['_preview_index'], $rejectedIndices, true);
        });

        foreach ($rejected as $diff) {
            $origin = (string) ($diff['origin'] ?? 'structure');
            if (str_contains($origin, 'optional')) {
                $this->revertOptionalFeeDiff($diff, $year, $term);
            }
            if (str_contains($origin, 'transport')) {
                $this->revertTransportFeeDiff($diff, $year, $term);
            }
            $this->dismissDiff($diff, $year, $term);
        }
    }

    private function revertOptionalFeeDiff(array $diff, int $year, int $term): void
    {
        $studentId = (int) ($diff['student_id'] ?? 0);
        $voteheadId = (int) ($diff['votehead_id'] ?? 0);
        if (!$studentId || !$voteheadId) {
            return;
        }

        $optionalFee = OptionalFee::where('student_id', $studentId)
            ->where('votehead_id', $voteheadId)
            ->where('year', $year)
            ->where('term', $term)
            ->first();

        $action = $diff['action'] ?? null;
        $oldAmount = (float) ($diff['old_amount'] ?? 0);

        if ($action === 'added') {
            if ($optionalFee) {
                $optionalFee->delete();
            }
            return;
        }

        if ($action === 'removed') {
            if ($oldAmount <= 0) {
                return;
            }
            $academicYearId = AcademicYear::where('year', $year)->first()?->id;
            OptionalFee::updateOrCreate(
                [
                    'student_id' => $studentId,
                    'votehead_id' => $voteheadId,
                    'year' => $year,
                    'term' => $term,
                ],
                [
                    'academic_year_id' => $academicYearId,
                    'amount' => $oldAmount,
                    'status' => 'billed',
                    'assigned_by' => auth()->id(),
                    'assigned_at' => now(),
                ]
            );
            return;
        }

        if (in_array($action, ['increased', 'decreased', 'unchanged'], true)) {
            if ($optionalFee) {
                if ($oldAmount <= 0) {
                    $optionalFee->delete();
                } else {
                    $optionalFee->update(['amount' => $oldAmount, 'status' => 'billed']);
                }
            }
        }
    }

    private function revertTransportFeeDiff(array $diff, int $year, int $term): void
    {
        $studentId = (int) ($diff['student_id'] ?? 0);
        if (!$studentId) {
            return;
        }

        $action = $diff['action'] ?? null;
        $oldAmount = (float) ($diff['old_amount'] ?? 0);

        if ($action === 'added') {
            $existing = \App\Models\TransportFee::where('student_id', $studentId)
                ->where('year', $year)
                ->where('term', $term)
                ->first();
            if ($existing) {
                $existing->delete();
            }
            return;
        }

        if (in_array($action, ['increased', 'decreased', 'removed', 'unchanged'], true)) {
            if ($oldAmount <= 0) {
                return;
            }
            TransportFeeService::upsertFee([
                'student_id' => $studentId,
                'amount' => $oldAmount,
                'year' => $year,
                'term' => $term,
                'source' => 'rejected',
                'note' => 'Reverted from posting preview rejection',
                'skip_invoice' => true,
            ]);
        }
    }

    private function dismissDiff(array $diff, int $year, int $term): void
    {
        $studentId = (int) ($diff['student_id'] ?? 0);
        $voteheadId = (int) ($diff['votehead_id'] ?? 0);
        if (!$studentId || !$voteheadId || !Schema::hasTable('fee_posting_dismissals')) {
            return;
        }

        FeePostingDismissal::query()->updateOrCreate(
            [
                'student_id' => $studentId,
                'votehead_id' => $voteheadId,
                'year' => $year,
                'term' => $term,
                'new_amount_cents' => $this->amountCents($diff['new_amount'] ?? 0),
            ],
            [
                'action' => (string) ($diff['action'] ?? 'changed'),
            ]
        );
    }

    private function isDismissed(array $diff, int $year, int $term): bool
    {
        $studentId = (int) ($diff['student_id'] ?? 0);
        $voteheadId = (int) ($diff['votehead_id'] ?? 0);
        if (!$studentId || !$voteheadId || !Schema::hasTable('fee_posting_dismissals')) {
            return false;
        }

        return FeePostingDismissal::query()
            ->where('student_id', $studentId)
            ->where('votehead_id', $voteheadId)
            ->where('year', $year)
            ->where('term', $term)
            ->where('new_amount_cents', $this->amountCents($diff['new_amount'] ?? 0))
            ->exists();
    }

    private function amountCents(mixed $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /**
     * Voteheads billed through extra income are already on the invoice, or are
     * not posted by this screen. They must not appear as pending fee changes.
     *
     * @return list<int>
     */
    private function extraIncomeVoteheadIds(int $year, int $term): array
    {
        $key = $year.'-'.$term;
        if (array_key_exists($key, $this->extraIncomeVoteheadCache)) {
            return $this->extraIncomeVoteheadCache[$key];
        }

        if (!Schema::hasTable('extra_income_items')) {
            return $this->extraIncomeVoteheadCache[$key] = [];
        }

        return $this->extraIncomeVoteheadCache[$key] = ExtraIncomeItem::query()
            ->where('year', $year)
            ->where('term', $term)
            ->whereNotNull('votehead_id')
            ->pluck('votehead_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
    
    /**
     * Reverse a posting run
     */
    public function reversePostingRun(FeePostingRun $run): bool
    {
        if (!$run->canBeReversed()) {
            throw new \Exception('This posting run cannot be reversed. It may already be reversed, not completed, or not a commit run.');
        }
        
        return DB::transaction(function () use ($run) {
            // Load items from this run with their relationships
            // Also check items that might not have posting_run_id set (for backward compatibility)
            $items = InvoiceItem::with(['allocations', 'invoice'])
                ->where('posting_run_id', $run->id)
                ->get();
            
            // If no items found by posting_run_id, try to find by diffs
            if ($items->isEmpty()) {
                $diffs = PostingDiff::where('posting_run_id', $run->id)
                    ->whereNotNull('invoice_item_id')
                    ->get();
                
                if ($diffs->isNotEmpty()) {
                    $itemIds = $diffs->pluck('invoice_item_id')->unique();
                    $items = InvoiceItem::with(['allocations', 'invoice'])
                        ->whereIn('id', $itemIds)
                        ->get();
                }
            }
            
            if ($items->isEmpty()) {
                throw new \Exception(
                    "No invoice items found for posting run #{$run->id}. " .
                    "The items may have already been reversed, manually deleted, or the posting run may not have created any items."
                );
            }
            
            // Collect invoice IDs and payment IDs for recalculation
            $invoiceIds = collect();
            $paymentIds = collect();
            
            // First, handle payment allocations - delete them to free up payments for carry forward
            foreach ($items as $item) {
                // Store invoice ID
                if ($item->invoice) {
                    $invoiceIds->push($item->invoice_id);
                }
                
                // If item has allocations, delete them and collect payment IDs
                if ($item->allocations && $item->allocations->isNotEmpty()) {
                    foreach ($item->allocations as $allocation) {
                        // Collect payment ID before deleting allocation
                        if ($allocation->payment_id) {
                            $paymentIds->push($allocation->payment_id);
                        }
                        // Delete the allocation - this frees up the payment amount
                        $allocation->delete();
                    }
                }
                
                // Create reversal diff
                PostingDiff::create([
                    'posting_run_id' => $run->id,
                    'student_id' => $item->invoice ? $item->invoice->student_id : null,
                    'votehead_id' => $item->votehead_id,
                    'action' => 'removed',
                    'old_amount' => $item->amount,
                    'new_amount' => 0,
                    'invoice_item_id' => $item->id,
                    'source' => $item->source ?? 'structure',
                ]);
                
                // Delete the invoice item
                $item->delete();
            }
            
            // Update payment allocation totals for affected payments
            // This ensures unallocated_amount is correctly calculated for carry forward
            $affectedPaymentCount = 0;
            if ($paymentIds->isNotEmpty()) {
                $payments = \App\Models\Payment::whereIn('id', $paymentIds->unique())->get();
                $affectedPaymentCount = $payments->count();
                foreach ($payments as $payment) {
                    $payment->updateAllocationTotals();
                }
            }
            
            // Delete all invoices affected by this posting run
            // Since items are already deleted above, we check remaining items on each invoice
            $invoices = Invoice::whereIn('id', $invoiceIds->unique())->get();
            $deletedInvoiceCount = 0;
            
            foreach ($invoices as $invoice) {
                // Refresh to get updated item count after deletions
                $invoice->refresh();
                
                // Check remaining items (items that weren't deleted - from other posting runs or manual)
                $remainingItems = $invoice->items()->count();
                
                // Delete invoice if:
                // 1. It was created by this posting run, OR
                // 2. It has no remaining items after deleting items from this posting run
                if ($invoice->posting_run_id === $run->id || $remainingItems === 0) {
                    // Delete related records first
                    $invoice->creditNotes()->delete();
                    $invoice->debitNotes()->delete();
                    $invoice->feeConcessions()->delete();
                    
                    // Delete the invoice itself
                    $invoice->delete();
                    $deletedInvoiceCount++;
                } else {
                    // Recalculate invoice if it still has other items from other posting runs
                InvoiceService::recalc($invoice);
                }
            }
            
            // Also find and delete any invoices directly linked to this posting run
            // (in case they weren't picked up in the items loop above)
            $directInvoices = Invoice::where('posting_run_id', $run->id)
                ->whereNotIn('id', $invoiceIds->unique())
                ->get();
                
            foreach ($directInvoices as $invoice) {
                $invoice->creditNotes()->delete();
                $invoice->debitNotes()->delete();
                $invoice->feeConcessions()->delete();
                $invoice->delete();
                $deletedInvoiceCount++;
            }
            
            // Create reversal run
            $reversalRun = FeePostingRun::create([
                'academic_year_id' => $run->academic_year_id,
                'term_id' => $run->term_id,
                'run_type' => 'reversal',
                'status' => 'completed',
                'posted_by' => auth()->id(),
                'posted_at' => now(),
                'filters_applied' => $run->filters_applied,
                'items_posted_count' => $items->count(),
            ]);
            
            // Prepare notes with payment count and invoice deletion info
            $notes = $run->notes;
            if ($affectedPaymentCount > 0) {
                $notes = ($notes ? $notes . "\n" : '') . 
                        "Reversal freed {$affectedPaymentCount} payment(s) for carry forward.";
            }
            if ($deletedInvoiceCount > 0) {
                $notes = ($notes ? $notes . "\n" : '') . 
                        "Deleted {$deletedInvoiceCount} invoice(s) that were created by this posting run.";
            }
            
            $run->update([
                'status' => 'reversed',
                'reversed_by' => auth()->id(),
                'reversed_at' => now(),
                'total_amount_posted' => 0,
                'is_active' => false, // Mark as inactive when reversed
                'notes' => $notes,
            ]);
            
            // Log audit
            if (class_exists(\App\Models\AuditLog::class)) {
                \App\Models\AuditLog::log(
                    'reversed',
                    $run,
                    ['status' => 'completed'],
                    ['status' => 'reversed', 'reversed_by' => auth()->id()],
                    ['fee_posting', 'reversal']
                );
            }
            
            return true;
        });
    }
    
    /**
     * Reverse posting for a specific student within a posting run
     * This allows reversing individual student postings without affecting other students
     */
    public function reverseStudentPosting(FeePostingRun $run, int $studentId): bool
    {
        if (!$run->canBeReversed()) {
            throw new \Exception('This posting run cannot be reversed. It may already be reversed, not completed, or not a commit run.');
        }
        
        // Ensure relationships are loaded
        $run->load(['academicYear', 'term']);
        
        // Get the student
        $student = Student::findOrFail($studentId);
        
        return DB::transaction(function () use ($run, $student) {
            // Get all diffs for this student in this posting run (excluding reversal diffs)
            $studentDiffs = PostingDiff::where('posting_run_id', $run->id)
                ->where('student_id', $student->id)
                ->where('action', '!=', 'reversed') // Exclude reversal records
                ->get();
            
            if ($studentDiffs->isEmpty()) {
                throw new \Exception("No posting changes found for student {$student->first_name} {$student->last_name} in posting run #{$run->id}, or they may have already been reversed.");
            }
            
            // Check if student has already been reversed (items no longer linked to this run)
            // Use a more flexible check - look for items that exist and are linked to this run
            $existingItems = InvoiceItem::whereHas('invoice', function($q) use ($student, $run) {
                $q->where('student_id', $student->id);
                // Match by academic year and term
                if ($run->academicYear) {
                    $q->where(function($query) use ($run) {
                        $query->where('academic_year_id', $run->academic_year_id)
                              ->orWhere('year', $run->academicYear->year);
                    });
                }
                if ($run->term) {
                    $q->where(function($query) use ($run) {
                        $query->where('term_id', $run->term_id)
                              ->orWhere('term', $run->term->term);
                    });
                }
            })
            ->where('posting_run_id', $run->id)
            ->count();
            
            if ($existingItems === 0) {
                throw new \Exception("Student {$student->first_name} {$student->last_name} has already been reversed for this posting run, or no items were found linked to this run.");
            }
            
            // Collect invoice IDs and payment IDs for recalculation
            $invoiceIds = collect();
            $paymentIds = collect();
            $itemsProcessed = 0;
            $itemsDeleted = 0;
            $itemsRestored = 0;
            
            // First, get all invoice items for this student that are linked to this posting run
            // This is more reliable than relying on diffs
            $studentInvoice = Invoice::where('student_id', $student->id)
                ->where(function($q) use ($run) {
                    if ($run->academicYear) {
                        $q->where(function($query) use ($run) {
                            $query->where('academic_year_id', $run->academic_year_id)
                                  ->orWhere('year', $run->academicYear->year);
                        });
                    }
                    if ($run->term) {
                        $q->where(function($query) use ($run) {
                            $query->where('term_id', $run->term_id)
                                  ->orWhere('term', $run->term->term);
                        });
                    }
                })
                ->first();
            
            if (!$studentInvoice) {
                throw new \Exception("No invoice found for student {$student->first_name} {$student->last_name} for the academic year and term of this posting run.");
            }
            
            // Get all items linked to this posting run for this student
            $studentItems = InvoiceItem::with(['allocations', 'invoice'])
                ->where('invoice_id', $studentInvoice->id)
                ->where('posting_run_id', $run->id)
                ->get()
                ->keyBy('votehead_id'); // Key by votehead_id for easy lookup
            
            // Process each diff
            foreach ($studentDiffs as $diff) {
                $invoiceItem = null;
                
                // First, try to find by votehead_id from our pre-loaded items
                if ($diff->votehead_id && isset($studentItems[$diff->votehead_id])) {
                    $invoiceItem = $studentItems[$diff->votehead_id];
                }
                
                // If not found, try by invoice_item_id from diff
                if (!$invoiceItem && $diff->invoice_item_id) {
                    $invoiceItem = InvoiceItem::with(['allocations', 'invoice'])
                        ->where('id', $diff->invoice_item_id)
                        ->where('posting_run_id', $run->id)
                        ->first();
                }
                
                // If still not found, try without posting_run_id check (in case it wasn't set properly)
                if (!$invoiceItem && $diff->votehead_id) {
                    $invoiceItem = InvoiceItem::with(['allocations', 'invoice'])
                        ->where('invoice_id', $studentInvoice->id)
                        ->where('votehead_id', $diff->votehead_id)
                        ->first();
                }
                
                if (!$invoiceItem) {
                    // Item doesn't exist (might have been deleted already or was a "removed" action)
                    // For "removed" actions, we skip restoration (too complex without full context)
                    // For other actions, log a warning but continue
                    if ($diff->action !== 'removed') {
                        \Log::warning("Invoice item not found for diff #{$diff->id} (votehead_id: {$diff->votehead_id}) in posting run #{$run->id} for student {$student->id}");
                    }
                    continue;
                }
                
                // Double-check that this item belongs to this posting run
                // If it doesn't have posting_run_id set, set it now (for consistency)
                if ($invoiceItem->posting_run_id !== $run->id) {
                    // Only process if the action was "added" (new item) or if we're sure it's from this run
                    $shouldProcess = false;
                    if ($diff->action === 'added') {
                        $shouldProcess = true;
                    } elseif ($invoiceItem->posted_at && $run->posted_at) {
                        // Check if posted on the same day (within reasonable time window)
                        $shouldProcess = $invoiceItem->posted_at->isSameDay($run->posted_at);
                    } elseif ($diff->action !== 'removed') {
                        // For other actions, if no posting_run_id is set, assume it's from this run
                        // This handles legacy items or items that weren't properly linked
                        $shouldProcess = true;
                    }
                    
                    if ($shouldProcess) {
                        $invoiceItem->update(['posting_run_id' => $run->id]);
                    } else {
                        // Skip this item - it might be from a different posting run
                        \Log::info("Skipping item #{$invoiceItem->id} for diff #{$diff->id} - doesn't match posting run");
                        continue;
                    }
                }
                
                // Store invoice ID
                if ($invoiceItem->invoice) {
                    $invoiceIds->push($invoiceItem->invoice_id);
                }
                
                // Handle payment allocations - delete them to free up payments
                if ($invoiceItem->allocations && $invoiceItem->allocations->isNotEmpty()) {
                    foreach ($invoiceItem->allocations as $allocation) {
                        if ($allocation->payment_id) {
                            $paymentIds->push($allocation->payment_id);
                        }
                        $allocation->delete();
                    }
                }
                
                // Handle different action types
                switch ($diff->action) {
                    case 'added':
                        // Item was added by this posting - delete it
                        $invoiceItem->delete();
                        $itemsDeleted++;
                        break;
                        
                    case 'increased':
                    case 'decreased':
                        // Item amount was changed - restore to old amount
                        $oldAmount = (float)($diff->old_amount ?? 0);
                        $oldOriginalAmount = $oldAmount; // Try to preserve original_amount if possible
                        
                        // If we have the old original_amount from before posting, use it
                        // Otherwise, use old_amount as original_amount
                        $invoiceItem->update([
                            'amount' => $oldAmount,
                            'original_amount' => $oldOriginalAmount,
                            'posting_run_id' => null, // Remove link to this posting run
                        ]);
                        $itemsRestored++;
                        break;
                        
                    case 'unchanged':
                        // Item was unchanged - just remove the posting_run_id link
                        // But if the amount actually changed (edge case), restore it
                        $oldAmount = (float)($diff->old_amount ?? 0);
                        if (abs($invoiceItem->amount - $oldAmount) > 0.01) {
                            $invoiceItem->update([
                                'amount' => $oldAmount,
                                'original_amount' => $oldAmount,
                                'posting_run_id' => null,
                            ]);
                            $itemsRestored++;
                        } else {
                            $invoiceItem->update([
                                'posting_run_id' => null,
                            ]);
                        }
                        break;
                        
                    case 'removed':
                        // Item was removed - we could restore it, but that's complex
                        // For now, if the item still exists, just remove the posting_run_id link
                        // If it doesn't exist, we skip it (would need full context to restore)
                        if ($invoiceItem) {
                            $invoiceItem->update([
                                'posting_run_id' => null,
                            ]);
                        }
                        break;
                }
                
                $itemsProcessed++;
                
                // Create reversal diff record
                PostingDiff::create([
                    'posting_run_id' => $run->id,
                    'student_id' => $student->id,
                    'votehead_id' => $diff->votehead_id,
                    'action' => 'reversed',
                    'old_amount' => $diff->new_amount, // Current amount (after posting)
                    'new_amount' => $diff->old_amount, // Restored to old amount
                    'invoice_item_id' => $invoiceItem->id, // Use the actual item ID we found
                    'source' => $diff->source ?? 'structure',
                ]);
            }
            
            // If no items were processed, throw an error
            if ($itemsProcessed === 0) {
                throw new \Exception("No invoice items were found to reverse for student {$student->first_name} {$student->last_name}. The items may have already been reversed or deleted.");
            }
            
            // Update payment allocation totals for affected payments
            $affectedPaymentCount = 0;
            if ($paymentIds->isNotEmpty()) {
                $payments = \App\Models\Payment::whereIn('id', $paymentIds->unique())->get();
                $affectedPaymentCount = $payments->count();
                foreach ($payments as $payment) {
                    $payment->updateAllocationTotals();
                }
            }
            
            // Recalculate affected invoices
            $invoices = Invoice::whereIn('id', $invoiceIds->unique())->get();
            foreach ($invoices as $invoice) {
                $invoice->refresh();
                
                // Check if invoice has any remaining items
                $remainingItems = $invoice->items()->count();
                
                // If invoice was created by this posting run and has no items, delete it
                if ($invoice->posting_run_id === $run->id && $remainingItems === 0) {
                    $invoice->creditNotes()->delete();
                    $invoice->debitNotes()->delete();
                    $invoice->feeConcessions()->delete();
                    $invoice->delete();
                } else {
                    // Recalculate invoice totals
                    InvoiceService::recalc($invoice);
                }
            }
            
            // Update run notes to track partial reversal
            $notes = $run->notes ?? '';
            $reversalNote = "Student reversal: {$student->first_name} {$student->last_name} ({$student->admission_number}) - {$itemsProcessed} item(s) processed ({$itemsDeleted} deleted, {$itemsRestored} restored)";
            if ($affectedPaymentCount > 0) {
                $reversalNote .= ", {$affectedPaymentCount} payment(s) freed";
            }
            $notes = ($notes ? $notes . "\n" : '') . $reversalNote;
            
            $run->update([
                'notes' => $notes,
            ]);
            
            // Log audit
            if (class_exists(\App\Models\AuditLog::class)) {
                \App\Models\AuditLog::log(
                    'reversed_student',
                    $run,
                    ['student_id' => $student->id],
                    ['items_processed' => $itemsProcessed, 'items_deleted' => $itemsDeleted, 'items_restored' => $itemsRestored],
                    ['fee_posting', 'reversal', 'student']
                );
            }
            
            return true;
        });
    }
    
    /**
     * Get filtered students
     * IMPORTANT: If student_id or student_ids is provided, ONLY return those student(s) (ignore class/stream filters)
     */
    private function getFilteredStudents(array $filters): Collection
    {
        $year = isset($filters['year']) ? (int) $filters['year'] : null;
        $futureYear = $year !== null && $this->isFutureBillingYear($year);

        // If student_ids array is provided, return only those students
        $studentIds = $filters['student_ids'] ?? null;
        if (is_array($studentIds) && !empty($studentIds)) {
            $ids = array_filter(array_map('intval', $studentIds));
            if (!empty($ids)) {
                $q = Student::with(['classroom.nextClass'])
                    ->whereIn('id', $ids)
                    ->forFeeRoster();

                return $q->get();
            }
        }

        // If student_id is explicitly provided, ONLY return that student (still block inactive/leavers)
        if (!empty($filters['student_id'])) {
            return Student::with(['classroom.nextClass'])
                ->where('id', $filters['student_id'])
                ->forFeeRoster()
                ->get();
        }
        
        // School/class posting: never include archived, alumni, or last-class leavers.
        // For future years, forFeeRoster already drops terminal-class students (no next class).
        return Student::query()
            ->with(['classroom.nextClass'])
            ->forFeeRoster()
            ->when(!empty($filters['class_id']), fn($q) => $q->where('classroom_id', $filters['class_id']))
            ->when(!empty($filters['stream_id']), fn($q) => $q->where('stream_id', $filters['stream_id']))
            ->when(!empty($filters['student_category_id']), fn($q) => $q->where('category_id', $filters['student_category_id']))
            ->when($futureYear, function ($q) {
                // Belt-and-suspenders: only continuing classes for future billing.
                $q->whereHas('classroom', fn ($c) => $c->whereNotNull('next_class_id'));
            })
            ->get();
    }
    
    /**
     * Get existing invoice items
     * Returns the original amount before credit/debit notes for proper diff calculation
     * Excludes transport, balance brought forward, and swimming daily attendance (managed separately)
     */
    private function getExistingInvoiceItems(int $studentId, int $year, int $term): Collection
    {
        $excludeSources = function ($q) {
            $q->where('source', '!=', 'transport')
              ->where('source', '!=', 'balance_brought_forward')
              ->where('source', '!=', 'swimming_attendance')
              ->where('source', '!=', 'extra_income');
        };

        $invoice = Invoice::where('student_id', $studentId)
            ->where('year', $year)
            ->where('term', $term)
            ->first();

        if (!$invoice) {
            // No invoice for this term/year yet; do not pull items from other terms
            // to avoid cross-term noise (e.g., swimming daily attendance showing as old amount).
            return collect();
        }

        // Only include ACTIVE items; exclude transport, BBF, and swimming daily attendance
        return $invoice->items()
            ->where('status', 'active')
            ->where($excludeSources)
            ->with(['creditNotes', 'debitNotes'])
            ->get()
            ->map(function ($item) {
                $originalAmount = $this->getOriginalAmountBeforeNotes($item);
                $creditNotesTotal = (float) $item->creditNotes()->sum('amount');
                $debitNotesTotal = (float) $item->debitNotes()->sum('amount');
                $discountAmount = (float) ($item->discount_amount ?? 0);
                return [
                    'id' => $item->id,
                    'votehead_id' => $item->votehead_id,
                    'amount' => $originalAmount,
                    'current_amount' => (float) $item->amount,
                    'credit_notes_total' => $creditNotesTotal,
                    'debit_notes_total' => $debitNotesTotal,
                    'discount_amount' => $discountAmount,
                    'source' => $item->source,
                ];
            });
    }
    
    /**
     * Get the original amount before credit/debit notes and discounts were applied
     * This is used to properly compare with new fee structure amounts
     * We ignore discounts and credit notes when comparing with fee structure
     */
    private function getOriginalAmountBeforeNotes(InvoiceItem $item): float
    {
        // If original_amount is set, use it (it should represent the amount before credit notes)
        if ($item->original_amount !== null && $item->original_amount > 0) {
            return (float)$item->original_amount;
        }
        
        // Otherwise, calculate by adding back credit notes and subtracting debit notes
        // Also add back discount_amount since we want to compare base fee structure amounts
        $creditNotesTotal = $item->creditNotes()->sum('amount');
        $debitNotesTotal = $item->debitNotes()->sum('amount');
        $discountAmount = (float)($item->discount_amount ?? 0);
        $originalAmount = (float)$item->amount + (float)$creditNotesTotal - (float)$debitNotesTotal + $discountAmount;
        
        return max(0, $originalAmount); // Ensure non-negative
    }
    
    /**
     * Whether the posting year is after the current calendar year.
     * Future-year posts bill using each student's mapped / pending next class.
     */
    public function isFutureBillingYear(int $year): bool
    {
        return app(\App\Services\Academics\StudentPlacementService::class)->isFutureYear((int) $year);
    }

    /**
     * Resolve which classroom/stream fee structure to use for this student + year.
     *
     * @return array{classroom_id:int,stream_id:?int,classroom_name:string,used_next_class:bool}
     *
     * @throws \InvalidArgumentException when a future-year post cannot bill a continuing next class
     */
    public function resolveBillingPlacement(Student $student, int $year): array
    {
        $placement = app(\App\Services\Academics\StudentPlacementService::class)->forYear($student, (int) $year);
        $name = trim((string) ($student->full_name ?? (($student->first_name ?? '').' '.($student->last_name ?? '')))) ?: ('#'.$student->id);

        if (empty($placement['classroom_id'])) {
            throw new \InvalidArgumentException("Cannot post {$year} fees for {$name}: no class placement for {$year}.");
        }

        return [
            'classroom_id' => (int) $placement['classroom_id'],
            'stream_id' => isset($placement['stream_id']) && $placement['stream_id']
                ? (int) $placement['stream_id']
                : null,
            'classroom_name' => (string) ($placement['classroom_name'] ?? ''),
            'used_next_class' => (bool) ($placement['used_next_class'] ?? false),
        ];
    }

    /**
     * Get proposed items from structures/optional fees
     *
     * @param  array{classroom_id:int,stream_id:?int,classroom_name:string,used_next_class:bool}|null  $placement
     */
    private function getProposedItems(Student $student, int $year, int $term, array $filters, ?array $placement = null): Collection
    {
        $items = collect();
        $extraIncomeVoteheadIds = $this->extraIncomeVoteheadIds($year, $term);
        $placement ??= $this->resolveBillingPlacement($student, $year);
        $billingClassroomId = (int) $placement['classroom_id'];
        $billingStreamId = $placement['stream_id'] ?? null;
        
        // From fee structure - match by billing classroom (next class when posting a future year)
        $structureQuery = FeeStructure::with('charges.votehead')
            ->where('classroom_id', $billingClassroomId)
            ->where('is_active', true);
        
        // Try to match academic_year_id first, fallback to year column
        $academicYear = \App\Models\AcademicYear::where('year', $year)->first();
        if ($academicYear) {
            $structureQuery->where(function($q) use ($academicYear, $year) {
                $q->where('academic_year_id', $academicYear->id)
                  ->orWhere('year', $year);
            });
        } else {
            $structureQuery->where('year', $year);
        }
        
        // Match student category strictly (no general structures)
        // Handle NULL category_id properly - if student has no category, match structures with NULL category_id
        // If student has a category, match structures with that exact category_id
        if ($student->category_id === null) {
            $structureQuery->whereNull('student_category_id');
        } else {
            $structureQuery->where('student_category_id', $student->category_id);
        }
        
        // Match stream if set; if none, require structures without stream
        if ($billingStreamId) {
            $structureQuery->where(function ($q) use ($billingStreamId) {
                $q->where('stream_id', $billingStreamId)
                  ->orWhereNull('stream_id'); // allow class-wide structures still
            });
        } else {
            $structureQuery->whereNull('stream_id');
        }
        
        // Order by specificity: stream-specific > general within the category
        $structureQuery->orderByRaw('CASE WHEN stream_id IS NOT NULL THEN 0 ELSE 1 END');
        
        $structure = $structureQuery->first();
        
        if ($structure) {
            // For once_annually fees with preferred_term, check if we should include them
            $charges = $structure->charges;
            
            // Filter by term, but handle preferred_term for once_annually
            // IMPORTANT: For 'once' type fees, only include if charge->term matches the posting term
            // For 'once_annually', check preferred_term if set
            $charges = $charges->filter(function($charge) use ($term) {
                $votehead = $charge->votehead;
                if (!$votehead) return false;
                
                // For 'once' type fees, only charge in the term specified in the charge
                if ($votehead->charge_type === 'once') {
                    return $charge->term == $term;
                }

                // For once_annually fees, include the charge row in ANY term.
                // Whether it actually applies in this term is decided by Votehead::canChargeForStudent(),
                // which handles preferred_term and late-joiner charging.
                if ($votehead->charge_type === 'once_annually') {
                    return true;
                }
                
                // If charge is for a different term, skip unless it's once_annually with preferred_term
                if ($charge->term != $term) {
                    // Check if it's once_annually and preferred_term matches current term
                    if ($votehead->charge_type === 'once_annually' && 
                        $votehead->preferred_term !== null && 
                        $votehead->preferred_term == $term) {
                        return true; // Include it even though charge->term doesn't match
                    }
                    return false;
                }
                
                return true;
            });
            
            if (!empty($filters['votehead_id'])) {
                $charges = $charges->where('votehead_id', (int)$filters['votehead_id']);
            }
            
            foreach ($charges as $charge) {
                $votehead = $charge->votehead;
                if (!$votehead) continue;
                if (in_array((int) $votehead->id, $extraIncomeVoteheadIds, true)) {
                    continue;
                }
                
                // Check charge type constraints (handles preferred_term and once-only for new students)
                if (!$votehead->canChargeForStudent($student, $year, $term)) {
                    continue;
                }
                
                // CRITICAL: Only add MANDATORY voteheads from fee structure
                // Optional voteheads should ONLY come from the OptionalFee table (where status = 'billed')
                // This ensures optional fees are only charged when explicitly billed via Optional Fees module
                if ($votehead->is_mandatory) {
                    $items->push([
                        'votehead_id' => $votehead->id,
                        'amount' => (float)$charge->amount,
                        'origin' => 'structure',
                    ]);
                }
                // If votehead is optional (not mandatory), skip it here - it will only be added if
                // it exists in the OptionalFee table with status='billed' for this student
            }
        }
        
        // From optional fees - ONLY for this specific student
        // CRITICAL: Only query optional fees for the current student being processed
        // SWIMMING: Swimming per term is ONLY from OptionalFee (manual or import). A student's
        // daily-attendance (wallet) balance must NEVER auto-activate swimming per term on the invoice;
        // that can only be done manually or via optional fee import.
        $optional = OptionalFee::query()
            ->where('student_id', $student->id)
            ->where('year', $year)
            ->where('term', $term)
            ->where('status', 'billed')
            ->when(!empty($filters['votehead_id']), fn($q) => $q->where('votehead_id', (int)$filters['votehead_id']))
            ->get();
        
        foreach ($optional as $opt) {
            if (in_array((int) $opt->votehead_id, $extraIncomeVoteheadIds, true)) {
                continue;
            }

            $amount = (float)($opt->amount ?? 0);
            
            // If amount is 0 or null, try to get it from the fee structure
            if ($amount <= 0) {
                // Try to get amount from fee structure for the billing class
                $structureQuery = FeeStructure::with('charges')
                    ->where('classroom_id', $billingClassroomId)
                    ->where('is_active', true);
                
                // Try to match academic_year_id first, fallback to year column
                $academicYear = \App\Models\AcademicYear::where('year', $year)->first();
                if ($academicYear) {
                    $structureQuery->where(function($q) use ($academicYear, $year) {
                        $q->where('academic_year_id', $academicYear->id)
                          ->orWhere('year', $year);
                    });
                } else {
                    $structureQuery->where('year', $year);
                }
                
                // Match student category
                if ($student->category_id === null) {
                    $structureQuery->whereNull('student_category_id');
                } else {
                    $structureQuery->where('student_category_id', $student->category_id);
                }
                
                // Match stream if set
                if ($billingStreamId) {
                    $structureQuery->where(function ($q) use ($billingStreamId) {
                        $q->where('stream_id', $billingStreamId)
                          ->orWhereNull('stream_id');
                    });
                } else {
                    $structureQuery->whereNull('stream_id');
                }
                
                $structure = $structureQuery->first();
                
                if ($structure) {
                    $charge = $structure->charges()
                        ->where('votehead_id', $opt->votehead_id)
                        ->where('term', $term)
                        ->first();
                    
                    if ($charge) {
                        $amount = (float)$charge->amount;
                    }
                }
                
                // If still 0, skip with warning
                if ($amount <= 0) {
                    \Log::warning('Skipping optional fee with zero amount (not found in fee structure)', [
                        'optional_fee_id' => $opt->id,
                        'student_id' => $opt->student_id,
                        'votehead_id' => $opt->votehead_id,
                        'term' => $term,
                        'year' => $year,
                    ]);
                    continue;
                }
            }
            
            // Check if this votehead is already in structure items to avoid double billing
            $alreadyInStructure = $items->contains('votehead_id', $opt->votehead_id);
            
            if (!$alreadyInStructure) {
                // Only add if not already in structure charges
                $items->push([
                    'votehead_id' => $opt->votehead_id,
                    'amount' => $amount,
                    'origin' => 'optional',
                ]);
            } else {
                // If already in structure, don't add as optional to avoid double billing
                // The structure charge will be used instead
            }
        }

        // From transport fees (TransportFee table) — so Post Pending Fees can sync transport to invoices
        $transportVotehead = TransportFeeService::transportVotehead();
        $transportFee = \App\Models\TransportFee::where('student_id', $student->id)
            ->where('year', $year)
            ->where('term', $term)
            ->first();
        if ($transportFee && (float) $transportFee->amount > 0 && !$items->contains('votehead_id', $transportVotehead->id)) {
            $items->push([
                'votehead_id' => $transportVotehead->id,
                'amount' => (float) $transportFee->amount,
                'origin' => 'transport',
            ]);
        }
        
        // Deduplicate and sum (this handles cases where same votehead appears multiple times)
        return $items->groupBy('votehead_id')->map(function ($group) {
            $first = $group->first();
            // Use the maximum amount (structure takes precedence over optional if both exist)
            $first['amount'] = $group->max('amount');
            $first['origin'] = $group->pluck('origin')->unique()->join('+');
            return $first;
        })->values();
    }
    
    /**
     * Calculate diff between existing and proposed
     */
    private function calculateDiff(Student $student, int $voteheadId, ?array $existing, array $proposed): ?array
    {
        $oldAmount = (float)($existing['amount'] ?? 0);
        $newAmount = (float)($proposed['amount'] ?? 0);
        
        // IMPORTANT: Ignore credit/debit notes when comparing structure/optional changes.
        // We compare against the original/base amount so notes do not trigger false diffs.
        
        // Use bccomp for decimal comparison to avoid floating point precision issues
        // Consider amounts equal if difference is less than 0.01
        $amountDifference = abs($oldAmount - $newAmount);
        
        if ($amountDifference < 0.01 && $existing) {
            // Amounts are effectively the same - mark as unchanged
            return [
                'action' => 'unchanged',
                'student_id' => $student->id,
                'votehead_id' => $voteheadId,
                'old_amount' => $oldAmount,
                'new_amount' => $newAmount,
                'invoice_item_id' => $existing['id'] ?? null,
                'origin' => $proposed['origin'] ?? 'structure',
            ];
        }
        
        if (!$existing) {
            return [
                'action' => 'added',
                'student_id' => $student->id,
                'votehead_id' => $voteheadId,
                'old_amount' => null,
                'new_amount' => $newAmount,
                'invoice_item_id' => null,
                'origin' => $proposed['origin'] ?? 'structure',
            ];
        }
        
        if ($newAmount > $oldAmount) {
            return [
                'action' => 'increased',
                'student_id' => $student->id,
                'votehead_id' => $voteheadId,
                'old_amount' => $oldAmount,
                'new_amount' => $newAmount,
                'invoice_item_id' => $existing['id'],
                'origin' => $proposed['origin'] ?? 'structure',
            ];
        }
        
        if ($newAmount < $oldAmount) {
            return [
                'action' => 'decreased',
                'student_id' => $student->id,
                'votehead_id' => $voteheadId,
                'old_amount' => $oldAmount,
                'new_amount' => $newAmount,
                'invoice_item_id' => $existing['id'],
                'origin' => $proposed['origin'] ?? 'structure',
            ];
        }
        
        return null;
    }
    
    /**
     * Calculate summary statistics
     */
    private function calculateSummary(Collection $diffs): array
    {
        return [
            'total' => $diffs->count(),
            'added' => $diffs->where('action', 'added')->count(),
            'increased' => $diffs->where('action', 'increased')->count(),
            'decreased' => $diffs->where('action', 'decreased')->count(),
            'unchanged' => $diffs->where('action', 'unchanged')->count(),
            'removed' => $diffs->where('action', 'removed')->count(),
            'total_amount_change' => $diffs->sum(function ($diff) {
                return ($diff['new_amount'] ?? 0) - ($diff['old_amount'] ?? 0);
            }),
        ];
    }

    /**
     * Charge mandatory fees for a newly admitted student immediately.
     */
    public static function chargeFeesForNewStudent(\App\Models\Student $student, ?int $year = null, ?int $term = null): void
    {
        // Prefer the student's joining year/term when charging at admission
        if ($year === null && $student->enrollment_year !== null) {
            $year = (int) $student->enrollment_year;
        }
        if ($term === null && $student->enrollment_term !== null) {
            $term = (int) $student->enrollment_term;
        }

        [$resolvedYear, $resolvedTerm] = TransportFeeService::resolveYearAndTerm($year, $term);

        $service = new self();
        $placement = $service->resolveBillingPlacement($student, $resolvedYear);
        $proposed = $service->getProposedItems($student, $resolvedYear, $resolvedTerm, [
            'year' => $resolvedYear,
            'term' => $resolvedTerm,
            'student_id' => $student->id,
        ], $placement);

        DB::transaction(function () use ($student, $resolvedYear, $resolvedTerm, $proposed, $placement) {
            $invoice = InvoiceService::ensure($student->id, $resolvedYear, $resolvedTerm, $placement);

            // New-student posting may need to correct a previously wrong billed class
            if (! empty($placement['classroom_id']) && (int) ($invoice->classroom_id ?? 0) !== (int) $placement['classroom_id']) {
                $invoice->update([
                    'classroom_id' => (int) $placement['classroom_id'],
                    'stream_id' => $placement['stream_id'] ?? null,
                ]);
            }

            foreach ($proposed as $item) {
                // Transport is synced below via TransportFeeService::syncInvoice
                if (($item['origin'] ?? '') === 'transport') {
                    continue;
                }
                $invoiceItem = InvoiceItem::updateOrCreate(
                    ['invoice_id' => $invoice->id, 'votehead_id' => $item['votehead_id']],
                    [
                        'amount' => $item['amount'],
                        'status' => 'active',
                        'effective_date' => null,
                        'source' => $item['origin'] ?? 'structure',
                        'original_amount' => $item['amount'],
                        'posted_at' => now(),
                    ]
                );

                if ($invoiceItem->wasRecentlyCreated === false && $invoiceItem->original_amount === null) {
                    $invoiceItem->update(['original_amount' => $invoiceItem->amount]);
                }
            }

            // If a transport fee already exists for this term, make sure it is on the invoice
            $transportFee = \App\Models\TransportFee::where('student_id', $student->id)
                ->where('year', $resolvedYear)
                ->where('term', $resolvedTerm)
                ->first();

            if ($transportFee) {
                TransportFeeService::syncInvoice($transportFee);
            }

            InvoiceService::recalc($invoice);

            // Admission invoices should be visible immediately (not left as drafts)
            $invoice->refresh();
            if (! $invoice->published_at) {
                $invoice->published_at = now();
                $invoice->published_by = auth()->id();
                $invoice->save();

                try {
                    app(\App\Services\ParentAppNotifyService::class)
                        ->notifyInvoiceGenerated($invoice->fresh(['student']) ?? $invoice);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning(
                        'New-student invoice publish notify failed: '.$e->getMessage(),
                        ['invoice_id' => $invoice->id]
                    );
                }
            }
        });
    }
}


