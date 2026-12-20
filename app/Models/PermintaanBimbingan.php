<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermintaanBimbingan extends Model
{
    protected $table = 'permintaan_bimbingan';
    protected $primaryKey = 'id_bimbingan';
    public $timestamps = false;

    protected $fillable = [
        'id_slot',
        'id_siswa',
        'id_pengajar',
        'topik',
        'slot_waktu',
        'status',
        'catatan_siswa',
        'catatan_pengajar',
    ];

    public function slot(): BelongsTo
    {
        return $this->belongsTo(SlotBimbingan::class, 'id_slot');
    }

    public function pengajar(): BelongsTo
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }
}