@extends('layouts.app')

@section('title', 'Dashboard Admin - BelajarYuk')

@section('content')
<div class="space-y-6">
  <!-- Welcome Banner -->
  <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
    <div>
      <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-md bg-black text-white">Administrator</span>
      <h1 class="text-3xl font-black tracking-tight mt-2">Selamat Datang, {{ auth()->user()->name }}!</h1>
      <p class="text-sm text-gray-600 mt-1">
        Kelola ekosistem bimbingan belajar, tata kelola akun, kurikulum, serta publikasi informasi platform.
      </p>
    </div>
    <div>
      <a href="{{ route('admin.pengumuman.index') }}" class="px-5 py-3 bg-black text-white btn-brutal inline-flex items-center gap-2 text-sm font-bold hover:bg-gray-800">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
        Buka Kelola Pengumuman (PBI-19)
      </a>
    </div>
  </div>

  <!-- Quick Overview Cards -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <div class="bg-white border-thick rounded-brutal p-6 shadow-[3px_3px_0px_#111]">
      <div class="text-xs font-bold uppercase text-gray-500 tracking-wider">Total Pengumuman</div>
      <div class="text-3xl font-black mt-2">{{ \App\Models\Pengumuman::count() }}</div>
      <div class="text-xs text-gray-600 mt-1">
        {{ \App\Models\Pengumuman::where('status', 'tayang')->count() }} Tayang Aktif
      </div>
      <a href="{{ route('admin.pengumuman.index') }}" class="inline-block mt-4 text-xs font-bold underline hover:text-blue-600">
        Lihat detail &rarr;
      </a>
    </div>

    <div class="bg-white border-thick rounded-brutal p-6 shadow-[3px_3px_0px_#111]">
      <div class="text-xs font-bold uppercase text-gray-500 tracking-wider">Peran & Pengguna</div>
      <div class="text-3xl font-black mt-2">{{ \App\Models\User::count() }}</div>
      <div class="text-xs text-gray-600 mt-1">Admin, Pengajar, & Siswa terdaftar</div>
      <a href="{{ route('admin.pengguna.index') }}" class="inline-block mt-4 text-xs font-bold underline hover:text-blue-600">
        Kelola Siswa &amp; Pengajar (PBI-01, 02) &rarr;
      </a>
    </div>
    <div class="bg-white border-thick rounded-brutal p-6 shadow-[3px_3px_0px_#111]">
      <div class="text-xs font-bold uppercase text-gray-500 tracking-wider">Bidang Keahlian Pengajar</div>
      <div class="text-3xl font-black mt-2">{{ \App\Models\KeahlianPengajar::count() }}</div>
      <div class="text-xs text-gray-600 mt-1">Bidang keahlian yang terdaftar</div>
      <a href="{{ route('admin.keahlian.index') }}" class="inline-block mt-4 text-xs font-bold underline hover:text-blue-600">
        Kelola Keahlian Pengajar (PBI-03) &rarr;
      </a>
    </div>

    <div class="bg-white border-thick rounded-brutal p-6 shadow-[3px_3px_0px_#111]">
      <div class="text-xs font-bold uppercase text-gray-500 tracking-wider">Testimoni &amp; Umpan Balik</div>
      <div class="text-3xl font-black mt-2">{{ \App\Models\Testimoni::count() }}</div>
      <div class="text-xs text-gray-600 mt-1">
        {{ \App\Models\Testimoni::where('status_moderasi', 'menunggu')->count() }} Menunggu Moderasi
      </div>
      <a href="{{ route('admin.testimoni.index') }}" class="inline-block mt-4 text-xs font-bold underline hover:text-blue-600">
        Moderasi Testimoni (PBI-21) &rarr;
      </a>
    </div>

    <div class="bg-white border-thick rounded-brutal p-6 shadow-[3px_3px_0px_#111]">
      <div class="text-xs font-bold uppercase text-gray-500 tracking-wider">Status Sistem</div>
      <div class="text-xl font-black text-green-700 mt-3 flex items-center gap-2">
        <span class="w-3 h-3 rounded-full bg-green-500 inline-block animate-pulse"></span>
        Sprint 1 Aktif
      </div>
      <div class="text-xs text-gray-600 mt-1">INF-01 (Auth) & PBI-19 (Pengumuman)</div>
    </div>
  </div>
</div>
@endsection
