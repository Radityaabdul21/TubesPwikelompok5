<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\CardApiController;
use App\Models\Card;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CardValidationAndExportTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): self
    {
        config(['cranial_game.admin_emails' => ['admin@cranial.test']]);
        $admin = User::query()->where('email', 'admin@cranial.test')->first()
            ?? User::factory()->create(['email' => 'admin@cranial.test']);

        return $this->actingAs($admin, 'web');
    }

    /**
     * @return array<string, mixed>
     */
    private function validApiPayload(): array
    {
        return [
            'kode_saraf' => 'CN I',
            'nama_saraf' => 'Olfactory',
            'pertanyaan' => 'Saraf kranial apa yang berfungsi untuk penciuman?',
            'pilihan_a' => 'Optic',
            'pilihan_b' => 'Olfactory',
            'pilihan_c' => 'Facial',
            'pilihan_d' => 'Vagus',
            'jawaban_benar' => 'Olfactory',
            'poin' => 10,
        ];
    }

    private function createSampleCard(): Card
    {
        return Card::create($this->validApiPayload());
    }

    public function test_api_store_creates_valid_card_with_trimmed_text_answer(): void
    {
        $payload = $this->validApiPayload();
        $payload['pertanyaan'] = '  Saraf penciuman?  ';
        $payload['pilihan_b'] = '  Olfactory  ';
        $payload['jawaban_benar'] = '  Olfactory  ';

        $this->actingAsAdmin()->postJson('/api/cards', $payload)
            ->assertCreated()
            ->assertJsonPath('data.kode_saraf', 'CN I')
            ->assertJsonPath('data.jawaban_benar', 'Olfactory');

        $this->assertDatabaseHas('cards', [
            'pertanyaan' => 'Saraf penciuman?',
            'pilihan_b' => 'Olfactory',
            'jawaban_benar' => 'Olfactory',
            'poin' => 10,
        ]);
    }

    public function test_api_store_rejects_mismatched_nerve_pair(): void
    {
        $payload = $this->validApiPayload();
        $payload['kode_saraf'] = 'CN I';
        $payload['nama_saraf'] = 'Vagus';

        $this->actingAsAdmin()->postJson('/api/cards', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_saraf']);

        $this->assertDatabaseCount('cards', 0);
    }

    #[TestWith([0])]
    #[TestWith([-5])]
    #[TestWith([1000001])]
    public function test_api_store_rejects_out_of_range_points(int $points): void
    {
        $payload = $this->validApiPayload();
        $payload['poin'] = $points;

        $this->actingAsAdmin()->postJson('/api/cards', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['poin']);
    }

    public function test_api_store_rejects_fewer_than_two_options_duplicates_bad_answer_long_prompt_and_non_string_option(): void
    {
        $tooFew = $this->validApiPayload();
        $tooFew['pilihan_b'] = '   ';
        $tooFew['pilihan_c'] = null;
        $tooFew['pilihan_d'] = null;
        $tooFew['jawaban_benar'] = 'Optic';
        $this->actingAsAdmin()->postJson('/api/cards', $tooFew)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pilihan_a']);

        $duplicate = $this->validApiPayload();
        $duplicate['pilihan_a'] = 'Olfactory ';
        $this->actingAsAdmin()->postJson('/api/cards', $duplicate)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pilihan_a', 'jawaban_benar']);

        $badAnswer = $this->validApiPayload();
        $badAnswer['jawaban_benar'] = 'Tidak Ada';
        $this->actingAsAdmin()->postJson('/api/cards', $badAnswer)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jawaban_benar']);

        $tooLong = $this->validApiPayload();
        $tooLong['pertanyaan'] = str_repeat('a', 6001);
        $this->actingAsAdmin()->postJson('/api/cards', $tooLong)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pertanyaan']);

        $nonString = $this->validApiPayload();
        $nonString['pilihan_c'] = 12345;
        $this->actingAsAdmin()->postJson('/api/cards', $nonString)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pilihan_c']);

        $this->assertDatabaseCount('cards', 0);
    }

    public function test_admin_form_rejects_zero_points_duplicate_options_and_overlong_prompt(): void
    {
        $base = [
            'kode_saraf' => 'CN I',
            'nama_saraf' => 'Olfactory',
            'pertanyaan' => 'Pertanyaan valid?',
            'pilihan_a' => 'Optic',
            'pilihan_b' => 'Olfactory',
            'pilihan_c' => 'Facial',
            'pilihan_d' => 'Vagus',
            'jawaban_benar' => 'b',
            'poin' => 10,
        ];

        $this->actingAsAdmin()->from('/admin#soal')
            ->post('/admin/questions', array_merge($base, ['poin' => 0]))
            ->assertRedirect('/admin#soal')
            ->assertSessionHasErrors(['poin']);

        $this->actingAsAdmin()->from('/admin#soal')
            ->post('/admin/questions', array_merge($base, ['pilihan_a' => 'Olfactory']))
            ->assertRedirect('/admin#soal')
            ->assertSessionHasErrors(['pilihan_a', 'jawaban_benar']);

        $this->actingAsAdmin()->from('/admin#soal')
            ->post('/admin/questions', array_merge($base, ['pertanyaan' => str_repeat('x', 6001)]))
            ->assertRedirect('/admin#soal')
            ->assertSessionHasErrors(['pertanyaan']);

        $this->assertDatabaseCount('cards', 0);
    }

    public function test_api_partial_update_preserves_omitted_fields_and_validates_merged_record(): void
    {
        $card = $this->createSampleCard();

        $this->actingAsAdmin()->patchJson("/api/cards/{$card->id}", ['poin' => 30])
            ->assertOk()
            ->assertJsonPath('data.poin', 30)
            ->assertJsonPath('data.nama_saraf', 'Olfactory')
            ->assertJsonPath('data.jawaban_benar', 'Olfactory');

        $this->actingAsAdmin()->patchJson("/api/cards/{$card->id}", ['pilihan_b' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jawaban_benar']);

        $this->actingAsAdmin()->patchJson("/api/cards/{$card->id}", ['kode_saraf' => 'CN X'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama_saraf']);

        $this->assertDatabaseHas('cards', [
            'id' => $card->id,
            'kode_saraf' => 'CN I',
            'nama_saraf' => 'Olfactory',
            'pilihan_b' => 'Olfactory',
            'poin' => 30,
        ]);
    }

    public function test_v2_public_cards_endpoint_is_always_keyless_even_with_local_legacy_flag(): void
    {
        $card = $this->createSampleCard();
        $card->update(['pilihan_c' => null, 'pilihan_d' => null]);

        $this->app->detectEnvironment(static fn (): string => 'local');
        config(['cranial_game.expose_legacy_card_keys' => true]);

        $this->getJson('/api/v2/cards')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.0.kode_saraf', 'CN I')
            ->assertJsonPath('data.0.pilihan_c', null)
            ->assertJsonPath('data.0.pilihan_d', null)
            ->assertJsonPath('data.0.poin', 10)
            ->assertJsonMissingPath('data.0.jawaban_benar')
            ->assertJsonMissingPath('data.0.created_at')
            ->assertJsonMissingPath('data.0.updated_at');
    }

    #[TestWith(['local', false, false])]
    #[TestWith(['local', true, true])]
    #[TestWith(['staging', false, false])]
    #[TestWith(['staging', true, false])]
    #[TestWith(['production', false, false])]
    #[TestWith(['production', true, false])]
    public function test_legacy_cards_list_and_detail_enforce_environment_and_flag_policy(
        string $environment,
        bool $flag,
        bool $expectsKey,
    ): void {
        $card = $this->createSampleCard();
        $card->update(['pilihan_c' => null, 'pilihan_d' => null]);

        $this->app->detectEnvironment(static fn (): string => $environment);
        config(['cranial_game.expose_legacy_card_keys' => $flag]);

        $listResponse = $this->getJson('/api/cards')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.0.id', $card->id)
            ->assertJsonPath('data.0.kode_saraf', 'CN I')
            ->assertJsonPath('data.0.pilihan_c', null)
            ->assertJsonPath('data.0.pilihan_d', null)
            ->assertJsonPath('data.0.poin', 10);

        $detailResponse = $this->getJson("/api/cards/{$card->id}")
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.id', $card->id)
            ->assertJsonPath('data.kode_saraf', 'CN I')
            ->assertJsonPath('data.pilihan_c', null)
            ->assertJsonPath('data.pilihan_d', null)
            ->assertJsonPath('data.poin', 10);

        $this->getJson('/api/cards/999999')
            ->assertNotFound()
            ->assertExactJson([
                'status' => 'error',
                'message' => 'Kartu tidak ditemukan',
            ]);

        if ($expectsKey) {
            $listResponse->assertJsonPath('data.0.jawaban_benar', 'Olfactory')
                ->assertHeader('Pragma', 'no-cache');
            $detailResponse->assertJsonPath('data.jawaban_benar', 'Olfactory')
                ->assertHeader('Pragma', 'no-cache');
            $this->assertStringContainsString('no-store', (string) $listResponse->headers->get('Cache-Control'));
            $this->assertStringContainsString('private', (string) $listResponse->headers->get('Cache-Control'));
            $this->assertStringContainsString('no-store', (string) $detailResponse->headers->get('Cache-Control'));
            $this->assertStringContainsString('private', (string) $detailResponse->headers->get('Cache-Control'));
        } else {
            $listResponse->assertJsonMissingPath('data.0.jawaban_benar')
                ->assertJsonMissingPath('data.0.created_at')
                ->assertJsonMissingPath('data.0.updated_at');
            $detailResponse->assertJsonMissingPath('data.jawaban_benar')
                ->assertJsonMissingPath('data.created_at')
                ->assertJsonMissingPath('data.updated_at');
        }
    }

    #[TestWith(['staging'])]
    #[TestWith(['production'])]
    public function test_legacy_public_endpoints_remain_keyless_in_non_local_even_for_authenticated_admin(
        string $environment,
    ): void {
        $card = $this->createSampleCard();
        $this->app->detectEnvironment(static fn (): string => $environment);
        config(['cranial_game.expose_legacy_card_keys' => true]);

        $this->actingAsAdmin()->getJson('/api/cards')
            ->assertOk()
            ->assertJsonMissingPath('data.0.jawaban_benar')
            ->assertJsonMissingPath('data.0.created_at')
            ->assertJsonMissingPath('data.0.updated_at');

        $this->actingAsAdmin()->getJson("/api/cards/{$card->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.jawaban_benar')
            ->assertJsonMissingPath('data.created_at')
            ->assertJsonMissingPath('data.updated_at');

        $this->actingAsAdmin()->getJson('/api/v2/cards')
            ->assertOk()
            ->assertJsonMissingPath('data.0.jawaban_benar');

        $export = $this->actingAsAdmin()->getJson('/api/admin/cards')
            ->assertOk()
            ->assertJsonPath('data.0.jawaban_benar', 'Olfactory')
            ->assertHeader('Pragma', 'no-cache');
        $this->assertStringContainsString('no-store', (string) $export->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $export->headers->get('Cache-Control'));
    }

    public function test_admin_cards_export_requires_admin_and_sets_no_store_headers(): void
    {
        Storage::fake('public');
        $this->createSampleCard();
        config(['cranial_game.admin_emails' => ['admin@cranial.test']]);
        $nonAdmin = User::factory()->create(['email' => 'player@cranial.test']);

        $this->getJson('/api/admin/cards')->assertUnauthorized();
        $this->actingAs($nonAdmin, 'web')->getJson('/api/admin/cards')->assertForbidden();

        $response = $this->actingAsAdmin()->getJson('/api/admin/cards')
            ->assertOk()
            ->assertJsonPath('data.0.jawaban_benar', 'Olfactory')
            ->assertHeader('Pragma', 'no-cache');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    #[TestWith(['local', false, false])]
    #[TestWith(['local', true, true])]
    #[TestWith(['staging', false, false])]
    #[TestWith(['staging', true, false])]
    #[TestWith(['production', true, false])]
    #[TestWith(['production', false, false])]
    public function test_legacy_key_policy_requires_both_local_env_and_explicit_flag(
        string $environment,
        bool $flag,
        bool $expected,
    ): void {
        $this->app->detectEnvironment(static fn (): string => $environment);
        config(['cranial_game.expose_legacy_card_keys' => $flag]);

        $this->assertSame($expected, CardApiController::shouldExposeLegacyCardKeys());
    }

    public function test_admin_api_enforces_csrf_token_when_testing_bypass_is_disabled(): void
    {
        $this->app->bind(PreventRequestForgery::class, static fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $this->actingAsAdmin()
            ->postJson('/api/materials', [
                'name' => 'Tes CSRF',
                'category' => 'Korteks',
                'card_set' => '6 & 12',
                'description' => 'Harus ditolak tanpa token CSRF.',
            ])
            ->assertStatus(419);

        $this->actingAsAdmin()
            ->withSession(['_token' => 'csrf-valid-token'])
            ->withHeader('X-CSRF-TOKEN', 'csrf-valid-token')
            ->postJson('/api/materials', [
                'name' => 'Tes CSRF',
                'category' => 'Korteks',
                'card_set' => '6 & 12',
                'description' => 'Harus lolos dengan token CSRF valid.',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('brain_materials', ['name' => 'Tes CSRF']);
    }
}
