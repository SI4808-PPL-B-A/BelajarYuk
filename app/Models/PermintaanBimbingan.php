<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PermintaanBimbingan extends Model
{
    public $timestamps = false;
    protected $table = 'permintaan_bimbingan';
    protected $primaryKey = 'id_bimbingan';
    public $incrementing = true;
    protected $fillable = ['id_slot', 'id_siswa', 'id_pengajar', 'topik', 'slot_waktu',
                           'status', 'catatan_siswa', 'catatan_pengajar'];

    public function slot()
    {
        return $this->belongsTo(SlotBimbingan::class, 'id_slot');
    }
    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }
    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }
}
