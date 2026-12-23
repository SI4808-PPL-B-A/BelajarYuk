<?php

namespace App\Http\Requests;

use App\Http\Controllers\SoalController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SaveBankSoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public static function validasi(Request $request): array
    {
        return $request->validate(self::aturan(), self::pesan());
    }

    public static function aturan(): array
    {
        $aturanMapel = ['required', 'integer', 'min:1'];
        if (Schema::hasTable('mata_pelajaran') && DB::table('mata_pelajaran')->exists()) {
            $aturanMapel[] = 'exists:mata_pelajaran,id_mapel';
        }

        return [
            'nama' => ['required', 'string', 'max:255'],
            'id_mapel' => $aturanMapel,
            'tingkat_kesulitan' => ['required', Rule::in(array_keys(SoalController::TINGKAT_KESULITAN))],
            'jenjang' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }

    public static function pesan(): array
    {
        return [
            'nama.required' => 'Nama bank soal wajib diisi.',
            'id_mapel.required' => 'Mata pelajaran wajib dipilih.',
            'tingkat_kesulitan.required' => 'Tingkat kesulitan wajib dipilih.',
            'jenjang.required' => 'Jenjang pendidikan wajib dipilih.',
        ];
    }
}
