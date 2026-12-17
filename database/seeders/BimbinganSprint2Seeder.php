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

        // 1. Sari Wulandari - Terbuka (Zacky ditolak + chat PBI-17)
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

        // 2. Bayu Samudera - Terbuka (Zacky disetujui + Fajar menunggu)
        $slotBayu = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $bayu->id_pengajar, 'slot_waktu' => $base->copy()->addDays(3)->setTime(15, 0)],
            ['topik' => 'Review Tugas Algoritma & Basis Data', 'kuota' => 3, 'status' => 'terbuka', 'dibuat_pada' => now()]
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

        // 3. Ramdani Bagaskara - Terbuka (Zacky menunggu -> tombol Ubah & Batalkan tampil)
        $slotRamdani = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $ramdani->id_pengajar, 'slot_waktu' => $base->copy()->addDays(4)->setTime(9, 0)],
            ['topik' => 'Konsultasi Strategi Belajar Mingguan', 'kuota' => 3, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );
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

        // 4. Budi Santoso - Terbuka (Zacky disetujui Persamaan Kuadrat + Maya menunggu + Rizky ditolak)
        $slotBudi = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $budi->id_pengajar, 'slot_waktu' => $base->copy()->addDays(4)->setTime(14, 0)],
            ['topik' => 'Evaluasi Materi Semester & Latihan Soal', 'kuota' => 3, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBudi->id_slot, 'id_siswa' => $zacky->id_siswa],
            [
                'id_pengajar' => $budi->id_pengajar,
                'topik' => 'Persamaan Kuadrat dan Fungsi Kuadrat',
                'slot_waktu' => $slotBudi->slot_waktu,
                'status' => 'disetujui',
                'catatan_siswa' => 'Saya masih kesulitan memahami rumus diskriminan, menentukan akar-akar persamaan, dan menggambar grafik fungsi kuadrat.',
                'catatan_pengajar' => 'Baik, Zacky. Bapak akan membantu membahas materi tersebut dan menyiapkan contoh latihan grafiknya.',
            ]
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

        // 5-9. Slot Terbuka tambahan lintas pengajar (siap Ajukan Bimbingan)
        SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $sari->id_pengajar, 'slot_waktu' => $base->copy()->addDays(5)->setTime(10, 0)],
            ['topik' => 'Bedah Soal Penalaran Verbal & Essai', 'kuota' => 3, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );

        SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $ramdani->id_pengajar, 'slot_waktu' => $base->copy()->addDays(5)->setTime(13, 0)],
            ['topik' => 'Konsultasi Strategi Belajar Mingguan', 'kuota' => 2, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );

        $slotBudi2 = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $budi->id_pengajar, 'slot_waktu' => $base->copy()->addDays(6)->setTime(14, 0)],
            ['topik' => 'Evaluasi Materi Semester & Latihan Soal', 'kuota' => 3, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBudi2->id_slot, 'id_siswa' => $tiara->id_siswa],
            [
                'id_pengajar' => $budi->id_pengajar,
                'topik' => 'Latihan soal limit fungsi dan turunan',
                'slot_waktu' => $slotBudi2->slot_waktu,
                'status' => 'menunggu',
                'catatan_siswa' => 'Ingin cek langkah penyelesaian soal bentuk tak tentu.',
                'catatan_pengajar' => null,
            ]
        );

        SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $bayu->id_pengajar, 'slot_waktu' => $base->copy()->addDays(6)->setTime(15, 0)],
            ['topik' => 'Review Tugas Algoritma & Basis Data', 'kuota' => 2, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );

        SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $sari->id_pengajar, 'slot_waktu' => $base->copy()->addDays(7)->setTime(10, 0)],
            ['topik' => 'Persiapan UTBK & Literasi Bahasa', 'kuota' => 3, 'status' => 'terbuka', 'dibuat_pada' => now()]
        );

        // 10-11. Bimo Prasetyo - Penuh (2/2 terisi)
        $slotBimo1 = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $bimo->id_pengajar, 'slot_waktu' => $base->copy()->addDays(3)->setTime(13, 30)],
            ['topik' => 'Pendalaman Kalkulus & Fisika Dasar', 'kuota' => 2, 'status' => 'penuh', 'dibuat_pada' => now()]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBimo1->id_slot, 'id_siswa' => $rizky->id_siswa],
            [
                'id_pengajar' => $bimo->id_pengajar,
                'topik' => 'Penerapan integral tentu pada soal fisika gerak',
                'slot_waktu' => $slotBimo1->slot_waktu,
                'status' => 'disetujui',
                'catatan_siswa' => 'Kesulitan di batas integrasi dan substitusi.',
                'catatan_pengajar' => 'Oke Rizky, kita bahas mulai dari konsep dasar substitusi ya.',
            ]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBimo1->id_slot, 'id_siswa' => $tiara->id_siswa],
            [
                'id_pengajar' => $bimo->id_pengajar,
                'topik' => 'Review latihan turunan parsial menjelang kuis',
                'slot_waktu' => $slotBimo1->slot_waktu,
                'status' => 'menunggu',
                'catatan_siswa' => 'Mohon bantuannya untuk nomor 4 dan 5 di modul.',
                'catatan_pengajar' => null,
            ]
        );

        $slotBimo2 = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $bimo->id_pengajar, 'slot_waktu' => $base->copy()->addDays(5)->setTime(13, 30)],
            ['topik' => 'Pendalaman Kalkulus & Fisika Dasar', 'kuota' => 2, 'status' => 'penuh', 'dibuat_pada' => now()]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBimo2->id_slot, 'id_siswa' => $nadia->id_siswa],
            [
                'id_pengajar' => $bimo->id_pengajar,
                'topik' => 'Pembahasan soal dinamika rotasi dan momen inersia',
                'slot_waktu' => $slotBimo2->slot_waktu,
                'status' => 'disetujui',
                'catatan_siswa' => 'Masih bingung menentukan arah torsi pada sistem katrol.',
                'catatan_pengajar' => 'Disetujui Nadia, bawa catatan gaya bebasnya ya.',
            ]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBimo2->id_slot, 'id_siswa' => $fajar->id_siswa],
            [
                'id_pengajar' => $bimo->id_pengajar,
                'topik' => 'Latihan soal fluida dinamis dan hukum Bernoulli',
                'slot_waktu' => $slotBimo2->slot_waktu,
                'status' => 'disetujui',
                'catatan_siswa' => 'Ingin memperdalam soal pipa venturi.',
                'catatan_pengajar' => 'Siap Fajar, kita bahas 3 contoh kasus pipa venturi.',
            ]
        );

        // 12. Budi Santoso - Tertutup / Bimbingan Selesai (jadwal lewat, Zacky disetujui)
        $slotBudiSelesai = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $budi->id_pengajar, 'slot_waktu' => $base->copy()->subDays(2)->setTime(10, 0)],
            ['topik' => 'Konsultasi Akademik', 'kuota' => 2, 'status' => 'tertutup', 'dibuat_pada' => now()->subDays(4)]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBudiSelesai->id_slot, 'id_siswa' => $zacky->id_siswa],
            [
                'id_pengajar' => $budi->id_pengajar,
                'topik' => 'Konsultasi materi Matematika dan strategi meningkatkan hasil belajar',
                'slot_waktu' => $slotBudiSelesai->slot_waktu,
                'status' => 'disetujui',
                'catatan_siswa' => 'Terutama di bagian kalkulus dasar dan pembagian waktu latihan.',
                'catatan_pengajar' => 'Baik Zacky, permintaan bimbingan disetujui. Silakan hadir sesuai jadwal dan bawa catatan latihannya.',
            ]
        );

        // 13. Bayu Samudera - Tertutup / Bimbingan Selesai (jadwal lewat, Zacky disetujui)
        $slotBayuSelesai = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $bayu->id_pengajar, 'slot_waktu' => $base->copy()->subDay()->setTime(15, 0)],
            ['topik' => 'Evaluasi Query JOIN & Normalisasi Basis Data', 'kuota' => 2, 'status' => 'tertutup', 'dibuat_pada' => now()->subDays(3)]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotBayuSelesai->id_slot, 'id_siswa' => $zacky->id_siswa],
            [
                'id_pengajar' => $bayu->id_pengajar,
                'topik' => 'Review hasil optimasi query JOIN 4 tabel',
                'slot_waktu' => $slotBayuSelesai->slot_waktu,
                'status' => 'disetujui',
                'catatan_siswa' => 'Membawa hasil benchmark EXPLAIN sebelum dan sesudah indexing.',
                'catatan_pengajar' => 'Sesi berjalan lancar. Pastikan composite index diterapkan juga di tabel detail transaksi ya.',
            ]
        );

        // 14. Sari Wulandari - Tertutup / Jadwal Terlewat (jadwal lewat, Zacky tidak daftar)
        $slotSariTerlewat = SlotBimbingan::firstOrCreate(
            ['id_pengajar' => $sari->id_pengajar, 'slot_waktu' => $base->copy()->subDay()->setTime(10, 0)],
            ['topik' => 'Persiapan UTBK & Literasi Bahasa', 'kuota' => 3, 'status' => 'tertutup', 'dibuat_pada' => now()->subDays(3)]
        );
        PermintaanBimbingan::firstOrCreate(
            ['id_slot' => $slotSariTerlewat->id_slot, 'id_siswa' => $nadia->id_siswa],
            [
                'id_pengajar' => $sari->id_pengajar,
                'topik' => 'Review tryout literasi pekan lalu',
                'slot_waktu' => $slotSariTerlewat->slot_waktu,
                'status' => 'disetujui',
                'catatan_siswa' => 'Ingin membahas soal ide pokok yang masih keliru.',
                'catatan_pengajar' => 'Terima kasih Nadia, progres kamu sudah makin cepat.',
            ]
        );

        // Percakapan Pribadi (PBI-17) untuk Zacky <-> Bayu, Sari, Budi, dan Ramdani
        $seedChat = function (Pengajar $pengajar, int $bukaJamLalu, array $pesanList) use ($zacky): void {
            $chat = PercakapanPribadi::firstOrCreate(
                ['id_siswa' => $zacky->id_siswa, 'id_pengajar' => $pengajar->id_pengajar],
                ['status' => 'terbuka', 'terbuka_pada' => now()->subHours($bukaJamLalu), 'tertutup_pada' => null]
            );
            foreach ($pesanList as [$pengirimId, $isi, $menitLalu, $sudahDibaca]) {
                PesanPribadi::firstOrCreate(
                    ['id_percakapan' => $chat->id_percakapan, 'isi' => $isi],
                    [
                        'id_pengguna_pengirim' => $pengirimId,
                        'waktu_kirim' => now()->subMinutes($menitLalu),
                        'dibaca_pada' => $sudahDibaca ? now()->subMinutes(max(1, $menitLalu - 4)) : null,
                    ]
                );
            }
        };

        $seedChat($bayu, 4, [
            [$zacky->id_pengguna, 'Permisi Pak Bayu, terima kasih pengajuan bimbingan ERD saya sudah disetujui. Apakah saya perlu membawa file rancangan tabel dari praktikum kemarin?', 180, true],
            [$bayu->id_pengguna, 'Halo Zacky, iya bawa saja file ERD dan contoh tabel transaksi kamu ya. Nanti kita cek bareng normalisasi 1NF sampai 3NF-nya.', 165, true],
            [$zacky->id_pengguna, 'Siap Pak, terima kasih arahannya. Sampai bertemu di jadwal bimbingan!', 150, true],
            [$bayu->id_pengguna, 'Sama-sama. Oh iya, sekalian siapkan 2-3 query SQL yang menurut kamu masih lambat atau hasilnya belum sesuai, nanti kita bedah bareng pakai EXPLAIN.', 120, true],
            [$zacky->id_pengguna, 'Baik Pak, kebetulan ada query JOIN 4 tabel untuk laporan rekap yang masih sering duplikat barisnya. Nanti saya bawa sekalian skrip migrasi dan seedernya.', 95, true],
            [$bayu->id_pengguna, 'Bagus, itu kasus yang pas banget buat dibahas. Kalau ada kendala sebelum sesi dimulai, kabari saja lewat chat ini ya.', 70, true],
            [$zacky->id_pengguna, 'Siap Pak Bayu, terima kasih banyak!', 45, true],
            [$zacky->id_pengguna, 'Terima kasih banyak untuk sesi bimbingan kemarin, Pak Bayu! Setelah ditambahkan composite index sesuai arahan Bapak, waktu query JOIN 4 tabelnya langsung turun drastis dan tidak duplikat lagi.', 25, true],
            [$bayu->id_pengguna, 'Alhamdulillah, mantap Zacky! Jangan lupa dokumentasikan hasil sebelum dan sesudah optimasi-nya untuk laporan akhir ya. Kalau masih ada kendala lanjutan, kabari saja di sini.', 10, false],
        ]);

        $seedChat($sari, 5, [
            [$zacky->id_pengguna, 'Selamat siang Bu Sari, terkait pengajuan bimbingan literasi yang ditolak tadi, kira-kira minggu depan Ibu luang di hari apa ya?', 210, true],
            [$sari->id_pengguna, 'Halo Zacky, minggu depan Ibu kosong hari Selasa pukul 10.00 WIB. Nanti Ibu buka slot barunya ya, silakan langsung ajukan di sana.', 190, true],
            [$zacky->id_pengguna, 'Baik Bu, jam 10.00 hari Selasa saya kosong. Untuk persiapannya, materi apa saja yang sebaiknya saya pelajari lebih dulu sebelum bimbingan?', 160, true],
            [$sari->id_pengguna, 'Coba kerjakan dulu 1 paket latihan Literasi Bahasa Indonesia dan tandai soal yang paling menyita waktu, terutama soal simpulan paragraf dan ide pokok.', 135, true],
            [$zacky->id_pengguna, 'Siap Bu, kemarin saya memang paling lama di bagian membandingkan dua teks yang panjang. Nanti saya rangkum nomor-nomor yang masih bikin ragu.', 105, true],
            [$sari->id_pengguna, 'Sip, itu nanti langsung jadi fokus utama kita supaya strategi skimming dan scanning kamu makin cepat. Sampai ketemu minggu depan ya, Zacky!', 80, true],
            [$zacky->id_pengguna, 'Terima kasih banyak Bu Sari, sampai ketemu minggu depan!', 55, false],
        ]);

        $seedChat($budi, 6, [
            [$zacky->id_pengguna, 'Selamat pagi Pak Budi, terima kasih untuk sesi konsultasi akademik kemarin. Rencana belajar matematika yang Bapak sarankan sudah mulai saya terapkan.', 300, true],
            [$budi->id_pengguna, 'Sama-sama Zacky, bagus sekali! Terus jaga konsistensi latihan hariannya ya, terutama di bab fungsi kuadrat.', 270, true],
            [$zacky->id_pengguna, 'Baik Pak. Untuk bimbingan Persamaan Kuadrat nanti, apakah ada lembar soal khusus yang perlu saya print dulu?', 220, true],
            [$budi->id_pengguna, 'Cukup bawa catatan latihan dari modul bab 2 saja, nanti Bapak tambahkan 5 soal studi kasus grafik fungsi kuadrat saat sesi berlangsung.', 185, true],
            [$zacky->id_pengguna, 'Siap Pak Budi, terima kasih banyak infonya!', 140, true],
            [$budi->id_pengguna, 'Sampai bertemu di jadwal bimbingan ya, Zacky.', 90, false],
        ]);

        $seedChat($ramdani, 3, [
            [$zacky->id_pengguna, 'Halo Pak Ramdani, saya baru saja mengajukan bimbingan untuk penyusunan jadwal belajar menjelang UAS. Mohon kesediaannya ya Pak.', 110, true],
            [$ramdani->id_pengguna, 'Halo Zacky, pengajuannya sudah masuk di daftar Bapak. Nanti sore Bapak tinjau dan konfirmasi ya.', 85, true],
            [$zacky->id_pengguna, 'Siap Pak, terima kasih banyak!', 60, true],
        ]);

        $this->command?->info('BimbinganSprint2Seeder selesai: 14 slot lengkap, permintaan lintas status, & 4 percakapan PBI-17 siap.');
    }
}