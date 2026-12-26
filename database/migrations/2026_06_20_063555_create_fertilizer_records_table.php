<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fertilizer_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('land_id')->nullable()->constrained()->onDelete('set null');
            $table->string('brand_name');
            $table->string('chemical_content')->nullable();
            $table->string('vendor_name')->nullable();
            $table->decimal('cost', 10, 2);
            $table->decimal('dosage_amount', 8, 2)->nullable();
            $table->enum('dosage_unit', ['gms_per_cent', 'ml_per_litre'])->nullable();
            $table->date('date_applied');
            $table->enum('climate', ['sunny', 'cloudy', 'slight_rainy', 'rainy'])->nullable();
            $table->text('observation')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fertilizer_records');
    }
};