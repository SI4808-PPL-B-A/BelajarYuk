@extends('layouts.app')
@section('title','Detail '.ucfirst($jenis))
@section('content')
<h1 class="text-3xl font-black mb-6">Detail {{ ucfirst($jenis) }}</h1><div class="bg-white border-thick rounded-brutal p-6 space-y-3"><p><b>Nama:</b> {{ $item->user->name }}</p><p><b>Email:</b> {{ $item->user->email }}</p>@if($jenis==='siswa')<p><b>NIS:</b> {{ $item->nis ?: '-' }}</p><p><b>Tanggal lahir:</b> {{ $item->tanggal_lahir ?: '-' }}</p><p><b>Alamat:</b> {{ $item->alamat ?: '-' }}</p>@else<p><b>NIDN:</b> {{ $item->nidn }}</p><p><b>Biografi:</b> {{ $item->biografi ?: '-' }}</p>@endif<a class="inline-block underline font-bold" href="{{ route('admin.pengguna.edit',[$jenis,$item->getKey()]) }}">Edit Data</a></div>
@endsection
