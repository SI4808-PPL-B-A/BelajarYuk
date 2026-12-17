@extends('layouts.app')

@section('title', $program->nama_program . ' - Beasiswa BelajarYuk')

@section('content')
<div class="space-y-6 max-w-4xl">
    <div>
        <a href="{{ route($role . '.beasiswa.index') }}" class="text-sm font-bold underline text-gray-700 hover:text-black">
            &larr; Kembali ke Daftar Beasiswa &amp; Program
        </a>
    </div>

    <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-black pb-4">
            <div>
                <span class="px-2.5 py-1 text-xs font-bold uppercase rounded border border-green-900 bg-green-100 text-green-900">
                    Status: {{ ucfirst($program->status) }}
                </span>
                <h1 class="text-3xl font-black tracking-tight mt-3">{{ $program->nama_program }}</h1>
            </div>
            <div class="text-right">
                <div class="text-xs font-bold uppercase text-gray-500">Tenggat Pendaftaran</div>
                <div class="text-lg font-mono font-black mt-0.5">
                    {{ $program->tenggat ? $program->tenggat->format('d F Y') : 'Fleksibel' }}
                </div>
            </div>
        </div>

        <div>
            <h2 class="text-lg font-black mb-2">Deskripsi Program</h2>
            <p class="text-sm text-gray-700 leading-relaxed whitespace-pre-line">
                {{ $program->deskripsi ?: 'Belum ada deskripsi rinci untuk program ini.' }}
            </p>
        </div>

        <div class="p-4 bg-gray-50 border-2 border-black rounded-lg">
            <h2 class="text-lg font-black mb-2">Persyaratan Pendaftaran</h2>
            <p class="text-sm text-gray-700 leading-relaxed whitespace-pre-line">
                {{ $program->persyaratan ?: 'Tidak ada persyaratan khusus yang dicantumkan.' }}
            </p>
        </div>

        @if($program->tautan_pendaftaran)
            <div class="pt-2">
                <a href="{{ $program->tautan_pendaftaran }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 px-6 py-3 bg-black text-white btn-brutal text-sm font-bold hover:bg-gray-800">
                    Buka Formulir Pendaftaran Resmi &rarr;
                </a>
            </div>
        @endif
    </div>
</div>
@endsection
