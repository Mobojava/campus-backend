<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserReport>
 */
class UserReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'reporter_id' => User::factory()->state(['role' => 'admin']),
            'location' => fake()->randomElement(array_keys(UserReport::LOCATIONS)),
            'category' => fake()->randomElement(array_keys(UserReport::CATEGORIES)),
            'description' => fake()->sentence(12),
            'status' => 'pending',
            'resolution_note' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }

    public function reviewed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'resolved',
            'resolution_note' => 'گزارش بررسی و نتیجه ثبت شد.',
            'reviewed_by' => User::factory()->state(['role' => 'admin']),
            'reviewed_at' => now(),
        ]);
    }
}
