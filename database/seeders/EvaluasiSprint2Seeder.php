<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seeder data awal Sprint 2 untuk modul Penugasan dan Evaluasi
 * (PBI-11 Pengumpulan Jawaban & PBI-12 Kuis dan Ujian — PIC: Bayu Samudera).
 */
class EvaluasiSprint2Seeder extends Seeder
{
    public function run(): void
    {
        $this->seedPengumpulanTugas();
        $this->seedKuisDanSoal();
    }

    private function seedPengumpulanTugas(): void
    {
        if (DB::table('pengumpulan_tugas')->exists()) {
            return;
        }

        $tugasList = DB::table('tugas')->orderBy('id_tugas')->take(6)->get();
        $siswaList = DB::table('siswa')
            ->join('pengguna', 'pengguna.id_pengguna', '=', 'siswa.id_pengguna')
            ->select('siswa.id_siswa', 'pengguna.id_pengguna', 'pengguna.nama')
            ->orderBy('siswa.id_siswa')
            ->take(5)
            ->get();

        if ($tugasList->isEmpty() || $siswaList->isEmpty()) {
            return;
        }

        $kombinasiStatus = ['tepat_waktu', 'tepat_waktu', 'terlambat', 'draf'];

        foreach ($tugasList as $tIdx => $tugas) {
            foreach ($siswaList->take(3) as $sIdx => $siswa) {
                $status = $kombinasiStatus[($tIdx + $sIdx) % count($kombinasiStatus)];
                $metode = $tugas->metode_pengumpulan ?? 'berkas';
                $waktuKirim = match ($status) {
                    'tepat_waktu' => now()->subHours(6 + $sIdx),
                    'terlambat'   => now()->subHour(),
                    default       => null,
                };

                DB::table('pengumpulan_tugas')->insert([
                    'id_tugas'    => $tugas->id_tugas,
                    'tugas_id'    => $tugas->id_tugas,
                    'id_siswa'    => $siswa->id_siswa,
                    'user_id'     => $siswa->id_pengguna,
                    'path_berkas' => $metode === 'berkas' ? "pengumpulan_tugas/sampel-{$tugas->id_tugas}-{$siswa->id_siswa}.pdf" : null,
                    'berkas'      => $metode === 'berkas' ? "pengumpulan_tugas/sampel-{$tugas->id_tugas}-{$siswa->id_siswa}.pdf" : null,
                    'tautan'      => $metode === 'tautan' ? "https://drive.google.com/file/d/sampel-{$tugas->id_tugas}-{$siswa->id_siswa}/view" : null,
                    'isi_teks'    => $metode === 'ketikan' ? "Jawaban tertulis oleh {$siswa->nama} untuk tugas {$tugas->judul}: langkah penyelesaian dan kesimpulan telah disusun lengkap." : null,
                    'catatan'     => $status === 'draf' ? 'Masih proses finalisasi.' : 'Dikirim sesuai petunjuk tugas.',
                    'versi'       => $sIdx === 0 && $status === 'tepat_waktu' ? 2 : 1,
                    'waktu_kirim' => $waktuKirim,
                    'status'      => $status,
                    'created_at'  => now()->subHours(8),
                    'updated_at'  => now(),
                ]);
            }
        }
    }

