@extends('layouts.app')

@section('judul', $judul)

@section('isi')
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
                    <small>{{ $t->kelas->nama ?? '—' }}</small>
                </span>
                <span class="angka tenggat">{{ App\Support\Tampilan::nilai($t, 'batas_waktu') }}</span>
            </a>
        @empty
            <p class="kosong">Tidak ada tugas berstatus terbit.</p>
        @endforelse
    </div>
</div>

<div class="grid-2">
    <div class="panel">
        <h3>Forum diskusi kelas saya
            <a class="panel-lebih" href="{{ route('forum.index') }}">Lihat semua</a>
        </h3>
        @forelse($forum as $f)
            <a class="baris-list" href="{{ route('forum.show', $f->id_topik_diskusi) }}">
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

    <div class="panel">
        <h3>Catatan perkembangan terakhir
            <a class="panel-lebih" href="{{ route('perkembangan.index') }}">Lihat semua</a>
        </h3>
        @forelse($catatan as $c)
            <div class="baris-list">
                <span>
                    <strong>{{ $c->siswa->pengguna->nama ?? 'Siswa' }}</strong>
                    <small>{{ $c->deskripsi }}</small>
                </span>
                <span class="angka">{{ App\Support\Tampilan::nilai($c, 'tanggal_catatan') }}</span>
            </div>
        @empty
            <p class="kosong">Belum ada catatan.</p>
        @endforelse
    </div>
</div>

@endsection
