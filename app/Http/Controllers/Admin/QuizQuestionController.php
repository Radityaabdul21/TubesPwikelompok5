<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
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

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_saraf' => ['required', 'string', Rule::in(array_values(self::CRANIAL_NERVES))],
            'pertanyaan' => ['required', 'string'],
            'pilihan_a' => ['required', 'string', 'max:255'],
            'pilihan_b' => ['required', 'string', 'max:255'],
            'pilihan_c' => ['required', 'string', 'max:255'],
            'pilihan_d' => ['required', 'string', 'max:255'],
            'jawaban_benar' => ['required', Rule::in(['a', 'b', 'c', 'd'])],
            'poin' => ['required', 'integer', 'min:0'],
        ]);

        $validated['kode_saraf'] = array_search($validated['nama_saraf'], self::CRANIAL_NERVES, true);

        $answerField = 'pilihan_'.$validated['jawaban_benar'];
        $validated['jawaban_benar'] = $validated[$answerField];

        Card::create($validated);

        return redirect()
            ->to(route('admin').'#soal')
            ->with('success', 'Soal kuis berhasil ditambahkan.');
    }
}
