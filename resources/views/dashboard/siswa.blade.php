@extends('layouts.app')

@section('judul', $judul)

@section('isi')
@include('dashboard._kartu', ['kartu' => $kartu])

<div class="grid-2">
    <div class="panel">
        <h3>Tugas yang belum Anda kumpulkan
            <a class="panel-lebih" href="{{ route('tugas.index') }}">Lihat semua</a>
        </h3>
        @forelse($menunggu as $t)
            <a class="baris-list baris-kerjakan" href="{{ route('tugas.show', $t->id_tugas) }}">
                <span>
                    <strong>{{ $t->judul }}</strong>
                    <small>{{ $t->kelas->nama ?? '—' }} · batas {{ App\Support\Tampilan::nilai($t, 'batas_waktu') }}</small>
                </span>
                <span class="tombol tombol-kecil">Kumpulkan</span>
            </a>
        @empty
            <p class="kosong">Semua tugas yang terbit sudah Anda kumpulkan. Kerja bagus.</p>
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

<div class="grid-2">
    <div class="panel">
        <h3>Beasiswa dan program dibuka
            <a class="panel-lebih" href="{{ route('program.index') }}">Lihat semua</a>
        </h3>
        @forelse($program as $p)
            <a class="baris-list" href="{{ route('program.show', $p->id_program) }}">
                <span>
                    <strong>{{ $p->nama_program }}</strong>
                    <small>{{ \Illuminate\Support\Str::limit($p->deskripsi, 80) }}</small>
                </span>
                <span class="angka tenggat">tenggat {{ App\Support\Tampilan::nilai($p, 'tenggat') }}</span>
            </a>
        @empty
            <p class="kosong">Tidak ada program yang sedang dibuka.</p>
        @endforelse
    </div>

    <div class="panel">
        <h3>Konsultasi Anda
            <a class="panel-lebih" href="{{ route('percakapan.index') }}">Lihat semua</a>
        </h3>
        @forelse($percakapan as $c)
            <a class="baris-list" href="{{ route('percakapan.show', $c->id_percakapan) }}">
                <span>
                    <strong>Percakapan dengan {{ $c->pengajar->pengguna->nama ?? 'pengajar' }}</strong>
                    <small>{{ $c->pesan->count() }} pesan · status {{ str_replace('_', ' ', $c->status) }}</small>
                </span>
                <span class="chip">{{ ucfirst($c->status) }}</span>
            </a>
        @empty
            <p class="kosong">Belum ada kanal percakapan pribadi.</p>
        @endforelse
        @forelse($bimbingan as $b)
            <a class="baris-list" href="{{ route('bimbingan.show', $b->id_bimbingan) }}">
                <span>
                    <strong>{{ $b->topik }}</strong>
                    <small>{{ $b->pengajar->pengguna->nama ?? 'pengajar' }} · {{ App\Support\Tampilan::nilai($b, 'slot_waktu') }}</small>
                </span>
                <span class="chip chip-{{ $b->status === 'disetujui' ? 'hijau' : ($b->status === 'menunggu' ? 'sorot' : 'abu') }}">
                    {{ ucfirst($b->status) }}</span>
            </a>
        @empty
            <p class="kosong">Belum ada permintaan bimbingan.</p>
        @endforelse
    </div>
</div>

@endsection
