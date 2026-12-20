<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Data awal lengkap Sprint 1 (INF-01, INF-02, PBI-01, 02, 04, 05, 06, 07, 08, 10, 14, 16, 19).
 *
 * Mencakup seluruh 24 kelas (Kelas 7A–7D, 8A–8D, 9A–9D, 10A–10D, 11A–11D, 12A–12D),
 * tugas di setiap kelas, absensi di setiap kelas, materi & bab/topik di setiap mapel,
 * diskusi forum, pengumuman, notifikasi, dan log audit.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sandi = Hash::make('password');
        $sandi123 = Hash::make('password123');

        // 1. Akun Pengguna (Admin, Pengajar, Siswa) — disinkronkan ke `pengguna` & `users`
        $daftarAkun = [
            // Akun utama & pengujian
            ['Admin Pusat', 'admin@belajaryuk.test', 'admin', $sandi],
            ['Sari Wulandari, S.Pd.', 'sari@belajaryuk.test', 'pengajar', $sandi],
            ['Bimo Prasetyo, M.Si.', 'bimo@belajaryuk.test', 'pengajar', $sandi],
            ['Nadia Rahmawati', 'nadia@belajaryuk.test', 'siswa', $sandi],
            ['Rizky Ananda', 'rizky@belajaryuk.test', 'siswa', $sandi],
            ['Tiara Kusuma', 'tiara@belajaryuk.test', 'siswa', $sandi],
            ['Fajar Nugroho', 'fajar@belajaryuk.test', 'siswa', $sandi],
            ['Maya Anggraini', 'maya@belajaryuk.test', 'siswa', $sandi],
            // Akun demo utama halaman login
            ['Admin BelajarYuk', 'admin@belajaryuk.com', 'admin', $sandi],
            ['Budi Santoso, M.Pd.', 'pengajar@belajaryuk.com', 'pengajar', $sandi],
            ['Zacky Siswa Teladan', 'siswa@belajaryuk.com', 'siswa', $sandi],
            // Akun anggota tim & UserSeeder
            ['Bayu Samudera, M.Kom.', 'bayusamudera403@gmail.com', 'pengajar', $sandi123],
            ['Siswa A Teladan', 'siswa@belajaryuk.id', 'siswa', $sandi123],
            ['Admin Ganteng', 'adminganteng123@gmail.com', 'admin', Hash::make('admin123')],
            ['Ramdani Bagaskara, S.Pd.', 'guru@belajaryuk.id', 'pengajar', $sandi123],
            // Siswa tambahan agar seluruh kelas 7A–12D terisi ramai
            ['Andi Pratama', 'andi@belajaryuk.test', 'siswa', $sandi],
            ['Citra Lestari', 'citra@belajaryuk.test', 'siswa', $sandi],
            ['Dimas Aditya', 'dimas@belajaryuk.test', 'siswa', $sandi],
            ['Eka Putri Maharani', 'eka@belajaryuk.test', 'siswa', $sandi],
            ['Gilang Ramadhan', 'gilang@belajaryuk.test', 'siswa', $sandi],
            ['Hana Salsabila', 'hana@belajaryuk.test', 'siswa', $sandi],
            ['Indra Kurniawan', 'indra@belajaryuk.test', 'siswa', $sandi],
            ['Kartika Dewi', 'kartika@belajaryuk.test', 'siswa', $sandi],
        ];

        $pengguna = [];
        foreach ($daftarAkun as [$nama, $email, $peran, $hashSandi]) {
            $id = DB::table('pengguna')->where('email', $email)->value('id_pengguna');
            if (! $id) {
                $id = DB::table('pengguna')->insertGetId([
                    'nama' => $nama,
                    'email' => $email,
                    'kata_sandi' => $hashSandi,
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
                        'password' => $hashSandi,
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
            ['Sekolah Menengah Pertama', 'Jenjang menengah pertama (Kelas 7, 8, dan 9 — Rombel A, B, C, D).', 2],
            ['Sekolah Menengah Atas', 'Jenjang menengah atas (Kelas 10, 11, dan 12 — Rombel A, B, C, D).', 3],
        ] as [$nama, $deskripsi, $urutan]) {
            if (! DB::table('jenjang_pendidikan')->where('nama', $nama)->exists()) {
                DB::table('jenjang_pendidikan')->insert(compact('nama', 'deskripsi', 'urutan'));
            }
        }
        $jenjang = DB::table('jenjang_pendidikan')->pluck('id_jenjang', 'nama');

        // 3. Mata Pelajaran (PBI-05)
        foreach ([
            ['MTK-SD', 'Matematika Dasar', 'Sekolah Dasar'],
            ['MTK-SMP', 'Matematika SMP', 'Sekolah Menengah Pertama'],
            ['IPA-SMP', 'Ilmu Pengetahuan Alam (IPA)', 'Sekolah Menengah Pertama'],
            ['BING-SMP', 'Bahasa Inggris SMP', 'Sekolah Menengah Pertama'],
            ['BINDO-SMP', 'Bahasa Indonesia SMP', 'Sekolah Menengah Pertama'],
            ['MTK-SMA', 'Matematika SMA', 'Sekolah Menengah Atas'],
            ['BIOSMA', 'Biologi SMA', 'Sekolah Menengah Atas'],
            ['BING-SMA', 'Bahasa Inggris SMA', 'Sekolah Menengah Atas'],
            ['FIS-SMA', 'Fisika SMA', 'Sekolah Menengah Atas'],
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
            ['sari@belajaryuk.test', '198803120001', 'S1 Pendidikan Matematika', 'Pengajar Matematika dan Bahasa Inggris SMA/SMP.'],
            ['bimo@belajaryuk.test', '199007250002', 'S2 Pendidikan Sains', 'Pengajar Biologi, Fisika, dan Ilmu Pengetahuan Alam.'],
            ['pengajar@belajaryuk.com', '199105100003', 'S2 Pendidikan Matematika', 'Tutor Utama Matematika & Sains Kelas 7–12.'],
            ['bayusamudera403@gmail.com', '199308140004', 'S2 Teknik Informatika & Matematika', 'Pengajar Matematika, Fisika, dan Evaluasi Akademik.'],
            ['guru@belajaryuk.id', '198911200005', 'S1 Pendidikan Bahasa & Sastra', 'Pengajar Bahasa Indonesia dan Bahasa Inggris Kelas 7–12.'],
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
        $daftarSiswaSeed = [
            ['nadia@belajaryuk.test', '2026100001', 'Sekolah Menengah Atas', '2008-04-12', 'Jl. Dago No. 14, Bandung'],
            ['rizky@belajaryuk.test', '2026100002', 'Sekolah Menengah Atas', '2008-06-21', 'Jl. Buah Batu No. 45, Bandung'],
            ['tiara@belajaryuk.test', '2026100003', 'Sekolah Menengah Atas', '2008-01-19', 'Jl. Setiabudi No. 88, Bandung'],
            ['fajar@belajaryuk.test', '2026100004', 'Sekolah Menengah Pertama', '2011-03-08', 'Jl. Sukajadi No. 12, Bandung'],
            ['maya@belajaryuk.test', '2026100005', 'Sekolah Menengah Pertama', '2011-09-15', 'Jl. Antapani No. 31, Bandung'],
            ['siswa@belajaryuk.com', '2026100006', 'Sekolah Menengah Pertama', '2011-05-20', 'Jl. Telekomunikasi No. 1, Bandung'],
            ['siswa@belajaryuk.id', '2026100007', 'Sekolah Menengah Atas', '2009-02-10', 'Jl. Ciumbuleuit No. 19, Bandung'],
            ['andi@belajaryuk.test', '2026100008', 'Sekolah Menengah Pertama', '2012-07-04', 'Jl. Dipatiukur No. 23, Bandung'],
            ['citra@belajaryuk.test', '2026100009', 'Sekolah Menengah Pertama', '2012-11-11', 'Jl. Pasteur No. 50, Bandung'],
            ['dimas@belajaryuk.test', '2026100010', 'Sekolah Menengah Pertama', '2010-08-29', 'Jl. Cibiru No. 9, Bandung'],
            ['eka@belajaryuk.test', '2026100011', 'Sekolah Menengah Pertama', '2010-12-03', 'Jl. Kopo No. 102, Bandung'],
            ['gilang@belajaryuk.test', '2026100012', 'Sekolah Menengah Atas', '2009-04-25', 'Jl. Riau No. 77, Bandung'],
            ['hana@belajaryuk.test', '2026100013', 'Sekolah Menengah Atas', '2009-10-17', 'Jl. Merdeka No. 15, Bandung'],
            ['indra@belajaryuk.test', '2026100014', 'Sekolah Menengah Atas', '2008-08-05', 'Jl. Asia Afrika No. 60, Bandung'],
            ['kartika@belajaryuk.test', '2026100015', 'Sekolah Menengah Atas', '2008-12-22', 'Jl. Braga No. 34, Bandung'],
        ];

        foreach ($daftarSiswaSeed as [$email, $nis, $namaJenjang, $tglLahir, $alamat]) {
            if (! DB::table('siswa')->where('id_pengguna', $pengguna[$email])->exists()) {
                DB::table('siswa')->insert([
                    'id_pengguna' => $pengguna[$email],
                    'nis' => $nis,
                    'id_jenjang' => $jenjang[$namaJenjang],
                    'tanggal_lahir' => $tglLahir,
                    'alamat' => $alamat,
                ]);
            }
        }
        $siswa = DB::table('siswa')
            ->join('pengguna', 'pengguna.id_pengguna', '=', 'siswa.id_pengguna')
            ->pluck('siswa.id_siswa', 'pengguna.email');

        // Kelompok siswa berdasarkan jenjang supaya isolasi materi per jenjang tetap terjaga
        $siswaSmp = [
            'fajar@belajaryuk.test', 'maya@belajaryuk.test', 'siswa@belajaryuk.com',
            'andi@belajaryuk.test', 'citra@belajaryuk.test', 'dimas@belajaryuk.test', 'eka@belajaryuk.test',
        ];
        $siswaSma = [
            'nadia@belajaryuk.test', 'rizky@belajaryuk.test', 'tiara@belajaryuk.test',
            'siswa@belajaryuk.id', 'gilang@belajaryuk.test', 'hana@belajaryuk.test',
            'indra@belajaryuk.test', 'kartika@belajaryuk.test',
        ];

        // 6. Kelas Pembelajaran (PBI-06): Kelas 7, 8, 9, 10, 11, 12 × Rombel A, B, C, D (24 Kelas)
        $daftarTingkat = [
            7  => ['MTK-SMP', 'IPA-SMP', 'BING-SMP', 'BINDO-SMP'],
            8  => ['MTK-SMP', 'IPA-SMP', 'BING-SMP', 'BINDO-SMP'],
            9  => ['MTK-SMP', 'IPA-SMP', 'BING-SMP', 'BINDO-SMP'],
            10 => ['MTK-SMA', 'BIOSMA', 'BING-SMA', 'FIS-SMA'],
            11 => ['MTK-SMA', 'BIOSMA', 'BING-SMA', 'FIS-SMA'],
            12 => ['MTK-SMA', 'BIOSMA', 'BING-SMA', 'FIS-SMA'],
        ];
        $rombelList = ['A', 'B', 'C', 'D'];
        $rotasiDosen = [
            'pengajar@belajaryuk.com',
            'sari@belajaryuk.test',
            'bimo@belajaryuk.test',
            'bayusamudera403@gmail.com',
            'guru@belajaryuk.id',
        ];

        $metaKelas = [];
        foreach ($daftarTingkat as $tingkat => $kodeMapelRombel) {
            foreach ($rombelList as $idx => $huruf) {
                $kodeRombel = "{$tingkat}{$huruf}";
                $namaKelas = "Kelas {$kodeRombel}";
                $kodeMk = $kodeMapelRombel[$idx];

                // Pastikan kelas-kelas kunci diampu oleh akun demo utama & test
                if (in_array($kodeRombel, ['7A', '8A', '9A', '10A'], true)) {
                    $dosen = 'pengajar@belajaryuk.com';
                } elseif (in_array($kodeRombel, ['11A', '12A', '7C', '10C'], true)) {
                    $dosen = 'sari@belajaryuk.test';
                } elseif (in_array($kodeRombel, ['12B', '11B', '8B', '7B'], true)) {
                    $dosen = 'bimo@belajaryuk.test';
                } elseif (in_array($kodeRombel, ['8C', '9C', '11C', '12C', '10B'], true)) {
                    $dosen = 'bayusamudera403@gmail.com';
                } else {
                    $dosen = $rotasiDosen[($tingkat + $idx) % count($rotasiDosen)];
                }

                $id = DB::table('kelas')->where('nama', $namaKelas)->value('id_kelas');
                if (! $id) {
                    $id = DB::table('kelas')->insertGetId([
                        'nama' => $namaKelas,
                        'id_mapel' => $mapel[$kodeMk],
                        'id_pengajar' => $pengajar[$dosen],
                        'tahun_ajaran' => '2026/2027',
                        'kuota' => 32,
                        'status_aktif' => true,
                    ]);
                }

                $pesertaKelas = $tingkat >= 10 ? $siswaSma : $siswaSmp;
                foreach ($pesertaKelas as $emailSiswa) {
                    DB::table('anggota_kelas')->updateOrInsert(
                        ['id_kelas' => $id, 'id_siswa' => $siswa[$emailSiswa]],
                        ['bergabung_pada' => now()->subDays(14)]
                    );
                }

                $metaKelas[$namaKelas] = [
                    'id_kelas' => $id,
                    'rombel' => $kodeRombel,
                    'tingkat' => $tingkat,
                    'kode_mapel' => $kodeMk,
                    'id_mapel' => $mapel[$kodeMk],
                    'email_dosen' => $dosen,
                    'id_pengajar' => $pengajar[$dosen],
                    'id_user_dosen' => $pengguna[$dosen],
                    'peserta' => $pesertaKelas,
                ];
            }
        }
        $kelas = DB::table('kelas')->pluck('id_kelas', 'nama');

        // 7. Bab, Topik & Materi Belajar Lengkap (PBI-07 & PBI-08)
        // Catatan: Materi SMA dimasukkan terlebih dahulu (ID 1..8) sebelum SMP (ID 9..16)
        $kurikulumSeed = [
            ['MTK-SMA', 'sari@belajaryuk.test', 'Barisan, Deret, dan Limit Fungsi', [
                ['Barisan dan Deret Aritmetika', 'pdf'],
                ['Deret Geometri Tak Hingga', 'teks'],
            ]],
            ['BIOSMA', 'bimo@belajaryuk.test', 'Genetika dan Bioteknologi', [
                ['Substansi Genetika (DNA, RNA, Kromosom)', 'pdf'],
                ['Hukum Pewarisan Sifat Mendel', 'video'],
            ]],
            ['BING-SMA', 'sari@belajaryuk.test', 'Analytical Exposition & Academic Writing', [
                ['Thesis and Arguments Structure', 'teks'],
                ['Passive Voice in Academic Texts', 'pdf'],
            ]],
            ['FIS-SMA', 'bayusamudera403@gmail.com', 'Kinematika dan Dinamika Gerak', [
                ['Gerak Lurus Beraturan (GLB & GLBB)', 'pdf'],
                ['Hukum Newton tentang Gerak', 'video'],
            ]],
            ['MTK-SMP', 'pengajar@belajaryuk.com', 'Aljabar dan Persamaan Linear', [
                ['Operasi Bentuk Aljabar', 'pdf'],
                ['Persamaan Linear Satu Variabel', 'teks'],
            ]],
            ['IPA-SMP', 'bimo@belajaryuk.test', 'Sistem Organisasi Kehidupan', [
                ['Sel sebagai Unit Struktural dan Fungsional', 'pdf'],
                ['Jaringan pada Hewan dan Tumbuhan', 'video'],
            ]],
            ['BING-SMP', 'guru@belajaryuk.id', 'Descriptive & Recount Text', [
                ['Describing People and Places', 'teks'],
                ['Sharing Past Experiences', 'pdf'],
            ]],
            ['BINDO-SMP', 'guru@belajaryuk.id', 'Teks Berita dan Eksposisi', [
                ['Unsur ADIKSIMBA dalam Teks Berita', 'pdf'],
                ['Struktur dan Kaidah Teks Eksposisi', 'teks'],
            ]],
        ];

        foreach ($kurikulumSeed as [$kodeMk, $emailDosen, $judulBab, $daftarTopik]) {
            $idMapel = $mapel[$kodeMk];
            $idBab = DB::table('bab')->where(['id_mapel' => $idMapel, 'judul' => $judulBab])->value('id_bab');
            if (! $idBab) {
                $idBab = DB::table('bab')->insertGetId([
                    'id_mapel' => $idMapel,
                    'judul' => $judulBab,
                    'urutan' => DB::table('bab')->where('id_mapel', $idMapel)->count() + 1,
                ]);
            }
            foreach ($daftarTopik as $i => [$judulTopik, $tipeMateri]) {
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
                        'id_pengajar' => $pengajar[$emailDosen],
                        'tipe' => $tipeMateri,
                        'judul' => $judulTopik . ' — Modul Lengkap',
                        'isi_teks' => 'Pembahasan konsep ' . $judulTopik . ', rumus inti, contoh soal pembahasan, serta latihan mandiri untuk siswa.',
                        'tautan' => $tipeMateri === 'video' ? 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' : null,
                        'path_berkas' => $tipeMateri === 'pdf' ? 'materi/modul-' . $idTopik . '.pdf' : null,
                        'unggah_pada' => now()->subDays($i + 1),
                    ]);
                }
            }
        }

        // 8. Tugas (PBI-10) — Buat tugas untuk SELURUH 24 Kelas (7A s/d 12D) agar tidak ada kelas yang kosong
        $templateJudulTugas = [
            'MTK-SMP'   => ['Latihan Aljabar & Persamaan Linear', 'Kerjakan 10 soal persamaan linear satu variabel beserta langkah penyelesaiannya.'],
            'IPA-SMP'   => ['Laporan Observasi Sel & Jaringan', 'Buat ringkasan struktur sel hewan dan tumbuhan dalam format PDF.'],
            'BING-SMP'  => ['Writing Descriptive Text Paragraph', 'Tuliskan teks deskripsi 150 kata tentang lingkungan sekolahmu.'],
            'BINDO-SMP' => ['Analisis Unsur Berita Terkini', 'Identifikasi unsur 5W+1H (ADIKSIMBA) dari artikel berita pendidikan.'],
            'MTK-SMA'   => ['Latihan Barisan, Deret & Statistika', 'Selesaikan soal latihan barisan aritmetika dan deret geometri nomor 1–10.'],
            'BIOSMA'    => ['Studi Kasus Hukum Mendel & Genetika', 'Buat bagan persilangan dihibrid beserta rasio fenotipe dan genotipenya.'],
            'BING-SMA'  => ['Essay Analytical Exposition', 'Tulis esai analytical exposition minimal 3 paragraf lengkap dengan thesis & reiteration.'],
            'FIS-SMA'   => ['Praktikum Kinematika GLBB & Hukum Newton', 'Hitung percepatan dan gaya total pada lembar kerja praktikum fisika.'],
        ];

        $metodeList = ['berkas', 'tautan', 'ketikan'];
        $urutanKelas = 0;
        foreach ($metaKelas as $namaKelas => $info) {
            $urutanKelas++;
            [$judulDasar, $deskripsiTugas] = $templateJudulTugas[$info['kode_mapel']];
            $judulTugas = "{$judulDasar} ({$namaKelas})";

            if (! DB::table('tugas')->where('judul', $judulTugas)->exists()) {
                DB::table('tugas')->insert([
                    'id_kelas' => $info['id_kelas'],
                    'id_pengajar' => $info['id_pengajar'],
                    'user_id' => $info['id_user_dosen'],
                    'kelas' => $info['rombel'],
                    'judul' => $judulTugas,
                    'deskripsi' => $deskripsiTugas,
                    'metode_pengumpulan' => $metodeList[$urutanKelas % 3],
                    'batas_waktu' => now()->addDays(2 + ($urutanKelas % 7)),
                    'status' => 'terbit',
                    'created_at' => now()->subHours(24 - ($urutanKelas % 12)),
                    'updated_at' => now(),
                ]);
            }
        }

        // 9. Pencatatan Kehadiran (PBI-14) — Isi absensi untuk seluruh 24 kelas (7A–12D) & seluruh siswa
        if (! DB::table('absensi')->exists()) {
            $statusAbsensi = ['hadir', 'hadir', 'hadir', 'izin', 'sakit', 'hadir', 'alpa'];
            $idxAbsen = 0;
            foreach ($metaKelas as $namaKelas => $info) {
                // Ambil 3 siswa dari peserta kelas tersebut untuk dicatat kehadirannya di kelas ini
                $sampelPeserta = array_slice($info['peserta'], 0, 3);
                foreach ($sampelPeserta as $pIdx => $emailSiswa) {
                    $idxAbsen++;
                    $st = $statusAbsensi[($idxAbsen + $pIdx) % count($statusAbsensi)];
                    $ket = match ($st) {
                        'hadir' => "Hadir tepat waktu pada pertemuan {$namaKelas}",
                        'izin'  => "Izin kegiatan sekolah ({$namaKelas})",
                        'sakit' => "Sakit dengan surat keterangan ({$namaKelas})",
                        default => "Belum hadir tanpa keterangan ({$namaKelas})",
                    };
                    DB::table('absensi')->insert([
                        'id_kelas' => $info['id_kelas'],
                        'id_siswa' => $siswa[$emailSiswa],
                        'tanggal_pertemuan' => now()->subDays(($idxAbsen % 6) + 1)->toDateString(),
                        'status' => $st,
                        'keterangan' => $ket,
                    ]);
                }
            }
        }

        // Tabel `attendances` untuk halaman /attendance (24 baris mewakili Kelas 7A s/d 12D)
        if (Schema::hasTable('attendances') && ! DB::table('attendances')->exists()) {
            $statusAtt = ['Hadir', 'Hadir', 'Hadir', 'Izin', 'Sakit', 'Hadir'];
            $idxAtt = 0;
            foreach ($metaKelas as $namaKelas => $info) {
                $emailSiswa = $info['peserta'][$idxAtt % count($info['peserta'])];
                $namaSiswa = DB::table('pengguna')->where('email', $emailSiswa)->value('nama');
                $st = $statusAtt[$idxAtt % count($statusAtt)];
                $pertemuanKe = ($idxAtt % 4) + 1;
                $catatan = $st === 'Hadir' ? 'Masuk tepat waktu dan mengikuti kelas aktif.' : "Keterangan {$st} telah diverifikasi wali kelas.";

                DB::table('attendances')->insert([
                    'user_id' => $pengguna[$emailSiswa],
                    'date' => now()->subDays($idxAtt % 5)->toDateString(),
                    'clock_in' => '07:45:00',
                    'clock_out' => '09:30:00',
                    'status' => $st,
                    'notes' => "ABSENSI|{$namaSiswa} ({$namaKelas})|Pertemuan {$pertemuanKe} — {$namaKelas}|{$catatan}",
                    'created_at' => now()->subDays($idxAtt % 5),
                    'updated_at' => now(),
                ]);
                $idxAtt++;
            }
        }

        // 10. Forum Diskusi Publik (PBI-16) — Topik diskusi di berbagai kelas (7A–12D) beserta balasannya
        if (! DB::table('topik_diskusi')->exists()) {
            $topikForumSeed = [
                ['Kelas 12A', 'tiara@belajaryuk.test', 'Cara cepat menentukan rasio pada deret geometri',
                 'Bagaimana cara menentukan rasio (r) pada deret geometri apabila hanya diketahui suku ke-2 dan suku ke-5?',
                 [
                     ['sari@belajaryuk.test', 'Gunakan perbandingan U5 / U2 = r^(5-2) = r^3, lalu tarik akar pangkat tiganya.', true],
                     ['rizky@belajaryuk.test', 'Terima kasih Bu Sari! Kalau rasionya pecahan tetap berlaku rumus yang sama ya?', false],
                 ]],
                ['Kelas 8A', 'siswa@belajaryuk.com', 'Tips menyederhanakan persamaan linear satu variabel',
                 'Apakah kita harus memindahkan semua variabel ke ruas kiri terlebih dahulu saat menyelesaikan PLSV?',
                 [
                     ['pengajar@belajaryuk.com', 'Betul, kumpulkan suku bervariabel di ruas kiri dan konstanta di ruas kanan agar tidak keliru tanda plus/minus.', true],
                     ['fajar@belajaryuk.test', 'Bisa juga dikali KPK penyebut dulu kalau soalnya berbentuk pecahan.', false],
                 ]],
                ['Kelas 11C', 'gilang@belajaryuk.test', 'Perbedaan kecepatan sesaat dan percepatan pada GLBB',
                 'Pada grafik v-t (kecepatan terhadap waktu), bagaimana cara membaca nilai percepatan benda?',
                 [
                     ['bayusamudera403@gmail.com', 'Percepatan pada grafik v-t adalah kemiringan (gradien) garisnya, yaitu delta v dibagi delta t.', true],
                     ['hana@belajaryuk.test', 'Sedangkan luas di bawah grafik v-t menunjukkan jarak tempuh (perpindahan) benda.', false],
                 ]],
                ['Kelas 7B', 'maya@belajaryuk.test', 'Perbedaan organel sel tumbuhan dan sel hewan',
                 'Mengapa sel tumbuhan memiliki bentuk yang tetap dan kaku dibandingkan sel hewan?',
                 [
                     ['bimo@belajaryuk.test', 'Karena sel tumbuhan memiliki dinding sel dari selulosa serta vakuola berukuran besar yang menjaga turgiditas sel.', true],
                 ]],
                ['Kelas 9D', 'dimas@belajaryuk.test', 'Menentukan gagasan utama dalam teks eksposisi',
                 'Bagaimana membedakan paragraf deduktif dan induktif secara cepat saat ujian?',
                 [
                     ['guru@belajaryuk.id', 'Perhatikan kalimat pertama dan terakhir. Jika kalimat pertama bersifat umum lalu diikuti penjelasan, itu deduktif.', true],
                 ]],
                ['Kelas 10A', 'siswa@belajaryuk.id', 'Pemilihan ukuran pemusatan data (Mean, Median, Modus)',
                 'Kapan sebaiknya kita menggunakan median daripada rata-rata (mean) dalam analisis data?',
                 [
                     ['pengajar@belajaryuk.com', 'Median lebih tepat dipakai saat data memiliki pencilan (outlier) ekstrem agar tidak bias.', true],
                 ]],
            ];

            foreach ($topikForumSeed as $tIdx => [$namaKls, $emailPembuat, $judulTopik, $isiTopik, $balasanList]) {
                $idForum = DB::table('topik_diskusi')->insertGetId([
                    'id_kelas' => $kelas[$namaKls],
                    'id_pembuat' => $pengguna[$emailPembuat],
                    'judul' => $judulTopik,
                    'isi' => $isiTopik,
                    'status' => 'buka',
                    'dibuat_pada' => now()->subHours(18 - ($tIdx * 2)),
                ]);
                foreach ($balasanList as $bIdx => [$emailPenulis, $isiBalasan, $jawabanUtama]) {
                    DB::table('balasan_diskusi')->insert([
                        'id_topik_diskusi' => $idForum,
                        'id_penulis' => $pengguna[$emailPenulis],
                        'isi' => $isiBalasan,
                        'diterima_sebagai_jawaban_utama' => $jawabanUtama,
                        'dibuat_pada' => now()->subHours(12 - $tIdx - $bIdx),
                    ]);
                }
            }
        }

        // 11. Pengumuman (PBI-19)
        if (! DB::table('pengumuman')->exists()) {
            foreach ([
                ['Jadwal Evaluasi Tengah Semester Ganjil Kelas 7A–12D', 'Evaluasi dilaksanakan mulai pekan depan untuk seluruh Kelas 7, 8, 9 (SMP) dan Kelas 10, 11, 12 (SMA) Rombel A, B, C, D. Pastikan seluruh tugas telah dikumpulkan.', 'semua', 'tayang'],
                ['Panduan Pengumpulan Tugas & Materi Belajar Digital', 'Siswa Kelas 7A s/d 12D dapat mengunduh modul PDF dan melihat tenggat tugas langsung melalui menu Tugas dan Materi Belajar.', 'siswa', 'tayang'],
                ['Batas Akhir Unggah Modul & Rekap Presensi Kelas', 'Seluruh pengajar diharapkan melengkapi materi bab/topik serta rekap kehadiran siswa Kelas 7A–12D sebelum hari Jumat pukul 17.00 WIB.', 'pengajar', 'tayang'],
                ['Pembukaan Klinik Diskusi Persiapan Olimpiade Sains & Matematika', 'Sesi diskusi persiapan olimpiade telah dibuka di Forum Diskusi Publik untuk siswa SMP dan SMA.', 'siswa', 'tayang'],
                ['Pemeliharaan Berkala Server Pembelajaran BelajarYuk', 'Sistem akan menjalani optimasi rutin pada Minggu pukul 22.00–23.00 WIB tanpa mengganggu data kelas.', 'semua', 'tayang'],
                ['Rapat Koordinasi Kurikulum Semester Genap', 'Draf agenda rapat koordinasi pengajar lintas jenjang SMP dan SMA.', 'pengajar', 'draf'],
            ] as $pIdx => [$judul, $isi, $sasaran, $status]) {
                DB::table('pengumuman')->insert([
                    'id_pembuat' => $pengguna['admin@belajaryuk.com'],
                    'judul' => $judul,
                    'isi' => $isi,
                    'tanggal_tayang' => now()->subHours($pIdx * 4),
                    'peran_sasaran' => $sasaran,
                    'status' => $status,
                ]);
            }
        }

        // 12. Notifikasi (INF-03a) — Setiap akun mendapat notifikasi aktif
        if (! DB::table('notifikasi')->exists()) {
            foreach ($pengguna as $email => $idPengguna) {
                DB::table('notifikasi')->insert([
                    [
                        'id_penerima' => $idPengguna,
                        'tipe' => 'pengumuman',
                        'isi' => 'Selamat datang di BelajarYuk! Seluruh kelas 7A–12D beserta materi, tugas, dan presensi siap diakses.',
                        'dikirim_pada' => now()->subHours(5),
                        'dibaca_pada' => null,
                    ],
                    [
                        'id_penerima' => $idPengguna,
                        'tipe' => 'tugas',
                        'isi' => 'Pembaruan daftar tugas & jadwal pembelajaran Kelas 7A–12D telah diterbitkan.',
                        'dikirim_pada' => now()->subHours(2),
                        'dibaca_pada' => null,
                    ],
                ]);
            }
        }

        // 13. Log Audit (INF-03b)
        if (! DB::table('log_audit')->exists()) {
            foreach ([
                ['admin@belajaryuk.com', 'masuk', 'pengguna', $pengguna['admin@belajaryuk.com']],
                ['admin@belajaryuk.com', 'buat', 'kelas', $kelas['Kelas 7A']],
                ['pengajar@belajaryuk.com', 'buat', 'tugas', 1],
                ['sari@belajaryuk.test', 'buat', 'materi', 1],
                ['bayusamudera403@gmail.com', 'buat', 'tugas', 2],
                ['bimo@belajaryuk.test', 'buat', 'absensi', 1],
            ] as $aIdx => [$emailAktor, $aksi, $tabel, $idBaris]) {
                DB::table('log_audit')->insert([
                    'id_pengguna' => $pengguna[$emailAktor],
                    'aksi' => $aksi,
                    'tabel_terdampak' => $tabel,
                    'id_baris' => $idBaris,
                    'waktu' => now()->subMinutes(45 - ($aIdx * 6)),
                    'alamat_ip' => '127.0.0.1',
                ]);
            }
        }

        $this->call(KontenJenjangSeeder::class);
        $this->call(EvaluasiSprint2Seeder::class);
    }
}
