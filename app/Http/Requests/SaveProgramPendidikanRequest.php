<?php

namespace App\Http\Requests;

use App\Models\ProgramPendidikan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

class SaveProgramPendidikanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_program'       => $this->trimNullable('nama_program'),
            'deskripsi'          => $this->trimNullable('deskripsi'),
            'persyaratan'        => $this->trimNullable('persyaratan'),
            'tautan_pendaftaran' => $this->trimNullable('tautan_pendaftaran'),
        ]);
    }

    public function rules(): array
    {
        $statusDaftar = implode(',', ProgramPendidikan::STATUS_VALID);

        return [
            'nama_program'       => ['required', 'string', 'max:150'],
            'deskripsi'          => ['nullable', 'string'],
            'persyaratan'        => ['nullable', 'string'],
            'tenggat'            => ['nullable', 'date'],
            'tautan_pendaftaran' => ['nullable', 'url:http,https', 'max:255'],
            'status'             => ['required', "in:{$statusDaftar}"],
        ];
    }

    public static function validasiStatus(Request $request): string
    {
        $statusDaftar = implode(',', ProgramPendidikan::STATUS_VALID);
        $hasil = $request->validate(
            ['status' => ['required', "in:{$statusDaftar}"]],
            [
                'status.required' => 'Status tujuan wajib dipilih.',
                'status.in'       => 'Status harus dibuka, ditutup, atau arsip.',
            ]
        );

        return $hasil['status'];
    }

    public function messages(): array
    {
        return [
            'nama_program.required'  => 'Nama program beasiswa wajib diisi.',
            'nama_program.max'       => 'Nama program maksimal 150 karakter.',
            'tenggat.date'           => 'Format tanggal tenggat tidak valid.',
            'tautan_pendaftaran.url' => 'Tautan pendaftaran harus berupa URL http:// atau https:// yang valid.',
            'status.required'        => 'Status program wajib dipilih.',
            'status.in'              => 'Status program harus dibuka, ditutup, atau arsip.',
        ];
    }

    private function trimNullable(string $key): mixed
    {
        $nilai = $this->input($key);

        return is_string($nilai) ? trim($nilai) : $nilai;
    }
}
