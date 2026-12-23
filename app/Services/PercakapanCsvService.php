<?php

namespace App\Services;

use App\Models\PercakapanPribadi;
use App\Support\Csv;
use Illuminate\Support\Carbon;

class PercakapanCsvService
{
    public function sanitasiNilai(?string $nilai): string
    {
        return Csv::safeCell($nilai);
    }

    public function bangunBaris(PercakapanPribadi $percakapan): array
    {
        $percakapan->loadMissing([
            'pesan' => fn ($query) => $query->with('pengirim')->orderBy('waktu_kirim')->orderBy('id_pesan'),
        ]);

        $baris = [['No', 'Waktu Kirim', 'Pengirim', 'Peran', 'Isi Pesan', 'Status Dibaca', 'Waktu Dibaca']];

        foreach ($percakapan->pesan as $indeks => $pesan) {
            $baris[] = [
                (string) ($indeks + 1),
                $this->sanitasiNilai($pesan->waktu_kirim ? Carbon::parse($pesan->waktu_kirim)->format('d/m/Y H:i').' WIB' : '-'),
                $this->sanitasiNilai($pesan->pengirim?->nama ?? 'Pengguna'),
                $this->sanitasiNilai($pesan->pengirim?->peran ?? '-'),
                $this->sanitasiNilai($pesan->isi),
                $pesan->dibaca_pada ? 'Dibaca' : 'Terkirim',
                $this->sanitasiNilai($pesan->dibaca_pada ? Carbon::parse($pesan->dibaca_pada)->format('d/m/Y H:i').' WIB' : '-'),
            ];
        }

        return $baris;
    }
}
