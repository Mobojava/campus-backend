<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    protected $model = Team::class;

    public function definition(): array
    {
        return [
            'tournament_id' => Tournament::factory(),
            'captain_id' => User::factory()->state(['gender' => Tournament::GENDER_MALE]),
            'name' => 'تیم '.fake()->unique()->word(),
            'status' => Team::STATUS_PENDING,
            'submitted_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => Team::STATUS_DRAFT, 'submitted_at' => null]);
    }

    public function approved(): static
    {
        return $this->state(fn (): array => ['status' => Team::STATUS_APPROVED]);
    }
}
