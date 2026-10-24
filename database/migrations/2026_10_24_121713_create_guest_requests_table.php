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
        Schema::create('guest_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('host_student_number', 20);
            $table->string('guest_first_name', 60);
            $table->string('guest_last_name', 60);
            $table->string('guest_national_id', 10);
            $table->string('guest_phone', 15);
            $table->string('guest_university', 120)->nullable();
            $table->unsignedTinyInteger('nights')->default(1);
            $table->date('arrival_date');
            $table->enum('status', ['pending', 'assigned', 'approved', 'rejected'])->default('pending')->index();
            $table->text('admin_note')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index('guest_national_id');
            $table->index('host_student_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guest_requests');
    }
};
