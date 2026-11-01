<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimoni extends Model
{
    public $timestamps = false;
    protected $table = 'testimoni';
    protected $primaryKey = 'id_testimoni';
    public $incrementing = true;
    protected $fillable = ['id_pengguna', 'ulasan', 'rating', 'status_moderasi', 'tayang_pada'];

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }
}
