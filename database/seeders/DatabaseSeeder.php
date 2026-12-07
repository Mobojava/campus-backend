<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Dormitory;
use App\Models\Hall;
use App\Models\Setting;
use App\Models\Sport;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminPassword = $this->superAdminInitialPassword();

        $fa = static fn (string $codePoints): string => mb_convert_encoding(hex2bin(str_replace(' ', '', $codePoints)), 'UTF-8', 'UTF-16BE');

        $superAdmin = User::updateOrCreate(
            ['national_id' => '0000000000'],
            [
                'first_name' => $fa('0645 062F 06CC 0631'),
                'last_name' => $fa('0633 0627 0645 0627 0646 0647'),
                'student_number' => '1001',
                'password' => $superAdminPassword,
                'gender' => 'male',
                'role' => 'admin',
                'status' => 'active',
            ],
        );
        $superAdmin->forceFill(['must_change_password' => true])->save();
        $superAdmin->assignRole(PermissionCatalog::SUPER_ADMIN);

        if (app()->environment('local')) {
            $testAdmin = User::updateOrCreate(
                ['national_id' => '1111111111'],
                [
                    'first_name' => 'تست',
                    'last_name' => 'ادمین',
                    'student_number' => '1002',
                    'password' => '123456789',
                    'gender' => 'male',
                    'role' => 'admin',
                    'status' => 'active',
                ],
            );
            $testAdmin->assignRole(PermissionCatalog::SUPER_ADMIN);
        }

        $categoryGroups = [
            $fa('0633 0644 0641 0020 0633 0631 0648 06CC 0633') => [$fa('0633 0644 0641 0020 06F1'), $fa('0633 0644 0641 0020 06F2')],
            $fa('0645 0631 0627 06A9 0632 0020 0622 0645 0648 0632 0634 06CC') => [$fa('0645 0631 06A9 0632 0020 0622 0645 0648 0632 0634 06CC 0020 06F1'), $fa('0645 0631 06A9 0632 0020 0622 0645 0648 0632 0634 06CC 0020 06F2')],
            $fa('062E 0648 0627 0628 06AF 0627 0647') => [$fa('062E 0648 0627 0628 06AF 0627 0647 0020 06F1'), $fa('062E 0648 0627 0628 06AF 0627 0647 0020 06F2')],
            $fa('0633 06CC 0633 062A 0645 0020 0622 0645 0648 0632 0634 06CC') => [$fa('0633 0627 062E 062A 0645 0627 0646 0020 06F1'), $fa('0633 0627 062E 062A 0645 0627 0646 0020 06F2'), $fa('0633 0627 062E 062A 0645 0627 0646 0020 06F3')],
        ];

        foreach ($categoryGroups as $parentName => $childNames) {
            $parent = Category::firstOrCreate(['name' => $parentName, 'parent_id' => null]);

            foreach ($childNames as $sortOrder => $childName) {
                Category::firstOrCreate(
                    ['name' => $childName, 'parent_id' => $parent->id],
                    ['sort_order' => $sortOrder + 1],
                );
            }
        }

        $sports = collect([
            $fa('0641 0648 062A 0633 0627 0644'),
            $fa('0648 0627 0644 06CC 0628 0627 0644'),
            $fa('0628 0633 06A9 062A 0628 0627 0644'),
        ])->map(fn (string $name) => Sport::firstOrCreate(['name' => $name]));

        $multiPurposeHall = Hall::firstOrCreate(
            ['name' => $fa('0633 0627 0644 0646 0020 0645 0646 0638 0648 0631 0647')],
            ['type' => 'multi_purpose'],
        );
        $multiPurposeHall->sports()->syncWithoutDetaching($sports->pluck('id')->all());

        Hall::firstOrCreate(['name' => $fa('0633 0627 0644 0646 0020 0628 062F 0646 0633 0627 0632 06CC')], ['type' => 'gym']);
        Dormitory::firstOrCreate(['name' => $fa('062E 0648 0627 0628 06AF 0627 0647 0020 067E 0633 0631 0627 0646 0647 0020 06F1')], ['gender' => 'male']);
        Dormitory::firstOrCreate(['name' => $fa('062E 0648 0627 0628 06AF 0627 0647 0020 067E 0633 0631 0627 0646 0647 0020 06F2')], ['gender' => 'male']);

        foreach ([
            'guest_default_nights' => '1',
            'guest_request_window_days' => '7',
            'guest_request_max_nights' => '1',
            'guest_requests_per_week_limit' => null,
            'reservation_window_days' => '7',
            'reservation_max_active_per_user' => '2',
            'reservation_game_duration_minutes' => '60',
        ] as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    private function superAdminInitialPassword(): string
    {
        if (app()->environment('local')) {
            return 'ChangeMe@123';
        }

        $password = (string) config('app.superadmin_initial_password');

        if ($password === '') {
            throw new RuntimeException('SUPERADMIN_INITIAL_PASSWORD must be set before seeding outside the local environment.');
        }

        return $password;
    }
}
