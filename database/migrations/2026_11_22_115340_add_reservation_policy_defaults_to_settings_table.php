<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        foreach ([
            'reservation_window_days' => '7',
            'reservation_max_active_per_user' => '2',
            'reservation_reserver_visibility' => 'masked',
        ] as $key => $value) {
            DB::table('settings')->insertOrIgnore([
                'key' => $key,
                'value' => $value,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('settings')->whereIn('key', [
            'reservation_window_days',
            'reservation_max_active_per_user',
            'reservation_reserver_visibility',
        ])->delete();
    }
};
