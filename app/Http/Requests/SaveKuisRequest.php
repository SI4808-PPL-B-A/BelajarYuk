<?php

namespace App\Http\Requests;

use App\Support\EvaluasiHelper;
use Illuminate\Foundation\Http\FormRequest;

class SaveKuisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(EvaluasiHelper::peran($this->user()), ['pengajar', 'admin'], true);
    }

    public function rules(): array
    {
        $selesaiRules = ['nullable', 'date'];
        if ($this->filled('mulai_pada')) {
            $selesaiRules[] = 'after:mulai_pada';
        }

        return [
            'judul'        => ['required', 'string', 'max:255'],
            'id_kelas'     => ['required', 'integer', 'exists:kelas,id_kelas'],
            'mulai_pada'   => ['nullable', 'date'],
            'selesai_pada' => $selesaiRules,
            'status'       => ['required', 'in:draf,aktif,selesai'],
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required'     => 'Judul kuis wajib diisi.',
            'id_kelas.required'  => 'Kelas tujuan wajib dipilih.',
            'selesai_pada.after' => 'Waktu selesai harus lebih lambat daripada waktu mulai.',
        ];
    }
}
