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
        Schema::create('qc_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finished_product_lot_id')->constrained()->cascadeOnDelete();
            $table->decimal('delta_e', 4, 2);
            $table->decimal('mfi', 5, 2);
            $table->decimal('moisture', 4, 2)->nullable();
            $table->decimal('dispersion', 4, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qc_inspections');
    }
};
