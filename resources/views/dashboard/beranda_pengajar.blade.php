@extends('layouts.app')

@section('judul', $judul)

@section('isi')
{{-- Header Sapaan Stitch (Screen 2: Dashboard Pengajar) --}}
<section class="stitch-hero">
    <div>
        <span class="stitch-pil" style="margin-bottom:8px;">{{ $judul }}</span>
        <h1>Selamat datang kembali, {{ auth()->user()->nama }}!</h1>
        <p>Ringkasan kelas yang Anda ampu, tenggat tugas terdekat, serta diskusi terbaru dari siswa.</p>
    </div>
    <div class="stitch-hero-aksi">
        <a href="{{ route('pengajar.dashboard') }}" class="tombol tombol-utama">
            <i data-lucide="plus" style="width:16px;height:16px;stroke-width:1.75;" aria-hidden="true"></i>
            <span>Buat Tugas Baru</span>
        </a>
    </div>
</section>

{{-- 4 Kartu KPI Stitch --}}
@include('dashboard._kartu', ['kartu' => $kartu])

{{-- 2-Column Grid: Kelas & Tenggat Tugas --}}
<div class="grid-2">
    <div class="panel">
        <h3>Kelas yang Saya Ampu
            <a class="panel-lebih" href="{{ route('kelas.index') }}">Lihat semua</a>
        </h3>
        @forelse($kelas as $k)
            <a class="baris-list" href="{{ route('kelas.show', $k->id_kelas) }}">
                <span>
                    <strong>{{ $k->nama }}</strong>
                    <small>{{ $k->mataPelajaran->nama ?? '—' }} · {{ $k->tahun_ajaran }}</small>
                </span>
                <span class="stitch-pil">{{ $k->siswa->count() }} siswa</span>
            </a>
        @empty
            <p class="kosong">Belum ada kelas yang ditugaskan kepada Anda.</p>
        @endforelse
    </div>

    <div class="panel">
        <h3>Tenggat Tugas Terdekat
            <a class="panel-lebih" href="{{ route('tugas.index') }}">Kelola tugas</a>
        </h3>
        @forelse($tenggat as $t)
            <a class="baris-list" href="{{ route('tugas.show', $t->id_tugas) }}">
                <span>
                    <strong>{{ $t->judul }}</strong>
                    <small>{{ $t->kelasRelasi->nama ?? $t->kelas ?? '—' }}</small>
                </span>
                <span class="stitch-pil mono">{{ App\Support\Tampilan::nilai($t, 'batas_waktu') }}</span>
            </a>
        @empty
            <p class="kosong">Tidak ada tugas berstatus terbit.</p>
        @endforelse
    </div>
</div>

{{-- Forum Diskusi Kelas (2-col Nested Cards Stitch) --}}
<div class="panel">
    <h3>Forum Diskusi Kelas Saya
        <a class="panel-lebih" href="{{ route('pbi_forum.index') }}">Lihat semua</a>
    </h3>
    @if($forum->isEmpty())
        <p class="kosong">Belum ada topik pada kelas Anda.</p>
    @else
        <div class="stitch-inner-grid">
            @foreach($forum as $f)
                <a class="stitch-inner-card-row" href="{{ route('pbi_forum.show', $f->id_topik_diskusi) }}">
                    <span>
                        <strong>{{ $f->judul }}</strong>
                        <small>{{ $f->pembuat->nama ?? '—' }} · {{ App\Support\Tampilan::nilai($f, 'dibuat_pada') }}</small>
                    </span>
                    <span class="stitch-pil stitch-pil-putih">{{ $f->balasan->count() }} balasan</span>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
