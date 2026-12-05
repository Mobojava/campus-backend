<?php

namespace Tests\Feature;

use App\Filament\Resources\Tournaments\Pages\ManageTournaments;
use App\Models\Sport;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class TournamentDateValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_match_start_must_come_after_registration_closes(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $sport = Sport::factory()->create();

        $this->createTournament($sport, [
            'registration_closes_at' => '1405/10/10',
            'registration_closes_at_time' => '08:00',
            'starts_at' => '1405/10/09',
            'starts_at_time' => '08:00',
        ])->assertHasFormErrors(['starts_at']);

        $this->assertDatabaseCount('tournaments', 0);
    }

    public function test_match_end_must_come_after_its_start(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $sport = Sport::factory()->create();

        $this->createTournament($sport, [
            'starts_at' => '1405/10/12',
            'starts_at_time' => '10:00',
            'ends_at' => '1405/10/12',
            'ends_at_time' => '09:00',
        ])->assertHasFormErrors(['ends_at']);

        $this->assertDatabaseCount('tournaments', 0);
    }

    public function test_max_members_cannot_be_less_than_min_members(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $sport = Sport::factory()->create();

        $this->createTournament($sport, ['min_members' => 5, 'max_members' => 4])
            ->assertHasFormErrors(['max_members']);

        $this->assertDatabaseCount('tournaments', 0);
    }

    public function test_max_teams_must_be_a_positive_number(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $sport = Sport::factory()->create();

        $this->createTournament($sport, ['max_teams' => 0])
            ->assertHasFormErrors(['max_teams']);

        $this->assertDatabaseCount('tournaments', 0);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createTournament(Sport $sport, array $overrides = []): Testable
    {
        return Livewire::test(ManageTournaments::class)
            ->callAction('create', data: array_merge([
                'name' => 'فوتسال آزمایشی',
                'sport_id' => $sport->id,
                'gender' => Tournament::GENDER_MALE,
                'status' => Tournament::STATUS_DRAFT,
                'format' => Tournament::FORMAT_LEAGUE,
                'points_win' => 3,
                'points_draw' => 1,
                'points_loss' => 0,
                'registration_opens_at' => '1405/09/15',
                'registration_opens_at_time' => '08:00',
                'registration_closes_at' => '1405/10/10',
                'registration_closes_at_time' => '08:00',
                'min_members' => 2,
                'max_members' => 10,
            ], $overrides));
    }
}
