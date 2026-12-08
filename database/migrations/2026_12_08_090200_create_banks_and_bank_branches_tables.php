<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();
            $table->string('name');
            $table->string('display_name'); // e.g. EQUITY BANK - 68 (I&M upload exact value)
            $table->string('category', 16)->default('other'); // own|other
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bank_branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->constrained('banks')->cascadeOnDelete();
            $table->string('code', 16)->nullable();
            $table->string('name');
            $table->string('label'); // e.g. Westlands - 001 (I&M upload exact value)
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['bank_id', 'code']);
            $table->unique(['bank_id', 'label']);
        });

        Schema::table('staff', function (Blueprint $table) {
            if (! Schema::hasColumn('staff', 'bank_id')) {
                $table->foreignId('bank_id')->nullable()->after('bank_account')
                    ->constrained('banks')->nullOnDelete();
            }
            if (! Schema::hasColumn('staff', 'bank_branch_id')) {
                $table->foreignId('bank_branch_id')->nullable()->after('bank_id')
                    ->constrained('bank_branches')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            if (Schema::hasColumn('staff', 'bank_branch_id')) {
                $table->dropConstrainedForeignId('bank_branch_id');
            }
            if (Schema::hasColumn('staff', 'bank_id')) {
                $table->dropConstrainedForeignId('bank_id');
            }
        });
        Schema::dropIfExists('bank_branches');
        Schema::dropIfExists('banks');
    }
};
