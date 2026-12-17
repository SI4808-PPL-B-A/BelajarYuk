@extends('layouts.app')

@section('title', 'Kelola Beasiswa & Program - BelajarYuk')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal">
        <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-md bg-black text-white">
            Sprint 2 - PBI-20 (BA-15)
        </span>
        <h1 class="text-3xl font-black tracking-tight mt-2">
            Manajemen Beasiswa &amp; Program Pendidikan
        </h1>
        <p class="text-sm text-gray-600 mt-1">
            Kelola informasi beasiswa, persyaratan, tenggat pendaftaran, tautan resmi, serta status penayangan program untuk siswa dan pengajar.
        </p>
        <p class="text-xs text-gray-500 mt-2">
            Penanggung Jawab: <b>M Zacky Dhaffary</b>
        </p>
    </div>

    <!-- Ringkasan Statistik -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white border-thick rounded-brutal p-5 shadow-brutal">
            <p class="text-xs font-bold uppercase text-gray-500">Total Program</p>
            <h2 class="text-3xl font-black mt-2">{{ $statistik['total'] }}</h2>
        </div>
        <div class="bg-white border-thick rounded-brutal p-5 shadow-brutal">
            <p class="text-xs font-bold uppercase text-green-700">Dibuka</p>
            <h2 class="text-3xl font-black text-green-700 mt-2">{{ $statistik['dibuka'] }}</h2>
        </div>
        <div class="bg-white border-thick rounded-brutal p-5 shadow-brutal">
            <p class="text-xs font-bold uppercase text-amber-700">Ditutup</p>
            <h2 class="text-3xl font-black text-amber-700 mt-2">{{ $statistik['ditutup'] }}</h2>
        </div>
        <div class="bg-white border-thick rounded-brutal p-5 shadow-brutal">
            <p class="text-xs font-bold uppercase text-gray-500">Arsip</p>
            <h2 class="text-3xl font-black text-gray-700 mt-2">{{ $statistik['arsip'] }}</h2>
        </div>
    </div>

    <!-- Form Tambah Beasiswa / Program -->
    <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal">
        <h2 class="text-xl font-black mb-4">Tambah Beasiswa / Program Baru</h2>

        <form method="POST" action="{{ route('admin.beasiswa.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold mb-1">Nama Program / Beasiswa *</label>
                    <input type="text"
                           name="nama_program"
                           value="{{ old('nama_program') }}"
                           placeholder="Contoh: Beasiswa Prestasi Akademik 2026"
                           maxlength="150"
                           required
                           class="w-full border-2 border-black rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold mb-1">Status *</label>
                    <select name="status" required class="w-full border-2 border-black rounded-lg px-3 py-2 text-sm">
                        <option value="dibuka" @selected(old('status', 'dibuka') === 'dibuka')>Dibuka</option>
                        <option value="ditutup" @selected(old('status') === 'ditutup')>Ditutup</option>
                        <option value="arsip" @selected(old('status') === 'arsip')>Arsip</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold mb-1">Tenggat Pendaftaran</label>
                    <input type="date"
                           name="tenggat"
                           value="{{ old('tenggat') }}"
                           class="w-full border-2 border-black rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-bold mb-1">Tautan Pendaftaran (URL)</label>
                    <input type="url"
                           name="tautan_pendaftaran"
                           value="{{ old('tautan_pendaftaran') }}"
                           placeholder="https://beasiswa.contoh.id/daftar"
                           maxlength="255"
                           class="w-full border-2 border-black rounded-lg px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold mb-1">Deskripsi Program</label>
                    <textarea name="deskripsi"
                              rows="3"
                              placeholder="Jelaskan manfaat, cakupan biaya, dan informasi penting program..."
                              class="w-full border-2 border-black rounded-lg px-3 py-2 text-sm">{{ old('deskripsi') }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-bold mb-1">Persyaratan Pendaftaran</label>
                    <textarea name="persyaratan"
                              rows="3"
                              placeholder="Tuliskan syarat nilai, dokumen, atau jenjang pendidikan..."
                              class="w-full border-2 border-black rounded-lg px-3 py-2 text-sm">{{ old('persyaratan') }}</textarea>
                </div>
            </div>

            <button type="submit" class="px-5 py-2.5 bg-black text-white btn-brutal text-sm font-bold hover:bg-gray-800">
                + Simpan Program Beasiswa
            </button>
        </form>
    </div>

    <!-- Daftar Beasiswa & Filter -->
    <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal space-y-5">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <h2 class="text-xl font-black">Daftar Beasiswa &amp; Program</h2>

            <form method="GET" action="{{ route('admin.beasiswa.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Cari nama program..."
                       class="border-2 border-black rounded-lg px-3 py-1.5 text-sm">
                <select name="status" class="border-2 border-black rounded-lg px-3 py-1.5 text-sm">
                    <option value="">Semua Status</option>
                    <option value="dibuka" @selected(request('status') === 'dibuka')>Dibuka</option>
                    <option value="ditutup" @selected(request('status') === 'ditutup')>Ditutup</option>
                    <option value="arsip" @selected(request('status') === 'arsip')>Arsip</option>
                </select>
                <button type="submit" class="bg-black text-white px-4 py-1.5 rounded-lg text-sm font-bold">
                    Filter
                </button>
                @if(request()->filled('q') || request()->filled('status'))
                    <a href="{{ route('admin.beasiswa.index') }}" class="text-sm font-bold text-gray-600 hover:underline px-2">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-b-2 border-black">
                        <th class="p-3 font-black">Program &amp; Info</th>
                        <th class="p-3 font-black">Tenggat</th>
                        <th class="p-3 font-black">Status</th>
                        <th class="p-3 font-black">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($programList as $item)
                        <tr class="border-b border-gray-300 align-top hover:bg-gray-50">
                            <td class="p-3">
                                <div class="font-bold text-base">{{ $item->nama_program }}</div>
                                @if($item->deskripsi)
                                    <p class="text-xs text-gray-600 mt-1">{{ \Illuminate\Support\Str::limit($item->deskripsi, 120) }}</p>
                                @endif
                                @if($item->tautan_pendaftaran)
                                    <a href="{{ $item->tautan_pendaftaran }}" target="_blank" rel="noopener noreferrer" class="inline-block mt-1.5 text-xs font-bold text-blue-700 underline">
                                        Buka Tautan Pendaftaran &rarr;
                                    </a>
                                @endif
                            </td>
                            <td class="p-3 whitespace-nowrap font-mono text-xs">
                                {{ $item->tenggat ? $item->tenggat->format('d M Y') : 'Fleksibel' }}
                                @if($item->isLewatTenggat())
                                    <div class="text-red-600 font-bold mt-1">Lewat tenggat</div>
                                @endif
                            </td>
                            <td class="p-3 whitespace-nowrap">
                                @php
                                    $badge = match($item->status) {
                                        'dibuka'  => 'bg-green-100 text-green-900 border-green-900',
                                        'ditutup' => 'bg-amber-100 text-amber-900 border-amber-900',
                                        default   => 'bg-gray-100 text-gray-800 border-gray-700',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 text-xs font-bold uppercase rounded border {{ $badge }}">
                                    {{ $item->status }}
                                </span>

                                <form method="POST" action="{{ route('admin.beasiswa.status', $item) }}" class="mt-2 flex items-center gap-1">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="border border-black rounded px-1.5 py-1 text-xs">
                                        <option value="dibuka" @selected($item->status === 'dibuka')>Dibuka</option>
                                        <option value="ditutup" @selected($item->status === 'ditutup')>Ditutup</option>
                                        <option value="arsip" @selected($item->status === 'arsip')>Arsip</option>
                                    </select>
                                    <button type="submit" class="bg-gray-900 text-white px-2 py-1 rounded text-xs font-bold">
                                        Set
                                    </button>
                                </form>
                            </td>
                            <td class="p-3 space-y-2">
                                <details>
                                    <summary class="font-bold text-blue-700 cursor-pointer">Ubah</summary>
                                    <form method="POST" action="{{ route('admin.beasiswa.update', $item) }}" class="space-y-2 mt-3 p-3 bg-gray-50 border border-black rounded-lg min-w-[260px]">
                                        @csrf
                                        @method('PUT')
                                        <div>
                                            <label class="block text-xs font-bold mb-0.5">Nama Program</label>
                                            <input type="text" name="nama_program" value="{{ $item->nama_program }}" required maxlength="150" class="w-full border border-black rounded px-2 py-1 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-0.5">Tenggat</label>
                                            <input type="date" name="tenggat" value="{{ $item->tenggat ? $item->tenggat->format('Y-m-d') : '' }}" class="w-full border border-black rounded px-2 py-1 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-0.5">Tautan Pendaftaran</label>
                                            <input type="url" name="tautan_pendaftaran" value="{{ $item->tautan_pendaftaran }}" maxlength="255" class="w-full border border-black rounded px-2 py-1 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-0.5">Status</label>
                                            <select name="status" required class="w-full border border-black rounded px-2 py-1 text-xs">
                                                <option value="dibuka" @selected($item->status === 'dibuka')>Dibuka</option>
                                                <option value="ditutup" @selected($item->status === 'ditutup')>Ditutup</option>
                                                <option value="arsip" @selected($item->status === 'arsip')>Arsip</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-0.5">Deskripsi</label>
                                            <textarea name="deskripsi" rows="2" class="w-full border border-black rounded px-2 py-1 text-xs">{{ $item->deskripsi }}</textarea>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold mb-0.5">Persyaratan</label>
                                            <textarea name="persyaratan" rows="2" class="w-full border border-black rounded px-2 py-1 text-xs">{{ $item->persyaratan }}</textarea>
                                        </div>
                                        <button type="submit" class="bg-black text-white px-3 py-1.5 rounded font-bold text-xs">
                                            Simpan Perubahan
                                        </button>
                                    </form>
                                </details>

                                <form method="POST" action="{{ route('admin.beasiswa.destroy', $item) }}" onsubmit="return confirm('Yakin ingin menghapus program beasiswa ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 font-bold text-xs hover:underline">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-6 text-center text-gray-500">
                                Belum ada data beasiswa atau program pendidikan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($programList->hasPages())
            <div class="pt-3">
                {{ $programList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
