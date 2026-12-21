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
        return $request->validate(self::aturan($request, $idMapel, $materi));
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
}
