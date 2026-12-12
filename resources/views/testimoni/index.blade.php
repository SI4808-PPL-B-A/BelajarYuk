@extends('layouts.app')

@section('title', 'Testimoni & Umpan Balik - BelajarYuk')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-md bg-black text-white">
                PBI-21 · Testimoni &amp; Umpan Balik
            </span>
            <h1 class="text-3xl font-black tracking-tight mt-2">Testimoni &amp; Penilaian BelajarYuk</h1>
            <p class="text-sm text-gray-600 mt-1">
                Ulasan siswa yang telah dimoderasi mengenai pengalaman belajar di platform BelajarYuk.
            </p>
        </div>
        <div class="bg-amber-50 border-2 border-black rounded-lg px-5 py-3 text-center">
            <div class="text-xs font-bold uppercase text-gray-600">Rating Platform</div>
            <div class="text-2xl font-black text-amber-700 mt-0.5">{{ $rataRating }} / 5 ★</div>
            <div class="text-xs text-gray-500">{{ $totalDisetujui }} ulasan disetujui</div>
        </div>
    </div>

    @if($role === 'siswa')
        <!-- Form Kirim Testimoni (Khusus Siswa) -->
        <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal">
            <h2 class="text-xl font-black mb-1">Tulis Testimoni &amp; Rating Anda</h2>
            <p class="text-xs text-gray-600 mb-4">
                Testimoni yang Anda kirim akan ditinjau terlebih dahulu oleh Admin sebelum tayang ke pengguna lain.
            </p>

            <form method="POST" action="{{ route('siswa.testimoni.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-bold mb-1">Rating Layanan (1 sampai 5) *</label>
                    <select name="rating" required class="w-full md:w-64 border-2 border-black rounded-lg px-3 py-2 text-sm">
                        <option value="5" @selected((string) old('rating', '5') === '5')>5 ★ - Sangat Memuaskan</option>
                        <option value="4" @selected((string) old('rating') === '4')>4 ★ - Memuaskan</option>
                        <option value="3" @selected((string) old('rating') === '3')>3 ★ - Cukup Baik</option>
                        <option value="2" @selected((string) old('rating') === '2')>2 ★ - Perlu Ditingkatkan</option>
                        <option value="1" @selected((string) old('rating') === '1')>1 ★ - Kurang Baik</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold mb-1">Ulasan Anda *</label>
                    <textarea name="ulasan"
                              rows="3"
                              minlength="10"
                              maxlength="1000"
                              required
                              placeholder="Ceritakan pengalaman belajar, materi, pengajar, atau saran perbaikan aplikasi..."
                              class="w-full border-2 border-black rounded-lg px-3 py-2 text-sm">{{ old('ulasan') }}</textarea>
                </div>

                <button type="submit" class="px-5 py-2.5 bg-black text-white btn-brutal text-sm font-bold hover:bg-gray-800">
                    Kirim Testimoni
                </button>
            </form>
        </div>

        <!-- Riwayat Testimoni Saya -->
        @if($testimoniSaya->isNotEmpty())
            <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal space-y-4">
                <h2 class="text-xl font-black">Riwayat Testimoni Saya</h2>
                <div class="space-y-4">
                    @foreach($testimoniSaya as $milik)
                        @php
                            $badge = match($milik->status_moderasi) {
                                'disetujui' => 'bg-green-100 text-green-900 border-green-900',
                                'ditolak'   => 'bg-red-100 text-red-900 border-red-900',
                                default     => 'bg-amber-100 text-amber-900 border-amber-900',
                            };
                        @endphp
                        <div class="border-2 border-black rounded-lg p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-800 text-xs font-bold">
                                    {{ $milik->rating }} / 5 ★
                                </span>
                                <span class="px-2.5 py-0.5 text-xs font-bold uppercase rounded border {{ $badge }}">
                                    Status: {{ $milik->status_moderasi }}
                                </span>
                            </div>
                            <p class="text-sm text-gray-800 whitespace-pre-line">{{ $milik->ulasan }}</p>

                            <div class="flex flex-wrap items-center gap-4 pt-2 border-t border-gray-200">
                                <details>
                                    <summary class="text-xs font-bold text-blue-700 cursor-pointer">Ubah Ulasan</summary>
                                    <form method="POST" action="{{ route('siswa.testimoni.update', $milik) }}" class="mt-3 space-y-2">
                                        @csrf
                                        @method('PUT')
                                        <select name="rating" required class="border border-black rounded px-2 py-1 text-xs">
                                            @for($r = 5; $r >= 1; $r--)
                                                <option value="{{ $r }}" @selected((int) $milik->rating === $r)>{{ $r }} ★</option>
                                            @endfor
                                        </select>
                                        <textarea name="ulasan" rows="2" required minlength="10" maxlength="1000" class="w-full border border-black rounded px-2 py-1 text-xs">{{ $milik->ulasan }}</textarea>
                                        <button type="submit" class="bg-black text-white px-3 py-1 rounded text-xs font-bold">
                                            Simpan Perubahan
                                        </button>
                                    </form>
                                </details>

                                <form method="POST" action="{{ route('siswa.testimoni.destroy', $milik) }}" onsubmit="return confirm('Hapus testimoni Anda ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-bold text-red-600 hover:underline">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

    <!-- Galeri Testimoni Disetujui -->
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-black">Ulasan Pengguna Terverifikasi</h2>

            <form method="GET" action="{{ route($role . '.testimoni.index') }}" class="flex items-center gap-2">
                <select name="rating" class="border-2 border-black rounded-lg px-3 py-1.5 text-sm">
                    <option value="">Semua Rating</option>
                    @for($r = 5; $r >= 1; $r--)
                        <option value="{{ $r }}" @selected((string) request('rating') === (string) $r)>{{ $r }} Bintang</option>
                    @endfor
                </select>
                <button type="submit" class="bg-black text-white px-3 py-1.5 rounded-lg text-sm font-bold">
                    Filter
                </button>
                @if(request()->filled('rating'))
                    <a href="{{ route($role . '.testimoni.index') }}" class="text-sm font-bold text-gray-600 hover:underline">Reset</a>
                @endif
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($testimoniPublik as $t)
                <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-800 text-xs font-bold">
                                {{ $t->rating }} / 5 ★
                            </span>
                            <span class="text-xs text-gray-500">
                                {{ $t->tayang_pada ? $t->tayang_pada->format('d M Y') : '' }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-800 leading-relaxed whitespace-pre-line">
                            "{{ $t->ulasan }}"
                        </p>
                    </div>
                    <div class="pt-3 border-t border-gray-200">
                        <div class="text-sm font-black">{{ $t->pengguna?->nama ?? 'Siswa BelajarYuk' }}</div>
                        <div class="text-xs text-gray-500 uppercase font-bold">{{ $t->pengguna?->peran ?? 'Siswa' }}</div>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 lg:col-span-3 bg-white border-thick rounded-brutal p-10 text-center shadow-brutal">
                    <p class="text-base font-bold text-gray-700">Belum ada testimoni yang ditayangkan.</p>
                </div>
            @endforelse
        </div>

        @if($testimoniPublik->hasPages())
            <div>
                {{ $testimoniPublik->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
