<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The legacy Samad integration stored the raw proof token in users.TOKEN.
     * Password hashes that were copied into that column are preserved; every
     * other value is a discarded proof and is removed.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNotNull('TOKEN')
            ->where('TOKEN', 'not like', '$2y$%')
            ->where('TOKEN', 'not like', '$argon2%')
            ->update(['TOKEN' => null]);
    }

    public function down(): void
    {
        // Discarded proofs are intentionally unrecoverable.
    }
};
