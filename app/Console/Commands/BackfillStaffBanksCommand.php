<?php

namespace App\Console\Commands;

use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\Staff;
use Illuminate\Console\Command;

class BackfillStaffBanksCommand extends Command
{
    protected $signature = 'hr:backfill-staff-banks {--dry-run : Show matches without saving}';

    protected $description = 'Link existing staff bank_name/bank_branch free text to I&M Bank List banks and branches';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $linkedBanks = 0;
        $linkedBranches = 0;
        $unmatched = 0;

        Staff::query()
            ->where(function ($q) {
                $q->whereNull('bank_id')->orWhereNull('bank_branch_id');
            })
            ->where(function ($q) {
                $q->whereNotNull('bank_name')->orWhereNotNull('bank_branch');
            })
            ->orderBy('id')
            ->chunkById(100, function ($staffRows) use ($dry, &$linkedBanks, &$linkedBranches, &$unmatched) {
                foreach ($staffRows as $staff) {
                    $updates = [];
                    $bank = null;

                    if (! $staff->bank_id && filled($staff->bank_name)) {
                        $bank = $this->matchBank((string) $staff->bank_name);
                        if ($bank) {
                            $updates['bank_id'] = $bank->id;
                            $updates['bank_name'] = $bank->display_name;
                            $linkedBanks++;
                        } else {
                            $unmatched++;
                            $this->warn("No bank match for staff #{$staff->id}: {$staff->bank_name}");
                        }
                    } elseif ($staff->bank_id) {
                        $bank = Bank::find($staff->bank_id);
                    }

                    if (! $staff->bank_branch_id && filled($staff->bank_branch) && $bank) {
                        $branch = $this->matchBranch($bank, (string) $staff->bank_branch);
                        if ($branch) {
                            $updates['bank_branch_id'] = $branch->id;
                            $updates['bank_branch'] = $branch->label;
                            $linkedBranches++;
                        }
                    }

                    if ($updates !== [] && ! $dry) {
                        $staff->forceFill($updates)->save();
                    }
                }
            });

        $this->info(($dry ? '[dry-run] ' : '')."Linked banks={$linkedBanks}, branches={$linkedBranches}, unmatched banks={$unmatched}");

        return self::SUCCESS;
    }

    private function matchBank(string $raw): ?Bank
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        $aliases = [
            'kcb' => 'KENYA COMMERCIAL BANK - 01',
            'kcb bank' => 'KENYA COMMERCIAL BANK - 01',
            'kenya commercial bank' => 'KENYA COMMERCIAL BANK - 01',
            'equity' => 'EQUITY BANK - 68',
            'equity bank' => 'EQUITY BANK - 68',
            'coop' => 'CO-OPERATIVE BANK - 11',
            'co-op' => 'CO-OPERATIVE BANK - 11',
            'cooperative bank' => 'CO-OPERATIVE BANK - 11',
            'co-operative bank' => 'CO-OPERATIVE BANK - 11',
            'i&m' => 'I & M BANK LTD - 57',
            'i & m' => 'I & M BANK LTD - 57',
            'imbank' => 'I & M BANK LTD - 57',
            'stanbic' => 'STANBIC BANK - 31',
            'abs a' => 'ABSA BANK KENYA PLC - 03',
            'absa' => 'ABSA BANK KENYA PLC - 03',
            'barclays' => 'ABSA BANK KENYA PLC - 03',
            'ncba' => 'NCBA BANK KENYA - 07',
            'dtb' => 'DIAMOND TRUST BANK - 63',
            'family' => 'FAMILY BANK LTD - 70',
        ];
        $aliasKey = strtolower(preg_replace('/\s+/', ' ', $raw) ?? $raw);
        if (isset($aliases[$aliasKey])) {
            $raw = $aliases[$aliasKey];
        }

        $exact = Bank::query()
            ->where(function ($q) use ($raw) {
                $q->where('display_name', $raw)
                    ->orWhere('name', $raw)
                    ->orWhereRaw('LOWER(display_name) = ?', [strtolower($raw)])
                    ->orWhereRaw('LOWER(name) = ?', [strtolower($raw)]);
            })
            ->first();
        if ($exact) {
            return $exact;
        }

        // Fuzzy: strip common suffixes and match contained name
        $needle = strtolower(preg_replace('/\s*-\s*\d+\s*$/', '', $raw) ?? $raw);
        $needle = trim(preg_replace('/\b(ltd|limited|bank|kenya)\b/i', '', $needle) ?? $needle);
        $needle = trim(preg_replace('/\s+/', ' ', $needle) ?? $needle);

        if ($needle === '') {
            return null;
        }

        return Bank::query()
            ->get()
            ->first(function (Bank $bank) use ($needle, $raw) {
                $hay = strtolower($bank->name.' '.$bank->display_name);
                if (str_contains($hay, $needle) || str_contains(strtolower($raw), strtolower($bank->name))) {
                    return true;
                }
                // code match e.g. "68" or "Equity 68"
                if (preg_match('/\b(\d{2,3})\b/', $raw, $m) && $bank->code === $m[1]) {
                    return true;
                }

                return false;
            });
    }

    private function matchBranch(Bank $bank, string $raw): ?BankBranch
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        $exact = $bank->branches()
            ->where(function ($q) use ($raw) {
                $q->where('label', $raw)
                    ->orWhere('name', $raw)
                    ->orWhereRaw('LOWER(label) = ?', [strtolower($raw)])
                    ->orWhereRaw('LOWER(name) = ?', [strtolower($raw)]);
            })
            ->first();
        if ($exact) {
            return $exact;
        }

        $needle = strtolower(preg_replace('/\s*-\s*\d+\s*$/', '', $raw) ?? $raw);
        $needle = trim(preg_replace('/\s+/', ' ', $needle) ?? $needle);

        return $bank->branches->first(function (BankBranch $branch) use ($needle) {
            return str_contains(strtolower($branch->name), $needle)
                || str_contains(strtolower($branch->label), $needle)
                || str_contains($needle, strtolower($branch->name));
        });
    }
}
