@extends('layouts.app')

@section('title', 'Dashboard Siswa - BelajarYuk')

@section('content')
<div class="space-y-6">
  <!-- Welcome Banner -->
  <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
    <div>
      <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-md bg-yellow-300 text-black border border-black">Siswa</span>
      <h1 class="text-3xl font-black tracking-tight mt-2">Halo, {{ auth()->user()->name }}!</h1>
      <p class="text-sm text-gray-600 mt-1">
        Selamat datang di ruang belajar digital BelajarYuk. Pantau pengumuman, materi, dan tugasmu di sini.
      </p>
    </div>
    <div>
      <a href="{{ route('siswa.pengumuman') }}" class="px-5 py-3 bg-black text-white btn-brutal inline-flex items-center gap-2 text-sm font-bold hover:bg-gray-800">
        Lihat Semua Pengumuman
      </a>
    </div>
  </div>

  <!-- Pengumuman Terbaru Widget -->
  <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal">
    <div class="flex items-center justify-between pb-4 border-b-2 border-black mb-4">
      <h2 class="text-lg font-black">Pengumuman Terbaru</h2>
      <a href="{{ route('siswa.pengumuman') }}" class="text-xs font-bold underline">Buka Semua</a>
    </div>

    @php
      $recentPengumuman = \App\Models\Pengumuman::tayang()->untukPeran('siswa')->latest('tanggal_tayang')->take(3)->get();
    @endphp

    <div class="space-y-3">
      @forelse($recentPengumuman as $announcement)
        <div class="p-4 border border-black rounded-lg hover:bg-yellow-50 transition">
          <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
            <span class="font-bold text-black uppercase">{{ $announcement->peran_sasaran === 'semua' ? 'Semua' : 'Khusus Siswa' }}</span>
            <span>{{ $announcement->tanggal_tayang ? $announcement->tanggal_tayang->format('d M Y, H:i') : '' }}</span>
          </div>
          <h3 class="font-bold text-gray-900">{{ $announcement->judul }}</h3>
          <p class="text-xs text-gray-700 mt-1 line-clamp-2">{{ $announcement->isi }}</p>
        </div>
      @empty
        <div class="text-center py-6 text-sm text-gray-500">
          Belum ada pengumuman baru untuk Anda.
        </div>
      @endforelse
    </div>
  </div>
</div>
@endsection
