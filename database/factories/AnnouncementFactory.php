<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'body' => fake()->sentence(8),
            'audience' => 'all',
            'recipients_count' => 0,
            'created_by' => User::factory(),
        ];
    }
}
