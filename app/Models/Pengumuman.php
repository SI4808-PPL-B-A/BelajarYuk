<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengumuman extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'pengumuman';
    protected $primaryKey = 'id_pengumuman';

    protected $fillable = [
        'id_pembuat',
        'judul',
        'isi',
        'tanggal_tayang',
        'peran_sasaran',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_tayang' => 'datetime',
        ];
    }

    /**
     * Relasi ke pembuat pengumuman (Admin/User).
     */
    public function pembuat()
    {
        return $this->belongsTo(User::class, 'id_pembuat', 'id');
    }

    /**
     * Scope untuk pengumuman yang sudah berstatus tayang atau jadwal yang waktunya telah tiba.
     */
    public function scopeTayang($query)
    {
        return $query->where(function ($q) {
            $q->where('status', 'tayang')
              ->orWhere(function ($sub) {
                  $sub->where('status', 'jadwal')
                      ->where('tanggal_tayang', '<=', now());
              });
        })->where('tanggal_tayang', '<=', now());
    }

    /**
     * Scope untuk filter peran sasaran.
     */
    public function scopeUntukPeran($query, string $role)
    {
        return $query->whereIn('peran_sasaran', ['semua', $role]);
    }
}
