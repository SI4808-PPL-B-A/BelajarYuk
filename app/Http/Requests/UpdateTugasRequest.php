<?php

namespace App\Http\Requests;

class UpdateTugasRequest extends BaseTugasRequest
{
    public static function aturan(): array
    {
        return self::aturanDasar();
    }

    public static function pesan(): array
    {
        return self::pesanDasar();
    }
}