    private function seedKuisDanSoal(): void
    {
        if (DB::table('kuis')->exists()) {
            return;
        }

        $mapelMtkSmp = DB::table('mata_pelajaran')->where('kode', 'MTK-SMP')->value('id_mapel')
            ?? DB::table('mata_pelajaran')->value('id_mapel');
        $mapelIpaSmp = DB::table('mata_pelajaran')->where('kode', 'IPA-SMP')->value('id_mapel') ?? $mapelMtkSmp;
        $mapelBingSma = DB::table('mata_pelajaran')->where('kode', 'BING-SMA')->value('id_mapel') ?? $mapelMtkSmp;

        if (! $mapelMtkSmp) {
            return;
        }

        $hasOpsiCols = Schema::hasColumn('soal', 'opsi_a');

        $daftarSoal = [
            // 0–3: Matematika SMP (PG, Benar/Salah, Isian, Uraian)
            [
                'id_mapel'      => $mapelMtkSmp,
                'tipe'          => 'pilihan_ganda',
                'pernyataan'    => "Jika 3x + 5 = 20, berapakah nilai x?\nA. 3\nB. 5\nC. 7\nD. 15",
                'opsi'          => ['3', '5', '7', '15'],
                'jawaban_benar' => 'B',
                'pembahasan'    => '3x = 20 - 5 = 15, sehingga x = 15 / 3 = 5.',
                'bobot'         => 25,
            ],
            [
                'id_mapel'      => $mapelMtkSmp,
                'tipe'          => 'benar_salah',
                'pernyataan'    => 'Bentuk sederhana dari 4a + 3b - 2a + b adalah 2a + 4b.',
                'opsi'          => null,
                'jawaban_benar' => 'Benar',
                'pembahasan'    => '(4a - 2a) + (3b + b) = 2a + 4b.',
                'bobot'         => 20,
            ],
            [
                'id_mapel'      => $mapelMtkSmp,
                'tipe'          => 'isian',
                'pernyataan'    => 'Tentukan nilai y yang memenuhi persamaan 2y - 4 = 10.',
                'opsi'          => null,
                'jawaban_benar' => '7',
                'pembahasan'    => '2y = 14, jadi y = 7.',
                'bobot'         => 25,
            ],
            [
                'id_mapel'      => $mapelMtkSmp,
                'tipe'          => 'uraian',
                'pernyataan'    => 'Jelaskan langkah menyelesaikan sistem persamaan linear dua variabel menggunakan metode eliminasi.',
                'opsi'          => null,
                'jawaban_benar' => 'Samakan koefisien salah satu variabel, eliminasi dengan penjumlahan/pengurangan, lalu substitusi nilai yang ditemukan.',
                'pembahasan'    => 'Rubrik uraian: ketepatan urutan langkah dan contoh.',
                'bobot'         => 30,
            ],
            // 4–5: IPA SMP
            [
                'id_mapel'      => $mapelIpaSmp,
                'tipe'          => 'pilihan_ganda',
                'pernyataan'    => "Organel sel yang berfungsi sebagai pusat penghasil energi (respirasi sel) adalah...\nA. Ribosom\nB. Mitokondria\nC. Badan Golgi\nD. Lisosom",
                'opsi'          => ['Ribosom', 'Mitokondria', 'Badan Golgi', 'Lisosom'],
                'jawaban_benar' => 'B',
                'pembahasan'    => 'Mitokondria menghasilkan ATP melalui respirasi seluler.',
                'bobot'         => 50,
            ],
            [
                'id_mapel'      => $mapelIpaSmp,
                'tipe'          => 'uraian',
                'pernyataan'    => 'Sebutkan dan jelaskan dua perbedaan utama antara sel tumbuhan dan sel hewan.',
                'opsi'          => null,
                'jawaban_benar' => 'Sel tumbuhan memiliki dinding sel dan kloroplas, sedangkan sel hewan tidak.',
                'pembahasan'    => 'Minimal dua perbedaan struktur organel.',
                'bobot'         => 50,
            ],
            // 6–7: Bahasa Inggris SMA
            [
                'id_mapel'      => $mapelBingSma,
                'tipe'          => 'pilihan_ganda',
                'pernyataan'    => "Which part of an analytical exposition text states the writer's main position?\nA. Reiteration\nB. Thesis\nC. Orientation\nD. Resolution",
                'opsi'          => ['Reiteration', 'Thesis', 'Orientation', 'Resolution'],
                'jawaban_benar' => 'B',
                'pembahasan'    => 'Thesis introduces the topic and the writer’s stance.',
                'bobot'         => 50,
            ],
            [
                'id_mapel'      => $mapelBingSma,
                'tipe'          => 'benar_salah',
                'pernyataan'    => 'Analytical exposition texts generally use simple present tense and internal conjunctions.',
                'opsi'          => null,
                'jawaban_benar' => 'Benar',
                'pembahasan'    => 'Ciri kebahasaan analytical exposition memakai simple present tense.',
                'bobot'         => 50,
            ],
        ];

        $soalIds = [];
        foreach ($daftarSoal as $item) {
            $payload = [
                'id_mapel'   => $item['id_mapel'],
                'id_topik'   => null,
                'tipe'       => $item['tipe'],
                'pernyataan' => $item['pernyataan'],
                'versi'      => 1,
                'status'     => 'aktif',
            ];
            if ($hasOpsiCols && is_array($item['opsi'])) {
                $payload['opsi_a'] = $item['opsi'][0] ?? null;
                $payload['opsi_b'] = $item['opsi'][1] ?? null;
                $payload['opsi_c'] = $item['opsi'][2] ?? null;
                $payload['opsi_d'] = $item['opsi'][3] ?? null;
                if (Schema::hasColumn('soal', 'bobot')) {
                    $payload['bobot'] = $item['bobot'];
                }
            }

            $idSoal = DB::table('soal')->insertGetId($payload);
            $soalIds[] = ['id' => $idSoal, 'bobot' => $item['bobot']];

            DB::table('kunci_jawaban')->insert([
                'id_soal'       => $idSoal,
                'jawaban_benar' => $item['jawaban_benar'],
                'pembahasan'    => $item['pembahasan'],
            ]);
        }

        $idPengajar = DB::table('pengajar')
            ->join('pengguna', 'pengguna.id_pengguna', '=', 'pengajar.id_pengguna')
            ->where('pengguna.email', 'pengajar@belajaryuk.com')
            ->value('pengajar.id_pengajar')
            ?? DB::table('pengajar')->orderBy('id_pengajar')->value('id_pengajar');
        if (! $idPengajar) {
            return;
        }

        $kelas8A = DB::table('kelas')->where('nama', 'Kelas 8A')->value('id_kelas') ?? DB::table('kelas')->value('id_kelas');
        $kelas7A = DB::table('kelas')->where('nama', 'Kelas 7A')->value('id_kelas') ?? $kelas8A;
        $kelas10A = DB::table('kelas')->where('nama', 'Kelas 10A')->value('id_kelas') ?? $kelas8A;

        if (! $kelas8A) {
            return;
        }

        // Kuis 1: Aktif (Kelas 8A) — bisa langsung dikerjakan akun demo siswa@belajaryuk.com
        $idKuis1 = DB::table('kuis')->insertGetId([
            'id_kelas'     => $kelas8A,
            'id_pengajar'  => $idPengajar,
            'judul'        => 'Kuis Harian Matematika Aljabar (Kelas 8A)',
            'mulai_pada'   => now()->subHours(2),
            'selesai_pada' => now()->addDays(5),
            'status'       => 'aktif',
        ]);
        foreach ([0, 1, 2, 3] as $urut => $sIdx) {
            DB::table('kuis_soal')->insert([
                'id_kuis' => $idKuis1,
                'id_soal' => $soalIds[$sIdx]['id'],
                'bobot'   => $soalIds[$sIdx]['bobot'],
                'urutan'  => $urut + 1,
            ]);
        }

        // Kuis 2: Aktif (Kelas 7A) — sudah dikerjakan 1 siswa dengan uraian menunggu penilaian pengajar
        $idKuis2 = DB::table('kuis')->insertGetId([
            'id_kelas'     => $kelas7A,
            'id_pengajar'  => $idPengajar,
            'judul'        => 'Ujian Tengah Semester IPA Terpadu (Kelas 7A)',
            'mulai_pada'   => now()->subHours(4),
            'selesai_pada' => now()->addDays(3),
            'status'       => 'aktif',
        ]);
        foreach ([4, 5] as $urut => $sIdx) {
            DB::table('kuis_soal')->insert([
                'id_kuis' => $idKuis2,
                'id_soal' => $soalIds[$sIdx]['id'],
                'bobot'   => $soalIds[$sIdx]['bobot'],
                'urutan'  => $urut + 1,
            ]);
        }

        // Kuis 3: Selesai (Kelas 10A)
        $idKuis3 = DB::table('kuis')->insertGetId([
            'id_kelas'     => $kelas10A,
            'id_pengajar'  => $idPengajar,
            'judul'        => 'Kuis Bahasa Inggris Analytical Exposition (Kelas 10A)',
            'mulai_pada'   => now()->subDays(5),
            'selesai_pada' => now()->subDays(2),
            'status'       => 'selesai',
        ]);
        foreach ([6, 7] as $urut => $sIdx) {
            DB::table('kuis_soal')->insert([
                'id_kuis' => $idKuis3,
                'id_soal' => $soalIds[$sIdx]['id'],
                'bobot'   => $soalIds[$sIdx]['bobot'],
                'urutan'  => $urut + 1,
            ]);
        }

        // Sampel jawaban siswa pada Kuis 2 (Kelas 7A / SMP) & Kuis 3 (Kelas 10A / SMA)
        $idSiswaSmp = DB::table('siswa')
            ->join('pengguna', 'pengguna.id_pengguna', '=', 'siswa.id_pengguna')
            ->where('pengguna.email', 'fajar@belajaryuk.test')
            ->value('siswa.id_siswa')
            ?? DB::table('anggota_kelas')->where('id_kelas', $kelas7A)->value('id_siswa');

        $idSiswaSma = DB::table('siswa')
            ->join('pengguna', 'pengguna.id_pengguna', '=', 'siswa.id_pengguna')
            ->where('pengguna.email', 'nadia@belajaryuk.test')
            ->value('siswa.id_siswa')
            ?? DB::table('anggota_kelas')->where('id_kelas', $kelas10A)->value('id_siswa');

        if ($idSiswaSmp) {
            DB::table('jawaban_kuis')->insert([
                [
                    'id_kuis'          => $idKuis2,
                    'id_siswa'         => $idSiswaSmp,
                    'id_soal'          => $soalIds[4]['id'],
                    'pilihan_terpilih' => 'B',
                    'skor'             => 50,
                    'penilaian'        => 'Benar (otomatis)',
                ],
                [
                    'id_kuis'          => $idKuis2,
                    'id_siswa'         => $idSiswaSmp,
                    'id_soal'          => $soalIds[5]['id'],
                    'pilihan_terpilih' => 'Sel tumbuhan memiliki dinding sel dan kloroplas untuk fotosintesis, sedangkan sel hewan tidak memiliki keduanya.',
                    'skor'             => null,
                    'penilaian'        => 'Menunggu penilaian pengajar',
                ],
            ]);
        }

        if ($idSiswaSma) {
            DB::table('jawaban_kuis')->insert([
                [
                    'id_kuis'          => $idKuis3,
                    'id_siswa'         => $idSiswaSma,
                    'id_soal'          => $soalIds[6]['id'],
                    'pilihan_terpilih' => 'B',
                    'skor'             => 50,
                    'penilaian'        => 'Benar (otomatis)',
                ],
                [
                    'id_kuis'          => $idKuis3,
                    'id_siswa'         => $idSiswaSma,
                    'id_soal'          => $soalIds[7]['id'],
                    'pilihan_terpilih' => 'Benar',
                    'skor'             => 50,
                    'penilaian'        => 'Benar (otomatis)',
                ],
            ]);
        }
    }
}
