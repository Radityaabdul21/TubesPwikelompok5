<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Card;
use Illuminate\Http\Request;

class CardApiController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => Card::all()
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_saraf' => 'required|string',
            'nama_saraf' => 'required|string',
            'pertanyaan' => 'required|string',
            'pilihan_a' => 'nullable|string',
            'pilihan_b' => 'nullable|string',
            'pilihan_c' => 'nullable|string',
            'pilihan_d' => 'nullable|string',
            'jawaban_benar' => 'required|string',
            'poin' => 'required|integer',
        ]);

        $card = Card::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Kartu berhasil ditambahkan',
            'data' => $card
        ], 201);
    }

    public function show($id)
    {
        $card = Card::find($id);
        if (!$card) {
            return response()->json(['status' => 'error', 'message' => 'Kartu tidak ditemukan'], 404);
        }
        return response()->json(['status' => 'success', 'data' => $card], 200);
    }

    public function update(Request $request, $id)
    {
        $card = Card::find($id);
        if (!$card) {
            return response()->json(['status' => 'error', 'message' => 'Kartu tidak ditemukan'], 404);
        }

        $validated = $request->validate([
            'kode_saraf' => 'sometimes|required|string',
            'nama_saraf' => 'sometimes|required|string',
            'pertanyaan' => 'sometimes|required|string',
            'pilihan_a' => 'nullable|string',
            'pilihan_b' => 'nullable|string',
            'pilihan_c' => 'nullable|string',
            'pilihan_d' => 'nullable|string',
            'jawaban_benar' => 'sometimes|required|string',
            'poin' => 'sometimes|required|integer',
        ]);

        $card->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Kartu berhasil diupdate',
            'data' => $card
        ], 200);
    }

    public function destroy($id)
    {
        $card = Card::find($id);
        if (!$card) {
            return response()->json(['status' => 'error', 'message' => 'Kartu tidak ditemukan'], 404);
        }

        $card->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Kartu berhasil dihapus'
        ], 200);
    }
}
