<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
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

    /** Label validasi yang sesuai dengan nama kolom formulir. */
    public static function labelFormResource(array $res): array
    {
        return collect($res['fields'])->mapWithKeys(fn ($f) => [$f['name'] => $f['label']])->all();
    }

    /** Definisi formulir sesuai izin yang ditentukan controller. */
    public static function medanFormResource(array $res, callable $bolehUbah): array
    {
        return array_values(array_filter(
            $res['fields'],
            fn ($f) => $bolehUbah($f) && self::bolehLihat($res, $f['name'])
        ));
    }

    /** Terapkan pencarian pada query yang sebelumnya telah dibatasi oleh controller. */
    public static function saringPencarianResource($query, array $res, string $cari): void
    {
        if ($cari === '') {
            return;
        }

        $kolomTeks = collect($res['fields'])->whereIn('type', ['text', 'textarea', 'choice'])->pluck('name')->all();
        $kolomTeks = array_values(array_filter(
            $kolomTeks,
            fn (string $c) => self::bolehLihat($res, $c)
        ));
        $kolomRelasi = collect($res['columns'] ?? [])
            ->filter(fn ($c) => str_contains($c, '.'))
            ->values()
            ->all();

        $query->where(function ($q) use ($kolomTeks, $kolomRelasi, $cari) {
            foreach ($kolomTeks as $c) {
                $q->orWhere($c, 'like', "%{$cari}%");
            }
            foreach ($kolomRelasi as $jalur) {
                $bagian = explode('.', $jalur);
                $kolomAkhir = array_pop($bagian);
                $relasi = implode('.', $bagian);
                if ($relasi && $kolomAkhir) {
                    $q->orWhereHas($relasi, function ($rq) use ($kolomAkhir, $cari) {
                        $rq->where($kolomAkhir, 'like', "%{$cari}%");
                    });
                }
            }
        });
    }

    /** Jalur relasi yang dimuat untuk penyajian daftar. */
    public static function relasiDaftarResource(array $res): array
    {
        return collect($res['columns'])
            ->filter(fn ($c) => substr_count($c, '.') >= 1)
            ->map(fn ($c) => implode('.', array_slice(explode('.', $c), 0, -1)))
            ->merge($res['dengan'] ?? [])
            ->unique()->values()->all();
    }

    /** Susun pilihan untuk seluruh kolom bertipe source. */
    public static function opsiResource(array $res, callable $saringQuery): array
    {
        $out = [];
        foreach ($res['fields'] as $f) {
            if (($f['type'] ?? '') === 'source') {
                $out[$f['name']] = self::opsiSumberResource($f, $saringQuery);
            }
        }

        return $out;
    }

    /** Susun pilihan sumber memakai pembatas query dari controller. */
    public static function opsiSumberResource(array $f, callable $saringQuery): array
    {
        $model = $f['source'];
        $pk = (new $model)->getKeyName();
        $query = $model::query();
        foreach ($f['saring'] ?? [] as $kolom => $nilai) {
            $query->where($kolom, $nilai);
        }
        $query = $saringQuery($query, $f);
        $label = $f['label_col'] ?? null;
        $tambahan = $f['label_tambahan'] ?? null;
        $dengan = array_filter([$label, $tambahan], fn ($kolom) => $kolom && str_contains($kolom, '.'));
        $dengan = array_values(array_unique(array_map(fn ($kolom) => explode('.', $kolom)[0], $dengan)));

        if ($dengan) {
            $query->with($dengan);
        }

        $baris = $query->limit(300)->get();
        $petakan = fn ($objek) => [$objek->{$pk} => self::labelOpsiSumberResource($objek, $label, $tambahan)];

        if (Schema::hasColumn($baris->first()?->getTable() ?? '', 'urutan')) {
            return $baris->sortBy(fn ($objek) => (int) $objek->urutan)->mapWithKeys($petakan)->all();
        }

        return $baris->mapWithKeys($petakan)->sortBy(fn ($nilai) => Str::lower($nilai))->all();
    }

    public static function labelOpsiSumberResource($objek, ?string $label, $tambahan): string
    {
        $teks = self::labelObjekResource($objek, $label);
        if ($tambahan && ($lain = data_get($objek, $tambahan))) {
            $teks .= ' — '.(is_object($lain) ? self::labelObjekResource($lain) : $lain);
        }

        return Str::limit($teks, 90);
    }

    public static function labelObjekResource($o, ?string $kolom = null): string
    {
        foreach (array_values(array_filter(array_merge(
            $kolom ? [$kolom] : [],
            ['nama', 'nama_bidang', 'nama_program', 'judul', 'pernyataan', 'topik', 'pengguna.nama', 'kode', 'tipe']
        ))) as $c) {
            $nilai = data_get($o, $c);
            if ($nilai) {
                return Str::limit((string) $nilai, 60);
            }
        }

        return class_basename($o).' #'.($o->{$o->getKeyName()} ?? '');
    }

    /** Peta cara pengumpulan untuk menyesuaikan tampilan formulir. */
    public static function petaMetodeResource(array $res, callable $tugasSiswa): array
    {
        $m = $res['metode_dari'] ?? null;
        if (! $m) {
            return [];
        }

        $medan = collect($res['fields'])->firstWhere('name', $m['dari']);
        $query = ($m['model'])::query();
        if (($medan['penyaring'] ?? null) === 'tugas_saya') {
            $query = $tugasSiswa($query);
        }
        $pk = (new ($m['model']))->getKeyName();

        return $query->get()->mapWithKeys(fn ($o) => [(string) $o->{$pk} => $o->{$m['kolom']}])->all();
    }

    /** Tampilkan tautan pivot pada baris yang telah diotorisasi. */
    public static function tautanSaatIniResource(array $res, $row)
    {
        $p = $res['pivot'] ?? null;
        if (! $p) {
            return collect();
        }
        $lain = $p['other_model'];
        $pk = (new $lain)->getKeyName();
        $label = $p['other_label_col'] ?? null;
        $ambil = fn ($id) => $label && str_contains($label, '.')
            ? $lain::with(explode('.', $label)[0])->find($id)
            : $lain::find($id);

        $pkResource = (new ($res['model']))->getKeyName();

        return DB::table($p['table'])->where($p['self'], $row->{$pkResource})->pluck($p['other'])
            ->map(fn ($v) => $ambil($v))->filter()
            ->map(fn ($o) => ['objek' => $o, 'label' => self::labelObjekResource($o, $label), 'id' => $o->{$pk}]);
    }

    /** Daftar opsi tautan pivot. */
    public static function tautanOpsiResource(array $res, callable $saringQuery): array
    {
        $p = $res['pivot'] ?? null;
        if (! $p) {
            return [];
        }
        return collect(self::opsiSumberResource([
            'source' => $p['other_model'],
            'label_col' => $p['other_label_col'] ?? null,
            'saring' => $p['other_saring'] ?? [],
        ], $saringQuery))->all();
    }

    /** Ambil data anak dari baris induk yang telah diotorisasi. */
    public static function anakSaatIniResource(array $res, $row)
    {
        $c = $res['child'] ?? null;
        if (! $c) {
            return collect();
        }

        $pkResource = (new ($res['model']))->getKeyName();

        return ($c['model'])::where($c['fk'], $row->{$pkResource})
            ->orderBy((new ($c['model']))->getKeyName())->get();
    }

    public static function aturanFormResource(array $res, $row, callable $bolehUbah): array
    {
        $out = [];
        foreach ($res['fields'] as $f) {
            if (!$bolehUbah($f)) {
                continue;
            }

            $aturan = array_values(array_filter(array_map('trim', explode('|', $f['rules'] ?? 'nullable'))));

            if (($f['type'] ?? '') === 'file') {
                $aturan = ['nullable', 'file', 'max:' . ($f['max_kb'] ?? 20480)];
                if (! empty($f['mimes'])) {
                    $aturan[] = 'mimes:' . $f['mimes'];
                }
            } elseif (self::profilOtomatis($f['auto'] ?? null) !== null) {
                $aturan = ['nullable'];
            } elseif ($row) {
                $aturan = array_map(function ($r) use ($res, $row, $f) {
                    if (! str_starts_with($r, 'unique:')) {
                        return $r;
                    }
                    [$tbl, $kolom] = array_pad(explode(',', substr($r, 7), 2), 2, null);
                    $kolom ??= $f['name'];

                    $pk = (new ($res['model']))->getKeyName();

                    return "unique:{$tbl},{$kolom},{$row->{$pk}},{$pk}";
                }, $aturan);
            }

            $out[$f['name']] = $aturan;
        }

        return $out;
    }

    /** Aturan validasi untuk kolom yang benar-benar dikirim saat PATCH. */
    public static function aturanPatchResource(array $aturan, array $dikirim): array
    {
        $aturan = array_intersect_key($aturan, $dikirim);
        foreach ($aturan as $k => $v) {
            $aturan[$k] = array_values(array_filter($v, function ($r) {
                return ! str_starts_with($r, 'required') && $r !== 'boolean';
            }));
        }

        return $aturan;
    }
}
