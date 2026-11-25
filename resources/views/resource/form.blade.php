@extends('layouts.app')

@php
    $s = $res['route_prefix'] ?? $res['slug'];
    $baru = is_null($row);
    $adaBerkas = collect($medan ?? $res['fields'])->contains(fn ($f) => ($f['type'] ?? '') === 'file');
@endphp

@section('judul', ($baru ? 'Tambah ' : 'Ubah ') . $res['satu'] . (!empty($res['pbi']) ? ' (' . $res['pbi'] . ')' : ''))
@section('sub', $res['kelompok'].(!empty($res['cakupan_modul']) ? ' ('.$res['cakupan_modul'].')' : '').(!empty($res['pic']) ? ' · Penanggung Jawab: '.$res['pic'].' (Sprint 1)' : ''))
@section('kelas-body', 'hal-form')

@section('navigasi')
    <a class="kembali" href="{{ $baru ? route($s.'.index') : route($s.'.show', $row->{$row->getKeyName()}) }}">
        ← {{ $baru ? 'Kembali ke daftar ' . strtolower($res['label']) : 'Kembali ke detail ' . strtolower($res['satu']) }}
    </a>
@endsection

@section('isi')
<div class="form-kemasan">
    <form class="panel panel-form" method="post" enctype="multipart/form-data"
          action="{{ $baru ? route($s.'.store') : route($s.'.update', $row->{$row->getKeyName()}) }}">
        @csrf
        <input type="hidden" name="_resource" value="1">
        @unless($baru) @method('PUT') @endunless

        <div class="form-kepala">
            <h3>{{ $baru ? 'Data baru' : 'Perbarui data' }}</h3>
            <p class="lesak">Kolom bertanda <b class="wajib">*</b> wajib diisi. Isian yang dibiarkan kosong
                akan disimpan sebagai kosong, jadi lengkapi seluruh kolom yang diperlukan.
                @if($adaBerkas) Ukuran berkas maksimal 20 MB.@endif
            </p>
        </div>

        @if ($petunjuk ?? null)
            <div class="form-petunjuk">{!! $petunjuk !!}</div>
        @endif

        <div class="form-grid" data-metode-peta='{{ json_encode($metodePeta ?? []) }}'>
            @foreach($medan as $f)
                @include('resource._medan', ['f' => $f, 'opsi' => $opsi, 'row' => $row])
            @endforeach
        </div>

        <div class="form-kaki">
            <button class="tombol tombol-utama" type="submit">Simpan</button>
            <a class="tombol tombol-halus" href="{{ $baru ? route($s.'.index') : route($s.'.show', $row->{$row->getKeyName()}) }}">Batal</a>
        </div>
    </form>
</div>
@endsection
