<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Service terpusat untuk pencatatan log audit (INF-03b) dan pengiriman notifikasi (INF-03a)
 * pada modul Penugasan dan Evaluasi (PBI-10, PBI-11, PBI-12).
 */
class EvaluasiAktivitasService
{
    public function catatAudit(?int $idPengguna, string $aksi, string $tabel, ?int $idBaris = null, ?string $ip = null): void
    {
        if (! Schema::hasTable('log_audit')) {
            return;
        }

        $actorId = null;
        if ($idPengguna !== null && Schema::hasTable('pengguna')
            && DB::table('pengguna')->where('id_pengguna', $idPengguna)->exists()) {
            $actorId = $idPengguna;
        }

        DB::table('log_audit')->insert([
            'id_pengguna'     => $actorId,
            'aksi'            => $aksi,
            'tabel_terdampak' => $tabel,
            'id_baris'        => $idBaris,
            'waktu'           => now(),
            'alamat_ip'       => $ip ?? request()?->ip(),
        ]);
    }

    public function kirimNotifikasi(?int $idPenerima, string $tipe, string $isi): void
    {
        if (! $idPenerima || ! Schema::hasTable('notifikasi') || ! Schema::hasTable('pengguna')) {
            return;
        }

        if (! DB::table('pengguna')->where('id_pengguna', $idPenerima)->exists()) {
            return;
        }

        DB::table('notifikasi')->insert([
            'id_penerima'  => $idPenerima,
            'tipe'         => $tipe,
            'isi'          => $isi,
            'dikirim_pada' => now(),
            'dibaca_pada'  => null,
        ]);
    }

    public function kirimNotifikasiKeSiswaKelas(?int $idKelas, string $tipe, string $isi): void
    {
        if (! $idKelas || ! Schema::hasTable('anggota_kelas') || ! Schema::hasTable('siswa')) {
            return;
        }

        $penerimaIds = DB::table('anggota_kelas')
            ->join('siswa', 'siswa.id_siswa', '=', 'anggota_kelas.id_siswa')
            ->where('anggota_kelas.id_kelas', $idKelas)
            ->pluck('siswa.id_pengguna')
            ->unique()
            ->all();

        foreach ($penerimaIds as $idPengguna) {
            $this->kirimNotifikasi((int) $idPengguna, $tipe, $isi);
        }
    }
}
