<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Models\Notification;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TournamentRegistrationReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_captains_of_unfinished_teams_are_reminded_once_before_the_deadline(): void
    {
        $tournament = Tournament::factory()->create([
            'registration_closes_at' => Carbon::now(Tournament::TIMEZONE)->addHours(12),
        ]);
        $captain = $this->captainWithTeam($tournament, Team::STATUS_PENDING);

        $approvedCaptain = $this->captainWithTeam($tournament, Team::STATUS_APPROVED);

        $this->artisan('tournaments:remind-registration-closing')->assertExitCode(0);
        $this->artisan('tournaments:remind-registration-closing')->assertExitCode(0);

        $notification = Notification::query()
            ->where('user_id', $captain->id)
            ->where('type', NotificationType::TournamentRegistrationClosing->value)
            ->sole();

        $this->assertSame($tournament->id, $notification->data['tournament_id']);
        $this->assertSame(0, Notification::query()->where('user_id', $approvedCaptain->id)->count());
    }

    public function test_tournaments_outside_the_reminder_window_are_ignored(): void
    {
        $tournament = Tournament::factory()->create([
            'registration_closes_at' => Carbon::now(Tournament::TIMEZONE)->addDays(3),
        ]);
        $captain = $this->captainWithTeam($tournament, Team::STATUS_DRAFT);

        $this->artisan('tournaments:remind-registration-closing')->assertExitCode(0);

        $this->assertSame(0, Notification::query()->where('user_id', $captain->id)->count());
    }

    private function captainWithTeam(Tournament $tournament, string $status): User
    {
        $captain = User::factory()->create(['gender' => $tournament->gender]);
        $this->enableNotificationsFor($captain);

        Team::factory()->create([
            'tournament_id' => $tournament->id,
            'captain_id' => $captain->id,
            'status' => $status,
        ]);

        return $captain;
    }
}
