<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Pengajar extends Model { public function getRouteKeyName(): string { return 'id_pengajar'; } protected $table='pengajar'; protected $primaryKey='id_pengajar'; protected $fillable=['user_id','nidn','biografi']; public function user(){return $this->belongsTo(User::class);} public function keahlian(){return $this->belongsToMany(KeahlianPengajar::class,'pengajar_keahlian','id_pengajar','id_keahlian');} }
