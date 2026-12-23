<?php

namespace App\Services;

use App\Models\JawabanKuis;
use App\Models\Kuis;
use App\Models\Siswa;
use App\Models\Soal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengelola penilaian otomatis butir objektif (PG, Benar/Salah, Isian), penyimpanan
 * transaksi jawaban, rekap hasil per siswa, dan analitik butir soal (PBI-12 / BA-19).
 */
class KuisGradingService
{
    /**
     * @return array{skor: ?float, penilaian: string}
     */
    public function evaluasiJawaban(Soal $soal, ?string $jawabanSiswa, float $bobot): array
    {
        if ($soal->tipe === 'uraian') {
            return [
                'skor'      => null,
                'penilaian' => 'Menunggu penilaian pengajar',
            ];
        }

        $bersih = trim((string) ($jawabanSiswa ?? ''));
        $kunci = $soal->kunci->first();
        $kunciTeks = trim((string) ($kunci?->jawaban_benar ?? ''));

        if ($kunciTeks !== '' && mb_strtolower($bersih) === mb_strtolower($kunciTeks)) {
            return [
                'skor'      => $bobot,
                'penilaian' => 'Benar (otomatis)',
            ];
        }

        return [
            'skor'      => 0.0,
            'penilaian' => 'Salah (otomatis)',
        ];
    }

    /**
     * Menyimpan seluruh jawaban siswa secara atomik; mengembalikan true bila siswa sudah pernah mengirim.
     */
    public function simpanJawabanTransaksi(Kuis $kuis, Siswa $siswa, array $jawabanInput): bool
    {
        return DB::transaction(function () use ($kuis, $siswa, $jawabanInput): bool {
            $sudahAda = JawabanKuis::where('id_kuis', $kuis->id_kuis)
                ->where('id_siswa', $siswa->id_siswa)
                ->lockForUpdate()
                ->exists();

            if ($sudahAda) {
                return true;
            }

            foreach ($kuis->soal as $soal) {
                $jawabanSiswa = trim((string) ($jawabanInput[$soal->id_soal] ?? ''));
                $bobot = (float) ($soal->pivot->bobot ?? 1);
                $hasil = $this->evaluasiJawaban($soal, $jawabanSiswa, $bobot);

                JawabanKuis::create([
                    'id_kuis'          => $kuis->id_kuis,
                    'id_siswa'         => $siswa->id_siswa,
                    'id_soal'          => $soal->id_soal,
                    'pilihan_terpilih' => $jawabanSiswa,
                    'skor'             => $hasil['skor'],
                    'penilaian'        => $hasil['penilaian'],
                ]);
            }

            return false;
        });
    }

    public function susunRekapPerSiswa(Collection $semuaJawaban): Collection
    {
        return $semuaJawaban->groupBy('id_siswa')->map(fn (Collection $rows) => [
            'siswa'      => $rows->first()->siswa,
            'jawaban'    => $rows->keyBy('id_soal'),
            'totalSkor'  => (float) $rows->sum(fn ($r) => (float) ($r->skor ?? 0)),
            'jumlahSoal' => $rows->count(),
            'menunggu'   => $rows->whereNull('skor')->count(),
        ])->values();
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function barisCsvHasil(Kuis $kuis): array
    {
        $kuis->loadMissing('soal');
        $totalBobot = $kuis->totalBobot();

        return JawabanKuis::with(['siswa.pengguna'])
            ->where('id_kuis', $kuis->id_kuis)
            ->orderBy('id_siswa')
            ->get()
            ->groupBy('id_siswa')
            ->map(function (Collection $rows) use ($totalBobot) {
                $siswaModel = $rows->first()->siswa;
                $skor = (float) $rows->sum(fn ($r) => (float) ($r->skor ?? 0));
                $persen = $totalBobot > 0 ? round(($skor / $totalBobot) * 100, 1) : 0;

                return [
                    $siswaModel?->nis ?? '-',
                    $siswaModel?->pengguna?->nama ?? 'Siswa',
                    $rows->count(),
                    $skor,
                    $totalBobot,
                    $persen . '%',
                    $this->tentukanPredikat((float) $persen),
                    $rows->whereNull('skor')->count(),
                ];
            })
            ->values()
            ->all();
    }

    public function hitungAnalitikKelas(Kuis $kuis, Collection $rekapPerSiswa): array
    {
        if ($rekapPerSiswa->isEmpty()) {
            return [
                'jumlah_peserta'  => 0,
                'rata_rata'       => 0.0,
                'tertinggi'       => 0.0,
                'terendah'        => 0.0,
                'menunggu_uraian' => 0,
            ];
        }

        $skorList = $rekapPerSiswa->pluck('totalSkor');

        return [
            'jumlah_peserta'  => $rekapPerSiswa->count(),
            'rata_rata'       => round((float) $skorList->avg(), 1),
            'tertinggi'       => (float) $skorList->max(),
            'terendah'        => (float) $skorList->min(),
            'menunggu_uraian' => (int) $rekapPerSiswa->sum('menunggu'),
        ];
    }

    public function hitungAnalisisButirSoal(Kuis $kuis, Collection $semuaJawaban): array
    {
        $analisis = [];

        foreach ($kuis->soal as $soal) {
            $bobot = (float) ($soal->pivot->bobot ?? 0);
            $jawabanSoal = $semuaJawaban->where('id_soal', $soal->id_soal);
            $dijawab = $jawabanSoal->count();
            $benarPenuh = $jawabanSoal->filter(fn ($j) => $j->skor !== null && (float) $j->skor >= $bobot && $bobot > 0)->count();

            $analisis[$soal->id_soal] = [
                'dijawab'    => $dijawab,
                'benar'      => $benarPenuh,
                'persentase' => $dijawab > 0 ? round(($benarPenuh / $dijawab) * 100, 1) : 0.0,
            ];
        }

        return $analisis;
    }

    public function tentukanPredikat(float $persen): string
    {
        return match (true) {
            $persen >= 85 => 'Sangat Baik',
            $persen >= 75 => 'Baik',
            $persen >= 60 => 'Cukup',
            default       => 'Perlu Remedial',
        };
    }

    public function siswaBelumMengerjakan(Kuis $kuis): Collection
    {
        if (! $kuis->id_kelas || ! Schema::hasTable('anggota_kelas')) {
            return collect();
        }

        $idSudah = JawabanKuis::where('id_kuis', $kuis->id_kuis)
            ->pluck('id_siswa')
            ->unique()
            ->all();

        $idAnggota = DB::table('anggota_kelas')
            ->where('id_kelas', $kuis->id_kelas)
            ->pluck('id_siswa')
            ->unique()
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
