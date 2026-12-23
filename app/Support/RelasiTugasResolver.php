<?php

namespace App\Support;

use App\Models\JenjangPendidikan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyediakan pengisian relasi bawaan secara aman saat membuat entitas Tugas dan PengumpulanTugas
 * (kompatibilitas pengujian & data warisan Sprint 1 pada modul Penugasan dan Evaluasi).
 */
class RelasiTugasResolver
{
    public static function lengkapiDefaultTugas(Tugas $tugas): void
    {
        if (empty($tugas->id_pengajar)) {
            $tugas->id_pengajar = $tugas->user_id ?? auth()->id() ?? 1;
        }

        self::pastikanPengajarTersedia((int) $tugas->id_pengajar);

        if (empty($tugas->id_kelas)) {
            $tugas->id_kelas = self::resolveKelasDefault($tugas);
        }
    }

    public static function lengkapiDefaultPengumpulan(PengumpulanTugas $pengumpulan): void
    {
        if (empty($pengumpulan->id_tugas) && ! empty($pengumpulan->tugas_id)) {
            $pengumpulan->id_tugas = $pengumpulan->tugas_id;
        }

        if (empty($pengumpulan->id_siswa) && ! empty($pengumpulan->user_id)) {
            $pengumpulan->id_siswa = self::pastikanSiswaTersedia((int) $pengumpulan->user_id);
        }

        if (empty($pengumpulan->versi)) {
            $pengumpulan->versi = 1;
        }
    }

    private static function pastikanPengajarTersedia(int $idPengajar): void
    {
        if (! Schema::hasTable('pengajar')
            || DB::table('pengajar')->where('id_pengajar', $idPengajar)->exists()) {
            return;
        }

        $user = User::find($idPengajar);
        if (! $user) {
            return;
        }

        EvaluasiHelper::pastikanPenggunaAda($user);

        DB::table('pengajar')->insert([
            'id_pengajar' => $user->id,
            'id_pengguna' => $user->id,
            'nidn'        => str_pad((string) (102022000000 + $user->id), 12, '0', STR_PAD_LEFT),
        ]);
    }

    private static function pastikanSiswaTersedia(int $userId): int
    {
        $siswaId = DB::table('siswa')->where('id_pengguna', $userId)->value('id_siswa');
        if ($siswaId) {
            return (int) $siswaId;
        }

        return (int) DB::table('siswa')->insertGetId([
            'id_pengguna' => $userId,
            'nis'         => str_pad((string) (2026000000 + $userId), 10, '0', STR_PAD_LEFT),
        ]);
    }

    private static function resolveKelasDefault(Tugas $tugas): int
    {
        $kelasId = Kelas::first()?->id_kelas;
        if ($kelasId) {
            return (int) $kelasId;
        }

        $jenjang = JenjangPendidikan::firstOrCreate(['nama' => 'SMP'], ['urutan' => 1]);
        $mapel = MataPelajaran::firstOrCreate(
            ['kode' => 'UMUM'],
            ['nama' => 'Umum', 'id_jenjang' => $jenjang->id_jenjang]
        );

        return (int) Kelas::create([
            'nama'         => $tugas->kelas ?: 'Kelas Umum',
            'id_mapel'     => $mapel->id_mapel,
            'id_pengajar'  => $tugas->id_pengajar,
            'tahun_ajaran' => '2026/2027',
            'kuota'        => 30,
            'status_aktif' => true,
        ])->id_kelas;
    }
}
