<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrainMaterialApiTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): self
    {
        config(['cranial_game.admin_emails' => ['admin@cranial.test']]);
        $admin = User::query()->where('email', 'admin@cranial.test')->first()
            ?? User::factory()->create(['email' => 'admin@cranial.test']);

        return $this->actingAs($admin, 'web');
    }

    public function test_it_can_create_list_show_update_and_delete_a_material(): void
    {
        $payload = [
            'name' => 'Lobus Frontal',
            'category' => 'Korteks',
            'card_set' => '6 & 12',
            'description' => 'Mengatur perencanaan dan gerak sadar.',
        ];

        $created = $this->actingAsAdmin()->postJson('/api/materials', $payload)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Lobus Frontal');

        $id = $created->json('data.id');

        $this->getJson('/api/materials')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/materials/{$id}")
            ->assertOk()
            ->assertJsonPath('data.category', 'Korteks');

        $this->actingAsAdmin()->putJson("/api/materials/{$id}", ['card_set' => '12'])
            ->assertOk()
            ->assertJsonPath('data.card_set', '12');

        $this->actingAsAdmin()->deleteJson("/api/materials/{$id}")
            ->assertOk();

        $this->assertDatabaseMissing('brain_materials', ['id' => $id]);
    }

    public function test_it_validates_material_creation_payloads(): void
    {
        $this->actingAsAdmin()->postJson('/api/materials', ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'category', 'card_set', 'description']);
    }

    public function test_seeded_materials_are_available_to_the_admin_page_and_api(): void
    {
        $this->seed();

        $this->getJson('/api/materials')
            ->assertOk()
            ->assertJsonCount(12, 'data');

        $this->actingAsAdmin()->get('/admin')->assertOk();
    }
}
