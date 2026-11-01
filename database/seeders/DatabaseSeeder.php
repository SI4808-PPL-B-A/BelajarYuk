<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data contoh untuk mendemokan seluruh PBI dari ketiga sudut pandang.
 *
 * Password semua akun demo: password
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sandi = Hash::make('password');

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
        ] as [$nama, $email, $peran]) {
            $pengguna[$email] = DB::table('pengguna')->insertGetId([
                'nama' => $nama, 'email' => $email, 'kata_sandi' => $sandi,
                'peran' => $peran, 'dibuat_pada' => now(),
            ]);
        }

        foreach ([
            ['Sekolah Dasar', 'Jenjang pendidikan dasar sembilan tahun tahap pertama.', 1],
            ['Sekolah Menengah Pertama', 'Jenjang lanjutan dari sekolah dasar.', 2],
            ['Sekolah Menengah Atas', 'Jenjang akhir pendidikan menengah.', 3],
        ] as [$nama, $deskripsi, $urutan]) {
            DB::table('jenjang_pendidikan')->insert(compact('nama', 'deskripsi', 'urutan'));
        }
        $jenjang = DB::table('jenjang_pendidikan')->pluck('id_jenjang', 'nama');

        foreach ([
            ['MTK-SMA', 'Matematika', 'Sekolah Menengah Atas'],
            ['BIOSMA', 'Biologi', 'Sekolah Menengah Atas'],
            ['BING-SMA', 'Bahasa Inggris', 'Sekolah Menengah Atas'],
            ['MTK-SMP', 'Matematika', 'Sekolah Menengah Pertama'],
        ] as [$kode, $nama, $jj]) {
            DB::table('mata_pelajaran')->insert([
                'kode' => $kode, 'nama' => $nama, 'id_jenjang' => $jenjang[$jj],
            ]);
        }
        $mapel = DB::table('mata_pelajaran')->pluck('id_mapel', 'kode');

        foreach ([
            ['TKJ', 'Teknik Komputer dan Jaringan', 'Perangkat jaringan, topologi, dan konfigurasinya.'],
            ['RPL', 'Rekayasa Perangkat Lunak', 'Pemrograman, basis data, dan arsitektur aplikasi.'],
            ['MM', 'Multimedia', 'Desain visual, animasi, dan produksi media.'],
        ] as [$kode, $nama, $deskripsi]) {
            DB::table('keahlian_pengajar')->insert([
                'kode' => $kode, 'nama_bidang' => $nama, 'deskripsi' => $deskripsi,
            ]);
        }
        $keahlian = DB::table('keahlian_pengajar')->pluck('id_keahlian', 'kode');

        foreach ([
            ['sari@belajaryuk.test', '198803120001', 'D3 Teknik Informatika', ['RPL', 'MM']],
            ['bimo@belajaryuk.test', '199007250002', 'S1 Pendidikan Matematika', ['TKJ', 'RPL']],
        ] as [$email, $nidn, $pendidikan, $daftarKeahlian]) {
            $id = DB::table('pengajar')->insertGetId([
                'id_pengguna' => $pengguna[$email], 'nidn' => $nidn,
                'biografi' => 'Pengajar pada kelompok '.implode(', ', $daftarKeahlian).'.',
                'pendidikan_terakhir' => $pendidikan,
            ]);
            foreach ($daftarKeahlian as $k) {
                DB::table('pengajar_keahlian')->insert([
                    'id_pengajar' => $id, 'id_keahlian' => $keahlian[$k],
                ]);
            }
        }
        $pengajar = DB::table('pengajar')->join('pengguna', 'pengguna.id_pengguna', '=', 'pengajar.id_pengguna')
            ->pluck('pengajar.id_pengajar', 'pengguna.email');

        foreach ([
            ['nadia@belajaryuk.test', '2026100001'],
            ['rizky@belajaryuk.test', '2026100002'],
            ['tiara@belajaryuk.test', '2026100003'],
            ['fajar@belajaryuk.test', '2026100004'],
            ['maya@belajaryuk.test', '2026100005'],
        ] as [$email, $nis]) {
            DB::table('siswa')->insert([
                'id_pengguna' => $pengguna[$email], 'nis' => $nis,
                'id_jenjang' => $jenjang['Sekolah Menengah Atas'],
                'tanggal_lahir' => '2008-04-12', 'alamat' => 'Bandung, Jawa Barat',
            ]);
        }
        $siswa = DB::table('siswa')->join('pengguna', 'pengguna.id_pengguna', '=', 'siswa.id_pengguna')
            ->pluck('siswa.id_siswa', 'pengguna.email');

        foreach ([
            ['XII RPL 1 — Matematika', 'MTK-SMA', 'sari@belajaryuk.test', 30],
            ['XII RPL 1 — Biologi', 'BIOSMA', 'bimo@belajaryuk.test', 30],
            ['XI RPL 2 — Bahasa Inggris', 'BING-SMA', 'sari@belajaryuk.test', 28],
        ] as [$nama, $mk, $dosen, $kuota]) {
            $id = DB::table('kelas')->insertGetId([
                'nama' => $nama, 'id_mapel' => $mapel[$mk], 'id_pengajar' => $pengajar[$dosen],
                'tahun_ajaran' => '2026/2027', 'kuota' => $kuota, 'status_aktif' => true,
            ]);
            foreach ($siswa->keys()->take($mk === 'BING-SMA' ? 3 : 5) as $email) {
                DB::table('anggota_kelas')->insert([
                    'id_kelas' => $id, 'id_siswa' => $siswa[$email], 'bergabung_pada' => now(),
                ]);
            }
        }
        $kelas = DB::table('kelas')->pluck('id_kelas', 'nama');

        foreach ([
            ['XII RPL 1 — Matematika', 'Barisan dan Deret', ['Barisan Aritmetika', 'Deret Geometri']],
            ['XII RPL 1 — Biologi', 'Genetika Dasar', ['Pewarisan Sifat', 'Mutasi']],
        ] as [$namaKelas, $judulBab, $daftarTopik]) {
            $idBab = DB::table('bab')->insertGetId([
                'id_mapel' => DB::table('kelas')->where('nama', $namaKelas)->value('id_mapel'),
                'judul' => $judulBab, 'urutan' => 1,
            ]);
            foreach ($daftarTopik as $i => $judulTopik) {
                $idTopik = DB::table('topik')->insertGetId([
                    'id_bab' => $idBab, 'judul' => $judulTopik, 'urutan' => $i + 1,
                ]);
                DB::table('materi')->insert([
                    'id_topik' => $idTopik,
                    'id_pengajar' => DB::table('kelas')->where('nama', $namaKelas)->value('id_pengajar'),
                    'tipe' => $i % 2 === 0 ? 'pdf' : 'teks',
                    'judul' => $judulTopik.' — modul belajar',
                    'isi_teks' => 'Ringkasan materi '.$judulTopik.' beserta contoh soalnya.',
                    'tautan' => null, 'path_berkas' => 'materi/'.$idTopik.'.pdf',
                    'unggah_pada' => now()->subDays($i + 1),
                ]);
            }
        }

        foreach ([
            ['MTK-SMA', 'pilihan_ganda', 'Suku ke-10 dari barisan 3, 7, 11, … adalah …', 'A. 39'],
            ['MTK-SMA', 'uraian', 'Tuliskan rumus jumlah n suku pertama deret geometri.', 'Sn = a(r^n - 1) / (r - 1)'],
            ['BIOSMA', 'benar_salah', 'Mutasi pada sel tubuh selalu diwariskan ke keturunan.', 'Salah'],
        ] as [$mk, $tipe, $pernyataan, $kunci]) {
            $idSoal = DB::table('soal')->insertGetId([
                'id_mapel' => $mapel[$mk], 'id_topik' => null, 'tipe' => $tipe,
                'pernyataan' => $pernyataan, 'versi' => 1, 'status' => 'aktif',
            ]);
            DB::table('kunci_jawaban')->insert([
                'id_soal' => $idSoal, 'jawaban_benar' => $kunci,
                'pembahasan' => 'Diperoleh dari rumus umum barisan pada topik terkait.',
            ]);
        }

        $idTugas = DB::table('tugas')->insertGetId([
            'id_kelas' => $kelas['XII RPL 1 — Matematika'], 'id_pengajar' => $pengajar['sari@belajaryuk.test'],
            'judul' => 'Latihan Barisan dan Deret', 'deskripsi' => 'Kerjakan soal 1–10 dan kumpulkan sebelum tenggat.',
            'metode_pengumpulan' => 'berkas',
            'batas_waktu' => now()->addDays(3), 'status' => 'terbit',
        ]);
        foreach (['nadia@belajaryuk.test', 'rizky@belajaryuk.test'] as $email) {
            DB::table('pengumpulan_tugas')->insert([
                'id_tugas' => $idTugas, 'id_siswa' => $siswa[$email],
                'isi_teks' => 'Jawaban saya: 39, 65, 243 …', 'path_berkas' => null,
                'versi' => 1, 'waktu_kirim' => now()->subDay(), 'status' => 'tepat_waktu',
            ]);
        }

        $idKuis = DB::table('kuis')->insertGetId([
            'id_kelas' => $kelas['XII RPL 1 — Matematika'], 'id_pengajar' => $pengajar['sari@belajaryuk.test'],
            'judul' => 'Kuis Harian Barisan', 'mulai_pada' => now()->subHours(2),
            'selesai_pada' => now()->addHours(2), 'status' => 'aktif',
        ]);
        foreach (array_values(DB::table('soal')->where('id_mapel', $mapel['MTK-SMA'])->pluck('id_soal')->all()) as $i => $idSoal) {
            DB::table('kuis_soal')->insert(['id_kuis' => $idKuis, 'id_soal' => $idSoal, 'bobot' => 1, 'urutan' => $i + 1]);
        }
        DB::table('jawaban_kuis')->insert([
            'id_kuis' => $idKuis, 'id_siswa' => $siswa['nadia@belajaryuk.test'],
            'id_soal' => DB::table('soal')->where('id_mapel', $mapel['MTK-SMA'])->value('id_soal'),
            'pilihan_terpilih' => 'A', 'skor' => 100, 'penilaian' => null,
        ]);

        foreach ([['nadia@belajaryuk.test', 92], ['rizky@belajaryuk.test', 78], ['tiara@belajaryuk.test', 85]] as [$email, $skor]) {
            DB::table('nilai')->insert([
                'id_siswa' => $siswa[$email], 'id_kelas' => $kelas['XII RPL 1 — Matematika'],
                'sumber' => 'tugas', 'id_referensi' => $idTugas, 'skor' => $skor,
                'dicatat_pada' => now(), 'diubah_oleh' => $pengguna['sari@belajaryuk.test'],
            ]);
        }
        foreach ($siswa->keys() as $i => $email) {
            DB::table('absensi')->insert([
                'id_kelas' => $kelas['XII RPL 1 — Matematika'], 'id_siswa' => $siswa[$email],
                'tanggal_pertemuan' => now()->subDays($i + 1)->toDateString(),
                'status' => ['hadir', 'hadir', 'izin', 'hadir', 'sakit'][$i % 5],
                'keterangan' => null,
            ]);
        }
        foreach ([
            ['tiara@belajaryuk.test', 'sari@belajaryuk.test', 'Aktif bertanya di forum dan konsisten mengumpulkan tugas tepat waktu.'],
            ['nadia@belajaryuk.test', 'sari@belajaryuk.test', 'Nilai kuis naik dua puluh poin setelah rutin mengulang materi bab tiga.'],
            ['rizky@belajaryuk.test', 'bimo@belajaryuk.test', 'Perlu pendampingan pada penulisan laporan praktikum jaringan.'],
        ] as [$anak, $pengampu, $deskripsi]) {
            DB::table('catatan_perkembangan')->insert([
                'id_siswa' => $siswa[$anak], 'id_pengajar' => $pengajar[$pengampu],
                'deskripsi' => $deskripsi, 'tanggal_catatan' => now()->toDateString(),
            ]);
        }

        $idForum = DB::table('topik_diskusi')->insertGetId([
            'id_kelas' => $kelas['XII RPL 1 — Matematika'], 'id_pembuat' => $pengguna['tiara@belajaryuk.test'],
            'judul' => 'Beda rasio pada deret geometri', 'isi' => 'Bagaimana menentukan rasio bila hanya diketahui dua suku?',
            'status' => 'buka', 'dibuat_pada' => now()->subHours(6),
        ]);
        foreach ([['sari@belajaryuk.test', 'Bagi suku kedua dengan suku pertama.', true],
                  ['rizky@belajaryuk.test', 'Saya masih bingung kalau sukunya tidak berurutan.', false]] as [$email, $isi, $utama]) {
            DB::table('balasan_diskusi')->insert([
                'id_topik_diskusi' => $idForum, 'id_penulis' => $pengguna[$email],
                'isi' => $isi, 'diterima_sebagai_jawaban_utama' => $utama, 'dibuat_pada' => now()->subHours(3),
            ]);
        }

        $idPercakapan = DB::table('percakapan_pribadi')->insertGetId([
            'id_siswa' => $siswa['nadia@belajaryuk.test'], 'id_pengajar' => $pengajar['sari@belajaryuk.test'],
            'status' => 'terbuka', 'terbuka_pada' => now()->subDay(), 'tertutup_pada' => null,
        ]);
        DB::table('pesan_pribadi')->insert([
            'id_percakapan' => $idPercakapan, 'id_pengguna_pengirim' => $pengguna['nadia@belajaryuk.test'],
            'isi' => 'Bu, saya ingin bertanya soal tugas nomor 7.', 'waktu_kirim' => now()->subHours(5), 'dibaca_pada' => null,
        ]);
        DB::table('pesan_pribadi')->insert([
            'id_percakapan' => $idPercakapan, 'id_pengguna_pengirim' => $pengguna['sari@belajaryuk.test'],
            'isi' => 'Silakan kirimkan langkah pengerjaanmu, nanti saya koreksi.', 'waktu_kirim' => now()->subHours(4),
            'dibaca_pada' => now()->subHours(2),
        ]);

        foreach ([['fajar@belajaryuk.test', 'bimo@belajaryuk.test', 'Konsultasi tugas genetika', 'menunggu'],
                  ['nadia@belajaryuk.test', 'sari@belajaryuk.test', 'Bimbingan persiapan kuis', 'disetujui']] as [$mhs, $dosen, $topik, $status]) {
            DB::table('permintaan_bimbingan')->insert([
                'id_siswa' => $siswa[$mhs], 'id_pengajar' => $pengajar[$dosen], 'topik' => $topik,
                'slot_waktu' => now()->addDays(2)->setTime(10, 0), 'status' => $status,
                'catatan_pengajar' => $status === 'disetujui' ? 'Saya siapkan ruang diskusi pukul 10.00.' : null,
            ]);
        }

        foreach ([
            ['Jadwal Ujian Akhir Semester ganjil', 'UAS dilaksanakan pada pekan 15. Siswa wajib mencetak kartu ujian.', 'semua', 'tayang'],
            ['Pembukaan beasiswa prestasi', 'Pendaftaran beasiswa prestasi dibuka sampai akhir bulan.', 'siswa', 'tayang'],
            ['Rapat koordinasi pengajar', 'Rapat pengajar dilaksanakan daring pada Jumat.', 'pengajar', 'draf'],
        ] as [$judul, $isi, $sasaran, $status]) {
            DB::table('pengumuman')->insert([
                'id_pembuat' => $pengguna['admin@belajaryuk.test'], 'judul' => $judul, 'isi' => $isi,
                'tanggal_tayang' => now(), 'peran_sasaran' => $sasaran, 'status' => $status,
            ]);
        }

        foreach ([
            ['Beasiswa Prestasi Akademik 2026', 'Bantuan biaya pendidikan bagi siswa berprestasi.', 'IPK minimal 3.20 atau peringkat paralel 5 besar.', now()->addDays(21), 'dibuka'],
            ['Program Sertifikasi Kompetensi RPL', 'Sertifikasi keahlian pemrograman untuk siswa kelas XII.', 'Menyelesaikan 40 jam pelatihan.', now()->addDays(40), 'dibuka'],
            ['Bantuan Siswa Kurang Mampu', 'Bantuan biaya operasional sekolah.', 'Terdaftar DTKS dan rekomendasi wali kelas.', now()->subWeek(), 'ditutup'],
        ] as [$nama, $deskripsi, $persyaratan, $tenggat, $status]) {
            DB::table('program_pendidikan')->insert([
                'nama_program' => $nama, 'deskripsi' => $deskripsi, 'persyaratan' => $persyaratan,
                'tenggat' => $tenggat, 'status' => $status,
                'tautan_pendaftaran' => 'https://belajaryuk.test/daftar',
            ]);
        }

        foreach ([['nadia@belajaryuk.test', 'Fitur kuisnya membantu, tapi halaman materi sebaiknya bisa dicari.', 5, 'disetujui'],
                  ['rizky@belajaryuk.test', 'Notifikasi tugasnya sangat berguna.', 4, 'menunggu'],
                  ['tiara@belajaryuk.test', 'Tampilan forum diskusi masih bisa dirapikan lagi.', 3, 'menunggu'],
                  ['sari@belajaryuk.test', 'Bagi pengajar, rekap nilai dan absensi paling hemat waktu.', 5, 'disetujui']] as [$email, $ulasan, $rating, $status]) {
            DB::table('testimoni')->insert([
                'id_pengguna' => $pengguna[$email], 'ulasan' => $ulasan, 'rating' => $rating,
                'status_moderasi' => $status, 'tayang_pada' => $status === 'disetujui' ? now() : null,
            ]);
        }

        foreach ([
            ['nadia@belajaryuk.test', 'tugas', 'Tugas baru: Latihan Barisan dan Deret'],
            ['rizky@belajaryuk.test', 'tugas', 'Tugas baru: Latihan Barisan dan Deret'],
            ['tiara@belajaryuk.test', 'tugas', 'Tugas baru: Latihan Barisan dan Deret'],
            ['sari@belajaryuk.test', 'penilaian', '12 pengumpulan tugas menunggu penilaian Anda.'],
            ['bimo@belajaryuk.test', 'bimbingan', 'Ada permintaan bimbingan yang belum dijawab.'],
            ['admin@belajaryuk.test', 'moderasi', 'Dua testimoni baru menunggu moderasi Anda.'],
        ] as [$email, $tipe, $isi]) {
            DB::table('notifikasi')->insert([
                'id_penerima' => $pengguna[$email], 'tipe' => $tipe, 'isi' => $isi,
                'dikirim_pada' => now()->subDay(), 'dibaca_pada' => null,
            ]);
        }

        DB::table('log_audit')->insert([
            'id_pengguna' => $pengguna['admin@belajaryuk.test'], 'aksi' => 'masuk',
            'tabel_terdampak' => 'pengguna', 'id_baris' => $pengguna['admin@belajaryuk.test'],
            'waktu' => now(), 'alamat_ip' => '127.0.0.1',
        ]);

        $this->call(KontenJenjangSeeder::class);
    }
}
