<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{User,Siswa,Pengajar};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Schema};
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
class ManajemenPenggunaController extends Controller {
 private function model(string $jenis): string { abort_unless(in_array($jenis,['siswa','pengajar'],true),404); return $jenis==='siswa'?Siswa::class:Pengajar::class; }
 public function index(string $jenis){ $model=$this->model($jenis); $data=$model::with('user')->orderByDesc($jenis==='siswa'?'id_siswa':'id_pengajar')->paginate(10); return view('admin.pengguna.index',compact('jenis','data')); }
 public function create(string $jenis){$this->model($jenis);return view('admin.pengguna.form',compact('jenis'));}
 public function show(string $jenis,int $id){$model=$this->model($jenis);$item=$model::with('user')->findOrFail($id);return view('admin.pengguna.show',compact('jenis','item'));}
 public function edit(string $jenis,int $id){$model=$this->model($jenis);$item=$model::with('user')->findOrFail($id);return view('admin.pengguna.form',compact('jenis','item'));}
 private function rules(string $jenis,?User $user=null,bool $partial=false):array {
  $r=['name'=>['required','string','max:255'],'email'=>['required','email','max:255',Rule::unique('users','email')->ignore($user?->id)],'password'=>$user?['nullable','confirmed',Password::min(8)]:['required','confirmed',Password::min(8)]];
  if($jenis==='siswa'){$r+=['nis'=>['nullable','string','max:40',Rule::unique('siswa','nis')->ignore($user?->siswa?->id_siswa,'id_siswa')],'tanggal_lahir'=>['nullable','date','before_or_equal:today'],'alamat'=>['nullable','string','max:2000']];}
  else {$r+=['nidn'=>['required','string','max:40',Rule::unique('pengajar','nidn')->ignore($user?->pengajar?->id_pengajar,'id_pengajar')],'biografi'=>['nullable','string','max:5000']];}
  if($partial){foreach($r as $k=>&$v){$v=array_map(fn($x)=>$x==='required'?'sometimes':$x,$v);}unset($v);$r['password']= ['sometimes','nullable','confirmed',Password::min(8)];}
  return $r;
 }
 public function store(Request $request,string $jenis){$this->model($jenis);$v=$request->validate($this->rules($jenis));DB::transaction(function()use($jenis,$v){$user=User::create(['name'=>$v['name'],'email'=>$v['email'],'password'=>Hash::make($v['password']),'role'=>$jenis]);$model=$this->model($jenis);$model::create(array_merge(['user_id'=>$user->id],$jenis==='siswa'?array_intersect_key($v,array_flip(['nis','tanggal_lahir','alamat'])):array_intersect_key($v,array_flip(['nidn','biografi']))));});return redirect()->route('admin.pengguna.index',$jenis)->with('success','Data berhasil ditambahkan.');}
 public function update(Request $request,string $jenis,int $id){$model=$this->model($jenis);$item=$model::with('user')->findOrFail($id);$v=$request->validate($this->rules($jenis,$item->user,$request->isMethod('patch')));DB::transaction(function()use($item,$jenis,$v){$userData=array_intersect_key($v,array_flip(['name','email']));if(!empty($v['password']))$userData['password']=Hash::make($v['password']);$item->user->update($userData);$item->update(array_intersect_key($v,array_flip($jenis==='siswa'?['nis','tanggal_lahir','alamat']:['nidn','biografi'])));});return redirect()->route('admin.pengguna.show',[$jenis,$id])->with('success','Data berhasil diperbarui.');}
 public function destroy(string $jenis,int $id){$model=$this->model($jenis);$item=$model::with('user')->findOrFail($id);
  // Ketentuan PBI-02: pengajar yang masih mengelola kelas aktif tidak boleh dihapus.
  // Skema kelas dapat berbeda antar-branch: hentikan penghapusan sampai skema terintegrasi bila tak dapat diverifikasi.
  if($jenis==='pengajar' && Schema::hasTable('kelas')){
   $cols=Schema::getColumnListing('kelas');
   if(!in_array('id_pengajar',$cols,true))abort(409,'Relasi kelas-pengajar belum terintegrasi. Penghapusan ditolak.');
   $q=DB::table('kelas')->where('id_pengajar',$item->getKey());
   if(in_array('status',$cols,true))$q->whereIn('status',['aktif','active']);
   elseif(in_array('is_active',$cols,true))$q->where('is_active',true);
   // Bila status tidak ada, perlakukan semua kelas sebagai aktif (fail closed).
   if($q->exists())return back()->withErrors(['delete'=>'Pengajar masih mengelola kelas aktif.']);
  }
  DB::transaction(fn()=> $item->user->delete());return redirect()->route('admin.pengguna.index',$jenis)->with('success','Data berhasil dihapus.');
 }
}
