<?php

namespace Tests\Feature;

use App\Filament\Resources\Tournaments\Pages\ManageTournaments;
use App\Models\Sport;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Services\TournamentMatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class TournamentPointsRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_knockout_tournament_ignores_points_fields(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $sport = Sport::factory()->create(['name' => 'فوتبال']);

        $this->createTournament($sport, [
            'format' => Tournament::FORMAT_KNOCKOUT,
            'points_win' => 9,
            'points_draw' => 9,
            'points_loss' => 9,
        ])->assertHasNoFormErrors();

        $tournament = Tournament::query()->sole();

        $this->assertSame(Tournament::FORMAT_KNOCKOUT, $tournament->format);
        $this->assertSame(3, $tournament->points_win);
        $this->assertSame(1, $tournament->points_draw);
        $this->assertSame(0, $tournament->points_loss);
    }

    public function test_volleyball_league_forces_draw_points_to_zero(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $sport = Sport::factory()->create(['name' => 'والیبال']);

        $this->createTournament($sport, ['points_draw' => 5])->assertHasNoFormErrors();

        $this->assertSame(0, Tournament::query()->sole()->points_draw);
    }

    public function test_volleyball_draw_result_is_rejected(): void
    {
        $sport = Sport::factory()->create(['name' => 'والیبال']);
        $tournament = Tournament::factory()->create(['sport_id' => $sport->id]);
        $teamA = Team::factory()->approved()->create(['tournament_id' => $tournament->id]);
        $teamB = Team::factory()->approved()->create(['tournament_id' => $tournament->id]);
        $match = TournamentMatch::factory()->create([
            'tournament_id' => $tournament->id,
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
        ]);

        try {
            app(TournamentMatchService::class)->recordResult($match, 2, 2, 'ضربات پنالتی', User::factory()->admin()->create());
            $this->fail('Expected a validation failure for a volleyball draw.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('والیبال', $exception->errors()['match'][0]);
        }

        $this->assertNotSame(TournamentMatch::STATUS_FINISHED, $match->fresh()->status);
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
