<?php

namespace App\Http\Controllers;

use App\Models\Bab;
use App\Models\Materi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KontenController extends Controller
{
    /**
     * Halaman gabungan Konten Pembelajaran sesuai mockup:
     * PBI-07 Materi Belajar dan PBI-08 Bab dan Topik dalam satu halaman.
     */
    public function index()
    {
        $daftarMapel = Schema::hasTable('mata_pelajaran')
            ? DB::table('mata_pelajaran')->orderBy('id_mapel')->get()
            : collect([
                (object) ['id_mapel' => 1, 'kode' => 'MTK', 'nama' => 'Matematika'],
                (object) ['id_mapel' => 2, 'kode' => 'IPA', 'nama' => 'IPA'],
            ]);

        if ($daftarMapel->isEmpty()) {
            $daftarMapel = collect([
                (object) ['id_mapel' => 1, 'kode' => 'MTK', 'nama' => 'Matematika'],
                (object) ['id_mapel' => 2, 'kode' => 'IPA', 'nama' => 'IPA'],
            ]);
        }

        $mapelById = $daftarMapel->keyBy('id_mapel');

        $daftarBab = Bab::with('topik')
            ->withCount('topik')
            ->orderBy('id_mapel')
            ->orderBy('urutan')
            ->get();

        $daftarMateri = Materi::with('topik.bab')
            ->orderByDesc('id_materi')
            ->get();

        return view('pengajar.konten.index', compact(
            'daftarMapel',
            'mapelById',
            'daftarBab',
            'daftarMateri'
        ));
    }
}
