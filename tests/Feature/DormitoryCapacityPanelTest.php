<?php

namespace Tests\Feature;

use App\Filament\Resources\Dormitories\Pages\ManageDormitories;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DormitoryCapacityPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sets_capacity_and_sees_availability_widget(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageDormitories::class)
            ->assertOk()
            ->assertSee('ظرفیت خوابگاه‌ها در روزهای آینده')
            ->callAction('create', data: [
                'name' => 'خوابگاه آزمایشی',
                'gender' => 'male',
                'capacity' => 6,
                'is_active' => true,
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('dormitories', [
            'name' => 'خوابگاه آزمایشی',
            'capacity' => 6,
        ]);
    }
}
