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
        Schema::create('guest_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_request_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('dormitory_id')->constrained()->restrictOnDelete();
            $table->string('room_number', 10);
            $table->string('bed_number', 10)->nullable();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->string('note', 255)->nullable();
            $table->timestamp('supervisor_approved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guest_assignments');
    }
};
