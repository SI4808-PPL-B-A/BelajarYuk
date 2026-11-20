<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Konten contoh untuk seluruh jenjang (SD, SMP, SMA) supaya modul konten
 * tidak hanya berisi materi SMA, ditambah slot bimbingan yang dapat dipesan siswa.
 */
class KontenJenjangSeeder extends Seeder
{
    public function run(): void
    {
        $jenjang = DB::table('jenjang_pendidikan')->pluck('id_jenjang', 'nama');
        $pengajar = DB::table('pengajar')->join('pengguna', 'pengguna.id_pengguna', '=', 'pengajar.id_pengguna')
            ->pluck('pengajar.id_pengajar', 'pengguna.email');
        $siswa = DB::table('siswa')->join('pengguna', 'pengguna.id_pengguna', '=', 'siswa.id_pengguna')
            ->pluck('siswa.id_siswa', 'pengguna.email');

        foreach ([
            ['MTK-SD', 'Matematika', 'Sekolah Dasar', 'sari@belajaryuk.test', 'Bilangan dan Pecahan',
             ['Mengenal Pecahan', 'Operasi Hitung Campuran'], 'Kelas 5 — Matematika'],
            ['BINDO-SD', 'Bahasa Indonesia', 'Sekolah Dasar', 'bimo@belajaryuk.test', 'Teks Narasi',
             ['Menceritakan Pengalaman', 'Struktur Cerita Rakyat'], 'Kelas 5 — Bahasa Indonesia'],
            ['MTK-SMP', 'Matematika', 'Sekolah Menengah Pertama', 'bimo@belajaryuk.test', 'Himpunan dan Relasi',
             ['Anggota Himpunan', 'Relasi dan Fungsi'], 'VII A — Matematika'],
            ['IPA-SMP', 'Ilmu Pengetahuan Alam', 'Sekolah Menengah Pertama', 'sari@belajaryuk.test', 'Zat dan Perubahannya',
             ['Wujud Zat', 'Perubahan Fisika dan Kimia'], 'VII B — IPA'],
            ['MTK-SMA', 'Matematika', 'Sekolah Menengah Atas', 'sari@belajaryuk.test', 'Statistika',
             ['Penyajian Data', 'Ukuran Pemusatan Data'], null],
        ] as [$kode, $namaMapel, $namaJenjang, $email, $judulBab, $daftarTopik, $namaKelas]) {
            $idMapel = $this->idAS('mata_pelajaran', 'id_mapel', ['kode' => $kode], [
                'nama' => $namaMapel, 'id_jenjang' => $jenjang[$namaJenjang],
            ]);

            if ($namaKelas) {
                $this->idAS('kelas', 'id_kelas', ['nama' => $namaKelas], [
                    'id_mapel' => $idMapel, 'id_pengajar' => $pengajar[$email],
                    'tahun_ajaran' => '2026/2027', 'kuota' => 28, 'status_aktif' => true,
                ]);
            }

            $idBab = $this->idAS('bab', 'id_bab', ['id_mapel' => $idMapel, 'judul' => $judulBab], [
                'urutan' => DB::table('bab')->where('id_mapel', $idMapel)->count() + 1,
            ]);

            foreach ($daftarTopik as $i => $judulTopik) {
                $idTopik = $this->idAS('topik', 'id_topik', ['id_bab' => $idBab, 'judul' => $judulTopik], ['urutan' => $i + 1]);

                if (DB::table('materi')->where('id_topik', $idTopik)->exists()) {
                    continue;
                }

                DB::table('materi')->insert([
                    'id_topik' => $idTopik, 'id_pengajar' => $pengajar[$email],
                    'tipe' => ['pdf', 'teks', 'video'][$i % 3],
                    'judul' => $judulTopik.' — modul '.$namaJenjang,
                    'isi_teks' => 'Ringkasan '.$judulTopik.' untuk jenjang '.$namaJenjang.', dilengkapi contoh dan latihan.',
                    'unggah_pada' => now()->subDays($i + 1),
                ]);
            }
        }

        // Kelas SD dan SMP diisi siswa agar konten tiap jenjang terlihat dari sudut pandang siswa.
        foreach (['Kelas 5 — Matematika', 'Kelas 5 — Bahasa Indonesia', 'VII A — Matematika', 'VII B — IPA'] as $i => $nama) {
            $idKelas = DB::table('kelas')->where('nama', $nama)->value('id_kelas');
            foreach (array_slice($siswa->keys()->all(), $i * 2, 2) as $email) {
                $anggota = ['id_kelas' => $idKelas, 'id_siswa' => $siswa[$email]];
                if (! DB::table('anggota_kelas')->where($anggota)->exists()) {
                    DB::table('anggota_kelas')->insert($anggota + ['bergabung_pada' => now()]);
                }
            }
        }

        // Slot bimbingan dibuka pengajar; siswa hanya memilih, tidak menentukan status.
        foreach ([
            ['sari@belajaryuk.test', 'Bimbingan mengerjakan tugas barisan', 1, '19:00', 3],
            ['sari@belajaryuk.test', 'Diskusi persiapan kuis statistika', 3, '15:30', 2],
            ['bimo@belajaryuk.test', 'Konsultasi laporan praktikum', 2, '10:00', 4],
            ['bimo@belajaryuk.test', 'Slot yang sudah lewat', -1, '13:00', 1],
        ] as [$email, $topik, $hari, $jam, $kuota]) {
            $waktu = now()->addDays($hari)->setTime(...array_map('intval', explode(':', $jam)));
            $slot = ['id_pengajar' => $pengajar[$email], 'slot_waktu' => $waktu->toDateTimeString(), 'topik' => $topik];
            if (DB::table('slot_bimbingan')->where($slot)->exists()) {
                continue;
            }
            DB::table('slot_bimbingan')->insert($slot + [
                'kuota' => $kuota, 'status' => $hari > 0 ? 'terbuka' : 'terkunci', 'dibuat_pada' => now(),
            ]);
        }
    }

    /** Cari baris dari kunci pencariannya; bila belum ada, buat dan kembalikan id-nya. */
    private function idAS(string $tabel, string $kolomId, array $cari, array $baru): int
    {
        $q = DB::table($tabel);
        foreach ($cari as $k => $v) {
            $q->where($k, $v);
        }

        return (int) ($q->value($kolomId) ?? DB::table($tabel)->insertGetId($cari + $baru));
    }
}
