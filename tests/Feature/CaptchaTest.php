<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CaptchaTest extends TestCase
{
    use RefreshDatabase;

    public function test_captcha_returns_a_server_generated_png_and_a_short_lived_key(): void
    {
        $response = $this->getJson('/api/captcha')->assertOk();

        $response->assertJsonStructure(['key', 'image', 'expires_in']);
        $this->assertStringStartsWith('data:image/png;base64,', $response->json('image'));
        $this->assertSame(180, $response->json('expires_in'));
        $this->assertNotNull(Cache::pull('captcha:'.$response->json('key')));
        $this->assertNull(Cache::pull('captcha:'.$response->json('key')));
    }
}
