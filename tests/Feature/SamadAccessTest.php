<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SamadAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_samad_route_is_absent_when_the_feature_flag_is_off(): void
    {
        config(['services.samad.enabled' => false]);

        $this->postJson('/api/auth/samad', ['samad_token' => 'any-proof'])
            ->assertNotFound();

        $this->getJson('/api/auth/methods')->assertJsonPath('samad', false);
    }

    public function test_samad_only_categories_are_hidden_from_direct_users_and_anonymous_visitors(): void
    {
        Category::create(['name' => 'عمومی', 'is_active' => true, 'sort_order' => 1]);
        $samadRoot = Category::create(['name' => 'سلف سرویس', 'is_active' => true, 'sort_order' => 2, 'requires_samad' => true]);
        Category::create(['name' => 'غذا', 'parent_id' => $samadRoot->id, 'is_active' => true, 'sort_order' => 1]);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'عمومی')
            ->assertJsonCount(1, 'data');

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs(User::factory()->create(['samad_verified_at' => now()]), 'sanctum')
            ->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_direct_user_cannot_create_a_ticket_in_a_samad_only_category(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'خوابگاه', 'is_active' => true, 'requires_samad' => true]);

        $payload = [
            'national_id' => $user->national_id,
            'student_number' => $user->student_number,
            'category_id' => $category->id,
            'type' => 'problem',
            'title' => 'درخواست خوابگاه',
            'body' => 'شرح درخواست',
        ];

        $this->postJson('/api/tickets', $payload)
            ->assertForbidden()
            ->assertJsonPath('code', 'samad_required')
            ->assertJsonPath('message', 'این بخش فقط برای ورود از طریق سماد فعال است.');

        $this->assertDatabaseCount('tickets', 0);

        $user->forceFill(['samad_verified_at' => now()])->save();

        $this->postJson('/api/tickets', $payload)->assertCreated();
    }

    public function test_guest_request_list_is_reserved_for_samad_linked_users(): void
    {
        $direct = User::factory()->create();

        $this->actingAs($direct, 'sanctum')
            ->getJson('/api/guest-requests')
            ->assertForbidden()
            ->assertJsonPath('code', 'samad_required');

        $this->actingAs(User::factory()->create(['samad_verified_at' => now()]), 'sanctum')
            ->getJson('/api/guest-requests')
            ->assertOk();
    }
}
