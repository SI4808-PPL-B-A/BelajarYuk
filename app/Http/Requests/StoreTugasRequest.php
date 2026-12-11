<?php

namespace App\Http\Requests;

use App\Support\EvaluasiHelper;
use Illuminate\Foundation\Http\FormRequest;

class StoreTugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(EvaluasiHelper::peran($this->user()), ['pengajar', 'admin'], true);
    }

    public function rules(): array
    {
        return self::aturan();
    }

    public function messages(): array
    {
        return self::pesan();
    }

    public static function aturan(): array
    {
        return [
            'judul'              => ['required', 'string', 'max:255'],
            'deskripsi'          => ['nullable', 'string'],
            'kelas'              => ['required', 'string', 'max:50'],
            'batas_waktu'        => ['required', 'date'],
            'metode_pengumpulan' => ['nullable', 'in:berkas,tautan,ketikan'],
            'lampiran'           => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,png,jpg,jpeg,zip,xls,xlsx,ppt,pptx'],
        ];
    }

    public static function pesan(): array
    {
        return [
            'judul.required'        => 'Judul tugas wajib diisi.',
            'kelas.required'        => 'Kelas penerima wajib dipilih.',
            'batas_waktu.required'  => 'Batas waktu tugas wajib ditentukan.',
            'metode_pengumpulan.in' => 'Metode pengumpulan harus berupa berkas, tautan, atau ketikan.',
            'lampiran.max'          => 'Ukuran berkas lampiran maksimal 10MB.',
            'lampiran.mimes'        => 'Format berkas harus berupa PDF, Word, Excel, PPT, Gambar (PNG/JPG), atau ZIP.',
        ];
    }
}
