<?php

namespace App\Http\Requests;

use App\Models\Testimoni;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

class SaveTestimoniRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $ulasan = $this->input('ulasan');
        if (is_string($ulasan)) {
            $this->merge(['ulasan' => trim($ulasan)]);
        }
    }

    public function rules(): array
    {
        return [
            'ulasan' => ['required', 'string', 'min:10', 'max:1000'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
        ];
    }

    public static function validasiModerasi(Request $request): string
    {
        $statusDaftar = implode(',', Testimoni::STATUS_VALID);
        $hasil = $request->validate(
            ['status_moderasi' => ['required', "in:{$statusDaftar}"]],
            [
                'status_moderasi.required' => 'Status moderasi wajib dipilih.',
                'status_moderasi.in'       => 'Status moderasi harus menunggu, disetujui, atau ditolak.',
            ]
        );

        return $hasil['status_moderasi'];
    }

    public function messages(): array
    {
        return [
            'ulasan.required' => 'Ulasan testimoni wajib diisi.',
            'ulasan.min'      => 'Ulasan minimal terdiri dari 10 karakter.',
            'ulasan.max'      => 'Ulasan maksimal 1000 karakter.',
            'rating.required' => 'Rating wajib dipilih (1 sampai 5).',
            'rating.integer'  => 'Rating harus berupa angka bulat.',
            'rating.min'      => 'Rating minimal bernilai 1.',
            'rating.max'      => 'Rating maksimal bernilai 5.',
        ];
    }
}
