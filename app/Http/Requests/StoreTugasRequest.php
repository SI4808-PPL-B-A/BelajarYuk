<?php

namespace App\Http\Requests;

class StoreTugasRequest extends BaseTugasRequest
{
    public static function aturan(): array
    {
        return array_merge(self::aturanDasar(), [
            'batas_waktu' => ['required', 'date'],
        ]);
    }

    public static function pesan(): array
    {
        return array_merge(self::pesanDasar(), [
            'batas_waktu.required' => 'Batas waktu tugas wajib ditentukan.',
        ]);
    }
}
