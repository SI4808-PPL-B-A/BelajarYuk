@extends('layouts.app')

@php
    $s = $res['slug'];
    $urutan = $rows->getCollection()->sortByDesc(fn ($r) => $r->pesan->max('waktu_kirim') ?? $r->terbuka_pada);
@endphp

@section('judul', $res['label'])
@section('sub', $res['kelompok'])
@section('kelas-body', 'hal-daftar')

@section('aksi')
    <form class="cari" method="get" action="{{ route($s.'.index') }}">
        <input type="search" name="q" value="{{ $cari }}" placeholder="Cari percakapan…">
        <button class="tombol tombol-halus" type="submit">Cari</button>
    </form>
    @if($canManage)
        <a class="tombol tombol-utama" href="{{ route($s.'.create') }}">+ Mulai percakapan baru</a>
    @endif
@endsection

@section('isi')
<div class="panel">
    @if($urutan->isEmpty())
        <p class="kosong">Belum ada percakapan.
            @if($canManage) Klik <b>Mulai percakapan baru</b> untuk mengirim pesan pertama.@endif
        </p>
    @else
        @foreach($urutan as $r)
            @php $m = App\Support\Tampilan::mitra($r); $akhir = App\Support\Tampilan::pesanTerakhir($r, $saya); @endphp
            <a class="chat-baris" href="{{ route($s.'.show', $r->{$r->getKeyName()}) }}">
                <span class="avatar avatar-inisial">{{ Str::of($m['lawan'])->substr(0, 1) }}</span>
                <div>
                    <b>{{ $m['lawan'] }} <small class="lesak">· {{ $m['peran'] }}</small></b>
                    <span>{{ Str::limit($akhir['teks'], 70) }}</span>
                </div>
                <span class="waktu">
                    {{ App\Support\Tampilan::tanggal($akhir['waktu']) }}
                    @if($akhir['belum'])<b class="chip chip-sorot">{{ $akhir['belum'] }} baru</b>@endif
                </span>
            </a>
        @endforeach
    @endif
</div>

<div class="paging">{{ $rows->links() }}</div>
@endsection
