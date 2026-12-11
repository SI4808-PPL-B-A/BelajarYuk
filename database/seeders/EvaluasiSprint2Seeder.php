<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder data awal Sprint 2 untuk modul Penugasan dan Evaluasi
 * (PBI-11 Pengumpulan Jawaban & PBI-12 Kuis dan Ujian — PIC: Bayu Samudera).
 */
class EvaluasiSprint2Seeder extends Seeder
{
    public function run(): void
    {
        $this->seedPengumpulanTugas();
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
}
