<?php

namespace App\Support;

use App\Models\Bank;
use App\Models\BankBranch;

final class StaffBankSync
{
    /**
     * Normalize bank_id / bank_branch_id and keep legacy string columns in sync
     * for older screens and I&M export fallbacks.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function apply(array $data): array
    {
        $bankId = isset($data['bank_id']) && $data['bank_id'] !== '' ? (int) $data['bank_id'] : null;
        $branchId = isset($data['bank_branch_id']) && $data['bank_branch_id'] !== '' ? (int) $data['bank_branch_id'] : null;

        if ($bankId) {
            $bank = Bank::find($bankId);
            if ($bank) {
                $data['bank_id'] = $bank->id;
                $data['bank_name'] = $bank->display_name;
            }
        } elseif (array_key_exists('bank_id', $data)) {
            $data['bank_id'] = null;
        }

        if ($branchId) {
            $branch = BankBranch::with('bank')->find($branchId);
            if ($branch) {
                if (! empty($data['bank_id']) && (int) $branch->bank_id !== (int) $data['bank_id']) {
                    $data['bank_branch_id'] = null;
                    $data['bank_branch'] = null;
                } else {
                    $data['bank_branch_id'] = $branch->id;
                    $data['bank_branch'] = $branch->label;
                    if (empty($data['bank_id'])) {
                        $data['bank_id'] = $branch->bank_id;
                        $data['bank_name'] = $branch->bank?->display_name;
                    }
                }
            }
        } elseif (array_key_exists('bank_branch_id', $data)) {
            $data['bank_branch_id'] = null;
        }

        return $data;
    }
}
