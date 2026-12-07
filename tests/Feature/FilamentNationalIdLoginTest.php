<?php

namespace Tests\Feature;

use App\Filament\Auth\NationalIdLogin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentNationalIdLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_the_faculty_branding_under_the_brand(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSeeInOrder([
                'آراد',
                'سامانه امور رفاهی، اداری و دانشجویی',
                'دانشکده مهارت نیشابور',
                'ورود به حساب کاربری',
            ]);
    }

    public function test_active_admin_can_log_in_to_filament_with_national_id(): void
    {
        $user = User::factory()->admin()->create([
            'first_name' => 'تست',
            'last_name' => 'ادمین',
            'national_id' => '1111111111',
            'student_number' => '1002',
            'password' => '123456789',
        ]);

        Livewire::test(NationalIdLogin::class)
            ->set('data.national_id', '1111111111')
            ->set('data.password', '123456789')
            ->call('authenticate')
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user, 'web');
    }
}
