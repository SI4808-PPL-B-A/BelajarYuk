<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Konten contoh untuk jenjang SMP (Kelas 7, 8, 9) dan SMA (Kelas 10, 11, 12)
 * dengan pembagian kelas 7A–7D, 8A–8D, 9A–9D, 10A–10D, 11A–11D, 12A–12D.
 */
class KontenJenjangSeeder extends Seeder
{
    public function run(): void
    {
        $jenjang = DB::table('jenjang_pendidikan')->pluck('id_jenjang', 'nama');
        $pengajar = DB::table('pengajar')->join('pengguna', 'pengguna.id_pengguna', '=', 'pengajar.id_pengguna')
            ->pluck('pengajar.id_pengajar', 'pengguna.email');

        foreach ([
            ['MTK-SMP', 'Matematika SMP', 'Sekolah Menengah Pertama', 'bimo@belajaryuk.test', 'Himpunan dan Relasi',
             ['Anggota Himpunan', 'Relasi dan Fungsi'], 'Kelas 7A'],
            ['IPA-SMP', 'Ilmu Pengetahuan Alam (IPA)', 'Sekolah Menengah Pertama', 'sari@belajaryuk.test', 'Zat dan Perubahannya',
             ['Wujud Zat', 'Perubahan Fisika dan Kimia'], 'Kelas 7B'],
            ['BING-SMP', 'Bahasa Inggris SMP', 'Sekolah Menengah Pertama', 'sari@belajaryuk.test', 'Greeting and Introduction',
             ['Formal Greeting', 'Self Introduction'], 'Kelas 8C'],
            ['BINDO-SMP', 'Bahasa Indonesia SMP', 'Sekolah Menengah Pertama', 'bimo@belajaryuk.test', 'Teks Laporan Percobaan',
             ['Struktur Teks Laporan', 'Kaidah Kebahasaan'], 'Kelas 9D'],
        ] as [$kode, $namaMapel, $namaJenjang, $email, $judulBab, $daftarTopik, $namaKelas]) {
            $idMapel = $this->idAS('mata_pelajaran', 'id_mapel', ['kode' => $kode], [
                'nama' => $namaMapel, 'id_jenjang' => $jenjang[$namaJenjang],
            ]);

            if ($namaKelas) {
                $this->idAS('kelas', 'id_kelas', ['nama' => $namaKelas], [
                    'id_mapel' => $idMapel, 'id_pengajar' => $pengajar[$email],
                    'tahun_ajaran' => '2026/2027', 'kuota' => 32, 'status_aktif' => true,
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
