@extends('layouts.app')

@section('title', 'Moderasi Testimoni & Umpan Balik - BelajarYuk')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal">
        <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-md bg-black text-white">
            Sprint 2 - PBI-21 (BA-16)
        </span>
        <h1 class="text-3xl font-black tracking-tight mt-2">
            Moderasi Testimoni &amp; Umpan Balik
        </h1>
        <p class="text-sm text-gray-600 mt-1">
            Tinjau ulasan dan rating dari siswa, setujui testimoni yang layak tayang, tolak atau hapus ulasan yang tidak sesuai ketentuan.
        </p>
        <p class="text-xs text-gray-500 mt-2">
            Penanggung Jawab: <b>M Zacky Dhaffary</b>
        </p>
    </div>

    <!-- Statistik -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-white border-thick rounded-brutal p-5 shadow-brutal">
            <p class="text-xs font-bold uppercase text-gray-500">Total Ulasan</p>
            <h2 class="text-3xl font-black mt-2">{{ $statistik['total'] }}</h2>
        </div>
        <div class="bg-white border-thick rounded-brutal p-5 shadow-brutal">
            <p class="text-xs font-bold uppercase text-amber-700">Menunggu</p>
            <h2 class="text-3xl font-black text-amber-700 mt-2">{{ $statistik['menunggu'] }}</h2>
        </div>
        <div class="bg-white border-thick rounded-brutal p-5 shadow-brutal">
            <p class="text-xs font-bold uppercase text-green-700">Disetujui</p>
            <h2 class="text-3xl font-black text-green-700 mt-2">{{ $statistik['disetujui'] }}</h2>
        </div>
        <div class="bg-white border-thick rounded-brutal p-5 shadow-brutal">
            <p class="text-xs font-bold uppercase text-red-700">Ditolak</p>
            <h2 class="text-3xl font-black text-red-700 mt-2">{{ $statistik['ditolak'] }}</h2>
        </div>
        <div class="bg-white border-thick rounded-brutal p-5 shadow-brutal col-span-2 md:col-span-1">
            <p class="text-xs font-bold uppercase text-gray-500">Rata-rata Rating</p>
            <h2 class="text-3xl font-black mt-2">{{ $statistik['rata_rating'] }} <span class="text-base font-bold text-amber-500">/ 5</span></h2>
        </div>
    </div>

    <!-- Filter & Tabel Moderasi -->
    <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal space-y-5">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <h2 class="text-xl font-black">Daftar Testimoni Masuk</h2>

            <form method="GET" action="{{ route('admin.testimoni.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Cari pengirim atau ulasan..."
                       class="border-2 border-black rounded-lg px-3 py-1.5 text-sm">
                <select name="status" class="border-2 border-black rounded-lg px-3 py-1.5 text-sm">
                    <option value="">Semua Status</option>
                    <option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu</option>
                    <option value="disetujui" @selected(request('status') === 'disetujui')>Disetujui</option>
                    <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
                </select>
                <select name="rating" class="border-2 border-black rounded-lg px-3 py-1.5 text-sm">
                    <option value="">Semua Rating</option>
                    @for($r = 5; $r >= 1; $r--)
                        <option value="{{ $r }}" @selected((string) request('rating') === (string) $r)>{{ $r }} Bintang</option>
                    @endfor
                </select>
                <button type="submit" class="bg-black text-white px-4 py-1.5 rounded-lg text-sm font-bold">
                    Filter
                </button>
                @if(request()->filled('q') || request()->filled('status') || request()->filled('rating'))
                    <a href="{{ route('admin.testimoni.index') }}" class="text-sm font-bold text-gray-600 hover:underline px-2">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-b-2 border-black">
                        <th class="p-3 font-black">Pengirim</th>
                        <th class="p-3 font-black">Rating</th>
                        <th class="p-3 font-black">Ulasan</th>
                        <th class="p-3 font-black">Status</th>
                        <th class="p-3 font-black">Aksi Moderasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($testimoniList as $item)
                        <tr class="border-b border-gray-300 align-top hover:bg-gray-50">
                            <td class="p-3 whitespace-nowrap">
                                <div class="font-bold">{{ $item->pengguna?->nama ?? 'Pengguna' }}</div>
                                <div class="text-xs text-gray-500">{{ $item->pengguna?->email ?? '-' }}</div>
                            </td>
                            <td class="p-3 whitespace-nowrap font-bold">
                                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-800 text-xs">
                                    {{ $item->rating ?? '-' }} / 5 ★
                                </span>
                            </td>
                            <td class="p-3 max-w-md">
                                <p class="text-gray-800 whitespace-pre-line">{{ $item->ulasan }}</p>
                                @if($item->tayang_pada)
                                    <div class="text-xs text-gray-500 mt-1">
                                        Tayang: {{ $item->tayang_pada->format('d M Y H:i') }}
                                    </div>
                                @endif
                            </td>
                            <td class="p-3 whitespace-nowrap">
                                @php
                                    $badge = match($item->status_moderasi) {
                                        'disetujui' => 'bg-green-100 text-green-900 border-green-900',
                                        'ditolak'   => 'bg-red-100 text-red-900 border-red-900',
                                        default     => 'bg-amber-100 text-amber-900 border-amber-900',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 text-xs font-bold uppercase rounded border {{ $badge }}">
                                    {{ $item->status_moderasi }}
                                </span>
                            </td>
                            <td class="p-3 whitespace-nowrap space-y-2">
                                <div class="flex flex-wrap gap-1.5">
                                    @if($item->status_moderasi !== 'disetujui')
                                        <form method="POST" action="{{ route('admin.testimoni.moderate', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status_moderasi" value="disetujui">
                                            <button type="submit" class="px-2.5 py-1 bg-green-700 text-white rounded text-xs font-bold hover:bg-green-800">
                                                Setujui
                                            </button>
                                        </form>
                                    @endif

                                    @if($item->status_moderasi !== 'ditolak')
                                        <form method="POST" action="{{ route('admin.testimoni.moderate', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status_moderasi" value="ditolak">
                                            <button type="submit" class="px-2.5 py-1 bg-amber-600 text-white rounded text-xs font-bold hover:bg-amber-700">
                                                Tolak
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('admin.testimoni.destroy', $item) }}" onsubmit="return confirm('Yakin ingin menghapus testimoni ini secara permanen?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 font-bold text-xs hover:underline">
                                        Hapus Permanen
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center text-gray-500">
                                Belum ada testimoni atau umpan balik yang masuk.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($testimoniList->hasPages())
            <div class="pt-3">
                {{ $testimoniList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
