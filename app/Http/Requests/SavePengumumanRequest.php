<?php

namespace App\Http\Requests;

use App\Models\Pengumuman;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

class SavePengumumanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $status = $this->input('status');
        if ($status === 'jadwal') {
            $status = 'terjadwal';
        }

        $this->merge([
            'judul'  => is_string($this->input('judul')) ? trim($this->input('judul')) : $this->input('judul'),
            'isi'    => is_string($this->input('isi')) ? trim($this->input('isi')) : $this->input('isi'),
            'status' => $status,
        ]);
    }

    public function rules(): array
    {
        $statusDaftar = implode(',', Pengumuman::STATUS_VALID);
        $sasaranDaftar = implode(',', Pengumuman::SASARAN_VALID);
        $wajibStatus = ($this->isMethod('put') || $this->isMethod('patch')) ? 'required' : 'nullable';

        return [
            'judul'          => ['required', 'string', 'max:150'],
            'isi'            => ['required', 'string'],
            'tanggal_tayang' => ['required', 'date'],
            'peran_sasaran'  => ['required', "in:{$sasaranDaftar}"],
            'status'         => [$wajibStatus, "in:{$statusDaftar}"],
        ];
    }

    public static function validasiStatus(Request $request): string
    {
        $statusInput = $request->input('status') === 'jadwal' ? 'terjadwal' : $request->input('status');
        $request->merge(['status' => $statusInput]);

        $statusDaftar = implode(',', Pengumuman::STATUS_VALID);
        $hasil = $request->validate(
            ['status' => ['required', "in:{$statusDaftar}"]],
            ['status.in' => 'Status pengumuman harus draf, terjadwal, tayang, atau arsip.']
        );

        return $hasil['status'];
    }

    public function messages(): array
    {
        return [
            'judul.required'          => 'Judul pengumuman wajib diisi.',
            'judul.max'               => 'Judul pengumuman maksimal 150 karakter.',
            'isi.required'            => 'Isi pengumuman tidak boleh kosong.',
            'tanggal_tayang.required' => 'Tanggal publikasi wajib ditentukan.',
            'peran_sasaran.required'  => 'Peran sasaran wajib dipilih.',
            'peran_sasaran.in'        => 'Pilihan sasaran pengumuman tidak valid.',
            'status.in'               => 'Status pengumuman tidak valid.',
        ];
    }
}
