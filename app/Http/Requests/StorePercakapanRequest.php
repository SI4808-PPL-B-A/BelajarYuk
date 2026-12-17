<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePercakapanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->peran === 'siswa';
    }

    public function rules(): array
    {
        return [
            'id_pengajar' => ['required', 'integer', 'exists:pengajar,id_pengajar'],
            'pesan_pertama' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_pengajar.required' => 'Pilih pengajar terlebih dahulu.',
            'id_pengajar.exists' => 'Data pengajar tidak ditemukan.',
            'pesan_pertama.max' => 'Pesan pertama maksimal 2.000 karakter.',
        ];
    }
}