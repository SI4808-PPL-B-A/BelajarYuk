<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Data contoh Sprint 1 (INF-01, INF-02, PBI-01, 02, 04, 05, 06, 07, 08, 10, 14, 16, 19).
 *
 * Password semua akun demo: password
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sandi = Hash::make('password');

        // 1. Akun demo utama (disinkronkan ke tabel `users` dan `pengguna` dengan ID identik)
        $pengguna = [];
        foreach ([
            ['Admin Pusat', 'admin@belajaryuk.test', 'admin'],
            ['Sari Wulandari', 'sari@belajaryuk.test', 'pengajar'],
            ['Bimo Prasetyo', 'bimo@belajaryuk.test', 'pengajar'],
            ['Nadia Rahmawati', 'nadia@belajaryuk.test', 'siswa'],
            ['Rizky Ananda', 'rizky@belajaryuk.test', 'siswa'],
            ['Tiara Kusuma', 'tiara@belajaryuk.test', 'siswa'],
            ['Fajar Nugroho', 'fajar@belajaryuk.test', 'siswa'],
            ['Maya Anggraini', 'maya@belajaryuk.test', 'siswa'],
            ['Admin BelajarYuk', 'admin@belajaryuk.com', 'admin'],
            ['Budi Santoso, M.Pd.', 'pengajar@belajaryuk.com', 'pengajar'],
            ['Zacky Siswa Teladan', 'siswa@belajaryuk.com', 'siswa'],
        ] as [$nama, $email, $peran]) {
            $id = DB::table('pengguna')->where('email', $email)->value('id_pengguna');
            if (! $id) {
                $id = DB::table('pengguna')->insertGetId([
                    'nama' => $nama,
                    'email' => $email,
                    'kata_sandi' => $sandi,
                    'peran' => $peran,
                    'dibuat_pada' => now(),
                ]);
            }
            $pengguna[$email] = $id;

            if (Schema::hasTable('users')) {
                DB::table('users')->updateOrInsert(
                    ['id' => $id],
                    [
                        'name' => $nama,
                        'email' => $email,
                        'password' => $sandi,
                        'role' => $peran,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        // 2. Jenjang Pendidikan (PBI-04)
        foreach ([
            ['Sekolah Dasar', 'Jenjang pendidikan dasar sembilan tahun tahap pertama.', 1],
            ['Sekolah Menengah Pertama', 'Jenjang lanjutan dari sekolah dasar.', 2],
            ['Sekolah Menengah Atas', 'Jenjang akhir pendidikan menengah.', 3],
        ] as [$nama, $deskripsi, $urutan]) {
            if (! DB::table('jenjang_pendidikan')->where('nama', $nama)->exists()) {
                DB::table('jenjang_pendidikan')->insert(compact('nama', 'deskripsi', 'urutan'));
            }
        }
        $jenjang = DB::table('jenjang_pendidikan')->pluck('id_jenjang', 'nama');

        // 3. Mata Pelajaran (PBI-05)
        foreach ([
            ['MTK-SMA', 'Matematika', 'Sekolah Menengah Atas'],
            ['BIOSMA', 'Biologi', 'Sekolah Menengah Atas'],
            ['BING-SMA', 'Bahasa Inggris', 'Sekolah Menengah Atas'],
            ['MTK-SMP', 'Matematika', 'Sekolah Menengah Pertama'],
        ] as [$kode, $nama, $jj]) {
            if (! DB::table('mata_pelajaran')->where('kode', $kode)->exists()) {
                DB::table('mata_pelajaran')->insert([
                    'kode' => $kode,
                    'nama' => $nama,
                    'id_jenjang' => $jenjang[$jj],
                ]);
            }
        }
        $mapel = DB::table('mata_pelajaran')->pluck('id_mapel', 'kode');

        // 4. Profil Pengajar (PBI-02)
        foreach ([
            ['sari@belajaryuk.test', '198803120001', 'D3 Teknik Informatika', 'Pengajar Matematika dan Pemrograman.'],
            ['bimo@belajaryuk.test', '199007250002', 'S1 Pendidikan Matematika', 'Pengajar Biologi dan Sains.'],
            ['pengajar@belajaryuk.com', '199105100003', 'S1 Pendidikan Matematika', 'Tutor Matematika SMP dan SMA.'],
        ] as [$email, $nidn, $pendidikan, $biografi]) {
            if (! DB::table('pengajar')->where('id_pengguna', $pengguna[$email])->exists()) {
                DB::table('pengajar')->insert([
                    'id_pengajar' => $pengguna[$email],
                    'id_pengguna' => $pengguna[$email],
                    'nidn' => $nidn,
                    'biografi' => $biografi,
                    'pendidikan_terakhir' => $pendidikan,
                ]);
            }
        }
        $pengajar = DB::table('pengajar')
            ->join('pengguna', 'pengguna.id_pengguna', '=', 'pengajar.id_pengguna')
            ->pluck('pengajar.id_pengajar', 'pengguna.email');

        // 5. Data Siswa (PBI-01)
        foreach ([
            ['nadia@belajaryuk.test', '2026100001'],
            ['rizky@belajaryuk.test', '2026100002'],
            ['tiara@belajaryuk.test', '2026100003'],
            ['fajar@belajaryuk.test', '2026100004'],
            ['maya@belajaryuk.test', '2026100005'],
            ['siswa@belajaryuk.com', '2026100006'],
        ] as [$email, $nis]) {
            if (! DB::table('siswa')->where('id_pengguna', $pengguna[$email])->exists()) {
                DB::table('siswa')->insert([
                    'id_pengguna' => $pengguna[$email],
                    'nis' => $nis,
                    'id_jenjang' => $jenjang['Sekolah Menengah Atas'],
                    'tanggal_lahir' => '2008-04-12',
                    'alamat' => 'Bandung, Jawa Barat',
                ]);
            }
        }
        $siswa = DB::table('siswa')
            ->join('pengguna', 'pengguna.id_pengguna', '=', 'siswa.id_pengguna')
            ->pluck('siswa.id_siswa', 'pengguna.email');

        $siswaUtama = ['nadia@belajaryuk.test', 'rizky@belajaryuk.test', 'tiara@belajaryuk.test', 'fajar@belajaryuk.test', 'maya@belajaryuk.test'];

        // 6. Kelas Pembelajaran (PBI-06)
        foreach ([
            ['XII RPL 1 — Matematika', 'MTK-SMA', 'sari@belajaryuk.test', 30],
            ['XII RPL 1 — Biologi', 'BIOSMA', 'bimo@belajaryuk.test', 30],
            ['XI RPL 2 — Bahasa Inggris', 'BING-SMA', 'sari@belajaryuk.test', 28],
            ['Matematika SMP 8A', 'MTK-SMP', 'pengajar@belajaryuk.com', 30],
        ] as [$nama, $mk, $dosen, $kuota]) {
            $id = DB::table('kelas')->where('nama', $nama)->value('id_kelas');
            if (! $id) {
                $id = DB::table('kelas')->insertGetId([
                    'nama' => $nama,
                    'id_mapel' => $mapel[$mk],
                    'id_pengajar' => $pengajar[$dosen],
                    'tahun_ajaran' => '2026/2027',
                    'kuota' => $kuota,
                    'status_aktif' => true,
                ]);
            }
            if ($dosen === 'pengajar@belajaryuk.com') {
                DB::table('anggota_kelas')->updateOrInsert(
                    ['id_kelas' => $id, 'id_siswa' => $siswa['siswa@belajaryuk.com']],
                    ['bergabung_pada' => now()]
                );
            } else {
                $daftar = array_slice($siswaUtama, 0, $mk === 'BING-SMA' ? 3 : 5);
                foreach ($daftar as $email) {
                    DB::table('anggota_kelas')->updateOrInsert(
                        ['id_kelas' => $id, 'id_siswa' => $siswa[$email]],
                        ['bergabung_pada' => now()]
                    );
                }
            }
        }
        $kelas = DB::table('kelas')->pluck('id_kelas', 'nama');

        // 7. Bab, Topik & Materi Belajar (PBI-07 & PBI-08)
        foreach ([
            ['XII RPL 1 — Matematika', 'Barisan dan Deret', ['Barisan Aritmetika', 'Deret Geometri']],
            ['XII RPL 1 — Biologi', 'Genetika Dasar', ['Pewarisan Sifat', 'Mutasi']],
        ] as [$namaKelas, $judulBab, $daftarTopik]) {
            $idMapel = DB::table('kelas')->where('nama', $namaKelas)->value('id_mapel');
            $idBab = DB::table('bab')->where(['id_mapel' => $idMapel, 'judul' => $judulBab])->value('id_bab');
            if (! $idBab) {
                $idBab = DB::table('bab')->insertGetId([
                    'id_mapel' => $idMapel,
                    'judul' => $judulBab,
                    'urutan' => 1,
                ]);
            }
            foreach ($daftarTopik as $i => $judulTopik) {
                $idTopik = DB::table('topik')->where(['id_bab' => $idBab, 'judul' => $judulTopik])->value('id_topik');
                if (! $idTopik) {
                    $idTopik = DB::table('topik')->insertGetId([
                        'id_bab' => $idBab,
                        'judul' => $judulTopik,
                        'urutan' => $i + 1,
                    ]);
                }
                if (! DB::table('materi')->where('id_topik', $idTopik)->exists()) {
                    DB::table('materi')->insert([
                        'id_topik' => $idTopik,
                        'id_pengajar' => DB::table('kelas')->where('nama', $namaKelas)->value('id_pengajar'),
                        'tipe' => $i % 2 === 0 ? 'pdf' : 'teks',
                        'judul' => $judulTopik.' — modul belajar',
                        'isi_teks' => 'Ringkasan materi '.$judulTopik.' beserta contoh soalnya.',
                        'tautan' => null,
                        'path_berkas' => 'materi/'.$idTopik.'.pdf',
                        'unggah_pada' => now()->subDays($i + 1),
                    ]);
                }
            }
        }

        // 8. Tugas (PBI-10)
        if (! DB::table('tugas')->where('judul', 'Latihan Barisan dan Deret')->exists()) {
            DB::table('tugas')->insert([
                'id_kelas' => $kelas['XII RPL 1 — Matematika'],
                'id_pengajar' => $pengajar['sari@belajaryuk.test'],
                'user_id' => $pengguna['sari@belajaryuk.test'],
                'kelas' => 'XII RPL 1',
                'judul' => 'Latihan Barisan dan Deret',
                'deskripsi' => 'Kerjakan soal 1–10 dan kumpulkan sebelum tenggat.',
                'metode_pengumpulan' => 'berkas',
                'batas_waktu' => now()->addDays(3),
                'status' => 'terbit',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (! DB::table('tugas')->where('judul', 'Latihan Aljabar Bab 2')->exists()) {
            DB::table('tugas')->insert([
                'id_kelas' => $kelas['Matematika SMP 8A'],
                'id_pengajar' => $pengajar['pengajar@belajaryuk.com'],
                'user_id' => $pengguna['pengajar@belajaryuk.com'],
                'kelas' => '8A',
                'judul' => 'Latihan Aljabar Bab 2',
                'deskripsi' => 'Kerjakan soal latihan 1 sampai 10 di buku paket Matematika.',
                'metode_pengumpulan' => 'berkas',
                'batas_waktu' => now()->addDays(4),
                'status' => 'terbit',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 9. Pencatatan Kehadiran (PBI-14)
        if (! DB::table('absensi')->exists()) {
            foreach ($siswaUtama as $i => $email) {
                DB::table('absensi')->insert([
                    'id_kelas' => $kelas['XII RPL 1 — Matematika'],
                    'id_siswa' => $siswa[$email],
                    'tanggal_pertemuan' => now()->subDays($i + 1)->toDateString(),
                    'status' => ['hadir', 'hadir', 'izin', 'hadir', 'sakit'][$i % 5],
                    'keterangan' => null,
                ]);
            }
        }

        if (Schema::hasTable('attendances') && ! DB::table('attendances')->exists()) {
            DB::table('attendances')->insert([
                [
                    'user_id' => $pengguna['siswa@belajaryuk.com'],
                    'date' => now()->toDateString(),
                    'clock_in' => '08:00:00',
                    'clock_out' => '10:00:00',
                    'status' => 'Hadir',
                    'notes' => 'Pertemuan 1 - Pembukaan Kelas Matematika',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'user_id' => $pengguna['pengajar@belajaryuk.com'],
                    'date' => now()->toDateString(),
                    'clock_in' => '07:45:00',
                    'clock_out' => '10:15:00',
                    'status' => 'Hadir',
                    'notes' => 'Pengajar Kelas 8A',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        // 10. Forum Diskusi Publik (PBI-16)
        if (! DB::table('topik_diskusi')->exists()) {
            $idForum = DB::table('topik_diskusi')->insertGetId([
                'id_kelas' => $kelas['XII RPL 1 — Matematika'],
                'id_pembuat' => $pengguna['tiara@belajaryuk.test'],
                'judul' => 'Beda rasio pada deret geometri',
                'isi' => 'Bagaimana menentukan rasio bila hanya diketahui dua suku?',
                'status' => 'buka',
                'dibuat_pada' => now()->subHours(6),
            ]);
            foreach ([
                ['sari@belajaryuk.test', 'Bagi suku kedua dengan suku pertama.', true],
                ['rizky@belajaryuk.test', 'Saya masih bingung kalau sukunya tidak berurutan.', false],
            ] as [$email, $isi, $utama]) {
                DB::table('balasan_diskusi')->insert([
                    'id_topik_diskusi' => $idForum,
                    'id_penulis' => $pengguna[$email],
                    'isi' => $isi,
                    'diterima_sebagai_jawaban_utama' => $utama,
                    'dibuat_pada' => now()->subHours(3),
                ]);
            }
        }

        // 11. Pengumuman (PBI-19)
        if (! DB::table('pengumuman')->exists()) {
            foreach ([
                ['Jadwal Ujian Akhir Semester ganjil', 'UAS dilaksanakan pada pekan 15. Siswa wajib mencetak kartu ujian.', 'semua', 'tayang'],
                ['Pembukaan kelas pendampingan baru', 'Pendaftaran kelas pendampingan dibuka sampai akhir bulan.', 'siswa', 'tayang'],
                ['Rapat koordinasi pengajar', 'Rapat pengajar dilaksanakan daring pada Jumat.', 'pengajar', 'draf'],
            ] as [$judul, $isi, $sasaran, $status]) {
                DB::table('pengumuman')->insert([
                    'id_pembuat' => $pengguna['admin@belajaryuk.test'],
                    'judul' => $judul,
                    'isi' => $isi,
                    'tanggal_tayang' => now(),
                    'peran_sasaran' => $sasaran,
                    'status' => $status,
                ]);
            }
        }

        // 12. Notifikasi & Log Audit
        if (! DB::table('notifikasi')->exists()) {
            foreach ([
                ['nadia@belajaryuk.test', 'tugas', 'Tugas baru: Latihan Barisan dan Deret'],
                ['rizky@belajaryuk.test', 'tugas', 'Tugas baru: Latihan Barisan dan Deret'],
                ['tiara@belajaryuk.test', 'tugas', 'Tugas baru: Latihan Barisan dan Deret'],
                ['sari@belajaryuk.test', 'tugas', 'Tugas Latihan Barisan dan Deret telah terbit.'],
                ['bimo@belajaryuk.test', 'pengumuman', 'Pengumuman baru dari Admin Pusat.'],
                ['admin@belajaryuk.test', 'pengumuman', 'Ringkasan sistem BelajarYuk Sprint 1 siap dipantau.'],
                ['admin@belajaryuk.com', 'pengumuman', 'Selamat datang di BelajarYuk!'],
                ['pengajar@belajaryuk.com', 'tugas', 'Kelas Matematika SMP 8A siap dikelola.'],
                ['siswa@belajaryuk.com', 'tugas', 'Selamat datang di Kelas Matematika SMP 8A!'],
            ] as [$email, $tipe, $isi]) {
                DB::table('notifikasi')->insert([
                    'id_penerima' => $pengguna[$email],
                    'tipe' => $tipe,
                    'isi' => $isi,
                    'dikirim_pada' => now()->subDay(),
                    'dibaca_pada' => null,
                ]);
            }
        }

        if (! DB::table('log_audit')->exists()) {
            DB::table('log_audit')->insert([
                'id_pengguna' => $pengguna['admin@belajaryuk.test'],
                'aksi' => 'masuk',
                'tabel_terdampak' => 'pengguna',
                'id_baris' => $pengguna['admin@belajaryuk.test'],
                'waktu' => now(),
                'alamat_ip' => '127.0.0.1',
            ]);
        }

        $this->call(KontenJenjangSeeder::class);
    }
}
