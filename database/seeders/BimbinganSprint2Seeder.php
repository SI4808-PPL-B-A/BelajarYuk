<?php

namespace Database\Seeders;

use App\Models\Pengajar;
use App\Models\PercakapanPribadi;
use App\Models\PermintaanBimbingan;
use App\Models\PesanPribadi;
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

        $zacky = $cariSiswa('siswa@belajaryuk.com', 0);
        $nadia = $cariSiswa('nadia@belajaryuk.test', 0);
        $rizky = $cariSiswa('rizky@belajaryuk.test', 1);
        $tiara = $cariSiswa('tiara@belajaryuk.test', 2);
        $fajar = $cariSiswa('fajar@belajaryuk.test', 3);
        $maya  = $cariSiswa('maya@belajaryuk.test', 4);

        $base = Carbon::now()->startOfDay();

        // 1. Slot Sari Wulandari — Terbuka/Tertutup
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
        // Zacky -> Sari Wulandari (Ditolak + chat PBI-17)
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotSari->id_slot, 'id_siswa' => $zacky->id_siswa],
            [
                'id_pengajar' => $sari->id_pengajar,
                'topik' => 'Konsultasi strategi pengerjaan soal literasi UTBK',
                'slot_waktu' => $slotSari->slot_waktu,
                'status' => 'ditolak',
                'catatan_siswa' => 'Apakah saya bisa ikut di sesi pagi ini, Bu?',
                'catatan_pengajar' => 'Maaf Zacky, sesi ini sedang diprioritaskan untuk kelas XII. Silakan hubungi Ibu di percakapan untuk jadwal pengganti minggu depan ya.',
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

        // 3. Slot Bayu Samudera — Terbuka (kuota 3: Fajar menunggu + Zacky disetujui + 1 sisa)
        $slotBayu = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $bayu->id_pengajar, 'slot_waktu' => $base->copy()->addDays(4)->setTime(15, 0)],
            ['topik' => 'Review Tugas Algoritma & Basis Data', 'kuota' => 3, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );
        if ($slotBayu->kuota < 3) {
            $slotBayu->update(['kuota' => 3, 'status' => 'terbuka']);
        }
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
        // Zacky -> Bayu Samudera (Disetujui + chat PBI-17)
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBayu->id_slot, 'id_siswa' => $zacky->id_siswa],
            [
                'id_pengajar' => $bayu->id_pengajar,
                'topik' => 'Konsultasi rancangan ERD dan optimasi query SQL',
                'slot_waktu' => $slotBayu->slot_waktu,
                'status' => 'disetujui',
                'catatan_siswa' => 'Ingin cek relasi antar tabel untuk proyek semester.',
                'catatan_pengajar' => 'Disetujui, Zacky. Silakan kirim draf ERD lewat percakapan sebelum sesi dimulai ya.',
            ]
        );

        // 4. Slot Ramdani Bagaskara — Terbuka (Zacky menunggu -> tombol Ubah & Batalkan tampil di Siswa)
        $slotRamdani = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $ramdani->id_pengajar, 'slot_waktu' => $base->copy()->addDays(5)->setTime(9, 0)],
            ['topik' => 'Konsultasi Strategi Belajar Mingguan', 'kuota' => 3, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );
        if ($slotRamdani->kuota < 3) {
            $slotRamdani->update(['kuota' => 3, 'status' => 'terbuka']);
        }
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotRamdani->id_slot, 'id_siswa' => $zacky->id_siswa],
            [
                'id_pengajar' => $ramdani->id_pengajar,
                'topik' => 'Penyusunan jadwal belajar efektif menjelang UAS',
                'slot_waktu' => $slotRamdani->slot_waktu,
                'status' => 'menunggu',
                'catatan_siswa' => 'Ingin diskusi pembagian waktu antara praktikum dan latihan soal.',
                'catatan_pengajar' => null,
            ]
        );

        // 5. Slot Budi Santoso — Terbuka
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

        // 6. Isi contoh Percakapan Pribadi (PBI-17) untuk Zacky <-> Bayu Samudera & Zacky <-> Sari Wulandari
        $chatBayu = PercakapanPribadi::firstOrCreate(
            ['id_siswa' => $zacky->id_siswa, 'id_pengajar' => $bayu->id_pengajar],
            ['status' => 'terbuka', 'terbuka_pada' => now()->subHours(4), 'tertutup_pada' => null]
        );
        $pesanBayu = [
            [$zacky->id_pengguna, 'Permisi Pak Bayu, terima kasih pengajuan bimbingan ERD saya sudah disetujui. Apakah saya perlu membawa file rancangan tabel dari praktikum kemarin?', 180, true],
            [$bayu->id_pengguna, 'Halo Zacky, iya bawa saja file ERD dan contoh tabel transaksi kamu ya. Nanti kita cek bareng normalisasi 1NF sampai 3NF-nya.', 165, true],
            [$zacky->id_pengguna, 'Siap Pak, terima kasih arahannya. Sampai bertemu di jadwal bimbingan!', 150, true],
            [$bayu->id_pengguna, 'Sama-sama. Oh iya, sekalian siapkan 2-3 query SQL yang menurut kamu masih lambat atau hasilnya belum sesuai, nanti kita bedah bareng pakai EXPLAIN.', 120, true],
            [$zacky->id_pengguna, 'Baik Pak, kebetulan ada query JOIN 4 tabel untuk laporan rekap yang masih sering duplikat barisnya. Nanti saya bawa sekalian skrip migrasi dan seedernya.', 95, true],
            [$bayu->id_pengguna, 'Bagus, itu kasus yang pas banget buat dibahas. Kalau ada kendala sebelum sesi dimulai, kabari saja lewat chat ini ya.', 70, true],
            [$zacky->id_pengguna, 'Siap Pak Bayu, terima kasih banyak!', 45, false],
        ];
        foreach ($pesanBayu as [$pengirimId, $isi, $menitLalu, $sudahDibaca]) {
            PesanPribadi::firstOrCreate(
                ['id_percakapan' => $chatBayu->id_percakapan, 'isi' => $isi],
                [
                    'id_pengguna_pengirim' => $pengirimId,
                    'waktu_kirim' => now()->subMinutes($menitLalu),
                    'dibaca_pada' => $sudahDibaca ? now()->subMinutes(max(1, $menitLalu - 4)) : null,
                ]
            );
        }

        $chatSari = PercakapanPribadi::firstOrCreate(
            ['id_siswa' => $zacky->id_siswa, 'id_pengajar' => $sari->id_pengajar],
            ['status' => 'terbuka', 'terbuka_pada' => now()->subHours(5), 'tertutup_pada' => null]
        );
        $pesanSari = [
            [$zacky->id_pengguna, 'Selamat siang Bu Sari, terkait pengajuan bimbingan literasi yang ditolak tadi, kira-kira minggu depan Ibu luang di hari apa ya?', 210, true],
            [$sari->id_pengguna, 'Halo Zacky, minggu depan Ibu kosong hari Selasa pukul 10.00 WIB. Nanti Ibu buka slot barunya ya, silakan langsung ajukan di sana.', 190, true],
            [$zacky->id_pengguna, 'Baik Bu, jam 10.00 hari Selasa saya kosong. Untuk persiapannya, materi apa saja yang sebaiknya saya pelajari lebih dulu sebelum bimbingan?', 160, true],
            [$sari->id_pengguna, 'Coba kerjakan dulu 1 paket latihan Literasi Bahasa Indonesia dan tandai soal yang paling menyita waktu, terutama soal simpulan paragraf dan ide pokok.', 135, true],
            [$zacky->id_pengguna, 'Siap Bu, kemarin saya memang paling lama di bagian membandingkan dua teks yang panjang. Nanti saya rangkum nomor-nomor yang masih bikin ragu.', 105, true],
            [$sari->id_pengguna, 'Sip, itu nanti langsung jadi fokus utama kita supaya strategi skimming dan scanning kamu makin cepat. Sampai ketemu minggu depan ya, Zacky!', 80, true],
            [$zacky->id_pengguna, 'Terima kasih banyak Bu Sari, sampai ketemu minggu depan!', 55, false],
        ];
        foreach ($pesanSari as [$pengirimId, $isi, $menitLalu, $sudahDibaca]) {
            PesanPribadi::firstOrCreate(
                ['id_percakapan' => $chatSari->id_percakapan, 'isi' => $isi],
                [
                    'id_pengguna_pengirim' => $pengirimId,
                    'waktu_kirim' => now()->subMinutes($menitLalu),
                    'dibaca_pada' => $sudahDibaca ? now()->subMinutes(max(1, $menitLalu - 5)) : null,
                ]
            );
        }

        $this->command?->info('BimbinganSprint2Seeder selesai: slot lintas pengajar, permintaan lengkap Zacky, & contoh percakapan PBI-17 siap.');
    }
}