<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class TestStudentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        User::updateOrCreate(
            ['national_id' => '2222222222'],
            [
                'first_name' => 'دانشجوی',
                'last_name' => 'آزمایشی',
                'student_number' => 'test-student',
                'password' => '123456789',
                'gender' => 'male',
                'role' => 'student',
                'status' => 'active',
            ],
        );
    }
}
