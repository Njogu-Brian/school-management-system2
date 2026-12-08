<?php

namespace Database\Seeders;

use App\Models\Academics\Exam;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            Comprehensive2025Seeder::class,
            ChartOfAccountsSeeder::class,
            ExpensePermissionSeeder::class,
            CanonicalRolesAndPermissionsSeeder::class,
            StatutoryRulesetSeeder::class,
            SchoolsRegistrySeeder::class,
            KenyaBanksSeeder::class,
        ]);
    }
}
