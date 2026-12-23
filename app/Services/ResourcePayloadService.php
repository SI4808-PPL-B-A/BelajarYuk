<?php

namespace App\Services;

use App\Support\Tampilan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ResourcePayloadService
{
    public function __construct(
        private readonly ResourceAuthorizationService $authorization,
        private readonly PengumpulanResourceValidator $pengumpulanValidator,
    ) {
    }

    public function siapkanPenyimpanan(array $res, Request $request, array $konteks): array
    {
        $data = $konteks['data'] ?? [];
        $row = $konteks['row'] ?? null;
        $kolomTabel = array_map('strtolower', Schema::getColumnListing((new ($res['model']))->getTable()));

        $data = $this->siapkanInputForm($res['fields'], $request, $data);
        $data = $this->isiProfilForm($res['fields'], $data);
        $data = $this->hapusInputDiLuarWewenang($res['fields'], $data);
        $data = $this->isiIdentitasPembuat($kolomTabel, $request, $data);
        $data = $this->salinNilaiDariInduk($res, $data, $row);
        $data = $this->lengkapiMetadataSimpan($res, $kolomTabel, $data, $row);

        [$tidakSesuai, $data] = $this->pengumpulanValidator->periksaCara($res, $data, [
            'row' => $row,
            'adaBerkas' => fn ($kolom) => $request->hasFile($kolom),
        ]);

        if (! $tidakSesuai) {
            $data = array_replace($data, $this->simpanBerkas($res, $request));
        }

        return [$tidakSesuai, $data];
    }

    public function isianCheckbox(iterable $fields, Request $request): array
    {
        $hasil = [];
        foreach ($fields as $field) {
            if (($field['type'] ?? '') === 'checkbox') {
                $hasil[$field['name']] = $request->boolean($field['name']);
            }
        }

        return $hasil;
    }

    public function isiMetadataAnak(string $tabel, array $data): array
    {
        $kolomTabel = array_map('strtolower', Schema::getColumnListing($tabel));
        foreach (['id_penulis', 'id_pengguna_pengirim', 'id_pembuat'] as $kolom) {
            if (in_array($kolom, $kolomTabel, true) && ($kolom === 'id_pengguna_pengirim' || empty($data[$kolom]))) {
                $data[$kolom] = auth()->id();
            }
        }
        foreach (['dibuat_pada', 'waktu_kirim'] as $kolom) {
            if (in_array($kolom, $kolomTabel, true) && empty($data[$kolom])) {
                $data[$kolom] = now();
            }
        }

        return $data;
    }

    private function lengkapiMetadataSimpan(array $res, array $kolomTabel, array $data, $row): array
    {
        if (! $row) {
            $data = $this->isiNilaiAwal($kolomTabel, $res['nilai_awal'] ?? [], $data);
        }
        if (in_array('versi', $kolomTabel, true)) {
            $data['versi'] = $row ? (int) $row->versi + 1 : 1;
        }

        return $this->pengumpulanValidator->sesuaikanStatus($res, $data, $row);
    }

    private function siapkanInputForm(array $fields, Request $request, array $data): array
    {
        $data = array_replace($data, $this->isianCheckbox($fields, $request));
        foreach ($fields as $field) {
            if (($field['type'] ?? '') === 'file' && ! $request->hasFile($field['name'])) {
                unset($data[$field['name']]);
            }
        }

        return $data;
    }

    private function isiProfilForm(array $fields, array $data): array
    {
        foreach ($fields as $field) {
            $nilai = Tampilan::profilOtomatis($field['auto'] ?? null);
            if ($nilai !== null) {
                $data[$field['name']] = $nilai;
            }
        }

        return $data;
    }

    private function isiIdentitasPembuat(array $kolomTabel, Request $request, array $data): array
    {
        $idPengguna = auth()->user()->id_pengguna;
        foreach (['id_pembuat', 'id_penulis', 'id_pengguna_pengirim', 'diubah_oleh'] as $kolom) {
            if (in_array($kolom, $kolomTabel, true) && empty($data[$kolom]) && ! $request->has($kolom)) {
                $data[$kolom] = $idPengguna;
            }
        }

        return $data;
    }

    private function hapusInputDiLuarWewenang(array $fields, array $data): array
    {
        foreach ($fields as $field) {
            if (isset($field['oleh']) && ! $this->authorization->canEditField($field)) {
                unset($data[$field['name']]);
            }
        }

        return $data;
    }

    private function salinNilaiDariInduk(array $res, array $data, $row): array
    {
        $salin = $res['salin_dari'] ?? null;
        if (! $salin) {
            return $data;
        }

        $dari = $salin['dari'];
        $sumber = ($salin['model'])::find($data[$dari] ?? $row?->{$dari});
        if ($sumber) {
            foreach ($salin['kolom'] as $tujuan => $kolom) {
                if ($sumber->{$kolom} !== null) {
                    $data[$tujuan] = $sumber->{$kolom};
                }
            }
        }

        return $data;
    }

    private function isiNilaiAwal(array $kolomTabel, array $nilaiAwal, array $data): array
    {
        $waktu = ['dibuat_pada', 'unggah_pada', 'waktu_kirim', 'dikirim_pada', 'terbuka_pada', 'dicatat_pada'];
        foreach ($waktu as $kolom) {
            if (in_array($kolom, $kolomTabel, true) && empty($data[$kolom])) {
                $data[$kolom] = now();
            }
        }
        foreach ($nilaiAwal as $kolom => $nilai) {
            if (empty($data[$kolom])) {
                $data[$kolom] = $nilai;
            }
        }

        return $data;
    }

    private function simpanBerkas(array $res, Request $request): array
    {
        $pathBerkas = [];
        foreach ($res['fields'] as $field) {
            $namaKolom = $field['name'];
            if (($field['type'] ?? '') !== 'file' || ! $request->hasFile($namaKolom)) {
                continue;
            }

            $berkas = $request->file($namaKolom);
            $arah = 'uploads/' . $res['slug'];
            $nama = Str::slug(pathinfo($berkas->getClientOriginalName(), PATHINFO_FILENAME))
                . '-' . Str::random(8) . '.' . strtolower($berkas->getClientOriginalExtension());
            $berkas->move(public_path($arah), $nama);
            $pathBerkas[$namaKolom] = $arah . '/' . $nama;
        }

        return $pathBerkas;
    }
}
