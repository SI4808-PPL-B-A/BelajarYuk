<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePesanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && in_array($this->user()->peran, ['siswa', 'pengajar'], true);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('isi') && is_string($this->input('isi'))) {
            $this->merge([
                'isi' => trim($this->input('isi')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'isi' => ['required', 'string', 'min:1', 'max:2000'],
            'balas_ke_nama' => ['nullable', 'string', 'max:120'],
            'balas_ke_cuplikan' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'isi.required' => 'Isi pesan tidak boleh kosong.',
            'isi.min' => 'Isi pesan minimal 1 karakter.',
            'isi.max' => 'Isi pesan maksimal 2.000 karakter.',
        ];
    }
}