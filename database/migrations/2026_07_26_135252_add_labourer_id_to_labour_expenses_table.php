<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('labour_expenses', function (Blueprint $table) {
            $table->foreignId('labourer_id')->nullable()->after('land_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('labour_expenses', function (Blueprint $table) {
            $table->dropForeign(['labourer_id']);
            $table->dropColumn('labourer_id');
        });
    }
};