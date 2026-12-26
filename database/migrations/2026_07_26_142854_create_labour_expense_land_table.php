<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('labour_expense_land', function (Blueprint $table) {
            $table->id();
            $table->foreignId('labour_expense_id')->constrained()->onDelete('cascade');
            $table->foreignId('land_id')->constrained()->onDelete('cascade');
            $table->timestamps();
        });

        // Migrate existing single land_id values into the new pivot table
        DB::table('labour_expenses')->whereNotNull('land_id')->orderBy('id')->chunk(100, function ($expenses) {
            foreach ($expenses as $expense) {
                DB::table('labour_expense_land')->insert([
                    'labour_expense_id' => $expense->id,
                    'land_id' => $expense->land_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('labour_expense_land');
    }
};