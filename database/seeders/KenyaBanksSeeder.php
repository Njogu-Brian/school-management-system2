<?php

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\BankBranch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KenyaBanksSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/kenya_banks_imbank.json');
        if (! is_file($path)) {
            $this->command?->warn('kenya_banks_imbank.json missing — skip bank seed.');

            return;
        }

        $payload = json_decode((string) file_get_contents($path), true);
        $banks = $payload['banks'] ?? [];
        if ($banks === []) {
            return;
        }

        DB::transaction(function () use ($banks) {
            foreach ($banks as $row) {
                $bank = Bank::updateOrCreate(
                    ['code' => (string) $row['code']],
                    [
                        'name' => (string) $row['name'],
                        'display_name' => (string) $row['display_name'],
                        'category' => (string) ($row['category'] ?? 'other'),
                        'sort_order' => (int) ($row['sort_order'] ?? 0),
                        'is_active' => true,
                    ]
                );

                $seenLabels = [];
                foreach ($row['branches'] ?? [] as $branch) {
                    $label = trim((string) ($branch['label'] ?? ''));
                    if ($label === '' || isset($seenLabels[$label])) {
                        continue;
                    }
                    $seenLabels[$label] = true;

                    BankBranch::updateOrCreate(
                        [
                            'bank_id' => $bank->id,
                            'label' => $label,
                        ],
                        [
                            'code' => $branch['code'] !== '' ? (string) $branch['code'] : null,
                            'name' => (string) ($branch['name'] ?: $label),
                            'is_active' => true,
                        ]
                    );
                }
            }
        });

        $this->command?->info('Seeded '.Bank::count().' banks and '.BankBranch::count().' branches.');
    }
}
