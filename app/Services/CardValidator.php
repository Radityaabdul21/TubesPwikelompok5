<?php

namespace App\Services;

use App\Http\Controllers\Admin\QuizQuestionController;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CardValidator
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     kode_saraf: string,
     *     nama_saraf: string,
     *     pertanyaan: string,
     *     pilihan_a: ?string,
     *     pilihan_b: ?string,
     *     pilihan_c: ?string,
     *     pilihan_d: ?string,
     *     jawaban_benar: string,
     *     poin: int
     * }
     *
     * @throws ValidationException
     */
    public function validateComplete(array $data): array
    {
        $normalized = [
            'kode_saraf' => is_string($data['kode_saraf'] ?? null) ? trim($data['kode_saraf']) : ($data['kode_saraf'] ?? null),
            'nama_saraf' => is_string($data['nama_saraf'] ?? null) ? trim($data['nama_saraf']) : ($data['nama_saraf'] ?? null),
            'pertanyaan' => is_string($data['pertanyaan'] ?? null) ? trim($data['pertanyaan']) : ($data['pertanyaan'] ?? null),
            'pilihan_a' => $this->normalizeOptionalString($data['pilihan_a'] ?? null),
            'pilihan_b' => $this->normalizeOptionalString($data['pilihan_b'] ?? null),
            'pilihan_c' => $this->normalizeOptionalString($data['pilihan_c'] ?? null),
            'pilihan_d' => $this->normalizeOptionalString($data['pilihan_d'] ?? null),
            'jawaban_benar' => is_string($data['jawaban_benar'] ?? null) ? trim($data['jawaban_benar']) : ($data['jawaban_benar'] ?? null),
            'poin' => $data['poin'] ?? null,
        ];

        $validator = Validator::make($normalized, [
            'kode_saraf' => ['required', 'string', Rule::in(array_keys(QuizQuestionController::CRANIAL_NERVES))],
            'nama_saraf' => ['required', 'string', Rule::in(array_values(QuizQuestionController::CRANIAL_NERVES))],
            'pertanyaan' => ['required', 'string', 'max:6000'],
            'pilihan_a' => ['nullable', 'string', 'max:255'],
            'pilihan_b' => ['nullable', 'string', 'max:255'],
            'pilihan_c' => ['nullable', 'string', 'max:255'],
            'pilihan_d' => ['nullable', 'string', 'max:255'],
            'jawaban_benar' => ['required', 'string', 'max:255'],
            'poin' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        $validator->after(function ($validator) use ($normalized): void {
            // 1. Cek pasangan kode_saraf <-> nama_saraf
            $expectedName = is_string($normalized['kode_saraf'])
                ? (QuizQuestionController::CRANIAL_NERVES[$normalized['kode_saraf']] ?? null)
                : null;
            if ($expectedName !== null && $normalized['nama_saraf'] !== $expectedName) {
                $validator->errors()->add('nama_saraf', 'Nama saraf tidak cocok dengan kode saraf yang dipilih.');
            }

            // 2. Kumpulkan opsi non-kosong
            $options = array_values(array_filter([
                $normalized['pilihan_a'],
                $normalized['pilihan_b'],
                $normalized['pilihan_c'],
                $normalized['pilihan_d'],
            ], static fn (?string $v): bool => $v !== null));

            if (count($options) < 2) {
                $validator->errors()->add('pilihan_a', 'Minimal 2 pilihan jawaban yang tidak kosong diperlukan.');
            }

            if (count($options) !== count(array_unique($options))) {
                $validator->errors()->add('pilihan_a', 'Pilihan jawaban tidak boleh duplikat.');
            }

            // 3. Cek jawaban_benar cocok tepat 1 opsi
            $matches = array_filter(
                $options,
                static fn (string $option): bool => $option === $normalized['jawaban_benar'],
            );
            if (is_string($normalized['jawaban_benar']) && count($matches) !== 1) {
                $validator->errors()->add('jawaban_benar', 'Jawaban benar harus cocok dengan tepat satu pilihan yang tersedia.');
            }
        });

        /** @var array<string, mixed> $validated */
        $validated = $validator->validate();

        return [
            'kode_saraf' => (string) $validated['kode_saraf'],
            'nama_saraf' => (string) $validated['nama_saraf'],
            'pertanyaan' => (string) $validated['pertanyaan'],
            'pilihan_a' => $validated['pilihan_a'],
            'pilihan_b' => $validated['pilihan_b'],
            'pilihan_c' => $validated['pilihan_c'],
            'pilihan_d' => $validated['pilihan_d'],
            'jawaban_benar' => (string) $validated['jawaban_benar'],
            'poin' => (int) $validated['poin'],
        ];
    }

    private function normalizeOptionalString(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
