<?php

namespace App\Services;

use App\Support\Tampilan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ResourceQueryHelper
{
    public function saringPencarian($query, array $res, string $cari): void
    {
        if ($cari === '') {
            return;
        }

        $kolomTeks = collect($res['fields'])->whereIn('type', ['text', 'textarea', 'choice'])
            ->pluck('name')->filter(fn (string $c) => Tampilan::bolehLihat($res, $c))->values()->all();
        $kolomRelasi = collect($res['columns'] ?? [])
            ->filter(fn ($c) => str_contains($c, '.'))->values()->all();

        $query->where(function ($q) use ($kolomTeks, $kolomRelasi, $cari) {
            foreach ($kolomTeks as $c) {
                $q->orWhere($c, 'like', "%{$cari}%");
            }
            $this->saringRelasi($q, $kolomRelasi, $cari);
        });
    }

    public function relasiDaftar(array $res): array
    {
        return collect($res['columns'])
            ->filter(fn ($c) => substr_count($c, '.') >= 1)
            ->map(fn ($c) => implode('.', array_slice(explode('.', $c), 0, -1)))
            ->merge($res['dengan'] ?? [])
            ->unique()->values()->all();
    }

    public function opsi(array $res, callable $saringQuery): array
    {
        $out = [];
        foreach ($res['fields'] as $f) {
            if (($f['type'] ?? '') === 'source') {
                $out[$f['name']] = $this->opsiSumber($f, $saringQuery);
            }
        }

        return $out;
    }

    public function opsiSumber(array $f, callable $saringQuery): array
    {
        $model = $f['source'];
        $pk = (new $model)->getKeyName();
        $query = $this->bangunQuerySumber($model, $f, $saringQuery);
        $baris = $query->limit(300)->get();
        $petakan = fn ($obj) => [$obj->{$pk} => $this->labelOpsiSumber($obj, $f['label_col'] ?? null, $f['label_tambahan'] ?? null)];

        if (Schema::hasColumn($baris->first()?->getTable() ?? '', 'urutan')) {
            return $baris->sortBy(fn ($obj) => (int) $obj->urutan)->mapWithKeys($petakan)->all();
        }

        return $baris->mapWithKeys($petakan)->sortBy(fn ($nilai) => Str::lower($nilai))->all();
    }

    public function labelOpsiSumber($objek, ?string $label, $tambahan = null): string
    {
        $teks = $this->labelObjek($objek, $label);
        if ($tambahan && ($lain = data_get($objek, $tambahan))) {
            $teks .= ' — ' . (is_object($lain) ? $this->labelObjek($lain) : $lain);
        }

        return Str::limit($teks, 90);
    }

    public function labelObjek($objek, ?string $kolom = null): string
    {
        $kandidat = ['nama', 'nama_bidang', 'nama_program', 'judul', 'pernyataan', 'topik', 'pengguna.nama', 'kode', 'tipe'];
        foreach (array_values(array_filter(array_merge($kolom ? [$kolom] : [], $kandidat))) as $c) {
            if ($nilai = data_get($objek, $c)) {
                return Str::limit((string) $nilai, 60);
            }
        }

        return class_basename($objek) . ' #' . ($objek->{$objek->getKeyName()} ?? '');
    }

    public function petaMetode(array $res, callable $tugasSiswa): array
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

    private function saringRelasi($query, array $kolomRelasi, string $cari): void
    {
        foreach ($kolomRelasi as $jalur) {
            $bagian = explode('.', $jalur);
            $kolomAkhir = array_pop($bagian);
            $relasi = implode('.', $bagian);
            if ($relasi && $kolomAkhir) {
                $query->orWhereHas($relasi, fn ($rq) => $rq->where($kolomAkhir, 'like', "%{$cari}%"));
            }
        }
    }

    private function bangunQuerySumber(string $model, array $f, callable $saringQuery)
    {
        $query = $model::query();
        foreach ($f['saring'] ?? [] as $kolom => $nilai) {
            $query->where($kolom, $nilai);
        }

        $query = $saringQuery($query, $f);
        $dengan = array_filter([$f['label_col'] ?? null, $f['label_tambahan'] ?? null], fn ($k) => $k && str_contains($k, '.'));
        $relasi = array_values(array_unique(array_map(fn ($k) => explode('.', $k)[0], $dengan)));

        return $relasi ? $query->with($relasi) : $query;
    }
}
