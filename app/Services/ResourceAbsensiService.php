<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\SesiAbsensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ResourceAbsensiService
{
    public function dataPresensi(Request $request, array $res, $query): array
    {
        if (($res['slug'] ?? '') !== 'absensi') {
            return [
                'filters' => [],
                'classOptions' => collect(),
                'sessionOptions' => collect(),
                'rekapPresensi' => null,
            ];
        }

        $filters = $this->validasiFilter($request);
        $kelasQuery = $this->queryKelasAkses($request->user());
        $classOptions = (clone $kelasQuery)->orderBy('nama')->get(['id_kelas', 'nama']);
        $sessionOptions = $this->ambilOpsiSesi($kelasQuery, $filters);

        $this->terapkanFilterPresensi($query, $filters, $sessionOptions);
        $rekapPresensi = $this->hitungRekap($query);

        return compact('filters', 'classOptions', 'sessionOptions', 'rekapPresensi');
    }

    public function buat(array $res, array $data)
    {
        return DB::transaction(function () use ($res, $data) {
            Kelas::query()->whereKey($data['id_kelas'])->lockForUpdate()->firstOrFail();
            $this->kunciSesi($data['id_kelas'], $data['tanggal_pertemuan'], $data['id_sesi']);
            $this->validasi($data);

            return ($res['model'])::create($data);
        });
    }

    public function ubah(array $res, $row, array $data)
    {
        return DB::transaction(function () use ($res, $row, $data) {
            $lockedRow = ($res['model'])::query()->lockForUpdate()->findOrFail($row->getKey());
            $payload = array_merge($lockedRow->getAttributes(), $data);
            $this->kunciKelasBerurutan((int) $lockedRow->id_kelas, (int) $payload['id_kelas']);
            $this->kunciSesi($payload['id_kelas'], $payload['tanggal_pertemuan'], $payload['id_sesi']);
            $this->validasi($payload, $lockedRow);
            $lockedRow->fill($data)->save();

            return $lockedRow;
        });
    }

    public function validasi(array $data, $row = null): void
    {
        $idKelas = (int) ($data['id_kelas'] ?? 0);
        $idSiswa = (int) ($data['id_siswa'] ?? 0);
        $idSesi = (int) ($data['id_sesi'] ?? 0);

        $this->pastikanKelasDikelola($idKelas);
        $this->pastikanSesiValid($idSesi, $idKelas, $data['tanggal_pertemuan']);
        $this->pastikanSiswaTerdaftar($idKelas, $idSiswa);
        $this->pastikanTidakDuplikat($idSesi, $idSiswa, $row);
    }

    private function validasiFilter(Request $request): array
    {
        return $request->validate([
            'id_kelas' => ['nullable', 'integer', Rule::exists('kelas', 'id_kelas')],
            'id_sesi' => ['nullable', 'integer', Rule::exists('sesi_absensi', 'id_sesi')],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
            'status' => ['nullable', Rule::in(['hadir', 'izin', 'sakit', 'alpa'])],
        ]);
    }

    private function queryKelasAkses($user)
    {
        $query = Kelas::query();
        if ($user->isPengajar()) {
            return $query->where('id_pengajar', $user->pengajar?->id_pengajar ?? 0);
        }
        if ($user->isSiswa()) {
            return $query->whereHas('siswa', fn ($q) => $q->where('siswa.id_siswa', $user->siswa?->id_siswa ?? 0));
        }

        return $query;
    }

    private function ambilOpsiSesi($kelasQuery, array $filters)
    {
        $query = SesiAbsensi::query()->whereIn('id_kelas', (clone $kelasQuery)->select('id_kelas'));
        if (! empty($filters['id_kelas'])) {
            $query->where('id_kelas', $filters['id_kelas']);
        }

        return $query->orderByDesc('tanggal_pertemuan')->orderBy('jam_mulai')->orderBy('nama')->get();
    }

    private function terapkanFilterPresensi($query, array $filters, $sessionOptions): void
    {
        if (! empty($filters['id_kelas'])) {
            $query->where('id_kelas', $filters['id_kelas']);
        }
        if (! empty($filters['id_sesi'])) {
            abort_if(! $sessionOptions->contains('id_sesi', (int) $filters['id_sesi']), 404);
            $query->where('id_sesi', $filters['id_sesi']);
        }
        if (! empty($filters['tanggal_dari'])) {
            $query->where('tanggal_pertemuan', '>=', $filters['tanggal_dari']);
        }
        if (! empty($filters['tanggal_sampai'])) {
            $query->where('tanggal_pertemuan', '<=', $filters['tanggal_sampai']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
    }

    private function hitungRekap($query)
    {
        $rekap = (clone $query)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as hadir', ['hadir'])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as izin', ['izin'])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as sakit', ['sakit'])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as alpa', ['alpa'])
            ->first();
        $rekap->persentase_hadir = (int) $rekap->total > 0
            ? round(((int) $rekap->hadir / (int) $rekap->total) * 100, 1)
            : 0;

        return $rekap;
    }

    private function kunciKelasBerurutan(int $lama, int $baru): void
    {
        $ids = array_values(array_unique([$lama, $baru]));
        sort($ids);
        Kelas::query()->whereIn('id_kelas', $ids)->orderBy('id_kelas')->lockForUpdate()->get();
    }

    private function kunciSesi($idKelas, $tanggal, $idSesi): void
    {
        SesiAbsensi::query()
            ->where('id_kelas', $idKelas)
            ->whereDate('tanggal_pertemuan', $tanggal)
            ->whereKey($idSesi)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function pastikanKelasDikelola(int $idKelas): void
    {
        $user = auth()->user();
        $query = DB::table('kelas')->where('id_kelas', $idKelas);
        if ($user->isPengajar()) {
            $query->where('id_pengajar', $user->pengajar?->id_pengajar ?? 0);
        }
        if (! $query->exists()) {
            throw ValidationException::withMessages(['id_kelas' => 'Pilih kelas yang Anda kelola.']);
        }
    }

    private function pastikanSesiValid(int $idSesi, int $idKelas, $tanggal): void
    {
        $ada = DB::table('sesi_absensi')
            ->where('id_sesi', $idSesi)
            ->where('id_kelas', $idKelas)
            ->whereDate('tanggal_pertemuan', $tanggal)
            ->exists();
        if (! $ada) {
            throw ValidationException::withMessages(['id_sesi' => 'Pilih sesi pertemuan yang sesuai dengan kelas dan tanggal.']);
        }
    }

    private function pastikanSiswaTerdaftar(int $idKelas, int $idSiswa): void
    {
        $ada = DB::table('anggota_kelas')->where('id_kelas', $idKelas)->where('id_siswa', $idSiswa)->exists();
        if (! $ada) {
            throw ValidationException::withMessages(['id_siswa' => 'Siswa tidak terdaftar pada kelas yang dipilih.']);
        }
    }

    private function pastikanTidakDuplikat(int $idSesi, int $idSiswa, $row = null): void
    {
        $duplikat = DB::table('absensi')->where('id_sesi', $idSesi)->where('id_siswa', $idSiswa);
        if ($row) {
            $duplikat->where('id_absensi', '<>', $row->getKey());
        }
        if ($duplikat->exists()) {
            throw ValidationException::withMessages(['id_sesi' => 'Absensi siswa untuk sesi pertemuan ini sudah tercatat.']);
        }
    }
}
