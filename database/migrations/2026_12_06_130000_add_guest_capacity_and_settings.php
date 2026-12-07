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
        Schema::table('dormitories', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->default(0)->after('gender');
        });

        Schema::table('guest_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('dormitory_id')->nullable()->after('guest_user_id');
            $table->index('arrival_date');
            $table->index(['dormitory_id', 'arrival_date', 'status']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('guest_requests', function (Blueprint $table) {
                $table->foreign('dormitory_id')->references('id')->on('dormitories')->nullOnDelete();
            });
        }

        $now = now();
        foreach ([
            ['key' => 'guest_default_nights', 'value' => '1'],
            ['key' => 'guest_request_window_days', 'value' => '7'],
            ['key' => 'guest_request_max_nights', 'value' => '1'],
            ['key' => 'guest_requests_per_week_limit', 'value' => null],
        ] as $setting) {
            DB::table('settings')->insertOrIgnore([
                ...$setting,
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
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('guest_requests', function (Blueprint $table) {
                $table->dropForeign(['dormitory_id']);
            });
        }

        Schema::table('guest_requests', function (Blueprint $table) {
            $table->dropIndex(['dormitory_id', 'arrival_date', 'status']);
            $table->dropIndex(['arrival_date']);
            $table->dropColumn('dormitory_id');
        });

        Schema::table('dormitories', function (Blueprint $table) {
            $table->dropColumn('capacity');
        });

        DB::table('settings')->whereIn('key', [
            'guest_request_window_days',
            'guest_request_max_nights',
            'guest_requests_per_week_limit',
        ])->delete();
    }
};
