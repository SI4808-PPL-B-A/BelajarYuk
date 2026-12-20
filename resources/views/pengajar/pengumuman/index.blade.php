@extends('layouts.app')

@section('title', 'Pengumuman Pengajar - BelajarYuk')

@section('content')
<div class="space-y-6">

  <!-- Header Card -->
  <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b-2 border-black">
      <div>
        <h1 class="text-2xl font-black tracking-tight">Pengumuman & Koordinasi Pengajar</h1>
        <p class="text-sm text-gray-600 mt-1">
          Informasi kurikulum, jadwal kegiatan akademik, dan pengumuman resmi untuk dewan guru / pengajar.
        </p>
      </div>

      <!-- Search Form -->
      <form method="GET" action="{{ route('pengajar.pengumuman') }}" class="flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari pengumuman..." 
               class="px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50 w-64">
        <button type="submit" class="px-4 py-2 bg-black text-white btn-brutal text-sm">
          Cari
        </button>
      </form>
    </div>

    <!-- Announcement Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 my-6">
      @forelse($pengumumanList as $item)
        <div class="bg-white border-thick rounded-brutal p-6 flex flex-col justify-between hover:translate-x-1 hover:-translate-y-1 transition duration-150 shadow-[3px_3px_0px_#111]">
          <div>
            <div class="flex items-center justify-between gap-2 mb-2">
              <span class="inline-block px-2.5 py-0.5 text-xs font-bold uppercase rounded-md border border-black bg-blue-100">
                {{ $item->peran_sasaran === 'semua' ? 'Semua Pengguna' : 'Khusus Pengajar' }}
              </span>
              <span class="text-xs text-gray-500 font-medium">
                {{ $item->tanggal_tayang ? $item->tanggal_tayang->format('d M Y, H:i') : '' }}
              </span>
            </div>

            <h2 class="text-lg font-black text-gray-900 mb-2">{{ $item->judul }}</h2>
            <p class="text-sm text-gray-700 whitespace-pre-line leading-relaxed">{{ $item->isi }}</p>
          </div>

          <div class="pt-4 mt-4 border-t border-gray-200 text-xs text-gray-500 flex items-center justify-between">
            <span>Diterbitkan oleh: {{ $item->pembuat ? $item->pembuat->name : 'Pengelola' }}</span>
            <span class="text-green-700 font-bold">● Terbit</span>
          </div>
        </div>
      @empty
        <div class="col-span-full py-12 text-center text-gray-500 border-2 border-dashed border-gray-300 rounded-brutal">
          Tidak ada pengumuman untuk pengajar saat ini.
        </div>
      @endforelse
    </div>

    <!-- Pagination -->
    <div>
      {{ $pengumumanList->links() }}
    </div>

  </div>

</div>
@endsection
