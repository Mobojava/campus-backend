<?php

namespace Database\Factories;

use App\Models\Sport;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Tournament>
 */
class TournamentFactory extends Factory
{
    protected $model = Tournament::class;

    public function definition(): array
    {
        $starts = Carbon::now(Tournament::TIMEZONE)->addDays(10);

        return [
            'name' => 'مسابقات '.fake()->unique()->word(),
            'sport_id' => Sport::factory(),
            'description' => fake()->optional()->sentence(),
            'gender' => Tournament::GENDER_MALE,
            'format' => Tournament::FORMAT_LEAGUE,
            'points_win' => 3,
            'points_draw' => 1,
            'points_loss' => 0,
            'registration_opens_at' => Carbon::now(Tournament::TIMEZONE)->subDay(),
            'registration_closes_at' => Carbon::now(Tournament::TIMEZONE)->addDays(7),
            'starts_at' => $starts,
            'ends_at' => $starts->copy()->addDays(3),
            'min_members' => 2,
            'max_members' => 5,
            'max_teams' => 8,
            'rules' => null,
            'status' => Tournament::STATUS_REGISTRATION_OPEN,
            'created_by' => User::factory()->admin(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => Tournament::STATUS_DRAFT]);
    }

    public function registrationClosed(): static
    {
        return $this->state(fn (): array => [
            'status' => Tournament::STATUS_REGISTRATION_OPEN,
            'registration_opens_at' => Carbon::now(Tournament::TIMEZONE)->subDays(20),
            'registration_closes_at' => Carbon::now(Tournament::TIMEZONE)->subDay(),
        ]);
    }

    public function female(): static
    {
        return $this->state(fn (): array => ['gender' => Tournament::GENDER_FEMALE]);
    }

    public function knockout(): static
    {
        return $this->state(fn (): array => ['format' => Tournament::FORMAT_KNOCKOUT]);
    }
}
