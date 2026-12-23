<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

class SaveTopikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public static function validasiTambah(Request $request): array
    {
        self::rapikanJudul($request);

        return $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ], self::pesan());
    }

    public static function validasiUbah(Request $request): array
    {
        self::rapikanJudul($request);

        return $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1'],
        ], self::pesan());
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
            'judul.required' => 'Judul topik wajib diisi.',
            'judul.max' => 'Judul topik maksimal 255 karakter.',
            'urutan.required' => 'Urutan topik wajib diisi.',
            'urutan.min' => 'Urutan topik minimal bernilai 1.',
        ];
    }
}
