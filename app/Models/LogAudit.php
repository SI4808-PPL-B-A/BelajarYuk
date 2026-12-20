<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAudit extends Model
{
    public $timestamps = false;
    protected $table = 'log_audit';
    protected $primaryKey = 'id_audit';
    public $incrementing = true;
    protected $fillable = ['id_pengguna', 'aksi', 'tabel_terdampak', 'id_baris', 'waktu', 'alamat_ip'];

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }

    public static function catatResource($row, string $aksi): void
    {
        self::create([
            'id_pengguna' => auth()->id(),
            'aksi' => $aksi,
            'tabel_terdampak' => $row->getTable(),
            'id_baris' => (int) $row->{$row->getKeyName()},
            'waktu' => now(),
            'alamat_ip' => request()->ip(),
        ]);
    }
}
