<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Services\CardValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CardApiController extends Controller
{
    public function index(): JsonResponse
    {
        $cards = Card::query()->orderBy('id')->get();

        if (self::shouldExposeLegacyCardKeys()) {
            return response()
                ->json([
                    'status' => 'success',
                    'data' => $cards,
                ], 200)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
                ->header('Pragma', 'no-cache');
        }

        return response()->json([
            'status' => 'success',
            'data' => $cards->map(fn (Card $card): array => $this->formatPublicCard($card))->all(),
        ], 200);
    }

    public function publicIndex(): JsonResponse
    {
        $cards = Card::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Card $card): array => $this->formatPublicCard($card))
            ->all();

        return response()->json([
            'status' => 'success',
            'data' => $cards,
        ], 200);
    }

    public function adminExport(): JsonResponse
    {
        $cards = Card::query()
            ->orderBy('id')
            ->get()
            ->map(static fn (Card $card): array => [
                'id' => $card->id,
                'kode_saraf' => $card->kode_saraf,
                'nama_saraf' => $card->nama_saraf,
                'pertanyaan' => $card->pertanyaan,
                'pilihan_a' => $card->pilihan_a,
                'pilihan_b' => $card->pilihan_b,
                'pilihan_c' => $card->pilihan_c,
                'pilihan_d' => $card->pilihan_d,
                'jawaban_benar' => $card->jawaban_benar,
                'poin' => (int) $card->poin,
                'created_at' => $card->created_at?->toISOString(),
                'updated_at' => $card->updated_at?->toISOString(),
            ])
            ->all();

        return response()
            ->json([
                'status' => 'success',
                'data' => $cards,
            ], 200)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('Pragma', 'no-cache');
    }

    /**
     * Explicit allowlist DTO for public card endpoints (excludes jawaban_benar and internal fields).
     *
     * @return array{
     *     id: int,
     *     kode_saraf: string,
     *     nama_saraf: string,
     *     pertanyaan: string,
     *     pilihan_a: ?string,
     *     pilihan_b: ?string,
     *     pilihan_c: ?string,
     *     pilihan_d: ?string,
     *     poin: int
     * }
     */
    private function formatPublicCard(Card $card): array
    {
        return [
            'id' => $card->id,
            'kode_saraf' => $card->kode_saraf,
            'nama_saraf' => $card->nama_saraf,
            'pertanyaan' => $card->pertanyaan,
            'pilihan_a' => $card->pilihan_a,
            'pilihan_b' => $card->pilihan_b,
            'pilihan_c' => $card->pilihan_c,
            'pilihan_d' => $card->pilihan_d,
            'poin' => (int) $card->poin,
        ];
    }

    /**
     * Policy guard for legacy GET /api/cards and GET /api/cards/{card}.
     * Requires BOTH a local environment AND the explicit config flag.
     * Staging and production never expose public answer keys, even to authenticated admins.
     */
    public static function shouldExposeLegacyCardKeys(): bool
    {
        return app()->isLocal() && config('cranial_game.expose_legacy_card_keys') === true;
    }

    public function store(Request $request, CardValidator $cardValidator): JsonResponse
    {
        $validated = $cardValidator->validateComplete($request->all());

        $card = Card::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Kartu berhasil ditambahkan',
            'data' => $card,
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $card = Card::find($id);
        if (! $card) {
            return response()->json(['status' => 'error', 'message' => 'Kartu tidak ditemukan'], 404);
        }

        if (self::shouldExposeLegacyCardKeys()) {
            return response()
                ->json(['status' => 'success', 'data' => $card], 200)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
                ->header('Pragma', 'no-cache');
        }

        return response()->json(['status' => 'success', 'data' => $this->formatPublicCard($card)], 200);
    }

    public function update(Request $request, string $id, CardValidator $cardValidator): JsonResponse
    {
        $card = Card::find($id);
        if (! $card) {
            return response()->json(['status' => 'error', 'message' => 'Kartu tidak ditemukan'], 404);
        }

        $merged = array_merge([
            'kode_saraf' => $card->kode_saraf,
            'nama_saraf' => $card->nama_saraf,
            'pertanyaan' => $card->pertanyaan,
            'pilihan_a' => $card->pilihan_a,
            'pilihan_b' => $card->pilihan_b,
            'pilihan_c' => $card->pilihan_c,
            'pilihan_d' => $card->pilihan_d,
            'jawaban_benar' => $card->jawaban_benar,
            'poin' => $card->poin,
        ], $request->only([
            'kode_saraf', 'nama_saraf', 'pertanyaan',
            'pilihan_a', 'pilihan_b', 'pilihan_c', 'pilihan_d',
            'jawaban_benar', 'poin',
        ]));

        $validated = $cardValidator->validateComplete($merged);
        $card->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Kartu berhasil diupdate',
            'data' => $card->refresh(),
        ], 200);
    }

    public function destroy(string $id): JsonResponse
    {
        $card = Card::find($id);
        if (! $card) {
            return response()->json(['status' => 'error', 'message' => 'Kartu tidak ditemukan'], 404);
        }

        $card->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Kartu berhasil dihapus',
        ], 200);
    }
}
