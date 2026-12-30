<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class CranialLearningMaterialController extends Controller
{
    public function update(Request $request, string $nerve): RedirectResponse
    {
        abort_unless(config("cranial_learning.$nerve") !== null, 404);
        abort_unless(Schema::hasTable('cranial_learning_notes'), 503, 'Penyimpanan pengertian tambahan belum aktif.');

        $destination = route('admin').'#materi-'.$nerve;
        $validator = Validator::make($request->only('explanation'), [
            'explanation' => ['present', 'nullable', 'string', 'max:4000'],
        ], [
            'explanation.string' => 'Pengertian tambahan harus berupa teks.',
            'explanation.max' => 'Pengertian tambahan maksimal 4.000 karakter.',
        ]);

        if ($validator->fails()) {
            return redirect()->to($destination)
                ->withErrors($validator, 'material-'.$nerve)
                ->withInput(is_string($request->input('explanation')) ? $request->only('explanation') : []);
        }

        $data = $validator->validated();
        DB::table('cranial_learning_notes')->upsert([
            ['nerve_number' => $nerve, 'explanation' => $data['explanation']],
        ], ['nerve_number'], ['explanation']);

        return redirect()->to($destination)->with('material_success', 'Pengertian tambahan berhasil disimpan.');
    }
}
