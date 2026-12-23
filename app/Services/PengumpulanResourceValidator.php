<?php

namespace App\Services;

use Illuminate\Support\Facades\Schema;

class PengumpulanResourceValidator
{
    public function periksaCara(array $res, array $data, array $konteks = []): array
    {
        $m = $res['metode_dari'] ?? null;
        if (! $m) {
            return [null, $data];
        }

        $row = $konteks['row'] ?? null;
        $adaBerkas = $konteks['adaBerkas'] ?? fn () => false;
        $metode = $this->resolveMetode($m, $data, $row);
        if (! $metode) {
            return [null, $data];
        }

        $kolom = $m['wajib'][$metode] ?? null;
        $sudahAda = $kolom && (($data[$kolom] ?? null) || $row?->{$kolom});
        if (! $kolom || $sudahAda || $adaBerkas($kolom)) {
            return [null, $data];
        }

        return [$this->bangunPesanKurang($res, $m, $metode, $kolom), $data];
    }

    public function sesuaikanStatus(array $res, array $data, $row = null): array
    {
        if (($data['status'] ?? null) !== 'terkirim') {
            return $data;
        }

        $batas = $this->batasPengumpulan($res, $data, $row);
        if ($batas) {
            $data['status'] = now()->greaterThan($batas) ? 'terlambat' : 'tepat_waktu';
        }

        return $data;
    }

    private function resolveMetode(array $m, array $data, $row): ?string
    {
        $dari = $m['dari'];
        $idSumber = $data[$dari] ?? $row?->{$dari} ?? null;
        if (! $idSumber) {
            return null;
        }

        $sumber = ($m['model'])::find($idSumber);

        return $sumber?->{$m['kolom']};
    }

    private function bangunPesanKurang(array $res, array $m, string $metode, string $kolom): array
    {
        $label = collect($res['fields'])->firstWhere('name', $kolom)['label'] ?? $kolom;
        $pesan = $m['pesan'][$metode] ?? 'Cara pengumpulan tidak sesuai instruksi pengajar.';

        return [
            'kolom' => $kolom,
            'pesan' => $pesan . ' Lengkapi kolom "' . $label . '".',
        ];
    }

    private function batasPengumpulan(array $res, array $data, $row)
    {
        $tabel = (new ($res['model']))->getTable();
        $batas = Schema::hasColumn($tabel, 'batas_waktu')
            ? ($data['batas_waktu'] ?? $row?->batas_waktu)
            : null;

        if ($batas || ! ($patok = $res['batas_patok'] ?? null)) {
            return $batas;
        }

        $dari = $patok['dari'];
        $sumber = ($patok['model'])::find($data[$dari] ?? $row?->{$dari});

        return $sumber?->{$patok['kolom']};
    }
}
