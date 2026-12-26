<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Links a crop_stocks row back to the Sale that auto-generated it
     * (the negative "deduct from stock" entry created when a sale is
     * recorded). Manual stock entries keep sale_id = null.
     *
     * cascadeOnDelete() means deleting a Sale also removes its linked
     * deduction row, so stock is correctly restored automatically.
     */
    public function up(): void
    {
        Schema::table('crop_stocks', function (Blueprint $table) {
            $table->foreignId('sale_id')->nullable()->after('land_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('crop_stocks', function (Blueprint $table) {
            $table->dropForeign(['sale_id']);
            $table->dropColumn('sale_id');
        });
    }
};