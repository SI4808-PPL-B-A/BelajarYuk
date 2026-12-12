@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-6">

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Detail Siswa
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Lihat dan kelola informasi data siswa.
            </p>
        </div>

        <a href="{{ route('admin.pengguna.index') }}"
           class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
            Kembali
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">

        <div class="flex items-center gap-4 pb-6 mb-6 border-b border-gray-200">

            <div class="w-16 h-16 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-2xl font-bold">
                {{ strtoupper(substr($siswa->pengguna?->nama ?? 'S', 0, 1)) }}
            </div>

            <div>
                <h2 class="text-xl font-semibold text-gray-800">
                    {{ $siswa->pengguna?->nama ?? '-' }}
                </h2>
                <p class="text-sm text-gray-500">Siswa</p>
            </div>

        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            <div>
                <p class="text-sm text-gray-500 mb-1">Nama Lengkap</p>
                <p class="font-medium text-gray-800">
                    {{ $siswa->pengguna?->nama ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 mb-1">NIS</p>
                <p class="font-medium text-gray-800">
                    {{ $siswa->nis ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 mb-1">Email</p>
                <p class="font-medium text-gray-800">
                    {{ $siswa->pengguna?->email ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 mb-1">Jenjang Pendidikan</p>
                <p class="font-medium text-gray-800">
                    {{ $siswa->jenjang?->nama ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 mb-1">Tanggal Lahir</p>
                <p class="font-medium text-gray-800">
                    {{ $siswa->tanggal_lahir
                        ? \Carbon\Carbon::parse($siswa->tanggal_lahir)->format('d/m/Y')
                        : '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 mb-1">Peran</p>
                <span class="inline-block px-3 py-1 text-sm bg-blue-100 text-blue-700 rounded-full">
                    Siswa
                </span>
            </div>

            <div class="md:col-span-2">
                <p class="text-sm text-gray-500 mb-1">Alamat</p>
                <p class="font-medium text-gray-800">
                    {{ $siswa->alamat ?? '-' }}
                </p>
            </div>

        </div>

    </div>

    {{-- Form PUT --}}
    @if (\Illuminate\Support\Facades\Route::has('admin.pengguna.siswa.update'))

    <div class="mt-6 bg-white rounded-xl shadow-sm border border-gray-200 p-6">

        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-800">
                Edit Data Siswa
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Perbarui informasi siswa melalui formulir berikut.
            </p>
        </div>

        <form method="POST"
              action="{{ route('admin.pengguna.siswa.update', $siswa->id_siswa) }}">

            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                <div>
                    <label for="nama" class="block text-sm font-semibold text-gray-700 mb-2">
                        Nama Lengkap *
                    </label>

                    <input type="text"
                           id="nama"
                           name="nama"
                           value="{{ old('nama', $siswa->pengguna?->nama) }}"
                           maxlength="150"
                           required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>

                <div>
                    <label for="nis" class="block text-sm font-semibold text-gray-700 mb-2">
                        NIS *
                    </label>

                    <input type="text"
                           id="nis"
                           name="nis"
                           value="{{ old('nis', $siswa->nis) }}"
                           maxlength="20"
                           required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-700 mb-2">
                        Email *
                    </label>

                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email', $siswa->pengguna?->email) }}"
                           maxlength="150"
                           required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>

                <div>
                    <label for="id_jenjang" class="block text-sm font-semibold text-gray-700 mb-2">
                        Jenjang Pendidikan
                    </label>

                    <select id="id_jenjang"
                            name="id_jenjang"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2">

                        <option value="">Pilih Jenjang</option>

                        @foreach ($jenjangList as $jenjang)
                            <option value="{{ $jenjang->id_jenjang }}"
                                @selected(old('id_jenjang', $siswa->id_jenjang) == $jenjang->id_jenjang)>
                                {{ $jenjang->nama }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <div>
                    <label for="tanggal_lahir" class="block text-sm font-semibold text-gray-700 mb-2">
                        Tanggal Lahir
                    </label>

                    <input type="date"
                           id="tanggal_lahir"
                           name="tanggal_lahir"
                           value="{{ old('tanggal_lahir', $siswa->tanggal_lahir
                               ? \Carbon\Carbon::parse($siswa->tanggal_lahir)->format('Y-m-d')
                               : '') }}"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2">
                </div>

                <div class="md:col-span-2">
                    <label for="alamat" class="block text-sm font-semibold text-gray-700 mb-2">
                        Alamat
                    </label>

                    <textarea id="alamat"
                              name="alamat"
                              rows="3"
                              maxlength="255"
                              class="w-full border border-gray-300 rounded-lg px-3 py-2">{{ old('alamat', $siswa->alamat) }}</textarea>
                </div>

            </div>

            <div class="flex justify-end gap-3 mt-6 pt-5 border-t border-gray-200">

                <a href="{{ route('admin.pengguna.siswa.show', $siswa->id_siswa) }}"
                   class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">
                    Batal
                </a>

                <button type="submit"
                        class="px-5 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700">
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

    @endif

    {{-- Form PATCH --}}
    @if (\Illuminate\Support\Facades\Route::has('admin.pengguna.siswa.patch'))

    <div class="mt-6 bg-white rounded-xl shadow-sm border border-gray-200 p-6">

        <div class="mb-5">
            <h2 class="text-xl font-bold text-gray-800">
                Edit Cepat
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                Perbarui alamat siswa tanpa mengubah informasi lainnya.
            </p>
        </div>

        <form method="POST"
              action="{{ route('admin.pengguna.siswa.patch', $siswa->id_siswa) }}">

            @csrf
            @method('PATCH')

            <div>
                <label for="alamat_patch"
                       class="block text-sm font-semibold text-gray-700 mb-2">
                    Alamat Siswa
                </label>

                <textarea id="alamat_patch"
                          name="alamat"
                          rows="3"
                          maxlength="255"
                          class="w-full border border-gray-300 rounded-lg px-3 py-2">{{ old('alamat', $siswa->alamat) }}</textarea>
            </div>

            <div class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg text-sm text-blue-700">
                Perubahan hanya diterapkan pada alamat.
                Nama, email, NIS, jenjang pendidikan, dan tanggal lahir tetap sama.
            </div>

            <div class="flex justify-end mt-5">

                <button type="submit"
                        class="px-5 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700">
                    Perbarui Alamat
                </button>

            </div>

        </form>

    </div>

    @endif

</div>
@endsection