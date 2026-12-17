@extends('layouts.app')

@section('title', 'Informasi Beasiswa & Program - BelajarYuk')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-md bg-black text-white">
                PBI-20 · Informasi Beasiswa &amp; Program
            </span>
            <h1 class="text-3xl font-black tracking-tight mt-2">Beasiswa &amp; Program Pendidikan</h1>
            <p class="text-sm text-gray-600 mt-1">
                Temukan peluang beasiswa dan program pembelajaran lanjutan yang sedang dibuka.
            </p>
        </div>

        <form method="GET" action="{{ route($role . '.beasiswa.index') }}" class="flex items-center gap-2">
            <input type="text"
                   name="q"
                   value="{{ request('q') }}"
                   placeholder="Cari program atau syarat..."
                   class="border-2 border-black rounded-lg px-3 py-2 text-sm w-56">
            <button type="submit" class="bg-black text-white px-4 py-2 rounded-lg text-sm font-bold">
                Cari
            </button>
            @if(request()->filled('q'))
                <a href="{{ route($role . '.beasiswa.index') }}" class="text-sm font-bold text-gray-600 hover:underline">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Daftar Kartu Beasiswa Dibuka -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($programList as $item)
            <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="px-2.5 py-0.5 text-xs font-bold uppercase rounded border border-green-900 bg-green-100 text-green-900">
                            Dibuka
                        </span>
                        <span class="text-xs font-mono font-bold text-gray-600">
                            Tenggat: {{ $item->tenggat ? $item->tenggat->format('d M Y') : 'Fleksibel' }}
                        </span>
                    </div>

                    <h2 class="text-xl font-black leading-snug">{{ $item->nama_program }}</h2>

                    <p class="text-sm text-gray-600 mt-2">
                        {{ $item->deskripsi ? \Illuminate\Support\Str::limit($item->deskripsi, 140) : 'Informasi detail program tersedia pada halaman selengkapnya.' }}
                    </p>
                </div>

                <div class="pt-4 border-t border-gray-200 flex items-center justify-between gap-2">
                    <a href="{{ route($role . '.beasiswa.show', $item) }}" class="text-sm font-bold underline hover:text-blue-700">
                        Lihat Detail &rarr;
                    </a>

                    @if($item->tautan_pendaftaran)
                        <a href="{{ $item->tautan_pendaftaran }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 bg-black text-white rounded-lg text-xs font-bold hover:bg-gray-800">
                            Daftar
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="md:col-span-2 lg:col-span-3 bg-white border-thick rounded-brutal p-10 text-center shadow-brutal">
                <p class="text-base font-bold text-gray-700">Belum ada program beasiswa yang sedang dibuka saat ini.</p>
                <p class="text-xs text-gray-500 mt-1">Silakan cek kembali secara berkala atau ubah kata kunci pencarian Anda.</p>
            </div>
        @endforelse
    </div>

    @if($programList->hasPages())
        <div>
            {{ $programList->links() }}
        </div>
    @endif
</div>
@endsection
