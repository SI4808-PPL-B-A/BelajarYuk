@extends('layouts.app')

@section('title', 'Manajemen Keahlian Pengajar - BelajarYuk')

@section('content')
<div class="space-y-8">

    <!-- Header -->
    <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal">
        <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-md bg-black text-white">
            Sprint 2 - PBI-03 (BA-12)
        </span>

        <h1 class="text-3xl font-black tracking-tight mt-2">
            Manajemen Keahlian Pengajar
        </h1>

        <p class="text-sm text-gray-600 mt-1">
            Kelola bidang keahlian dan penempatan keahlian pengajar.
        </p>

        <p class="text-xs text-gray-500 mt-2">
            Penanggung Jawab: <b>Tiara Nurul Islami</b>
        </p>
    </div>

    <!-- Ringkasan -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

        <div class="bg-white border-thick rounded-brutal p-5 shadow-brutal">
            <p class="text-sm font-bold text-gray-600">
                Total Bidang Keahlian
            </p>
            <h2 class="text-3xl font-black mt-2">
                {{ $data->count() }}
            </h2>
        </div>

        <div class="bg-white border-thick rounded-brutal p-5 shadow-brutal">
            <p class="text-sm font-bold text-gray-600">
                Pengajar Ditampilkan
            </p>
            <h2 class="text-3xl font-black mt-2">
                {{ $pengajar->count() }}
            </h2>
        </div>

        <div class="bg-white border-thick rounded-brutal p-5 shadow-brutal">
            <p class="text-sm font-bold text-gray-600">
                Total Tautan Keahlian
            </p>
            <h2 class="text-3xl font-black mt-2">
                {{ $data->sum('pengajar_count') }}
            </h2>
        </div>

    </div>

    <!-- Form Tambah Keahlian -->
    <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal">

        <h2 class="text-xl font-black mb-4">
            Tambah Bidang Keahlian
        </h2>

        <form method="POST" action="{{ route('admin.keahlian.store') }}"
              class="space-y-4">

            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <div>
                    <label class="block text-sm font-bold mb-1">
                        Kode Keahlian
                    </label>

                    <input type="text"
                           name="kode"
                           value="{{ old('kode') }}"
                           placeholder="Contoh: MAT-01"
                           maxlength="255"
                           required
                           class="w-full border-2 border-black rounded-lg px-3 py-2">
                </div>

                <div>
                    <label class="block text-sm font-bold mb-1">
                        Nama Bidang
                    </label>

                    <input type="text"
                           name="nama_bidang"
                           value="{{ old('nama_bidang') }}"
                           placeholder="Contoh: Matematika"
                           maxlength="255"
                           required
                           class="w-full border-2 border-black rounded-lg px-3 py-2">
                </div>

            </div>

            <div>
                <label class="block text-sm font-bold mb-1">
                    Deskripsi
                </label>

                <textarea name="deskripsi"
                          rows="3"
                          placeholder="Deskripsi bidang keahlian"
                          class="w-full border-2 border-black rounded-lg px-3 py-2">{{ old('deskripsi') }}</textarea>
            </div>

            <button type="submit"
                    class="px-4 py-2.5 bg-black text-white btn-brutal text-sm font-bold">
                + Tambah Keahlian
            </button>

        </form>
    </div>

    <!-- Daftar Keahlian -->
    <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal">

        <h2 class="text-xl font-black mb-4">
            Daftar Bidang Keahlian
        </h2>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">

                <thead>
                    <tr class="border-b-2 border-black">
                        <th class="p-3 font-black">Kode</th>
                        <th class="p-3 font-black">Nama Bidang</th>
                        <th class="p-3 font-black">Deskripsi</th>
                        <th class="p-3 font-black">Jumlah Pengajar</th>
                        <th class="p-3 font-black">Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($data as $k)

                    <tr class="border-b border-gray-300 hover:bg-gray-50">

                        <td class="p-3 font-mono font-bold">
                            {{ $k->kode }}
                        </td>

                        <td class="p-3 font-bold">
                            {{ $k->nama_bidang }}
                        </td>

                        <td class="p-3 text-gray-600">
                            {{ $k->deskripsi ?? '-' }}
                        </td>

                        <td class="p-3">
                            <span class="bg-blue-100 text-blue-900 border border-blue-900 rounded px-2 py-1 text-xs font-bold">
                                {{ $k->pengajar_count }} Pengajar
                            </span>
                        </td>

                        <td class="p-3">

                            <details class="mb-2">
                                <summary class="font-bold text-blue-700 cursor-pointer">
                                    Edit
                                </summary>

                                <form method="POST"
                                      action="{{ route('admin.keahlian.update', $k->id_keahlian) }}"
                                      class="space-y-2 mt-3">

                                    @csrf
                                    @method('PATCH')

                                    <div>
                                        <label for="kode_edit_{{ $k->id_keahlian }}"
                                               class="block text-xs font-bold mb-1">
                                            Kode Keahlian
                                        </label>

                                        <input type="text"
                                               id="kode_edit_{{ $k->id_keahlian }}"
                                               name="kode"
                                               value="{{ $k->kode }}"
                                               maxlength="255"
                                               required
                                               class="w-full border-2 border-black rounded px-2 py-1">
                                    </div>

                                    <div>
                                        <label for="nama_edit_{{ $k->id_keahlian }}"
                                               class="block text-xs font-bold mb-1">
                                            Nama Bidang
                                        </label>

                                        <input type="text"
                                               id="nama_edit_{{ $k->id_keahlian }}"
                                               name="nama_bidang"
                                               value="{{ $k->nama_bidang }}"
                                               maxlength="255"
                                               required
                                               class="w-full border-2 border-black rounded px-2 py-1">
                                    </div>

                                    <div>
                                        <label for="deskripsi_edit_{{ $k->id_keahlian }}"
                                               class="block text-xs font-bold mb-1">
                                            Deskripsi
                                        </label>

                                        <textarea id="deskripsi_edit_{{ $k->id_keahlian }}"
                                                  name="deskripsi"
                                                  rows="2"
                                                  class="w-full border-2 border-black rounded px-2 py-1">{{ $k->deskripsi }}</textarea>
                                    </div>

                                    <button type="submit"
                                            class="bg-black text-white px-3 py-1 rounded font-bold">
                                        Simpan
                                    </button>

                                </form>
                            </details>

                            <form method="POST"
                                  action="{{ route('admin.keahlian.destroy', $k->id_keahlian) }}"
                                  onsubmit="return confirm('Yakin ingin menghapus keahlian ini?')">

                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                        class="text-red-600 font-bold hover:underline">
                                    Hapus
                                </button>

                            </form>

                        </td>
                    </tr>

                    @empty

                    <tr>
                        <td colspan="5" class="p-6 text-center text-gray-500">
                            Belum ada data keahlian.
                        </td>
                    </tr>

                    @endforelse

                </tbody>
            </table>
        </div>
    </div>

    <!-- Manajemen Keahlian Pengajar -->
    <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal">

        <h2 class="text-xl font-black mb-4">
            Penautan Keahlian Pengajar
        </h2>

        <!-- Filter -->
        <form method="GET"
              action="{{ route('admin.keahlian.index') }}"
              class="flex flex-wrap items-center gap-3 mb-6">

            <select name="keahlian"
                    class="border-2 border-black rounded-lg px-3 py-2">

                <option value="">Semua Keahlian</option>

                @foreach($data as $k)

                    <option value="{{ $k->id_keahlian }}"
                        @selected(request('keahlian') == $k->id_keahlian)>

                        {{ $k->nama_bidang }}

                    </option>

                @endforeach

            </select>

            <button type="submit"
                    class="bg-black text-white px-4 py-2 rounded-lg font-bold">
                Filter
            </button>

            <a href="{{ route('admin.keahlian.index') }}"
               class="font-bold text-gray-600 hover:underline">
                Reset
            </a>

        </form>

        <!-- Daftar Pengajar -->
        <div class="space-y-4">

            @forelse($pengajar as $p)

                <div class="border-2 border-black rounded-lg p-4">

                    <h3 class="font-black text-lg">
                        {{ $p->pengguna?->nama ?? 'Nama tidak tersedia' }}
                    </h3>

                    <p class="text-xs text-gray-500 mb-3">
                        NIDN: {{ $p->nidn ?? '-' }}
                    </p>

                    <!-- Keahlian yang dimiliki -->
                    <div class="flex flex-wrap gap-2 mb-4">

                        @forelse($p->keahlian as $k)

                            <form method="POST"
                                  action="{{ route('admin.keahlian.detach', [$p->id_pengajar, $k->id_keahlian]) }}"
                                  onsubmit="return confirm('Lepaskan tautan keahlian ini?')"
                                  class="inline-flex items-center gap-2 bg-gray-100 border border-black rounded px-2 py-1">

                                @csrf
                                @method('PATCH')

                                <span class="text-sm font-bold">
                                    {{ $k->nama_bidang }}
                                </span>

                                <button type="submit"
                                        class="text-red-600 font-black"
                                        title="Lepaskan keahlian">
                                    &times;
                                </button>

                            </form>

                        @empty

                            <span class="text-sm text-gray-500">
                                Belum memiliki keahlian.
                            </span>

                        @endforelse

                    </div>

                    <!-- Tambah beberapa keahlian -->
                    <form method="POST"
                          action="{{ route('admin.keahlian.attach', $p->id_pengajar) }}"
                          class="space-y-2">

                        @csrf

                        <label class="block text-sm font-bold">
                            Tambahkan Keahlian
                        </label>

                        <select name="id_keahlian[]"
                                multiple
                                required
                                size="4"
                                class="w-full border-2 border-black rounded-lg px-3 py-2">

                            @foreach($data as $k)

                                @unless($p->keahlian->contains('id_keahlian', $k->id_keahlian))

                                    <option value="{{ $k->id_keahlian }}">
                                        {{ $k->nama_bidang }}
                                    </option>

                                @endunless

                            @endforeach

                        </select>

                        <p class="text-xs text-gray-500">
                            Tahan tombol Ctrl untuk memilih lebih dari satu keahlian.
                        </p>

                        <button type="submit"
                                class="bg-black text-white px-4 py-2 rounded-lg font-bold text-sm">
                            + Tautkan Keahlian
                        </button>

                    </form>

                </div>

            @empty

                <p class="text-center text-gray-500 py-4">
                    Tidak ada pengajar yang ditemukan.
                </p>

            @endforelse

        </div>
    </div>

</div>
@endsection
