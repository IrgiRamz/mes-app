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
        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('formula_code')->nullable()->index();
            $table->string('status')->default('RUN');
            $table->string('status_note')->nullable();
            $table->decimal('barrel_temp', 5, 1)->default(215.0);
            $table->decimal('melt_pressure', 5, 1)->default(145.0);
            $table->decimal('output_rate_kgh', 6, 1)->default(0);
            $table->decimal('target_shift_kg', 10, 1)->default(0);
            $table->decimal('actual_shift_kg', 10, 1)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};
