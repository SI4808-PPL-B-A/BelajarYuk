@extends('layouts.app')

@section('judul', $judul)

@section('isi')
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

        <h4 class="sub-panel">Moderasi testimoni</h4>
        <div class="baris-tombol">
            @foreach(['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'] as $k => $v)
                <a class="chip" href="{{ route('testimoni.index') }}">{{ $v }} · {{ $tingkatModerasi[$k] ?? 0 }}</a>
            @endforeach
        </div>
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
