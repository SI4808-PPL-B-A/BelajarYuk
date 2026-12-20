<?php

namespace App\Http\Requests;

use App\Support\EvaluasiHelper;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Kelas dasar aturan validasi bersama untuk form tugas (PBI-10 / BA-13).
 */
abstract class BaseTugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(EvaluasiHelper::peran($this->user()), ['pengajar', 'admin'], true);
    }

    public function rules(): array
    {
        return static::aturan();
    }

    public function messages(): array
    {
        return static::pesan();
    }

    protected static function aturanDasar(): array
    {
        return [
            'judul'              => ['required', 'string', 'max:255'],
            'deskripsi'          => ['nullable', 'string'],
            'kelas'              => ['required', 'string', 'max:50'],
            'metode_pengumpulan' => ['nullable', 'in:berkas,tautan,ketikan'],
            'lampiran'           => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,png,jpg,jpeg,zip,xls,xlsx,ppt,pptx'],
        ];
    }

    protected static function pesanDasar(): array
    {
        return [
            'judul.required'        => 'Judul tugas wajib diisi.',
            'kelas.required'        => 'Kelas penerima wajib dipilih.',
            'metode_pengumpulan.in' => 'Metode pengumpulan harus berupa berkas, tautan, atau ketikan.',
            'lampiran.max'          => 'Ukuran berkas lampiran maksimal 10MB.',
            'lampiran.mimes'        => 'Format berkas harus berupa PDF, Word, Excel, PPT, Gambar (PNG/JPG), atau ZIP.',
        ];
    }
}
