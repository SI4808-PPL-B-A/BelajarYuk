<?php

namespace App\Support;

use App\Models\Pengajar;
use App\Models\Siswa;
use App\Models\Soal;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Helper terpusat untuk modul Penugasan dan Evaluasi (PBI-10, PBI-11, PBI-12).
 * Menyeragamkan resolusi peran/profil antara model User (/login) dan Pengguna (/masuk),
 * serta ekstraksi opsi Pilihan Ganda yang kompatibel dengan skema Bank Soal (PBI-09).
 */
class EvaluasiHelper
{
    public static function peran(?Authenticatable $user): string
    {
        if (! $user) {
            return 'tamu';
        }

        return (string) ($user->peran ?? $user->role ?? 'siswa');
    }

    public static function userId(Authenticatable $user): int
    {
        return (int) ($user->id_pengguna ?? $user->id);
    }

    public static function pastikanPenggunaAda(Authenticatable $user): int
    {
        $uid = self::userId($user);

        if (Schema::hasTable('pengguna') && ! DB::table('pengguna')->where('id_pengguna', $uid)->exists()) {
            DB::table('pengguna')->insert([
                'id_pengguna' => $uid,
                'nama'        => (string) ($user->nama ?? $user->name ?? 'Pengguna'),
                'email'       => (string) $user->email,
                'kata_sandi'  => (string) ($user->kata_sandi ?? $user->password ?? ''),
                'peran'       => self::peran($user),
                'dibuat_pada' => now(),
            ]);
        }

        return $uid;
    }

    public static function resolveSiswa(Authenticatable $user): Siswa
    {
        $uid = self::pastikanPenggunaAda($user);

        $siswa = Siswa::where('id_pengguna', $uid)->first();
        if ($siswa) {
            return $siswa;
        }

        $nis = str_pad((string) (2026000000 + $uid), 10, '0', STR_PAD_LEFT);
        while (DB::table('siswa')->where('nis', $nis)->exists()) {
            $nis = (string) random_int(2026100000, 2026999999);
        }

        return Siswa::create([
            'id_pengguna' => $uid,
            'nis'         => $nis,
        ]);
    }

    public static function resolvePengajar(Authenticatable $user): Pengajar
    {
        $uid = self::pastikanPenggunaAda($user);

        $pengajar = Pengajar::where('id_pengguna', $uid)->first();
        if ($pengajar) {
            return $pengajar;
        }

        $nidn = str_pad((string) (102022000000 + $uid), 12, '0', STR_PAD_LEFT);
        while (DB::table('pengajar')->where('nidn', $nidn)->exists()) {
            $nidn = (string) random_int(102022100000, 102022999999);
        }

        return Pengajar::create([
            'id_pengguna' => $uid,
            'nidn'        => $nidn,
        ]);
    }

    public static function labelMetode(?string $metode): string
    {
        return match ($metode) {
            'tautan'  => 'Kirim Tautan',
            'ketikan' => 'Ketikan Langsung',
            default   => 'Unggah Berkas',
        };
    }

    public static function labelStatusPengumpulan(?string $status): string
    {
        return match ($status) {
            'draf'        => 'Draf',
            'tepat_waktu' => 'Tepat Waktu',
            'terlambat'   => 'Terlambat',
            'terkirim'    => 'Terkirim',
            default       => 'Belum Mengumpulkan',
        };
    }

    public static function labelTipeSoal(?string $tipe): string
    {
        return match ($tipe) {
            'pilihan_ganda' => 'Pilihan Ganda',
            'benar_salah'   => 'Benar / Salah',
            'isian'         => 'Isian Singkat',
            'uraian'        => 'Uraian',
            default         => ucfirst((string) $tipe),
        };
    }

    /**
     * Ekstrak teks pertanyaan dan opsi A–D (jika ada) untuk soal Pilihan Ganda.
     * Mendukung kolom opsi_a..d milik PBI-09 (Manhal) maupun fallback baris `A. ...` pada pernyataan.
     *
     * @return array{teks: string, opsi: array<string, string>}
     */
    public static function extractPilihanGanda(Soal $soal): array
    {
        $dariKolom = self::extractOpsiDariKolom($soal);
        if (! empty($dariKolom)) {
            return [
                'teks' => trim((string) $soal->pernyataan),
                'opsi' => $dariKolom,
            ];
        }

        return self::extractOpsiDariTeks((string) $soal->pernyataan);
    }

    /**
     * @return array<string, string>
     */
    private static function extractOpsiDariKolom(Soal $soal): array
    {
        if (! Schema::hasColumn('soal', 'opsi_a')) {
            return [];
        }

        $opsi = [];
        foreach (['A' => 'opsi_a', 'B' => 'opsi_b', 'C' => 'opsi_c', 'D' => 'opsi_d'] as $huruf => $kolom) {
            $nilai = trim((string) ($soal->{$kolom} ?? ''));
            if ($nilai !== '') {
                $opsi[$huruf] = $nilai;
            }
        }

        return $opsi;
    }

    /**
     * @return array{teks: string, opsi: array<string, string>}
     */
    private static function extractOpsiDariTeks(string $pernyataan): array
    {
        $baris = preg_split("/\r\n|\n|\r/", $pernyataan) ?: [];
        $teksUtama = [];
        $opsi = [];

        foreach ($baris as $line) {
            if (preg_match('/^\s*([A-D])\s*[\.\)\:]\s*(.+)$/i', trim($line), $m)) {
                $opsi[strtoupper($m[1])] = trim($m[2]);
            } else {
                $teksUtama[] = $line;
            }
        }

        return [
            'teks' => trim(implode("\n", $teksUtama)) ?: trim($pernyataan),
            'opsi' => $opsi,
        ];
    }
}
