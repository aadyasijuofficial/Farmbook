<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('labour_expenses', function (Blueprint $table) {
            $table->enum('type', ['daily_total', 'weekly_total', 'per_labourer'])->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Any existing 'weekly_total' rows must be reassigned before shrinking the enum back.
        DB::table('labour_expenses')->where('type', 'weekly_total')->update(['type' => 'daily_total']);

        Schema::table('labour_expenses', function (Blueprint $table) {
            $table->enum('type', ['daily_total', 'per_labourer'])->change();
        });
    }
};