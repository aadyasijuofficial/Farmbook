<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The original 2026_07_26_065902_add_land_id_to_sales_table migration
     * was accidentally left empty, so on databases where it already ran,
     * the `sales` table never actually got its `land_id` column. This
     * migration adds it if it's still missing. On fresh installs (where
     * the now-fixed original migration already added the column), this
     * is a safe no-op thanks to the hasColumn() guard.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('sales', 'land_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->foreignId('land_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('sales', 'land_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropForeign(['land_id']);
                $table->dropColumn('land_id');
            });
        }
    }
};