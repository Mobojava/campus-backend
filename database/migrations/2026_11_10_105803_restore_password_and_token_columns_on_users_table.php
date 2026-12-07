<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $passwordWasMissing = ! Schema::hasColumn('users', 'password');

        if ($passwordWasMissing) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('password')->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'TOKEN')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->text('TOKEN')->nullable();
            });
        }

        if ($passwordWasMissing) {
            DB::table('users')
                ->where('role', 'admin')
                ->whereNotNull('TOKEN')
                ->where(function ($query): void {
                    $query->where('TOKEN', 'like', '$2y$%')
                        ->orWhere('TOKEN', 'like', '$argon2i$%')
                        ->orWhere('TOKEN', 'like', '$argon2id$%');
                })
                ->update(['password' => DB::raw('TOKEN')]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep restored credentials and pre-existing token data when rolling back this repair migration.
    }
};
