<?php

namespace App\Http\Controllers;

use App\Models\Bab;
use App\Models\Materi;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
     * Bila diakses oleh siswa yang login dan tabel anggota_kelas tersedia, daftar bab & materi
     * disaring hanya untuk mata pelajaran dari kelas yang diikuti siswa tersebut.
     */
    public function daftarBaca(Request $request)
    {
        $peranKonten = $request->is('admin/*') ? 'admin' : 'siswa';
        $prefixRute = $peranKonten . '.konten';

        $filterMapel = null;
        if ($peranKonten === 'siswa' && self::wajibIsolasiKelasSiswa($request)) {
            $filterMapel = self::mapelDiizinkanUntukSiswa($request);
        }

        return view('pengajar.konten.baca_daftar', array_merge(
            $this->muatDataKonten($filterMapel),
            compact('peranKonten', 'prefixRute')
        ));
    }

    public static function wajibIsolasiKelasSiswa(Request $request): bool
    {
        return $request->user() !== null
            && Schema::hasTable('siswa')
            && Schema::hasTable('kelas')
            && Schema::hasTable('anggota_kelas');
    }

    public static function mapelDiizinkanUntukSiswa(Request $request): array
    {
        $user = $request->user();
        $idSiswa = $user ? self::cariIdSiswa($user) : null;
        if (! $idSiswa) {
            return [];
        }

        $idKelasList = DB::table('anggota_kelas')
            ->where('id_siswa', $idSiswa)
            ->pluck('id_kelas')
            ->all();

        return self::mapelDariKelas($idKelasList);
    }

    private static function cariIdSiswa($user)
    {
        if (Schema::hasColumn('siswa', 'user_id')) {
            return DB::table('siswa')->where('user_id', $user->id)->value('id_siswa');
        }

        $idPengguna = self::cariIdPengguna($user);

        return $idPengguna
            ? DB::table('siswa')->where('id_pengguna', $idPengguna)->value('id_siswa')
            : null;
    }

    private static function cariIdPengguna($user)
    {
        if (! Schema::hasTable('pengguna')) {
            return $user->id;
        }

        return DB::table('pengguna')->where('id_pengguna', $user->id)->value('id_pengguna')
            ?? DB::table('pengguna')->where('email', $user->email)->value('id_pengguna');
    }

    private static function mapelDariKelas(array $idKelasList): array
    {
        if (empty($idKelasList)) {
            return [];
        }

        $idMapel = DB::table('kelas')
            ->whereIn('id_kelas', $idKelasList)
            ->pluck('id_mapel')
            ->all();

        return array_values(array_unique(array_map('intval', $idMapel)));
    }

    private function daftarMapelKonten(): Collection
    {
        $daftarMapel = Schema::hasTable('mata_pelajaran')
            ? DB::table('mata_pelajaran')->orderBy('id_mapel')->get()
            : collect();

        if ($daftarMapel->isEmpty()) {
            $daftarMapel = collect([
                (object) ['id_mapel' => 1, 'kode' => 'MTK', 'nama' => 'Matematika'],
                (object) ['id_mapel' => 2, 'kode' => 'IPA', 'nama' => 'IPA'],
            ]);
        }

        return $daftarMapel;
    }

    private function muatDataKonten(?array $filterMapel = null): array
    {
        $daftarMapel = $this->daftarMapelKonten();

        $mapelById = $daftarMapel->keyBy('id_mapel');

        $babQuery = Bab::with('topik')
            ->withCount('topik')
            ->orderBy('id_mapel')
            ->orderBy('urutan');

        $materiQuery = Materi::with('topik.bab')
            ->orderByDesc('id_materi');

        if ($filterMapel !== null) {
            $aman = $filterMapel ?: [0];
            $babQuery->whereIn('id_mapel', $aman);
            $materiQuery->whereHas('topik.bab', fn ($q) => $q->whereIn('id_mapel', $aman));
        }

        $daftarBab = $babQuery->get();
        $daftarMateri = $materiQuery->get();

        return compact('daftarMapel', 'mapelById', 'daftarBab', 'daftarMateri');
    }
}
