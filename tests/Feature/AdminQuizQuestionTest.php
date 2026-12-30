<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminQuizQuestionTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): self
    {
        config(['cranial_game.admin_emails' => ['admin@cranial.test']]);
        $admin = User::query()->where('email', 'admin@cranial.test')->first()
            ?? User::factory()->create(['email' => 'admin@cranial.test']);

        return $this->actingAs($admin, 'web');
    }

    public function test_admin_page_displays_the_quiz_question_form_and_saved_questions(): void
    {
        Card::create(array_merge($this->validQuestionPayload(), ['jawaban_benar' => 'Olfactory']));

        $this->actingAsAdmin()->get('/admin')
            ->assertOk()
            ->assertSee('Bank Soal Kuis')
            ->assertSee('Tambah Soal')
            ->assertSee('Saraf kranial apa yang berfungsi untuk penciuman?')
            ->assertSee('Olfactory');
    }

    public function test_admin_can_create_a_quiz_question_and_persist_the_selected_answer(): void
    {
        $this->actingAsAdmin()->post('/admin/questions', $this->validQuestionPayload())
            ->assertRedirect(route('admin').'#soal')
            ->assertSessionHas('success', 'Soal kuis berhasil ditambahkan.');

        $this->assertDatabaseHas('cards', [
            'kode_saraf' => 'CN I',
            'nama_saraf' => 'Olfactory',
            'pertanyaan' => 'Saraf kranial apa yang berfungsi untuk penciuman?',
            'jawaban_benar' => 'Olfactory',
            'poin' => 10,
        ]);
    }

    public function test_admin_question_creation_rejects_missing_options_and_invalid_answers(): void
    {
        $payload = $this->validQuestionPayload();
        unset($payload['pilihan_d']);
        $payload['jawaban_benar'] = 'z';

        $this->actingAsAdmin()->from('/admin#soal')
            ->post('/admin/questions', $payload)
            ->assertRedirect('/admin#soal')
            ->assertSessionHasErrors(['pilihan_d', 'jawaban_benar']);

        $this->assertDatabaseCount('cards', 0);
    }

    public function test_admin_question_creation_rejects_unknown_cranial_nerve_and_derives_code(): void
    {
        $invalid = $this->validQuestionPayload();
        $invalid['nama_saraf'] = 'Saraf Tidak Valid';

        $this->actingAsAdmin()->from('/admin#soal')
            ->post('/admin/questions', $invalid)
            ->assertRedirect('/admin#soal')
            ->assertSessionHasErrors(['nama_saraf']);

        $payload = $this->validQuestionPayload();
        $payload['kode_saraf'] = 'CN I';
        $payload['nama_saraf'] = 'Vagus';

        $this->actingAsAdmin()->post('/admin/questions', $payload)
            ->assertRedirect(route('admin').'#soal');

        $this->assertDatabaseHas('cards', [
            'kode_saraf' => 'CN X',
            'nama_saraf' => 'Vagus',
        ]);
    }

    public function test_admin_page_escapes_question_text_from_the_database(): void
    {
        Card::create(array_merge($this->validQuestionPayload(), [
            'pertanyaan' => '<script>alert("quiz")</script>',
            'jawaban_benar' => 'Olfactory',
        ]));

        $this->actingAsAdmin()->get('/admin')
            ->assertOk()
            ->assertDontSee('<script>alert("quiz")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;quiz&quot;)&lt;/script&gt;', false);
    }

    public function test_edit_form_loads_existing_values_and_selected_answer_safely(): void
    {
        $card = Card::create(array_merge($this->validQuestionPayload(), [
            'pertanyaan' => '<script>alert("edit")</script>',
            'jawaban_benar' => 'Olfactory',
        ]));

        $this->actingAsAdmin()->get('/admin?edit_question='.$card->id)
            ->assertOk()
            ->assertSee('Edit Soal #'.$card->id)
            ->assertSee('Simpan Perubahan')
            ->assertSee('Batal Edit')
            ->assertSee('action="'.route('admin.questions.update', $card).'"', false)
            ->assertSee('value="b" selected', false)
            ->assertSee('value="Olfactory"', false)
            ->assertDontSee('<script>alert("edit")</script>', false);
    }

    public function test_admin_updates_only_the_selected_question_with_derived_code_and_answer_text(): void
    {
        $card = Card::create(array_merge($this->validQuestionPayload(), ['jawaban_benar' => 'Olfactory']));
        $other = Card::create(array_merge($this->validQuestionPayload(), ['jawaban_benar' => 'Olfactory']));
        $payload = array_merge($this->validQuestionPayload(), [
            'nama_saraf' => 'Vagus', 'kode_saraf' => 'CN I',
            'pertanyaan' => 'Pertanyaan yang diperbarui', 'jawaban_benar' => 'd', 'poin' => 30,
            'id' => $other->id,
        ]);

        $this->actingAsAdmin()->put(route('admin.questions.update', $card), $payload)
            ->assertRedirect(route('admin').'#soal')
            ->assertSessionHas('success', 'Soal kuis berhasil diperbarui.');

        $this->assertDatabaseHas('cards', [
            'id' => $card->id, 'kode_saraf' => 'CN X', 'nama_saraf' => 'Vagus',
            'pertanyaan' => 'Pertanyaan yang diperbarui', 'jawaban_benar' => 'Vagus', 'poin' => 30,
        ]);
        $this->assertSame('Saraf kranial apa yang berfungsi untuk penciuman?', $other->fresh()->pertanyaan);
        $this->assertDatabaseCount('cards', 2);
    }

    public function test_existing_two_option_question_can_be_edited_without_fabricating_extra_options(): void
    {
        $card = Card::create(array_merge($this->validQuestionPayload(), [
            'jawaban_benar' => 'Olfactory', 'pilihan_c' => null, 'pilihan_d' => null,
        ]));
        $payload = $this->validQuestionPayload();
        unset($payload['pilihan_c'], $payload['pilihan_d']);

        $this->actingAsAdmin()->put(route('admin.questions.update', $card), $payload)
            ->assertRedirect(route('admin').'#soal')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cards', [
            'id' => $card->id, 'pilihan_c' => null, 'pilihan_d' => null, 'jawaban_benar' => 'Olfactory',
        ]);
    }

    public function test_invalid_edit_preserves_saved_question_and_returns_input_for_correction(): void
    {
        $card = Card::create(array_merge($this->validQuestionPayload(), ['jawaban_benar' => 'Olfactory']));
        $before = $card->fresh()->getAttributes();
        $editUrl = route('admin', ['edit_question' => $card->id]);
        $payload = array_merge($this->validQuestionPayload(), ['poin' => 0, 'jawaban_benar' => 'z']);

        $this->actingAsAdmin()->from($editUrl)->put(route('admin.questions.update', $card), $payload)
            ->assertRedirect($editUrl)->assertSessionHasErrors(['poin', 'jawaban_benar'])
            ->assertSessionHasInput('poin', 0);
        $this->assertSame($before, $card->fresh()->getAttributes());

        $payload = array_merge($this->validQuestionPayload(), ['pilihan_b' => 'Optic']);
        $this->from($editUrl)->put(route('admin.questions.update', $card), $payload)
            ->assertRedirect($editUrl)->assertSessionHasErrors('pilihan_a');
        $this->assertSame($before, $card->fresh()->getAttributes());

        $payload = array_merge($this->validQuestionPayload(), ['pilihan_b' => '', 'pilihan_c' => '', 'pilihan_d' => '']);
        $this->from($editUrl)->put(route('admin.questions.update', $card), $payload)
            ->assertRedirect($editUrl)->assertSessionHasErrors(['pilihan_a', 'jawaban_benar']);
        $this->assertSame($before, $card->fresh()->getAttributes());
    }

    public function test_admin_deletes_only_selected_question_and_missing_targets_return_404(): void
    {
        $card = Card::create(array_merge($this->validQuestionPayload(), ['jawaban_benar' => 'Olfactory']));
        $other = Card::create(array_merge($this->validQuestionPayload(), ['jawaban_benar' => 'Olfactory']));

        $this->actingAsAdmin()->delete(route('admin.questions.destroy', $card))
            ->assertRedirect(route('admin').'#soal')
            ->assertSessionHas('success', 'Soal kuis berhasil dihapus.');
        $this->assertDatabaseMissing('cards', ['id' => $card->id]);
        $this->assertDatabaseHas('cards', ['id' => $other->id]);
        $this->delete(route('admin.questions.destroy', $card))->assertNotFound();
        $this->put(route('admin.questions.update', $card), $this->validQuestionPayload())->assertNotFound();
        $this->get('/admin?edit_question='.$card->id)->assertNotFound();
        $this->get('/admin/questions/'.$other->id)->assertMethodNotAllowed();
        $this->assertDatabaseCount('cards', 1);
    }

    public function test_guest_and_non_admin_cannot_edit_or_delete_questions(): void
    {
        $card = Card::create(array_merge($this->validQuestionPayload(), ['jawaban_benar' => 'Olfactory']));
        $this->get('/admin?edit_question='.$card->id)->assertRedirect(route('admin.login'));
        $this->put(route('admin.questions.update', $card), $this->validQuestionPayload())->assertRedirect(route('admin.login'));
        $this->delete(route('admin.questions.destroy', $card))->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create())->get('/admin?edit_question='.$card->id)->assertForbidden();
        $this->put(route('admin.questions.update', $card), $this->validQuestionPayload())->assertForbidden();
        $this->delete(route('admin.questions.destroy', $card))->assertForbidden();
        $this->assertDatabaseHas('cards', ['id' => $card->id, 'jawaban_benar' => 'Olfactory']);
    }

    public function test_edit_and_delete_require_csrf_tokens(): void
    {
        $this->app->bind(PreventRequestForgery::class, static fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $card = Card::create(array_merge($this->validQuestionPayload(), ['jawaban_benar' => 'Olfactory']));

        $this->actingAsAdmin()->put(route('admin.questions.update', $card), $this->validQuestionPayload())->assertStatus(419);
        $this->delete(route('admin.questions.destroy', $card))->assertStatus(419);
        $this->assertDatabaseHas('cards', ['id' => $card->id]);

        $this->withSession(['_token' => 'valid-admin-csrf'])->withHeader('X-CSRF-TOKEN', 'valid-admin-csrf')
            ->put(route('admin.questions.update', $card), $this->validQuestionPayload())
            ->assertRedirect(route('admin').'#soal');
        $this->delete(route('admin.questions.destroy', $card))->assertRedirect(route('admin').'#soal');
        $this->assertDatabaseMissing('cards', ['id' => $card->id]);
    }

    public function test_question_pagination_keeps_older_questions_accessible_with_edit_and_delete_actions(): void
    {
        $this->freezeTime();
        for ($i = 1; $i <= 21; $i++) {
            $card = Card::create(array_merge($this->validQuestionPayload(), ['jawaban_benar' => 'Olfactory']));
        }

        $this->actingAsAdmin()->get('/admin')->assertOk()
            ->assertViewHas('questions', fn ($questions) => $questions->total() === 21 && $questions->count() === 20)
            ->assertSee('aria-label="Edit soal '.$card->id.'"', false)
            ->assertSee('data-delete-question="'.$card->id.'"', false);
        $this->get('/admin?questions_page=2')->assertOk()
            ->assertViewHas('questions', fn ($questions) => $questions->count() === 1)
            ->assertSee('aria-label="Edit soal 1"', false);
    }

    /**
     * @return array<string, string|int>
     */
    private function validQuestionPayload(): array
    {
        return [
            'kode_saraf' => 'CN I',
            'nama_saraf' => 'Olfactory',
            'pertanyaan' => 'Saraf kranial apa yang berfungsi untuk penciuman?',
            'pilihan_a' => 'Optic',
            'pilihan_b' => 'Olfactory',
            'pilihan_c' => 'Facial',
            'pilihan_d' => 'Vagus',
            'jawaban_benar' => 'b',
            'poin' => 10,
        ];
    }
}
