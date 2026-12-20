<?php

namespace Database\Seeders;

use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class TugasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pastikan ada pengajar
        $pengajar = User::where('role', 'pengajar')->first();
        if (! $pengajar) {
            $pengajar = User::create([
                'name'     => 'Bayu Samudera',
                'email'    => 'bayusamudera403@gmail.com',
                'password' => bcrypt('password123'),
                'role'     => 'pengajar',
            ]);
        }

        // Pastikan ada siswa
        $siswa = User::where('role', 'siswa')->first();
        if (! $siswa) {
            $siswa = User::create([
                'name'     => 'Siswa A',
                'email'    => 'siswa@belajaryuk.id',
                'password' => bcrypt('password123'),
                'role'     => 'siswa',
            ]);
        }

        // Tugas 1: Latihan Bab 2 (Aktif)
        $tugas1 = Tugas::firstOrCreate(
            ['judul' => 'Latihan Bab 2', 'kelas' => '8A'],
            [
                'user_id'     => $pengajar->id,
                'deskripsi'   => 'Kerjakan soal latihan halaman 45-48 buku paket matematika.',
                'batas_waktu' => Carbon::now()->addDays(5)->setTime(23, 59, 0),
                'status'      => 'aktif',
            ]
        );

        // Tugas 2: Ringkasan Bab 1 (Ditutup)
        $tugas2 = Tugas::firstOrCreate(
            ['judul' => 'Ringkasan Bab 1', 'kelas' => '8A'],
            [
                'user_id'     => $pengajar->id,
                'deskripsi'   => 'Buat ringkasan materi bab 1 minimal 2 lembar folio.',
                'batas_waktu' => Carbon::now()->subDays(5)->setTime(23, 59, 0),
                'status'      => 'ditutup',
            ]
        );

        // Tambah contoh pengumpulan untuk tugas 2 (agar bisa menguji aturan: jika sudah ada pengumpulan, tidak bisa dihapus)
        PengumpulanTugas::firstOrCreate(
            ['tugas_id' => $tugas2->id, 'user_id' => $siswa->id],
            [
                'waktu_kirim' => Carbon::now()->subDays(6)->setTime(14, 2, 0),
                'status'      => 'terkirim',
                'catatan'     => 'Ringkasan sudah lengkap pak',
            ]
        );
    }
}
