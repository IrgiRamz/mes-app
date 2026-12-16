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
        Schema::create('control_actions', function (Blueprint $table) {
            $table->id();
            $table->string('action_code')->unique();
            $table->string('action_type');
            $table->string('target_reference');
            $table->string('issued_by');
            $table->text('instruction_note');
            $table->string('trigger_note')->nullable();
            $table->string('status')->default('PENDING_ACK')->index();
            $table->string('acknowledged_by')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('control_actions');
    }
};
