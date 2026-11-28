<?php

namespace Database\Factories;

use App\Models\AppRelease;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppRelease>
 */
class AppReleaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'version_name' => fake()->numerify('#.#.#'),
            'version_code' => fake()->unique()->numberBetween(1, 1000000),
            'apk_path' => 'apk/'.fake()->uuid().'.apk',
            'apk_size' => fake()->numberBetween(1024, 1024 * 1024),
            'sha256' => fake()->sha256(),
            'release_notes' => fake()->optional()->sentence(),
            'is_mandatory' => false,
            'is_active' => true,
            'uploaded_by' => User::factory()->admin(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }

    public function mandatory(): static
    {
        return $this->state(fn (array $attributes): array => ['is_mandatory' => true]);
    }
}
