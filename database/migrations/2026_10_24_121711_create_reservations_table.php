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
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hall_slot_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sport_id')->nullable()->constrained()->nullOnDelete();
            $table->date('reserve_date');
            $table->unsignedSmallInteger('team_size')->nullable();
            $table->string('note', 255)->nullable();
            $table->boolean('is_active')->nullable()->default(true);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['hall_slot_id', 'reserve_date', 'is_active']);
            $table->index(['user_id', 'reserve_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
