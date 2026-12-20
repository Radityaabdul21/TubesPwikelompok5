<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BrainMaterial;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BrainMaterialApiController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => BrainMaterial::query()->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:brain_materials,name'],
            'category' => ['required', 'string', 'max:255'],
            'card_set' => ['required', 'string', 'max:20'],
            'description' => ['required', 'string'],
        ]);

        $material = BrainMaterial::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Materi berhasil ditambahkan',
            'data' => $material,
        ], 201);
    }

    public function show(BrainMaterial $material)
    {
        return response()->json([
            'status' => 'success',
            'data' => $material,
        ]);
    }

    public function update(Request $request, BrainMaterial $material)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('brain_materials', 'name')->ignore($material->id)],
            'category' => ['sometimes', 'required', 'string', 'max:255'],
            'card_set' => ['sometimes', 'required', 'string', 'max:20'],
            'description' => ['sometimes', 'required', 'string'],
        ]);

        $material->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Materi berhasil diperbarui',
            'data' => $material->refresh(),
        ]);
    }

    public function destroy(BrainMaterial $material)
    {
        $material->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Materi berhasil dihapus',
        ]);
    }
}
