<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('must_change_password')->default(false)->after('password');
            $table->timestamp('initial_password_expires_at')->nullable()->after('must_change_password');
            $table->enum('auth_source', ['direct', 'samad'])->default('direct')->after('initial_password_expires_at');
            $table->timestamp('samad_verified_at')->nullable()->after('auth_source');
            $table->enum('course_type', ['daily', 'evening'])->nullable()->after('gender');
            $table->index('must_change_password');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->boolean('requires_samad')->default(false)->after('is_active');
        });

        DB::table('categories')
            ->whereNull('parent_id')
            ->whereIn('name', ['سلف سرویس', 'خوابگاه'])
            ->update(['requires_samad' => true]);

        $now = now();

        foreach ([
            'initial_password_mode' => 'national_id',
            'initial_password_ttl_days' => '30',
            'registration_open' => '0',
        ] as $key => $value) {
            DB::table('settings')->insertOrIgnore([
                'key' => $key,
                'value' => $value,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropColumn('requires_samad');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['must_change_password']);
            $table->dropColumn([
                'must_change_password',
                'initial_password_expires_at',
                'auth_source',
                'samad_verified_at',
                'course_type',
            ]);
        });

        DB::table('settings')->whereIn('key', [
            'initial_password_mode',
            'initial_password_ttl_days',
            'registration_open',
        ])->delete();
    }
};
