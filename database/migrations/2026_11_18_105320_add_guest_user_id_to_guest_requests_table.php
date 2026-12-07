<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_requests', function (Blueprint $table): void {
            $table->foreignId('guest_user_id')->nullable()->after('host_user_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('guest_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('guest_user_id');
        });
    }
};
