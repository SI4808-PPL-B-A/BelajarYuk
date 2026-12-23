<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SaveBabRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public static function validasiTambah(Request $request, ?int $idMapel = null): array
    {
        self::rapikanJudul($request);

        return $request->validate([
            'id_mapel' => self::aturanMapel($idMapel === null),
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ], self::pesan());
    }

    public static function validasiUbah(Request $request): array
    {
        self::rapikanJudul($request);

        return $request->validate([
            'id_mapel' => self::aturanMapel(false),
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1'],
        ], self::pesan());
    }

    private static function aturanMapel(bool $wajib): array
    {
        $aturan = [$wajib ? 'required' : 'nullable', 'integer', 'min:1'];
        if (Schema::hasTable('mata_pelajaran') && DB::table('mata_pelajaran')->exists()) {
            $aturan[] = 'exists:mata_pelajaran,id_mapel';
        }

        return $aturan;
    }

    private static function rapikanJudul(Request $request): void
    {
        if (is_string($request->input('judul'))) {
            $request->merge(['judul' => trim($request->input('judul'))]);
        }
    }

    private static function pesan(): array
    {
        return [
            'id_mapel.required' => 'Mata pelajaran wajib dipilih.',
            'id_mapel.exists' => 'Mata pelajaran yang dipilih tidak terdaftar.',
            'judul.required' => 'Judul bab wajib diisi.',
            'judul.max' => 'Judul bab maksimal 255 karakter.',
            'urutan.required' => 'Urutan bab wajib diisi.',
            'urutan.min' => 'Urutan bab minimal bernilai 1.',
        ];
    }
}
