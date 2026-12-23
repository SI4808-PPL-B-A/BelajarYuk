<?php

namespace App\Services;

use App\Models\Kuis;
use App\Models\Pengajar;
use App\Models\Siswa;
use App\Support\EvaluasiHelper;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penjaga otorisasi terpusat untuk modul Kuis dan Ujian (PBI-12 / BA-19):
 * kepemilikan kuis antar-pengajar dan keanggotaan kelas siswa.
 */
class KuisAccessGuard
{
    public function pastikanPengajarAtauAdmin(?Authenticatable $user): void
    {
        if (! in_array(EvaluasiHelper::peran($user), ['pengajar', 'admin'], true)) {
            abort(403, 'Hanya pengajar atau admin yang berhak mengelola kuis dan penilaian.');
        }
    }

    public function pastikanPemilikKuisAtauAdmin(Kuis $kuis, ?Authenticatable $user): void
    {
        $this->pastikanPengajarAtauAdmin($user);

        if (EvaluasiHelper::peran($user) === 'admin') {
            return;
        }

        $pengajarId = $this->pengajarIdPengguna($user);
        if ($pengajarId === null || (int) $kuis->id_pengajar !== $pengajarId) {
            abort(403, 'Anda hanya berhak mengelola kuis milik Anda sendiri.');
        }
    }

    public function pastikanAnggotaKelasKuis(Kuis $kuis, Siswa $siswa): void
    {
        if (! Schema::hasTable('anggota_kelas')) {
            return;
        }

        $terdaftar = DB::table('anggota_kelas')
            ->where('id_kelas', $kuis->id_kelas)
            ->where('id_siswa', $siswa->id_siswa)
            ->exists();

        if (! $terdaftar) {
            abort(403, 'Anda tidak terdaftar sebagai anggota kelas pada kuis ini.');
        }
    }

    public function kelasIdsSiswa(Siswa $siswa): Collection
    {
        if (! Schema::hasTable('anggota_kelas')) {
            return collect();
        }

        return DB::table('anggota_kelas')
            ->where('id_siswa', $siswa->id_siswa)
            ->pluck('id_kelas');
    }

    public function pengajarIdPengguna(Authenticatable $user): ?int
    {
        $id = Pengajar::where('id_pengguna', EvaluasiHelper::userId($user))->value('id_pengajar');

        return $id !== null ? (int) $id : null;
    }
}
