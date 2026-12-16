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
        Schema::create('batch_weighings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('raw_material_lot_id')->constrained()->cascadeOnDelete();
            $table->decimal('actual_kg', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batch_weighings');
    }
};
