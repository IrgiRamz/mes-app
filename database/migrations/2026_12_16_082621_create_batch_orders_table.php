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
        Schema::create('batch_orders', function (Blueprint $table) {
            $table->id();
            $table->string('batch_order_no')->unique();
            $table->foreignId('machine_id')->constrained()->cascadeOnDelete();
            $table->string('formula_code')->index();
            $table->string('shift');
            $table->decimal('target_kg', 10, 1)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batch_orders');
    }
};
