<?php

namespace App\Services;

use App\Models\Notifikasi;
use Illuminate\Support\Facades\Log;

class NotifikasiService
{
    public function kirim(?int $idPenerima, string $tipe, string $isi): void
    {
        if (! $idPenerima) {
            return;
        }

        try {
            Notifikasi::create([
                'id_penerima' => $idPenerima,
                'tipe' => $tipe,
                'isi' => $isi,
                'dikirim_pada' => now(),
                'dibaca_pada' => null,
            ]);
        } catch (\Throwable $exception) {
            report($exception);
            Log::warning('Gagal menyimpan notifikasi.', [
                'tipe' => $tipe,
                'id_penerima' => $idPenerima,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
