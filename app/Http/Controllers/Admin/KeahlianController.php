<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{KeahlianPengajar,Pengajar};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Schema;
class KeahlianController extends Controller {
 public function index(Request $request){$data=KeahlianPengajar::withCount('pengajar')->orderBy('nama_bidang')->get();$pengajar=Pengajar::with('user','keahlian')->when($request->filled('keahlian'),fn($q)=>$q->whereHas('keahlian',fn($q)=>$q->where('id_keahlian',$request->keahlian)))->get();return view('admin.keahlian.index',compact('data','pengajar'));}
 public function store(Request $r){$v=$r->validate(['kode'=>'required|string|max:40|unique:keahlian_pengajar,kode','nama_bidang'=>'required|string|max:255','deskripsi'=>'nullable|string|max:3000']);KeahlianPengajar::create($v);return back()->with('success','Keahlian ditambahkan.');}
 public function update(Request $r,KeahlianPengajar $keahlian){$v=$r->validate(['kode'=>['sometimes','string','max:40',Rule::unique('keahlian_pengajar','kode')->ignore($keahlian->id_keahlian,'id_keahlian')],'nama_bidang'=>'sometimes|string|max:255','deskripsi'=>'sometimes|nullable|string|max:3000']);$keahlian->update($v);return back()->with('success','Keahlian diperbarui.');}
 public function attach(Request $r,Pengajar $pengajar){$v=$r->validate(['id_keahlian'=>'required|exists:keahlian_pengajar,id_keahlian']);$pengajar->keahlian()->syncWithoutDetaching([$v['id_keahlian']]);return back()->with('success','Keahlian ditautkan.');}
 public function detach(Pengajar $pengajar,KeahlianPengajar $keahlian){$pengajar->keahlian()->detach($keahlian->id_keahlian);return back()->with('success','Tautan dilepas.');}
 public function destroy(KeahlianPengajar $keahlian){if($keahlian->pengajar()->exists())return back()->withErrors(['delete'=>'Keahlian masih digunakan pengajar. Lepaskan tautan dan periksa kelas/bimbingan aktif terlebih dahulu.']);
 // Tanpa skema integrasi kelas dan bimbingan yang tervalidasi, jangan izinkan penghapusan otomatis.
 if(Schema::hasTable('kelas') || Schema::hasTable('permintaan_bimbingan'))return back()->withErrors(['delete'=>'Penghapusan memerlukan pemeriksaan relasi kelas/bimbingan setelah integrasi.']);
 $keahlian->delete();return back()->with('success','Keahlian dihapus.');}
}
