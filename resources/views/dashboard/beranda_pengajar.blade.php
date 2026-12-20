@extends('layouts.app')

@section('judul', $judul)

@section('isi')
<div class="welcome-banner">
    <div>
        <h1>Selamat datang kembali, {{ auth()->user()->nama }}!</h1>
        <p>Kelola kelas yang Anda ampu, pantau tenggat tugas terdekat, dan ikuti diskusi siswa.</p>
    </div>
    <div class="welcome-aksi">
        <a href="{{ route('pengajar.dashboard') }}" class="tombol tombol-utama">Kelola Tugas</a>
        <a href="{{ route('kuis.index') }}" class="tombol">Kuis &amp; Ujian</a>
    </div>
</div>

@include('dashboard._kartu', ['kartu' => $kartu])

<div class="grid-2">
    <div class="panel">
        <h3>Kelas yang saya ampu
            <a class="panel-lebih" href="{{ route('kelas.index') }}">Lihat semua</a>
        </h3>
        @forelse($kelas as $k)
            <a class="baris-list" href="{{ route('kelas.show', $k->id_kelas) }}">
                <span>
                    <strong>{{ $k->nama }}</strong>
                    <small>{{ $k->mataPelajaran->nama ?? '—' }} · {{ $k->tahun_ajaran }}</small>
                </span>
                <span class="angka">{{ $k->siswa->count() }}<small>siswa</small></span>
            </a>
        @empty
            <p class="kosong">Belum ada kelas yang ditugaskan kepada Anda.</p>
        @endforelse
    </div>

    <div class="panel">
        <h3>Tenggat tugas terdekat
            <a class="panel-lebih" href="{{ route('tugas.index') }}">Lihat semua</a>
        </h3>
        @forelse($tenggat as $t)
            <a class="baris-list" href="{{ route('tugas.show', $t->id_tugas) }}">
                <span>
                    <strong>{{ $t->judul }}</strong>
                    <small>{{ $t->kelasRelasi->nama ?? $t->kelas ?? '—' }}</small>
                </span>
                <span class="angka tenggat">{{ App\Support\Tampilan::nilai($t, 'batas_waktu') }}</span>
            </a>
        @empty
            <p class="kosong">Tidak ada tugas berstatus terbit.</p>
        @endforelse
    </div>
</div>

<div class="panel">
    <h3>Forum diskusi kelas saya
        <a class="panel-lebih" href="{{ route('pbi_forum.index') }}">Lihat semua</a>
    </h3>
    @forelse($forum as $f)
        <a class="baris-list" href="{{ route('pbi_forum.show', $f->id_topik_diskusi) }}">
            <span>
                <strong>{{ $f->judul }}</strong>
                <small>{{ $f->pembuat->nama ?? '—' }} · {{ App\Support\Tampilan::nilai($f, 'dibuat_pada') }}</small>
            </span>
            <span class="angka">{{ $f->balasan->count() }}<small>balasan</small></span>
        </a>
    @empty
        <p class="kosong">Belum ada topik pada kelas Anda.</p>
    @endforelse
</div>

@endsection
