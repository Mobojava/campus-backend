<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_identifies_the_faculty_and_scopes_the_service_offer(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<title>آراد', false)
            ->assertSee('سامانه امور رفاهی، اداری و دانشجویی')
            ->assertSee('معاونت فرهنگی دانشجویی')
            ->assertSee('دانشکده مهارت نیشابور')
            ->assertSee('بخشی از خدمات دانشجویی؛')
            ->assertDontSee('همهٔ خدمات دانشگاه')
            ->assertDontSee('هر خدمتی که در دانشگاه لازم داری')
            ->assertDontSee('سامانهٔ یکپارچهٔ خدمات دانشجویی');
    }

    public function test_landing_header_shows_the_faculty_branding_under_the_logo(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([
                'brand-text',
                'سامانه امور رفاهی، اداری و دانشجویی',
                'دانشکده مهارت نیشابور',
            ], false);
    }

    public function test_landing_page_credits_the_developer_with_external_links(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['توسعه‌دهنده', 'محمد سعید غلامی', 'دانشجوی مهندسی نرم‌افزار'])
            ->assertSee('href="https://www.instagram.com/mohammadsaeed.dev"', false)
            ->assertSee('href="https://github.com/Mobojava"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('dev-credit', false);
    }

    public function test_landing_page_defaults_to_light_and_offers_a_dark_theme_toggle(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="color-scheme" content="light dark">', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee("localStorage.getItem('pardis-theme')", false)
            ->assertDontSee('<html lang="fa" dir="rtl" class="no-js dark">', false);
    }
}
