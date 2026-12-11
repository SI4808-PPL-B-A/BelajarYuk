<?php

namespace App\Services;

use App\Models\Kuis;
use App\Models\Soal;
use Illuminate\Support\Collection;

/**
 * Mengelola penilaian otomatis butir objektif (PG, Benar/Salah, Isian) serta
 * perhitungan analitik hasil kuis per kelas dan per butir soal (PBI-12 / BA-19).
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
}
