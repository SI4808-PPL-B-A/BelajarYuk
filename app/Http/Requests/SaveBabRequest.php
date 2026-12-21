<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

class SaveBabRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public static function validasiTambah(Request $request, ?int $idMapel = null): array
    {
        return $request->validate([
            'id_mapel' => $idMapel ? ['nullable', 'integer', 'min:1'] : ['required', 'integer', 'min:1'],
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ]);
    }

    public static function validasiUbah(Request $request): array
    {
        return $request->validate([
            'id_mapel' => ['nullable', 'integer', 'min:1'],
            'judul' => ['required', 'string', 'max:255'],
            'urutan' => ['required', 'integer', 'min:1'],
        ]);
    }
}
