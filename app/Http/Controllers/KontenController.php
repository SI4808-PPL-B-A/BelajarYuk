<?php

namespace App\Http\Controllers;

use App\Models\Bab;
use App\Models\Materi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KontenController extends Controller
{
    /**
     * Halaman gabungan Konten Pembelajaran Pengajar:
     * PBI-07 Materi Belajar dan PBI-08 Bab dan Topik dalam satu halaman.
     */
    public function index()
    {
        return view('pengajar.konten.index', $this->muatDataKonten());
    }

    /**
     * Halaman baca/pantau Konten Pembelajaran (Bab, Topik & Materi) untuk Siswa dan Admin.
     */
    public function daftarBaca(Request $request)
    {
        $peranKonten = $request->is('admin/*') ? 'admin' : 'siswa';
        $prefixRute = $peranKonten . '.konten';

        return view('pengajar.konten.baca_daftar', array_merge(
            $this->muatDataKonten(),
            compact('peranKonten', 'prefixRute')
        ));
    }

    private function muatDataKonten(): array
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

        return compact('daftarMapel', 'mapelById', 'daftarBab', 'daftarMateri');
    }
}
