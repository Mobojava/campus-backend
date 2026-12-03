<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->index('created_at');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->index(['reserve_date', 'is_active']);
        });

        Schema::table('guest_requests', function (Blueprint $table): void {
            $table->index('created_at');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropIndex(['created_at']);
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropIndex(['reserve_date', 'is_active']);
        });

        Schema::table('guest_requests', function (Blueprint $table): void {
            $table->dropIndex(['created_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['created_at']);
        });
    }
};
