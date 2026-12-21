<?php

namespace App\Http\Requests;

use App\Http\Controllers\SoalController;
use App\Models\Bab;
use App\Models\BankSoal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaveSoalManualRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public static function validasi(Request $request, BankSoal $bankSoal): array
    {
        if ($request->input('tipe') === 'esai') {
            $request->merge(['tipe' => 'uraian']);
        }

        $data = self::validasiInputDasar($request, $bankSoal);

        return match ($data['tipe']) {
            'pilihan_ganda' => self::normalisasiPilihanGanda($data),
            'benar_salah' => self::normalisasiBenarSalah($data),
            'isian' => self::normalisasiIsian($data),
            default => self::normalisasiEsai($data),
        };
    }

    private static function validasiInputDasar(Request $request, BankSoal $bankSoal): array
    {
        $existsTopik = Rule::exists('topik', 'id_topik')->where(
            fn ($q) => $q->whereIn('id_bab', Bab::where('id_mapel', $bankSoal->id_mapel)->select('id_bab'))
        );

        return $request->validate([
            'tipe' => ['required', Rule::in(array_keys(SoalController::TIPE_SOAL))],
            'id_topik' => ['nullable', 'integer', $existsTopik],
            'pernyataan' => ['required', 'string'],
            'bobot' => ['required', 'integer', 'min:0', 'max:100'],
            'opsi_a' => ['nullable', 'string'],
            'opsi_b' => ['nullable', 'string'],
            'opsi_c' => ['nullable', 'string'],
            'opsi_d' => ['nullable', 'string'],
            'jawaban_benar' => ['nullable', 'string'],
            'pembahasan' => ['nullable', 'string'],
        ], [
            'tipe.required' => 'Tipe soal wajib dipilih.',
            'id_topik.exists' => 'Topik yang dipilih harus berasal dari mata pelajaran bank soal ini.',
            'pernyataan.required' => 'Teks soal wajib diisi.',
            'bobot.required' => 'Bobot soal wajib diisi.',
            'bobot.min' => 'Bobot soal minimal 0.',
            'bobot.max' => 'Bobot soal maksimal 100 (skala 0–100).',
        ]);
    }

    private static function normalisasiPilihanGanda(array $data): array
    {
        $errors = [];
        foreach (['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D'] as $kode => $huruf) {
            $nilai = trim((string) ($data['opsi_' . $kode] ?? ''));
            if ($nilai === '') {
                $errors['opsi_' . $kode] = 'Opsi jawaban ' . $huruf . ' wajib diisi.';
            }
            $data['opsi_' . $kode] = $nilai;
        }

        $kunci = strtoupper(trim((string) ($data['jawaban_benar'] ?? '')));
        if (! in_array($kunci, ['A', 'B', 'C', 'D'], true)) {
            $errors['jawaban_benar'] = 'Pilih kunci jawaban benar (A, B, C, atau D).';
        }
        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        $data['jawaban_benar'] = $kunci;
        $data['pembahasan'] = trim((string) ($data['pembahasan'] ?? '')) ?: null;

        return $data;
    }

    private static function normalisasiBenarSalah(array $data): array
    {
        $kunci = ucfirst(strtolower(trim((string) ($data['jawaban_benar'] ?? ''))));
        if (! in_array($kunci, ['Benar', 'Salah'], true)) {
            throw ValidationException::withMessages([
                'jawaban_benar' => 'Pilih kunci jawaban: Benar atau Salah.',
            ]);
        }

        return self::tanpaOpsiPilihan($data, $kunci);
    }

    private static function normalisasiIsian(array $data): array
    {
        $kunci = trim((string) ($data['jawaban_benar'] ?? ''));
        if ($kunci === '') {
            throw ValidationException::withMessages([
                'jawaban_benar' => 'Kunci jawaban isian wajib diisi.',
            ]);
        }

        return self::tanpaOpsiPilihan($data, $kunci);
    }

    private static function normalisasiEsai(array $data): array
    {
        $penjelasan = trim((string) ($data['pembahasan'] ?? ''));
        if ($penjelasan === '') {
            throw ValidationException::withMessages([
                'pembahasan' => 'Penjelasan jawaban wajib diisi untuk soal Esai.',
            ]);
        }

        $data['pembahasan'] = $penjelasan;

        return self::tanpaOpsiPilihan($data, $penjelasan);
    }

    private static function tanpaOpsiPilihan(array $data, string $jawabanBenar): array
    {
        $data['opsi_a'] = null;
        $data['opsi_b'] = null;
        $data['opsi_c'] = null;
        $data['opsi_d'] = null;
        $data['jawaban_benar'] = $jawabanBenar;
        $data['pembahasan'] = trim((string) ($data['pembahasan'] ?? '')) ?: null;

        return $data;
    }
}
