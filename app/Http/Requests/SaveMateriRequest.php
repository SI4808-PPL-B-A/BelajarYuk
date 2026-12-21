<?php

namespace App\Http\Requests;

use App\Models\Bab;
use App\Models\Materi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SaveMateriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public static function validasi(Request $request, ?int $idMapel, ?Materi $materi = null): array
    {
        self::rapikanInput($request);

        return $request->validate(self::aturan($request, $idMapel, $materi), self::pesan());
    }

    private static function rapikanInput(Request $request): void
    {
        $pembaruan = [];
        if (is_string($request->input('judul'))) {
            $pembaruan['judul'] = trim($request->input('judul'));
        }
        if (is_string($request->input('tautan'))) {
            $tautan = trim($request->input('tautan'));
            $pembaruan['tautan'] = $tautan !== '' ? $tautan : null;
        }
        if (! empty($pembaruan)) {
            $request->merge($pembaruan);
        }
    }

    public static function aturan(Request $request, ?int $idMapel, ?Materi $materi = null): array
    {
        $tipe = $request->input('tipe');
        $adaBerkasLama = $materi && $materi->tipe === 'pdf' && $materi->path_berkas;

        $existsTopik = Rule::exists('topik', 'id_topik');
        if ($idMapel) {
            $existsTopik = $existsTopik->where(
                fn ($q) => $q->whereIn('id_bab', Bab::where('id_mapel', $idMapel)->select('id_bab'))
            );
        }

        return [
            'id_topik' => ['required', $existsTopik],
            'tipe' => ['required', Rule::in(['pdf', 'video', 'teks'])],
            'judul' => ['required', 'string', 'max:255'],
            'berkas' => [
                Rule::requiredIf($tipe === 'pdf' && ! $adaBerkasLama),
                'nullable', 'file', 'mimes:pdf', 'max:10240',
            ],
            'tautan' => [Rule::requiredIf($tipe === 'video'), 'nullable', 'url', 'max:2048'],
            'isi_teks' => [Rule::requiredIf($tipe === 'teks'), 'nullable', 'string'],
        ];
    }

    public static function pesan(): array
    {
        return [
            'id_topik.required' => 'Topik materi wajib dipilih.',
            'id_topik.exists' => 'Topik yang dipilih tidak valid atau berada di luar mata pelajaran ini.',
            'tipe.required' => 'Tipe materi belajar wajib dipilih.',
            'tipe.in' => 'Tipe materi harus berupa PDF, Video, atau Teks.',
            'judul.required' => 'Judul materi belajar wajib diisi.',
            'judul.max' => 'Judul materi maksimal 255 karakter.',
            'berkas.required' => 'Berkas PDF wajib diunggah untuk materi bertipe PDF.',
            'berkas.mimes' => 'Berkas materi harus berformat PDF.',
            'berkas.max' => 'Ukuran berkas PDF maksimal 10 MB.',
            'tautan.required' => 'Tautan video wajib diisi untuk materi bertipe Video.',
            'tautan.url' => 'Format tautan video tidak valid.',
            'isi_teks.required' => 'Isi bacaan wajib diisi untuk materi bertipe Teks.',
        ];
    }
}
