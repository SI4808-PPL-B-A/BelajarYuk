<?php

namespace App\Services;

use App\Models\PengumpulanTugas;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Support\EvaluasiHelper;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Menyusun kueri daftar, filter, dan rekap ekspor pengumpulan tugas (PBI-11 / BA-18).
 */
class PengumpulanQueryService
{
    public function __construct(
        private readonly TugasService $tugasService,
    ) {
    }
    /**
     * @param  array{q: string, kelas: string, status: string, tugas: int}  $filter
     * @return array<string, mixed>
     */
    public function dataIndexSiswa(Siswa $siswa, array $filter): array
    {
        $daftarTugas = $this->kueriTugasSiswa($filter['q'], $filter['kelas']);

        $riwayatSaya = PengumpulanTugas::where('id_siswa', $siswa->id_siswa)
            ->orderByDesc('versi')
            ->orderByDesc('id_pengumpulan')
            ->get()
            ->groupBy('id_tugas');

        $pengumpulanAktif = $riwayatSaya->map(fn (Collection $items) => $items->first());

        if ($filter['status'] !== '') {
            $daftarTugas = $this->saringStatusSiswa($daftarTugas, $pengumpulanAktif, $filter['status']);
        }

        return [
            'daftarTugas'      => $daftarTugas,
            'pengumpulanAktif' => $pengumpulanAktif,
            'riwayatSaya'      => $riwayatSaya,
            'tugasDipilihId'   => $filter['tugas'],
        ];
    }

    /**
     * @param  array{q: string, kelas: string, status: string, tugas: int}  $filter
     * @return array<string, mixed>
     */
    public function dataIndexPengelola(array $filter, ?Authenticatable $user = null): array
    {
        $query = PengumpulanTugas::with(['tugas.kelasRelasi', 'siswa.pengguna'])
            ->orderByDesc('waktu_kirim')
            ->orderByDesc('id_pengumpulan');

        if ($user !== null && EvaluasiHelper::peran($user) === 'pengajar') {
            $daftarTugasOpsi = $this->tugasService->daftarTugasUntukPengelola($user, 'judul')
                ->sortBy('judul')
                ->values();
            $query->whereIn('id_tugas', $daftarTugasOpsi->pluck('id_tugas'));
        } else {
            $daftarTugasOpsi = Tugas::orderBy('judul')->get();
        }

        if ($filter['tugas'] > 0) {
            $query->where('id_tugas', $filter['tugas']);
        }
        if ($filter['status'] !== '') {
            $query->where('status', $filter['status']);
        }
        if ($filter['kelas'] !== '') {
            $query->whereHas('tugas', fn ($tq) => $tq->where('kelas', 'like', "%{$filter['kelas']}%"));
        }
        if ($filter['q'] !== '') {
            $q = $filter['q'];
            $query->where(function ($sub) use ($q) {
                $sub->whereHas('tugas', fn ($tq) => $tq->where('judul', 'like', "%{$q}%")->orWhere('kelas', 'like', "%{$q}%"))
                    ->orWhereHas('siswa.pengguna', fn ($sq) => $sq->where('nama', 'like', "%{$q}%"))
                    ->orWhereHas('siswa', fn ($sq) => $sq->where('nis', 'like', "%{$q}%"));
            });
        }

        return [
            'daftarPengumpulan' => $query->get(),
            'daftarTugasOpsi'   => $daftarTugasOpsi,
            'filterTugas'       => $filter['tugas'],
        ];
    }

    public function daftarRekapTugas(Tugas $tugas, string $q, string $filterStatus): Collection
    {
        $query = PengumpulanTugas::with(['siswa.pengguna'])
            ->where('id_tugas', $tugas->id_tugas)
            ->orderByDesc('waktu_kirim')
            ->orderByDesc('versi');

        if ($filterStatus !== '') {
            $query->where('status', $filterStatus);
        }
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->whereHas('siswa.pengguna', fn ($sq) => $sq->where('nama', 'like', "%{$q}%"))
                    ->orWhereHas('siswa', fn ($sq) => $sq->where('nis', 'like', "%{$q}%"));
            });
        }

        return $query->get();
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function barisCsvRekap(Tugas $tugas): array
    {
        return PengumpulanTugas::with(['siswa.pengguna'])
            ->where('id_tugas', $tugas->id_tugas)
            ->orderByDesc('waktu_kirim')
            ->get()
            ->map(fn (PengumpulanTugas $item) => [
                $item->siswa?->nis ?? '-',
                $item->siswa?->pengguna?->nama ?? 'Siswa',
                $item->versi,
                $item->labelStatus(),
                $item->waktu_kirim ? $item->waktu_kirim->format('Y-m-d H:i') : '-',
                $item->nilai ?? '-',
                $item->catatan ?? '',
            ])
            ->all();
    }

    private function kueriTugasSiswa(string $q, string $filterKelas): Collection
    {
        $query = Tugas::with(['kelasRelasi', 'pengajar.pengguna'])
            ->whereIn('status', ['terbit', 'tutup', 'aktif', 'ditutup'])
            ->orderBy('batas_waktu', 'asc');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhere('kelas', 'like', "%{$q}%")
                    ->orWhere('deskripsi', 'like', "%{$q}%");
            });
        }
        if ($filterKelas !== '') {
            $query->where('kelas', 'like', "%{$filterKelas}%");
        }

        return $query->get();
    }

    private function saringStatusSiswa(Collection $daftarTugas, Collection $pengumpulanAktif, string $filterStatus): Collection
    {
        return $daftarTugas->filter(function (Tugas $tugas) use ($pengumpulanAktif, $filterStatus) {
            $pengumpulan = $pengumpulanAktif->get($tugas->id_tugas);
            if ($filterStatus === 'belum') {
                return $pengumpulan === null;
            }

            return $pengumpulan !== null && $pengumpulan->status === $filterStatus;
        })->values();
    }
}
