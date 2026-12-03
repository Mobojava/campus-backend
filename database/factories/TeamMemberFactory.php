<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    protected $model = TeamMember::class;

    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'tournament_id' => fn (array $attributes) => Team::query()->findOrFail($attributes['team_id'])->tournament_id,
            'user_id' => User::factory(),
            'role' => TeamMember::ROLE_MEMBER,
            'status' => TeamMember::STATUS_ACTIVE,
            'is_active' => true,
        ];
    }
}
