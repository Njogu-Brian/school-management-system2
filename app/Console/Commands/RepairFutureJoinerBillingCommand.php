<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Student;
use App\Services\FeePostingService;
use App\Services\InvoicePublishService;
use App\Services\InvoiceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;

/**
 * Repair newly admitted students billed one class ahead and missing once fees / draft invoices.
 *
 * Sets enrollment_year/term, keeps joining classroom, restamps invoice class from placement,
 * syncs structure lines (incl. Admission once fee), and publishes drafts.
 */
class RepairFutureJoinerBillingCommand extends Command
{
    protected $signature = 'students:repair-future-joiner-billing
                            {--ids=486,487,488 : Comma-separated student IDs}
                            {--year=2027 : Joining / invoice year}
                            {--term=1 : Joining / invoice term}
                            {--publish : Publish repaired invoices (default on with --fix)}
                            {--no-publish : Leave invoices unpublished}
                            {--fix : Apply changes (default dry-run)}';

    protected $description = 'Repair future-joiner enrollment + wrong-class invoices + missing once fees';

    public function handle(FeePostingService $fees, InvoicePublishService $publisher): int
    {
        $ids = collect(explode(',', (string) $this->option('ids')))
            ->map(fn ($v) => (int) trim($v))
            ->filter(fn ($v) => $v > 0)
            ->values()
            ->all();
        $year = (int) $this->option('year');
        $term = (int) $this->option('term');
        $fix = (bool) $this->option('fix');
        $publish = $fix && ! $this->option('no-publish');

        if ($ids === []) {
            $this->error('No student IDs provided.');

            return self::FAILURE;
        }

        $getProposed = new ReflectionMethod(FeePostingService::class, 'getProposedItems');
        $getProposed->setAccessible(true);

        $students = Student::with(['classroom', 'stream'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $rows = [];
        foreach ($ids as $id) {
            $student = $students->get($id);
            if (! $student) {
                $this->warn("Student #{$id} not found — skipped.");
                continue;
            }

            $invoice = Invoice::query()
                ->with(['items.votehead', 'items.creditNotes', 'items.debitNotes'])
                ->where('student_id', $student->id)
                ->where('year', $year)
                ->where('term', $term)
                ->notReversed()
                ->first();

            // Preview as if enrollment year/term were already set (joining class, not next class)
            $previewStudent = clone $student;
            $previewStudent->enrollment_year = $year;
            $previewStudent->enrollment_term = $term;
            $placement = $fees->resolveBillingPlacement($previewStudent, $year);

            $proposed = $getProposed->invoke(
                $fees,
                $previewStudent,
                $year,
                $term,
                ['year' => $year, 'term' => $term, 'student_id' => $student->id],
                $placement
            );

            $rows[] = [
                'student' => $student,
                'invoice' => $invoice,
                'placement' => $placement,
                'proposed' => $proposed,
                'old_class' => $invoice?->classroom_id,
                'old_total' => $invoice ? (float) $invoice->total : null,
                'published' => (bool) ($invoice?->published_at),
            ];
        }

        $this->info(($fix ? 'FIXING' : 'DRY-RUN').' '.count($rows).' student(s) for '.$year.' T'.$term);
        foreach ($rows as $row) {
            /** @var Student $student */
            $student = $row['student'];
            $inv = $row['invoice'];
            $this->line(sprintf(
                '  S#%d %s | live=%s | enroll→%dT%d | inv=%s billed=%s→%s pub=%s | proposed=%d lines',
                $student->id,
                $student->admission_number,
                optional($student->classroom)->name ?? '—',
                $year,
                $term,
                $inv?->invoice_number ?? 'none',
                $row['old_class'] ?? '—',
                $row['placement']['classroom_id'] ?? '—',
                $row['published'] ? 'Y' : 'N',
                $row['proposed']->count()
            ));
        }

        if (! $fix) {
            $this->comment('Dry-run only. Re-run with --fix to apply.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($rows, $year, $term, $publish, $publisher) {
            foreach ($rows as $row) {
                /** @var Student $student */
                $student = $row['student'];
                $student->enrollment_year = $year;
                $student->enrollment_term = $term;
                $student->save();

                $student = $student->fresh(['classroom', 'stream']);
                $placement = $row['placement'];
                $proposed = $row['proposed'];

                /** @var Invoice|null $invoice */
                $invoice = $row['invoice'];
                if (! $invoice) {
                    FeePostingService::chargeFeesForNewStudent($student, $year, $term);
                    continue;
                }

                $invoice->update([
                    'classroom_id' => (int) $placement['classroom_id'],
                    'stream_id' => $placement['stream_id'] ?? null,
                ]);

                $proposedByVotehead = $proposed->keyBy('votehead_id');
                $protectedSources = ['transport', 'balance_brought_forward', 'swimming_attendance', 'extra_income', 'optional'];

                $invoice->load(['items.creditNotes', 'items.debitNotes']);
                foreach ($invoice->items as $item) {
                    $source = (string) ($item->source ?? 'structure');
                    if (in_array($source, $protectedSources, true)) {
                        continue;
                    }

                    $proposedItem = $proposedByVotehead->get($item->votehead_id);
                    if (! $proposedItem) {
                        // Structure line no longer applicable for joining class — leave alone if paid/partial allocations exist
                        continue;
                    }

                    $credits = (float) $item->creditNotes()->sum('amount');
                    $debits = (float) $item->debitNotes()->sum('amount');
                    $structureAmount = (float) $proposedItem['amount'];
                    $finalAmount = max(0, $structureAmount - $credits + $debits);

                    $item->update([
                        'amount' => $finalAmount,
                        'original_amount' => $structureAmount,
                        'status' => 'active',
                        'posted_at' => $item->posted_at ?? now(),
                    ]);
                }

                foreach ($proposedByVotehead as $voteheadId => $proposedItem) {
                    if (($proposedItem['origin'] ?? '') === 'transport') {
                        continue;
                    }
                    $exists = $invoice->items->firstWhere('votehead_id', (int) $voteheadId);
                    if ($exists) {
                        continue;
                    }
                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'votehead_id' => (int) $voteheadId,
                        'amount' => (float) $proposedItem['amount'],
                        'original_amount' => (float) $proposedItem['amount'],
                        'status' => 'active',
                        'source' => $proposedItem['origin'] ?? 'structure',
                        'posted_at' => now(),
                    ]);
                }

                InvoiceService::recalc($invoice->fresh('items'));
                InvoiceService::allocateUnallocatedPaymentsForStudent((int) $invoice->student_id);

                if ($publish) {
                    $publisher->publishOne($invoice->fresh() ?? $invoice, notify: false);
                }
            }
        });

        $this->info('Done. Updated enrollment, restamped invoices, synced structure lines'
            .($publish ? ', and published drafts.' : '.'));

        return self::SUCCESS;
    }
}
