<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_UNIQUE = 'reservations_hall_slot_id_reserve_date_is_active_unique';

    private const NEW_UNIQUE = 'reservations_slot_date_start_active_unique';

    public function up(): void
    {
        if (! Schema::hasColumn('reservations', 'start_time')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->time('start_time')->nullable()->after('reserve_date');
                $table->time('end_time')->nullable()->after('start_time');
            });
        }

        // The new index carries hall_slot_id, so it must exist before the old one
        // is dropped; MySQL refuses to drop an index still servicing the foreign key.
        if (! Schema::hasIndex('reservations', self::NEW_UNIQUE)) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->unique(
                    ['hall_slot_id', 'reserve_date', 'start_time', 'is_active'],
                    self::NEW_UNIQUE,
                );
            });
        }

        if (Schema::hasIndex('reservations', self::OLD_UNIQUE)) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->dropUnique(self::OLD_UNIQUE);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasIndex('reservations', self::OLD_UNIQUE)) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->unique(['hall_slot_id', 'reserve_date', 'is_active'], self::OLD_UNIQUE);
            });
        }

        if (Schema::hasIndex('reservations', self::NEW_UNIQUE)) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->dropUnique(self::NEW_UNIQUE);
            });
        }

        if (Schema::hasColumn('reservations', 'start_time')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->dropColumn(['start_time', 'end_time']);
            });
        }
    }
};
