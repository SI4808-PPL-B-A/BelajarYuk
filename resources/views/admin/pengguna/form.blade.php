@extends('layouts.app')
@section('title','Form '.ucfirst($jenis))
@section('content')
@php($item = $item ?? null)
<h1 class="text-3xl font-black mb-6">{{ isset($item)?'Edit':'Tambah' }} {{ ucfirst($jenis) }}</h1>
@if($errors->any())<div class="bg-red-100 border border-red-500 rounded p-4 mb-4"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ isset($item)?route('admin.pengguna.update',[$jenis,$item->getKey()]):route('admin.pengguna.store',$jenis) }}" class="bg-white border-thick rounded-brutal p-6 space-y-4 max-w-2xl">@csrf @if(isset($item))@method('PUT')@endif
@foreach(['name'=>'Nama Lengkap','email'=>'Email'] as $field=>$label)<label class="block font-bold">{{ $label }}<input class="w-full border-2 border-black rounded-lg p-3 mt-1" name="{{ $field }}" value="{{ old($field,$item?->user?->$field ?? '') }}" required></label>@endforeach
@if($jenis==='siswa')
<label class="block font-bold">NIS<input name="nis" class="w-full border-2 border-black rounded-lg p-3 mt-1" value="{{ old('nis',$item->nis ?? '') }}"></label>
<label class="block font-bold">Tanggal Lahir<input type="date" name="tanggal_lahir" class="w-full border-2 border-black rounded-lg p-3 mt-1" value="{{ old('tanggal_lahir',$item->tanggal_lahir ?? '') }}"></label>
<label class="block font-bold">Alamat<textarea name="alamat" class="w-full border-2 border-black rounded-lg p-3 mt-1">{{ old('alamat',$item->alamat ?? '') }}</textarea></label>
@else
<label class="block font-bold">NIDN<input name="nidn" required class="w-full border-2 border-black rounded-lg p-3 mt-1" value="{{ old('nidn',$item->nidn ?? '') }}"></label>
<label class="block font-bold">Biografi<textarea name="biografi" class="w-full border-2 border-black rounded-lg p-3 mt-1">{{ old('biografi',$item->biografi ?? '') }}</textarea></label>
@endif
<label class="block font-bold">{{ isset($item)?'Password baru (opsional)':'Password' }}<input type="password" name="password" {{ isset($item)?'':'required' }} class="w-full border-2 border-black rounded-lg p-3 mt-1"></label>
<label class="block font-bold">Konfirmasi Password<input type="password" name="password_confirmation" {{ isset($item)?'':'required' }} class="w-full border-2 border-black rounded-lg p-3 mt-1"></label>
<div class="flex gap-3"><button class="bg-black text-white px-6 py-3 rounded-lg font-bold">Simpan</button><a href="{{ route('admin.pengguna.index',$jenis) }}" class="px-6 py-3 border-2 border-black rounded-lg">Batal</a></div></form>
@endsection
