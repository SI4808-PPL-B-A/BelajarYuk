<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\JenjangPendidikan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengumuman;
use App\Models\TopikDiskusi;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // -------------------------------------------------------------
        // 1. Akun Pengguna Utama (INF-01: Admin, Pengajar, Siswa)
        // -------------------------------------------------------------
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

        // Sinkronisasi ke tabel entitas relational (pengguna, pengajar, siswa)
        if (Schema::hasTable('pengguna')) {
            $userList = [$admin, $pengajar, $siswa];
            foreach ($userList as $u) {
                DB::table('pengguna')->updateOrInsert(
                    ['id_pengguna' => $u->id],
                    [
                        'nama'        => $u->name,
                        'email'       => $u->email,
                        'kata_sandi'  => $u->password,
                        'peran'       => $u->role,
                        'dibuat_pada' => now(),
                    ]
                );
            }

            if (Schema::hasTable('pengajar')) {
                DB::table('pengajar')->updateOrInsert(
                    ['id_pengajar' => $pengajar->id],
                    [
                        'id_pengguna'         => $pengajar->id,
                        'nidn'                => '1020220001',
                        'biografi'            => 'Tutor Pengajar Matematika & Sains',
                        'pendidikan_terakhir' => 'S1 Pendidikan Matematika',
                    ]
                );

                if (Schema::hasTable('keahlian_pengajar')) {
                    $k1 = DB::table('keahlian_pengajar')->updateOrInsert(
                        ['kode' => 'KHL-MTK'],
                        ['nama_bidang' => 'Aljabar & Kalkulus Dasar', 'deskripsi' => 'Penguasaan materi konsep aljabar linear dan kalkulus dasar.']
                    );
                    $idK1 = DB::table('keahlian_pengajar')->where('kode', 'KHL-MTK')->value('id_keahlian');
                    if (Schema::hasTable('pengajar_keahlian') && $idK1) {
                        DB::table('pengajar_keahlian')->updateOrInsert(
                            ['id_pengajar' => $pengajar->id, 'id_keahlian' => $idK1],
                            []
                        );
                    }
                }
            }

            if (Schema::hasTable('siswa')) {
                DB::table('siswa')->updateOrInsert(
                    ['id_pengguna' => $siswa->id],
                    [
                        'nis' => 'NIS00001',
                    ]
                );
            }
        }

        // -------------------------------------------------------------
        // 2. Data Induk Akademik (PBI-04, PBI-05, PBI-06 - Bagas)
        // -------------------------------------------------------------
        $sd = JenjangPendidikan::firstOrCreate(
            ['nama' => 'SD'],
            ['deskripsi' => 'Kelas 1 sampai 6 Sekolah Dasar', 'urutan' => 1]
        );

        $smp = JenjangPendidikan::firstOrCreate(
            ['nama' => 'SMP'],
            ['deskripsi' => 'Kelas 7 sampai 9 Sekolah Menengah Pertama', 'urutan' => 2]
        );

        $sma = JenjangPendidikan::firstOrCreate(
            ['nama' => 'SMA'],
            ['deskripsi' => 'Kelas 10 sampai 12 Sekolah Menengah Atas', 'urutan' => 3]
        );

        $mtk = MataPelajaran::firstOrCreate(
            ['kode' => 'MTK-SMP'],
            ['nama' => 'Matematika SMP', 'id_jenjang' => $smp->id_jenjang]
        );

        $ipa = MataPelajaran::firstOrCreate(
            ['kode' => 'IPA-SD'],
            ['nama' => 'Ilmu Pengetahuan Alam', 'id_jenjang' => $sd->id_jenjang]
        );

        $bing = MataPelajaran::firstOrCreate(
            ['kode' => 'ING-SMA'],
            ['nama' => 'Bahasa Inggris', 'id_jenjang' => $sma->id_jenjang]
        );

        $kelas8A = Kelas::firstOrCreate(
            ['nama' => 'Matematika SMP 8A'],
            [
                'id_mapel'     => $mtk->id_mapel,
                'id_pengajar'  => $pengajar->id,
                'tahun_ajaran' => '2026-2027',
                'kuota'        => 30,
                'status_aktif' => true,
            ]
        );

        Kelas::firstOrCreate(
            ['nama' => 'Matematika SMP 8B'],
            [
                'id_mapel'     => $mtk->id_mapel,
                'id_pengajar'  => $pengajar->id,
                'tahun_ajaran' => '2026-2027',
                'kuota'        => 30,
                'status_aktif' => true,
            ]
        );

        // -------------------------------------------------------------
        // 2b. Konten Pembelajaran (PBI-07 & PBI-08 - Manhal)
        // -------------------------------------------------------------
        if (Schema::hasTable('bab')) {
            $bab1 = DB::table('bab')->where('judul', 'Bab 1: Persamaan dan Pertidaksamaan Linear')->first();
            if (!$bab1) {
                $idBab1 = DB::table('bab')->insertGetId([
                    'id_mapel' => $mtk->id_mapel,
                    'judul'    => 'Bab 1: Persamaan dan Pertidaksamaan Linear',
                    'urutan'   => 1,
                ]);

                if (Schema::hasTable('topik')) {
                    $idTopik1 = DB::table('topik')->insertGetId([
                        'id_bab'  => $idBab1,
                        'judul'   => 'Topik 1.1: Konsep Dasar PLSV',
                        'urutan'  => 1,
                    ]);

                    if (Schema::hasTable('materi')) {
                        DB::table('materi')->insert([
                            [
                                'id_topik'    => $idTopik1,
                                'id_pengajar' => $pengajar->id,
                                'tipe'        => 'pdf',
                                'judul'       => 'Modul Panduan Mandiri PLSV.pdf',
                                'isi_teks'    => 'Modul bacaan dan latihan mandiri mengenai persamaan linear satu variabel.',
                                'tautan'      => null,
                                'path_berkas' => 'materi/contoh-plsv.pdf',
                                'unggah_pada' => now()->toDateTimeString(),
                            ],
                            [
                                'id_topik'    => $idTopik1,
                                'id_pengajar' => $pengajar->id,
                                'tipe'        => 'video',
                                'judul'       => 'Video Pembahasan Trik Cepat Aljabar',
                                'isi_teks'    => 'Video rekaman konsep pindah ruas aljabar.',
                                'tautan'      => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                                'path_berkas' => null,
                                'unggah_pada' => now()->toDateTimeString(),
                            ],
                        ]);
                    }
                }
            }
        }

        // -------------------------------------------------------------
        // 3. Pengumuman Resmi (PBI-19 - Zacky)
        // -------------------------------------------------------------
        Pengumuman::firstOrCreate(
            ['judul' => 'Libur Akhir Pekan'],
            [
                'id_pembuat'     => $admin->id,
                'isi'            => "Diberitahukan kepada seluruh siswa dan pengajar bahwa kegiatan bimbingan belajar diliburkan pada hari Sabtu dan Minggu.",
                'tanggal_tayang' => now()->subDays(2),
                'peran_sasaran'  => 'semua',
                'status'         => 'tayang',
            ]
        );

        Pengumuman::firstOrCreate(
            ['judul' => 'Jadwal Ujian Tengah Semester'],
            [
                'id_pembuat'     => $admin->id,
                'isi'            => "Jadwal pelaksanaan kuis dan evaluasi berkala dapat dilihat pada menu kuis masing-masing kelas mulai pekan depan.",
                'tanggal_tayang' => now()->subHours(5),
                'peran_sasaran'  => 'siswa',
                'status'         => 'tayang',
            ]
        );

        Pengumuman::firstOrCreate(
            ['judul' => 'Koordinasi Kurikulum Baru Pengajar'],
            [
                'id_pembuat'     => $admin->id,
                'isi'            => "Seluruh pengajar diharap mengunggah modul dan bank soal terbaru untuk semester genap di menu Konten.",
                'tanggal_tayang' => now()->subHours(3),
                'peran_sasaran'  => 'pengajar',
                'status'         => 'tayang',
            ]
        );

        // -------------------------------------------------------------
        // 4. Manajemen Tugas (PBI-10 - Bayu)
        // -------------------------------------------------------------
        if (Schema::hasTable('tugas')) {
            Tugas::firstOrCreate(
                ['judul' => 'Latihan Aljabar Bab 2'],
                [
                    'user_id'     => $pengajar->id,
                    'deskripsi'   => 'Kerjakan soal latihan 1 sampai 10 di buku paket Matematika hal 45.',
                    'kelas'       => '8A',
                    'batas_waktu' => now()->addDays(3)->setTime(23, 59),
                    'status'      => 'aktif',
                ]
            );

            Tugas::firstOrCreate(
                ['judul' => 'Tugas Mandiri Persamaan Linier'],
                [
                    'user_id'     => $pengajar->id,
                    'deskripsi'   => 'Selesaikan tugas mandiri dan kumpulkan tepat waktu sebelum batas akhir.',
                    'kelas'       => '8A',
                    'batas_waktu' => now()->addDays(5)->setTime(17, 0),
                    'status'      => 'aktif',
                ]
            );
        }

        // -------------------------------------------------------------
        // 5. Presensi Kehadiran (PBI-14 - Hans)
        // -------------------------------------------------------------
        if (Schema::hasTable('attendances')) {
            Attendance::firstOrCreate(
                ['user_id' => $siswa->id, 'date' => now()->toDateString()],
                [
                    'clock_in'  => '08:00:00',
                    'clock_out' => '10:00:00',
                    'status'    => 'Hadir',
                    'notes'     => 'Pertemuan 1 - Pembukaan Kelas Matematika',
                ]
            );

            Attendance::firstOrCreate(
                ['user_id' => $pengajar->id, 'date' => now()->toDateString()],
                [
                    'clock_in'  => '07:45:00',
                    'clock_out' => '10:15:00',
                    'status'    => 'Hadir',
                    'notes'     => 'Pengajar Kelas 8A',
                ]
            );
        }

        // -------------------------------------------------------------
        // 6. Forum Diskusi Publik (PBI-16 - Dzakki)
        // -------------------------------------------------------------
        if (Schema::hasTable('topik_diskusi')) {
            $topik = TopikDiskusi::firstOrCreate(
                ['judul' => 'Cara Cepat Menyelesaikan Persamaan Kuadrat'],
                [
                    'id_pembuat'  => $siswa->id,
                    'id_kelas'    => $kelas8A->id_kelas,
                    'isi'         => 'Halo teman-teman dan Pak Guru, apakah ada tips atau trik rumus cepat memfaktorkan persamaan kuadrat jika koefisien a lebih dari 1?',
                    'status'      => 'terbuka',
                    'dibuat_pada' => now()->subHours(4),
                ]
            );

            if (Schema::hasTable('balasan_diskusi')) {
                DB::table('balasan_diskusi')->updateOrInsert(
                    ['id_topik_diskusi' => $topik->id_topik_diskusi, 'id_penulis' => $pengajar->id],
                    [
                        'isi'               => 'Bagus sekali pertanyaannya Zacky. Gunakan metode ac: kalikan koefisien a dan c, lalu cari dua bilangan yang hasil kalinya ac dan jumlahnya b.',
                        'diterima_sebagai_jawaban_utama' => true,
                        'dibuat_pada'       => now()->subHours(2),
                    ]
                );
            }
        }
    }
}
