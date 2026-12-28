<?php

namespace Tests\Feature;

use App\Models\Card;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminQuizQuestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_page_displays_the_quiz_question_form_and_saved_questions(): void
    {
        Card::create(array_merge($this->validQuestionPayload(), ['jawaban_benar' => 'Olfactory']));

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Bank Soal Kuis')
            ->assertSee('Tambah Soal')
            ->assertSee('Saraf kranial apa yang berfungsi untuk penciuman?')
            ->assertSee('Olfactory');
    }

    public function test_admin_can_create_a_quiz_question_and_persist_the_selected_answer(): void
    {
        $this->post('/admin/questions', $this->validQuestionPayload())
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

        $this->from('/admin#soal')
            ->post('/admin/questions', $payload)
            ->assertRedirect('/admin#soal')
            ->assertSessionHasErrors(['pilihan_d', 'jawaban_benar']);

        $this->assertDatabaseCount('cards', 0);
    }

    public function test_admin_question_creation_rejects_unknown_cranial_nerve_and_derives_code(): void
    {
        $invalid = $this->validQuestionPayload();
        $invalid['nama_saraf'] = 'Saraf Tidak Valid';

        $this->from('/admin#soal')
            ->post('/admin/questions', $invalid)
            ->assertRedirect('/admin#soal')
            ->assertSessionHasErrors(['nama_saraf']);

        $payload = $this->validQuestionPayload();
        $payload['kode_saraf'] = 'CN I';
        $payload['nama_saraf'] = 'Vagus';

        $this->post('/admin/questions', $payload)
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

        $this->get('/admin')
            ->assertOk()
            ->assertDontSee('<script>alert("quiz")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;quiz&quot;)&lt;/script&gt;', false);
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
