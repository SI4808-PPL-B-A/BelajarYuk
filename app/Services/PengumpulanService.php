<?php

namespace App\Services;

use App\Models\PengumpulanTugas;
use App\Models\Siswa;
use App\Models\Tugas;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengelola logika domain pengumpulan jawaban tugas (PBI-11 / BA-18):
 * penentuan status ketepatan waktu, perhitungan versi, statistik, dan siswa belum mengumpulkan.
 */
class PengumpulanService
{
    public function tentukanStatusKetepatan(Tugas $tugas, ?CarbonInterface $waktu = null): string
    {
        if (! $tugas->batas_waktu) {
            return 'tepat_waktu';
        }

        $acuan = $waktu ?? now();

        return $acuan->lessThanOrEqualTo($tugas->batas_waktu) ? 'tepat_waktu' : 'terlambat';
    }

    public function versiBerikutnya(int $idTugas, int $idSiswa): int
    {
        $versiTerakhir = (int) PengumpulanTugas::where('id_tugas', $idTugas)
            ->where('id_siswa', $idSiswa)
            ->max('versi');

        return $versiTerakhir + 1;
    }

    public function hitungStatistik(Collection $pengumpulan): array
    {
        return [
            'total'       => $pengumpulan->count(),
            'tepat_waktu' => $pengumpulan->where('status', 'tepat_waktu')->count(),
            'terlambat'   => $pengumpulan->where('status', 'terlambat')->count(),
            'draf'        => $pengumpulan->where('status', 'draf')->count(),
            'dinilai'     => $pengumpulan->whereNotNull('nilai')->count(),
        ];
    }

    public function siswaBelumMengumpulkan(Tugas $tugas): Collection
    {
        if (! $tugas->id_kelas || ! Schema::hasTable('anggota_kelas')) {
            return collect();
        }

        $idSudah = PengumpulanTugas::where('id_tugas', $tugas->id_tugas)
            ->pluck('id_siswa')
            ->all();

        $idAnggota = DB::table('anggota_kelas')
            ->where('id_kelas', $tugas->id_kelas)
            ->pluck('id_siswa')
            ->all();

        $idBelum = array_values(array_diff($idAnggota, $idSudah));
        if (empty($idBelum)) {
            return collect();
        }

        return Siswa::with('pengguna')
            ->whereIn('id_siswa', $idBelum)
            ->orderBy('nis')
            ->get();
    }
}
