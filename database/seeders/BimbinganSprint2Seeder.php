<?php

namespace Database\Seeders;

use App\Models\Pengajar;
use App\Models\PermintaanBimbingan;
use App\Models\Siswa;
use App\Models\SlotBimbingan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class BimbinganSprint2Seeder extends Seeder
{
    public function run(): void
    {
        $pengajarList = Pengajar::with('pengguna')->orderBy('id_pengajar')->get();
        $siswaList = Siswa::with('pengguna')->orderBy('id_siswa')->get();

        if ($pengajarList->isEmpty() || $siswaList->isEmpty()) {
            $this->command?->warn('Data pengajar atau siswa kosong. Jalankan UserSeeder terlebih dahulu.');
            return;
        }

        $cariPengajar = function (string $email, int $fallbackIndex) use ($pengajarList): Pengajar {
            return $pengajarList->first(fn ($p) => ($p->pengguna->email ?? '') === $email)
                ?? $pengajarList->get($fallbackIndex % $pengajarList->count());
        };

        $cariSiswa = function (string $email, int $fallbackIndex) use ($siswaList): Siswa {
            return $siswaList->first(fn ($s) => ($s->pengguna->email ?? '') === $email)
                ?? $siswaList->get($fallbackIndex % $siswaList->count());
        };

        $sari    = $cariPengajar('sari@belajaryuk.test', 0);
        $bimo    = $cariPengajar('bimo@belajaryuk.test', 1);
        $budi    = $cariPengajar('pengajar@belajaryuk.com', 2);
        $bayu    = $cariPengajar('bayusamudera403@gmail.com', 3);
        $ramdani = $cariPengajar('guru@belajaryuk.id', 4);

        $nadia = $cariSiswa('nadia@belajaryuk.test', 0);
        $rizky = $cariSiswa('rizky@belajaryuk.test', 1);
        $tiara = $cariSiswa('tiara@belajaryuk.test', 2);
        $fajar = $cariSiswa('fajar@belajaryuk.test', 3);
        $maya  = $cariSiswa('maya@belajaryuk.test', 4);

        $base = Carbon::now()->startOfDay();

        // 1. Slot Sari Wulandari — Terbuka (1/3 terisi)
        $slotSari = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $sari->id_pengajar, 'slot_waktu' => $base->copy()->addDays(2)->setTime(10, 0)],
            ['topik' => 'Persiapan UTBK & Literasi Bahasa', 'kuota' => 3, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotSari->id_slot, 'id_siswa' => $nadia->id_siswa],
            [
                'id_pengajar' => $sari->id_pengajar,
                'topik' => 'Latihan soal pemahaman bacaan dan penalaran umum',
                'slot_waktu' => $slotSari->slot_waktu,
                'status' => 'disetujui',
                'catatan_siswa' => 'Saya masih sering kehabisan waktu di bagian teks panjang.',
                'catatan_pengajar' => 'Disetujui, Nadia. Silakan bawa 1 paket tryout terakhir untuk kita bedah bareng.',
            ]
        );

        // 2. Slot Bimo Prasetyo — Penuh (2/2 terisi)
        $slotBimo = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $bimo->id_pengajar, 'slot_waktu' => $base->copy()->addDays(3)->setTime(13, 30)],
            ['topik' => 'Pendalaman Kalkulus & Fisika Dasar', 'kuota' => 2, 'status' => 'penuh', 'dibuat_pada' => now()]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBimo->id_slot, 'id_siswa' => $rizky->id_siswa],
            [
                'id_pengajar' => $bimo->id_pengajar,
                'topik' => 'Penerapan integral tentu pada soal fisika gerak',
                'slot_waktu' => $slotBimo->slot_waktu,
                'status' => 'disetujui',
                'catatan_siswa' => 'Kesulitan di batas integrasi dan substitusi.',
                'catatan_pengajar' => 'Oke Rizky, kita bahas mulai dari konsep dasar substitusi ya.',
            ]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBimo->id_slot, 'id_siswa' => $tiara->id_siswa],
            [
                'id_pengajar' => $bimo->id_pengajar,
                'topik' => 'Review latihan turunan parsial menjelang kuis',
                'slot_waktu' => $slotBimo->slot_waktu,
                'status' => 'menunggu',
                'catatan_siswa' => 'Mohon bantuannya untuk nomor 4 dan 5 di modul.',
                'catatan_pengajar' => null,
            ]
        );

        // 3. Slot Bayu Samudera — Terbuka (1/2 terisi)
        $slotBayu = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $bayu->id_pengajar, 'slot_waktu' => $base->copy()->addDays(4)->setTime(15, 0)],
            ['topik' => 'Review Tugas Algoritma & Basis Data', 'kuota' => 2, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBayu->id_slot, 'id_siswa' => $fajar->id_siswa],
            [
                'id_pengajar' => $bayu->id_pengajar,
                'topik' => 'Normalisasi tabel ERD sampai 3NF',
                'slot_waktu' => $slotBayu->slot_waktu,
                'status' => 'menunggu',
                'catatan_siswa' => 'Masih bingung memisahkan relasi many-to-many.',
                'catatan_pengajar' => null,
            ]
        );

        // 4. Slot Ramdani Bagaskara — Terbuka (0/2 terisi, siap dipesan)
        SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $ramdani->id_pengajar, 'slot_waktu' => $base->copy()->addDays(5)->setTime(9, 0)],
            ['topik' => 'Konsultasi Strategi Belajar Mingguan', 'kuota' => 2, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );

        // 5. Slot Budi Santoso — Terbuka (1/3 terisi aktif + 1 ditolak untuk contoh di akun pengajar@belajaryuk.com)
        $slotBudi = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $budi->id_pengajar, 'slot_waktu' => $base->copy()->addDays(6)->setTime(14, 0)],
            ['topik' => 'Evaluasi Materi Semester & Latihan Soal', 'kuota' => 3, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBudi->id_slot, 'id_siswa' => $maya->id_siswa],
            [
                'id_pengajar' => $budi->id_pengajar,
                'topik' => 'Persiapan remedi dan rangkuman bab inti',
                'slot_waktu' => $slotBudi->slot_waktu,
                'status' => 'menunggu',
                'catatan_siswa' => 'Ingin fokus di bab 3 dan 4.',
                'catatan_pengajar' => null,
            ]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBudi->id_slot, 'id_siswa' => $rizky->id_siswa],
            [
                'id_pengajar' => $budi->id_pengajar,
                'topik' => 'Konsultasi tugas proyek lintas mata pelajaran',
                'slot_waktu' => $slotBudi->slot_waktu,
                'status' => 'ditolak',
                'catatan_siswa' => 'Apakah bisa sekalian bahas tugas fisika?',
                'catatan_pengajar' => 'Untuk materi fisika silakan ambil slot Pak Bimo Prasetyo ya, agar lebih sesuai bidangnya.',
            ]
        );

        $this->command?->info('BimbinganSprint2Seeder selesai: 5 slot lintas pengajar & data permintaan berhasil disiapkan.');
    }
}