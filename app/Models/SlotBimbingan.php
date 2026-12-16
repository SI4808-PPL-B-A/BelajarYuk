<?php

namespace App\Models;

use App\Support\Tampilan;
use Illuminate\Database\Eloquent\Model;

/**
 * Slot bimbingan yang dibuka pengajar (PBI-18). Siswa memesan slot, pengajar
 * yang menentukan apakah pemesanan diterima.
 */
class SlotBimbingan extends Model
{
    public $timestamps = false;
    protected $table = 'slot_bimbingan';
    protected $primaryKey = 'id_slot';
    public $incrementing = true;
    protected $fillable = ['id_pengajar', 'topik', 'slot_waktu', 'kuota', 'status', 'dibuat_pada'];

    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }
    public function permintaan()
    {
        return $this->hasMany(PermintaanBimbingan::class, 'id_slot');
    }

    /** Teks satu baris untuk pilihan slot pada formulir pemesanan. */
    public function getNamaAttribute(): string
    {
        $nama = trim(($this->pengajar->pengguna->nama ?? '') . ' · ' . Tampilan::tanggal($this->slot_waktu, true));

        return $nama . ($this->topik ? ' · ' . $this->topik : '');
    }
}
