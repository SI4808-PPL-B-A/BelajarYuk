<?php

namespace Database\Seeders;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@belajaryuk.com'],
            [
                'name'     => 'Admin BelajarYuk',
                'password' => Hash::make('password'),
                'role'     => 'admin',
            ]
        );

        $pengajar = User::firstOrCreate(
            ['email' => 'pengajar@belajaryuk.com'],
            [
                'name'     => 'Budi Santoso, M.Pd.',
                'password' => Hash::make('password'),
                'role'     => 'pengajar',
            ]
        );

        $siswa = User::firstOrCreate(
            ['email' => 'siswa@belajaryuk.com'],
            [
                'name'     => 'Zacky Siswa Teladan',
                'password' => Hash::make('password'),
                'role'     => 'siswa',
            ]
        );

        // Seed Contoh Pengumuman
        Pengumuman::firstOrCreate(
            ['judul' => 'Libur Akhir Pekan'],
            [
                'id_pembuat'     => $admin->id,
                'isi'            => 'Diberitahukan kepada seluruh siswa dan pengajar bahwa kegiatan bimbingan belajar diliburkan pada hari Sabtu dan Minggu.',
                'tanggal_tayang' => now()->subDays(2),
                'peran_sasaran'  => 'semua',
                'status'         => 'tayang',
            ]
        );

        Pengumuman::firstOrCreate(
            ['judul' => 'Jadwal Ujian Tengah Semester'],
            [
                'id_pembuat'     => $admin->id,
                'isi'            => 'Jadwal pelaksanaan kuis dan evaluasi berkala dapat dilihat pada menu kuis masing-masing kelas mulai pekan depan.',
                'tanggal_tayang' => now()->subHours(5),
                'peran_sasaran'  => 'siswa',
                'status'         => 'tayang',
            ]
        );

        Pengumuman::firstOrCreate(
            ['judul' => 'Koordinasi Kurikulum Baru Pengajar'],
            [
                'id_pembuat'     => $admin->id,
                'isi'            => 'Seluruh pengajar diharap mengunggah modul dan bank soal terbaru untuk semester genap.',
                'tanggal_tayang' => now()->addDays(2),
                'peran_sasaran'  => 'pengajar',
                'status'         => 'jadwal',
            ]
        );
    }
}
