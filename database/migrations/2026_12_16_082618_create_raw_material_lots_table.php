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
        Schema::create('raw_material_lots', function (Blueprint $table) {
            $table->id();
            $table->string('lot_number')->unique();
            $table->string('supplier_lot_no');
            $table->string('material_type');
            $table->string('material_name');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raw_material_lots');
    }
};
