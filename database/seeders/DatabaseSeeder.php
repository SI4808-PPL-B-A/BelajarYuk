<?php

namespace Database\Seeders;

use App\Models\JenjangPendidikan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $user = User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Pengajar Matematika', 'password' => bcrypt('password')]
        );

        $sd = JenjangPendidikan::firstOrCreate(
            ['nama' => 'SD'],
            ['deskripsi' => 'Kelas 1 sampai 6', 'urutan' => 1]
        );

        $smp = JenjangPendidikan::firstOrCreate(
            ['nama' => 'SMP'],
            ['deskripsi' => 'Kelas 7 sampai 9', 'urutan' => 2]
        );

        $mtk = MataPelajaran::firstOrCreate(
            ['kode' => 'MTK'],
            ['nama' => 'Matematika', 'id_jenjang' => $smp->id_jenjang]
        );

        MataPelajaran::firstOrCreate(
            ['kode' => 'IPA'],
            ['nama' => 'IPA', 'id_jenjang' => $sd->id_jenjang]
        );

        Kelas::firstOrCreate(
            ['nama' => 'Matematika SMP 8A'],
            [
                'id_mapel'     => $mtk->id_mapel,
                'id_pengajar'  => $user->id,
                'tahun_ajaran' => '2026-2027',
                'kuota'        => 30,
                'status_aktif' => true,
            ]
        );

        Kelas::firstOrCreate(
            ['nama' => 'Matematika SMP 8B'],
            [
                'id_mapel'     => $mtk->id_mapel,
                'id_pengajar'  => $user->id,
                'tahun_ajaran' => '2026-2027',
                'kuota'        => 30,
                'status_aktif' => false,
            ]
        );
    }
}
