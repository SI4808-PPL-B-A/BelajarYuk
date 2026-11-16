<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Siswa extends Model { protected $table='siswa'; protected $primaryKey='id_siswa'; protected $fillable=['user_id','nis','tanggal_lahir','alamat']; public function user(){return $this->belongsTo(User::class);} }
