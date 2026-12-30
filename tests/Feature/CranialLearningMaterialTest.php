<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\QuizQuestionController;
use App\Models\User;
use Database\Seeders\BrainMaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CranialLearningMaterialTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_content_changes_and_public_catalog_keeps_the_official_nerve_name(): void
    {
        $this->seed(BrainMaterialSeeder::class);
        $this->signInAsAdmin();

        $codes = array_keys(QuizQuestionController::CRANIAL_NERVES);
        $this->get('/admin')->assertOk()
            ->assertSeeInOrder(array_map(fn ($code) => "$code</span>", $codes), false)
            ->assertSee('Saraf Hipoglosus')
            ->assertSee('id="edit-materi-1"', false)
            ->assertDontSee('name="title"', false)
            ->assertDontSee('Set 6 &amp; 12', false);

        $this->getJson('/api/v2/materials')->assertOk()->assertJsonCount(12, 'data')
            ->assertJsonPath('data.0.code', 'CN I')->assertJsonPath('data.11.code', 'CN XII');

        $first = ['title' => 'Olfaktorius', 'function' => 'Membawa informasi penciuman.', 'explanation' => 'Catatan saraf penciuman.'];
        $second = ['title' => 'Optikus', 'function' => 'Membawa informasi visual.', 'explanation' => 'Catatan saraf penglihatan.'];
        $this->put('/admin/materials/1', $first)
            ->assertRedirect(route('admin').'#materi-1');
        $this->put('/admin/materials/2', $second)
            ->assertRedirect(route('admin').'#materi-2');
        $this->put('/admin/materials/1', array_replace($first, ['explanation' => 'Versi baru <script>alert(1)</script>']))
            ->assertRedirect(route('admin').'#materi-1');
        $this->get('/admin')->assertOk()
            ->assertSee('Versi baru <script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Catatan saraf penglihatan.')
            ->assertDontSee('Catatan saraf penciuman.');
        $this->put('/admin/materials/1', array_replace($first, ['explanation' => '']))
            ->assertRedirect(route('admin').'#materi-1');
        $this->get('/admin')->assertOk()->assertDontSee('Versi baru');
        $this->getJson('/api/v2/materials')->assertOk()
            ->assertJsonPath('data.0.title', 'Olfactory Nerve (Saraf Olfaktorius)')
            ->assertJsonPath('data.0.function', 'Membawa informasi penciuman.')
            ->assertJsonPath('data.0.explanation', '')
            ->assertJsonPath('data.1.explanation', 'Catatan saraf penglihatan.');
        $this->getJson('/api/materials')->assertOk()->assertJsonCount(12, 'data')
            ->assertJsonPath('data.0.name', 'Lobus Frontal');
    }

    public function test_writes_require_admin_a_known_nerve_and_a_valid_note(): void
    {
        $uri = '/admin/materials/1';
        $data = ['explanation' => 'Catatan materi.'];
        $this->putJson($uri, $data)->assertUnauthorized();
        $this->actingAs(User::factory()->create(), 'web')->put($uri, $data)->assertForbidden();
        $this->signInAsAdmin();
        $this->put('/admin/materials/13', $data)->assertNotFound();
        $this->put($uri, ['explanation' => str_repeat('a', 4001)])
            ->assertSessionHasErrorsIn('material-1', 'explanation');
        $this->put($uri, ['explanation' => ['bad input']])
            ->assertSessionHasErrorsIn('material-1', ['explanation' => 'Pengertian tambahan harus berupa teks.'])
            ->assertSessionMissing('_old_input.explanation');

        $response = $this->withCookie(config('session.cookie'), session()->getId())->get('/admin')->assertOk();
        $this->assertTrue(str_contains($response->getContent(), 'Pengertian tambahan harus berupa teks.'));
        $this->assertDatabaseCount('cranial_learning_notes', 0);
    }

    public function test_catalog_is_readable_before_the_notes_table_exists(): void
    {
        Schema::drop('cranial_learning_notes');
        $this->signInAsAdmin();
        $this->get('/admin')->assertOk()->assertSee('Saraf Olfaktorius')
            ->assertSee('Pengeditan materi belum aktif.')
            ->assertDontSee('Edit materi');
        $this->put('/admin/materials/1', ['explanation' => 'Catatan.'])->assertStatus(503);
    }

    public function test_previous_explanations_survive_if_the_editable_columns_have_not_been_added(): void
    {
        Schema::table('cranial_learning_notes', fn ($table) => $table->dropColumn('function'));
        \Illuminate\Support\Facades\DB::table('cranial_learning_notes')->insert([
            'nerve_number' => 1,
            'explanation' => 'Catatan versi sebelumnya.',
        ]);

        $this->getJson('/api/v2/materials')->assertOk()
            ->assertJsonPath('data.0.title', 'Olfactory Nerve (Saraf Olfaktorius)')
            ->assertJsonPath('data.0.explanation', 'Catatan versi sebelumnya.');
    }

    private function signInAsAdmin(): void
    {
        config(['cranial_game.admin_emails' => ['material-admin@cranial.test']]);
        $this->actingAs(User::factory()->create(['email' => 'material-admin@cranial.test']), 'web');
    }
}
