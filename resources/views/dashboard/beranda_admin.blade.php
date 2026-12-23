@extends('layouts.app')

@section('judul', $judul)

@section('isi')
{{-- Header Sapaan Stitch (Beranda Admin) --}}
<section class="stitch-hero">
    <div>
        <span class="stitch-pil" style="margin-bottom:8px;">{{ $judul }}</span>
        <h1>Selamat datang kembali, {{ auth()->user()->nama }}!</h1>
        <p>Ringkasan sebaran siswa, aktivitas terbaru, dan pengelolaan ekosistem BelajarYuk.</p>
    </div>
    <div class="stitch-hero-aksi">
        <a href="{{ route('akademik.index') }}" class="tombol">Data Akademik</a>
        <a href="{{ route('admin.pengguna.index') }}" class="tombol tombol-utama">
            <i data-lucide="users" style="width:16px;height:16px;stroke-width:1.75;" aria-hidden="true"></i>
            <span>Kelola Pengguna</span>
        </a>
    </div>
</section>

{{-- 4 Kartu KPI Stitch --}}
@include('dashboard._kartu', ['kartu' => $kartu])

<div class="grid-2">
    <div class="panel">
        <h3>Sebaran Siswa per Jenjang
            <a class="panel-lebih" href="{{ route('siswa.index') }}">Lihat semua</a>
        </h3>
        @php $maks = max(1, $jenjang->max('jumlah')); @endphp
        <ul class="bar-list">
            @foreach($jenjang as $j)
                <li>
                    <span class="bar-label">{{ $j->nama }}</span>
                    <span class="bar-lintasan"><i style="width: {{ round($j->jumlah / $maks * 100) }}%"></i></span>
                    <span class="bar-nilai">{{ $j->jumlah }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="panel">
        <h3>Aktivitas Terbaru
            <a class="panel-lebih" href="{{ route('audit.index') }}">Lihat semua</a>
        </h3>
        @if($audit->isEmpty())
            <p class="kosong">Belum ada aktivitas tercatat.</p>
        @else
            <ul class="feed">
                @foreach($audit as $a)
                    <li>
                        <span class="feed-aksi">{{ Str::headline($a->aksi) }}</span>
                        <span class="feed-main">{{ App\Support\Tampilan::modul($a->tabel_terdampak) }} #{{ $a->id_baris }}</span>
                        <span class="feed-oleh">{{ $a->pengguna->nama ?? 'Sistem' }}</span>
                        <span class="feed-waktu">{{ App\Support\Tampilan::nilai($a, 'waktu') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
