<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class KeahlianPengajar extends Model { public function getRouteKeyName(): string { return 'id_keahlian'; } protected $table='keahlian_pengajar'; protected $primaryKey='id_keahlian'; protected $fillable=['kode','nama_bidang','deskripsi']; public function pengajar(){return $this->belongsToMany(Pengajar::class,'pengajar_keahlian','id_keahlian','id_pengajar');} }
