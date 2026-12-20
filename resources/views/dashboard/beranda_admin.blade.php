@extends('layouts.app')

@section('judul', $judul)

@section('isi')
<div class="welcome-banner">
    <div>
        <h1>Selamat datang kembali, {{ auth()->user()->nama }}!</h1>
        <p>Ringkasan sebaran siswa, aktivitas terbaru, dan pengelolaan ekosistem BelajarYuk.</p>
    </div>
    <div class="welcome-aksi">
        <a href="{{ route('admin.pengguna.index') }}" class="tombol tombol-utama">Kelola Pengguna</a>
        <a href="{{ route('akademik.index') }}" class="tombol">Data Akademik</a>
    </div>
</div>

@include('dashboard._kartu', ['kartu' => $kartu])

<div class="grid-2">
    <div class="panel">
        <h3>Sebaran siswa per jenjang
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
        <h3>Aktivitas terbaru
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
