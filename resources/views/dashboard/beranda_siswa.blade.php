@extends('layouts.app')

@section('judul', $judul)

@section('isi')
{{-- Header Sapaan Stitch (Screen 1: Dashboard Siswa) --}}
<section class="stitch-hero">
    <div>
        <span class="stitch-pil" style="margin-bottom:8px;">{{ $judul }}</span>
        <h1>Selamat datang kembali, {{ auth()->user()->nama }}!</h1>
        <p>Pantau tugas aktif, kuis terjadwal, dan pengumuman terbaru dari kelas Anda.</p>
    </div>
    <div class="stitch-hero-aksi">
        <a href="{{ route('materi.index') }}" class="tombol tombol-utama">
            <i data-lucide="play" style="width:16px;height:16px;stroke-width:1.75;" aria-hidden="true"></i>
            <span>Lanjutkan Belajar</span>
        </a>
    </div>
</section>

{{-- 4 Kartu KPI Stitch --}}
@include('dashboard._kartu', ['kartu' => $kartu])

{{-- Highlight Card "Lanjutkan Belajar" --}}
@php $sorotan = $menunggu->first(); @endphp
<section class="stitch-highlight" aria-label="Lanjutkan Belajar">
    <div class="stitch-highlight-kiri">
        <div class="stitch-highlight-meta">
            <span class="stitch-pil">Terakhir Diakses</span>
            <span>{{ $sorotan ? ($sorotan->kelasRelasi->nama ?? $sorotan->kelas ?? 'Kelas Aktif') : 'BelajarYuk LMS' }}</span>
        </div>
        <div>
            <h2>{{ $sorotan ? $sorotan->judul : 'Jelajahi Materi & Modul Pembelajaran Kelas Anda' }}</h2>
            <p>{{ $sorotan ? ('Batas waktu: ' . App\Support\Tampilan::nilai($sorotan, 'batas_waktu')) : 'Buka daftar Bab, Topik, dan Materi Belajar untuk melanjutkan progres belajar.' }}</p>
        </div>
        <div class="stitch-progres-wrap">
            <div class="stitch-progres-label">
                <span>Fokus Belajar</span>
                <b>{{ $menunggu->count() }} tugas aktif</b>
            </div>
            <div class="stitch-progres-bar">
                <div style="width: {{ $menunggu->isEmpty() ? 100 : min(90, max(20, 100 - ($menunggu->count() * 12))) }}%"></div>
            </div>
        </div>
    </div>
    <div class="stitch-highlight-aksi">
        <a href="{{ route('pengumpulan.index') }}" class="tombol">Lihat Tugas</a>
        <a href="{{ route('materi.index') }}" class="tombol tombol-utama">
            <span>Buka Materi</span>
            <i data-lucide="arrow-right" style="width:16px;height:16px;stroke-width:1.75;" aria-hidden="true"></i>
        </a>
    </div>
</section>

{{-- 2-Column Grid: Tugas Aktif & Pengumuman Tayang --}}
<div class="grid-2">
    <div class="panel">
        <h3>Tugas Aktif di Kelas Anda
            <a class="panel-lebih" href="{{ route('tugas.index') }}">Lihat semua</a>
        </h3>
        @forelse($menunggu as $t)
            <a class="baris-list baris-kerjakan" href="{{ route('tugas.show', $t->id_tugas) }}">
                <span>
                    <strong>{{ $t->judul }}</strong>
                    <small>{{ $t->kelasRelasi->nama ?? $t->kelas ?? '—' }} · batas {{ App\Support\Tampilan::nilai($t, 'batas_waktu') }}</small>
                </span>
                <span class="stitch-pil">Lihat</span>
            </a>
        @empty
            <p class="kosong">Belum ada tugas aktif saat ini.</p>
        @endforelse
    </div>

    <div class="panel">
        <h3>Pengumuman Tayang
            <a class="panel-lebih" href="{{ route('pengumuman.index') }}">Lihat semua</a>
        </h3>
        <div class="stitch-inner-list">
            @forelse($pengumuman as $p)
                <a class="stitch-inner-card" href="{{ route('pengumuman.show', $p->id_pengumuman) }}">
                    <div class="stitch-inner-top">
                        <strong>{{ $p->judul }}</strong>
                        <span class="angka">{{ App\Support\Tampilan::nilai($p, 'tanggal_tayang') }}</span>
                    </div>
                    <p>{{ \Illuminate\Support\Str::limit($p->isi, 100) }}</p>
                </a>
            @empty
                <p class="kosong">Belum ada pengumuman yang tayang.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
