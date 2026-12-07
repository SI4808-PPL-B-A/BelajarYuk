@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-6">

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                Detail Siswa
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Informasi lengkap data siswa yang terdaftar.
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

                <p class="text-sm text-gray-500">
                    Siswa
                </p>
            </div>

        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            <div>
                <p class="text-sm text-gray-500 mb-1">
                    Nama Lengkap
                </p>
                <p class="font-medium text-gray-800">
                    {{ $siswa->pengguna?->nama ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 mb-1">
                    NIS
                </p>
                <p class="font-medium text-gray-800">
                    {{ $siswa->nis ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 mb-1">
                    Email
                </p>
                <p class="font-medium text-gray-800">
                    {{ $siswa->pengguna?->email ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 mb-1">
                    Jenjang Pendidikan
                </p>
                <p class="font-medium text-gray-800">
                    {{ $siswa->jenjang?->nama ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 mb-1">
                    Tanggal Lahir
                </p>
                <p class="font-medium text-gray-800">
                    {{ $siswa->tanggal_lahir
                        ? \Carbon\Carbon::parse($siswa->tanggal_lahir)->format('d/m/Y')
                        : '-' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500 mb-1">
                    Peran
                </p>
                <span class="inline-block px-3 py-1 text-sm bg-blue-100 text-blue-700 rounded-full">
                    Siswa
                </span>
            </div>

            <div class="md:col-span-2">
                <p class="text-sm text-gray-500 mb-1">
                    Alamat
                </p>
                <p class="font-medium text-gray-800">
                    {{ $siswa->alamat ?? '-' }}
                </p>
            </div>

        </div>

    </div>

</div>
@endsection