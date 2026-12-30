<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Services\CardValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QuizQuestionController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const CRANIAL_NERVES = [
        'CN I' => 'Olfactory',
        'CN II' => 'Optic',
        'CN III' => 'Oculomotor',
        'CN IV' => 'Trochlear',
        'CN V' => 'Trigeminal',
        'CN VI' => 'Abducens',
        'CN VII' => 'Facial',
        'CN VIII' => 'Vestibulocochlear',
        'CN IX' => 'Glossopharyngeal',
        'CN X' => 'Vagus',
        'CN XI' => 'Accessory',
        'CN XII' => 'Hypoglossal',
    ];

    public function store(Request $request, CardValidator $cardValidator): RedirectResponse
    {
        Card::create($this->validatedQuestion($request, $cardValidator, true));

        return redirect()
            ->to(route('admin').'#soal')
            ->with('success', 'Soal kuis berhasil ditambahkan.');
    }

    public function update(Request $request, Card $question, CardValidator $cardValidator): RedirectResponse
    {
        $question->update($this->validatedQuestion($request, $cardValidator, false));

        return redirect()
            ->to(route('admin').'#soal')
            ->with('success', 'Soal kuis berhasil diperbarui.');
    }

    public function destroy(Card $question): RedirectResponse
    {
        $question->delete();

        return redirect()
            ->to(route('admin').'#soal')
            ->with('success', 'Soal kuis berhasil dihapus.');
    }

    /** @return array<string, string|int|null> */
    private function validatedQuestion(Request $request, CardValidator $cardValidator, bool $requireAllOptions): array
    {
        $optionPresence = $requireAllOptions ? 'required' : 'nullable';
        $input = $request->validate([
            'nama_saraf' => ['required', 'string', Rule::in(array_values(self::CRANIAL_NERVES))],
            'pertanyaan' => ['required', 'string', 'max:6000'],
            'pilihan_a' => [$optionPresence, 'string', 'max:255'],
            'pilihan_b' => [$optionPresence, 'string', 'max:255'],
            'pilihan_c' => [$optionPresence, 'string', 'max:255'],
            'pilihan_d' => [$optionPresence, 'string', 'max:255'],
            'jawaban_benar' => ['required', 'string', Rule::in(['a', 'b', 'c', 'd'])],
            'poin' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        $answerField = 'pilihan_'.$input['jawaban_benar'];

        return $cardValidator->validateComplete([
            'kode_saraf' => array_search($input['nama_saraf'], self::CRANIAL_NERVES, true),
            'nama_saraf' => $input['nama_saraf'],
            'pertanyaan' => $input['pertanyaan'],
            'pilihan_a' => $input['pilihan_a'] ?? null,
            'pilihan_b' => $input['pilihan_b'] ?? null,
            'pilihan_c' => $input['pilihan_c'] ?? null,
            'pilihan_d' => $input['pilihan_d'] ?? null,
            'jawaban_benar' => $input[$answerField] ?? null,
            'poin' => $input['poin'],
        ]);
    }
}
