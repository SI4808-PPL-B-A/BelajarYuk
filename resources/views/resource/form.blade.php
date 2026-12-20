@extends('layouts.app')

@php
    $s = $res['route_prefix'] ?? $res['slug'];
    $baru = is_null($row);
    $formPengajar = ($res['slug'] ?? '') === 'pengajar';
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

        @unless($baru)
            @method('PUT')
        @endunless

        <div class="form-kepala">
            <h3>
                @if($formPengajar)
                    {{ $baru ? 'Tambah Pengajar Baru' : 'Perbarui Profil Pengajar' }}
                @else
                    {{ $baru ? 'Data baru' : 'Perbarui data' }}
                @endif
            </h3>

            @if($formPengajar)
                <p class="lesak">
                    Lengkapi informasi profil pengajar.
                    Kolom bertanda <b class="wajib">*</b> wajib diisi.
                </p>
            @else
                <p class="lesak">
                    Kolom bertanda <b class="wajib">*</b> wajib diisi.
                    Isian yang dibiarkan kosong akan disimpan sebagai kosong,
                    jadi lengkapi seluruh kolom yang diperlukan.

                    @if($adaBerkas)
                        Ukuran berkas maksimal 20 MB.
                    @endif
                </p>
            @endif
        </div>

        @if ($petunjuk ?? null)
            <div class="form-petunjuk">
                {!! $petunjuk !!}
            </div>
        @endif

        <div class="form-grid" data-metode-peta='{{ json_encode($metodePeta ?? []) }}'>

            @if($formPengajar)

                {{-- Nama lengkap pengajar --}}
                <div style="grid-column: 1 / -1;">
                    <label for="nama">
                        <strong>Nama lengkap</strong>
                        <b class="wajib">*</b>
                    </label>

                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        value="{{ old('nama', $row?->pengguna?->nama) }}"
                        placeholder="Masukkan nama lengkap pengajar"
                        maxlength="255"
                        required
                        style="width: 100%; box-sizing: border-box; margin-top: 8px;"
                    >

                    @error('nama')
                        <p style="color: #dc2626;">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- NIDN --}}
                @foreach($medan as $f)
                    @if(($f['name'] ?? '') === 'nidn')
                        @include('resource._medan', [
                            'f' => $f,
                            'opsi' => $opsi,
                            'row' => $row
                        ])
                    @endif
                @endforeach

                {{-- Email pengajar --}}
                <div style="grid-column: 1 / -1;">
                    <label for="email">
                        <strong>Email</strong>
                        <b class="wajib">*</b>
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $row?->pengguna?->email) }}"
                        placeholder="Masukkan email pengajar"
                        maxlength="255"
                        required
                        style="width: 100%; box-sizing: border-box; margin-top: 8px;"
                    >

                    @error('email')
                        <p style="color: #dc2626;">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Biografi dan pendidikan terakhir --}}
                @foreach($medan as $f)
                    @if(!in_array(($f['name'] ?? ''), ['id_pengguna', 'nidn'], true))
                        @include('resource._medan', [
                            'f' => $f,
                            'opsi' => $opsi,
                            'row' => $row
                        ])
                    @endif
                @endforeach

            @else

                {{-- Form asli untuk modul lainnya --}}
                @foreach($medan as $f)
                    @include('resource._medan', [
                        'f' => $f,
                        'opsi' => $opsi,
                        'row' => $row
                    ])
                @endforeach

            @endif

        </div>

        <div class="form-kaki">
            <button class="tombol tombol-utama" type="submit">
                @if($formPengajar)
                    {{ $baru ? 'Simpan Pengajar' : 'Simpan Perubahan' }}
                @else
                    Simpan
                @endif
            </button>

            <a class="tombol tombol-halus"
               href="{{ $baru ? route($s.'.index') : route($s.'.show', $row->{$row->getKeyName()}) }}">
                Batal
            </a>
        </div>
    </form>
</div>
@endsection
