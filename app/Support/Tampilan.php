<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Pembantu tampilan: mengubah nilai kolom menjadi teks yang siap dibaca
 * dan menyusun daftar endpoint CRUD sebuah modul.
 */
class Tampilan
{
    private const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    /**
     * Tanggal/jam gaya Indonesia, 24 jam tanpa AM/PM: "25 Okt 2026 19.00".
     * Kolom waktu disimpan di basis data dalam format ISO, jadi perubahan ini
     * hanya memengaruhi tampilan.
     */
    public static function tanggal($nilai, bool $hari = false, ?bool $jam = null): ?string
    {
        if (!$nilai) {
            return null;
        }

        $ts = $nilai instanceof \DateTimeInterface ? $nilai->getTimestamp() : strtotime((string) $nilai);
        if (!$ts) {
            return null;
        }

        // Jam diragukan bila nilainya memang hanya tanggal, jadi tengah malam
        // tidak ditampilkan sebagai "00.00".
        $jam ??= date('H:i', $ts) !== '00:00';

        $bulan = self::BULAN[(int) date('n', $ts) - 1];
        $teks = date('j', $ts) . ' ' . $bulan . ' ' . date('Y', $ts) . ($jam ? ' ' . date('H.i', $ts) : '');

        return $hari ? self::HARI[(int) date('w', $ts)] . ', ' . $teks : $teks;
    }

    /** Lawan bicara pada percakapan pribadi, dilihat dari sudut pengguna yang login. */
    public static function mitra($row): array
    {
        $saya = auth()->id();
        $pengajar = $saya === optional($row->pengajar)->pengguna?->id_pengguna;

        return [
            'saya' => $saya,
            'lawan' => optional($pengajar ? $row->siswa : $row->pengajar)->pengguna?->nama ?? 'Rekan bicara',
            'peran' => $pengajar ? 'Siswa' : 'Pengajar',
        ];
    }

    /** Pesan terakhir sebuah percakapan, untuk pratinjau pada daftar. */
    public static function pesanTerakhir($row, int $saya): array
    {
        $terakhir = $row->pesan->sortByDesc('waktu_kirim')->first();
        if (!$terakhir) {
            return ['teks' => 'Belum ada pesan', 'waktu' => $row->terbuka_pada, 'belum' => 0];
        }

        return [
            'teks' => ($terakhir->id_pengguna_pengirim === $saya ? 'Anda: ' : '') . $terakhir->isi,
            'waktu' => $terakhir->waktu_kirim,
            'belum' => $row->pesan->where('id_pengguna_pengirim', '!=', $saya)
                ->where('dibaca_pada', null)->count(),
        ];
    }

    /** Identitas profil yang melekat pada peran pengguna yang sedang login. */    public static function profilOtomatis(?string $auto)
    {
        if ($auto === null || ! auth()->check()) {
            return null;
        }

        $user = auth()->user();

        return match (true) {
            $auto === 'pengguna' => $user->id_pengguna,
            $auto === 'pengajar' && $user->isPengajar() => optional($user->pengajar)->id_pengajar,
            $auto === 'siswa' && $user->isSiswa() => optional($user->siswa)->id_siswa,
            default => null,
        };
    }

    /** Nilai sebuah kolom, termasuk jalur relasi bertitik seperti "pengguna.nama". */
    public static function nilai($row, string $kolom)
    {
        $nilai = str_contains($kolom, '.')
            ? data_get($row, $kolom)
            : (is_array($row) ? ($row[$kolom] ?? null) : $row->{$kolom});

        if (is_bool($nilai)) {
            return $nilai ? 'Ya' : 'Tidak';
        }
        if (is_null($nilai) || $nilai === '') {
            return '—';
        }
        if ($nilai instanceof \DateTimeInterface) {
            return self::tanggal($nilai);
        }
        if (is_string($nilai) && preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}/', $nilai)) {
            return self::tanggal($nilai);
        }
        if (is_string($nilai) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return self::tanggal($nilai, false, false);
        }
        if (is_string($nilai) && str_starts_with($nilai, 'uploads/')) {
            return basename($nilai);
        }

        return is_string($nilai) ? Str::limit($nilai, 90) : (string) $nilai;
    }

    /** Label manusiawi untuk nama kolom. */
    public static function label(string $kolom): string
    {
        $potong = last(explode('.', $kolom));

        return Str::ucfirst(str_replace('_', ' ', $potong));
    }

    /** Nama modul yang mengelola sebuah tabel, dipakai pada jejak audit. */
    public static function modul(string $tabel): string
    {
        foreach (config('resources') as $r) {
            if ((new ($r['model']))->getTable() === $tabel) {
                return $r['satu'];
            }
        }

        return Str::headline($tabel);
    }

    /** Kolom yang nilainya dibatasi untuk peran tertentu (misalnya NIDN untuk siswa). */
    public static function bolehLihat(array $res, string $kolom): bool
    {
        $batas = $res['kolom_terbatas'][last(explode('.', $kolom))] ?? null;

        if ($batas === null) {
            return true;
        }

        return auth()->check() && in_array(auth()->user()->peran, $batas, true);
    }

    /** Kolom daftar yang boleh dilihat peran saat ini. */
    public static function kolomDaftar(array $res): array
    {
        return array_values(array_filter(
            $res['columns'] ?? [],
            fn (string $c) => self::bolehLihat($res, $c)
        ));
    }

    /** Label pilihan enum/choice dari definisi field. */
    public static function pilihan(array $res, string $kolom, $nilai): string
    {
        foreach ($res['fields'] as $f) {
            if ($f['name'] === $kolom && isset($f['options'][$nilai])) {
                return $f['options'][$nilai];
            }
        }

        return ucfirst(str_replace('_', ' ', (string) $nilai));
    }

    /** Kolom yang ditampilkan pada halaman detail. */
    public static function kolomDetail(array $res, Model $row): array
    {
        $tabel = $row->getTable();
        $out = [];

        foreach ($res['fields'] as $f) {
            if (! self::bolehLihat($res, $f['name'])) {
                continue;
            }
            $nilai = self::pilihan($res, $f['name'], self::nilai($row, $f['name']));
            $out[] = [
                'label' => $f['label'],
                'nilai' => $nilai,
                'tautan' => ($f['type'] ?? '') === 'file' ? self::urlBerkas($row, $f['name']) : null,
            ];
        }

        foreach (['versi', 'dibuat_pada', 'unggah_pada', 'waktu_kirim', 'dicatat_pada', 'terbuka_pada', 'dibaca_pada'] as $kolom) {
            if (Schema::hasColumn($tabel, $kolom)) {
                $out[] = [
                    'label' => $kolom === 'versi' ? 'Versi (dihitung otomatis)' : self::label($kolom),
                    'nilai' => self::nilai($row, $kolom),
                    'tautan' => null,
                ];
            }
        }

        return $out;
    }

    /** Lokasi berkas hasil unggahan; nilai lama berupa teks bebas tidak dijadikan tautan. */
    public static function urlBerkas(Model $row, string $kolom): ?string
    {
        $nilai = $row->{$kolom};

        return is_string($nilai) && str_starts_with($nilai, 'uploads/') && ! str_contains($nilai, '..')
            ? asset($nilai)
            : null;
    }
}
