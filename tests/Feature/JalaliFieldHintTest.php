<?php

namespace Tests\Feature;

use App\Filament\Resources\Tournaments\Pages\ManageTournaments;
use App\Models\Tournament;
use App\Models\User;
use App\Support\JalaliDate;
use Filament\Forms\Components\TextInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JalaliFieldHintTest extends TestCase
{
    use RefreshDatabase;

    public function test_jalali_hint_uses_the_current_date(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $today = JalaliDate::formatInTimezone(now(Tournament::TIMEZONE), Tournament::TIMEZONE, 'Y/m/d');

        Livewire::test(ManageTournaments::class)
            ->mountAction('create')
            ->assertFormFieldExists(
                'registration_opens_at',
                fn (TextInput $field): bool => $field->getPlaceholder() === $today,
            );
    }
}
