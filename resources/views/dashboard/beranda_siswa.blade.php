@extends('layouts.app')

@section('judul', $judul)

@section('isi')
<div class="welcome-banner">
    <div>
        <h1>Selamat datang kembali, {{ auth()->user()->nama }}!</h1>
        <p>Pantau tugas aktif, jadwal kuis, dan pengumuman terbaru dari kelas Anda.</p>
    </div>
    <div class="welcome-aksi">
        <a href="{{ route('pengumpulan.index') }}" class="tombol tombol-utama">Pengumpulan Jawaban</a>
        <a href="{{ route('kuis.index') }}" class="tombol">Kuis &amp; Ujian</a>
    </div>
</div>

@include('dashboard._kartu', ['kartu' => $kartu])

<div class="grid-2">
    <div class="panel">
        <h3>Tugas aktif di kelas Anda
            <a class="panel-lebih" href="{{ route('tugas.index') }}">Lihat semua</a>
        </h3>
        @forelse($menunggu as $t)
            <a class="baris-list baris-kerjakan" href="{{ route('tugas.show', $t->id_tugas) }}">
                <span>
                    <strong>{{ $t->judul }}</strong>
                    <small>{{ $t->kelasRelasi->nama ?? $t->kelas ?? '—' }} · batas {{ App\Support\Tampilan::nilai($t, 'batas_waktu') }}</small>
                </span>
                <span class="tombol tombol-kecil">Lihat</span>
            </a>
        @empty
            <p class="kosong">Belum ada tugas aktif saat ini.</p>
        @endforelse
    </div>

    <div class="panel">
        <h3>Pengumuman tayang
            <a class="panel-lebih" href="{{ route('pengumuman.index') }}">Lihat semua</a>
        </h3>
        @forelse($pengumuman as $p)
            <a class="baris-list" href="{{ route('pengumuman.show', $p->id_pengumuman) }}">
                <span>
                    <strong>{{ $p->judul }}</strong>
                    <small>{{ \Illuminate\Support\Str::limit($p->isi, 90) }}</small>
                </span>
                <span class="angka">{{ App\Support\Tampilan::nilai($p, 'tanggal_tayang') }}</span>
            </a>
        @empty
            <p class="kosong">Belum ada pengumuman yang tayang.</p>
        @endforelse
    </div>
</div>

@endsection
