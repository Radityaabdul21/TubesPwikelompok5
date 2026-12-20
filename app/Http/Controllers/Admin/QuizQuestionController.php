<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QuizQuestionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_saraf' => ['required', 'string', 'max:255'],
            'nama_saraf' => ['required', 'string', 'max:255'],
            'pertanyaan' => ['required', 'string'],
            'pilihan_a' => ['required', 'string', 'max:255'],
            'pilihan_b' => ['required', 'string', 'max:255'],
            'pilihan_c' => ['required', 'string', 'max:255'],
            'pilihan_d' => ['required', 'string', 'max:255'],
            'jawaban_benar' => ['required', Rule::in(['a', 'b', 'c', 'd'])],
            'poin' => ['required', 'integer', 'min:0'],
        ]);

        $answerField = 'pilihan_'.$validated['jawaban_benar'];
        $validated['jawaban_benar'] = $validated[$answerField];

        Card::create($validated);

        return redirect()
            ->to(route('admin').'#soal')
            ->with('success', 'Soal kuis berhasil ditambahkan.');
    }
}
