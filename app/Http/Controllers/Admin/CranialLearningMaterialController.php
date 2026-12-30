<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CranialLearningCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CranialLearningMaterialController extends Controller
{
    public function update(Request $request, string $nerve, CranialLearningCatalog $catalog): RedirectResponse
    {
        abort_unless(config("cranial_learning.$nerve") !== null, 404);
        abort_unless($catalog->canEdit(), 503, 'Penyimpanan materi belum aktif.');

        $destination = route('admin').'#materi-'.$nerve;
        $fields = $request->only(['function', 'explanation']);
        $validator = Validator::make($fields, [
            'function' => ['required', 'string', 'max:2000'],
            'explanation' => ['present', 'nullable', 'string', 'max:4000'],
        ], [
            'function.required' => 'Fungsi wajib diisi.',
            'function.string' => 'Fungsi harus berupa teks.',
            'function.max' => 'Fungsi maksimal 2.000 karakter.',
            'explanation.string' => 'Pengertian tambahan harus berupa teks.',
            'explanation.max' => 'Pengertian tambahan maksimal 4.000 karakter.',
        ]);

        if ($validator->fails()) {
            return redirect()->to($destination)
                ->withErrors($validator, 'material-'.$nerve)
                ->withInput(array_filter($fields, is_string(...)));
        }

        DB::table(CranialLearningCatalog::TABLE)->upsert([
            ['nerve_number' => $nerve] + $validator->validated(),
        ], ['nerve_number'], ['function', 'explanation']);

        return redirect()->to($destination)->with('material_success', 'Materi berhasil disimpan.');
    }
}
