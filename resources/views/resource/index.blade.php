@extends('layouts.app')

@php
    $s = $res['route_prefix'] ?? $res['slug'];
    $kolom = App\Support\Tampilan::kolomDaftar($res);
@endphp

@section('judul', $res['label'])
@section('sub', $res['kelompok'])
@section('kelas-body', 'hal-daftar')

@section('aksi')
    <form class="cari" method="get" action="{{ route($s.'.index') }}">
        <input type="search" name="q" value="{{ $cari }}" placeholder="Cari pada daftar ini…">
        <button class="tombol tombol-halus" type="submit">Cari</button>
    </form>
    @if($canManage)
        <a class="tombol tombol-utama" href="{{ route($s.'.create') }}">+ Tambah {{ $res['satu'] }}</a>
    @endif
@endsection

@section('isi')
<div class="baris-aksi">
    <span class="chip">Menampilkan <b>{{ $rows->total() }}</b> baris</span>
    @if($cari !== '')<span class="chip chip-sorot">Kata kunci: “{{ $cari }}” · <a href="{{ route($s.'.index') }}">bersihkan</a></span>@endif
    @if($canManage)
        <span class="chip chip-hijau">Peran Anda dapat mengubah data</span>
    @else
        <span class="chip chip-abu">Peran Anda hanya dapat melihat</span>
    @endif
</div>

<div class="panel panel-tabel">
    @if($rows->isEmpty())
        <p class="kosong">Belum ada data pada modul ini.
            @if($canManage) Klik <b>Tambah {{ $res['satu'] }}</b> untuk mengisi data pertama.@endif
        </p>
    @else
        <table>
            <thead>
                <tr>
                    @foreach($kolom as $c)
                        <th>{{ App\Support\Tampilan::label($c) }}</th>
                    @endforeach
                    <th class="kanan">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @foreach($rows as $baris)
                @php $id = $baris->{$baris->getKeyName()}; @endphp
                <tr>
                    @foreach($kolom as $c)
                        <td>
                            @if(str_contains($c, '.'))
                                <span class="relasi">{{ App\Support\Tampilan::nilai($baris, $c) }}</span>
                            @else
                                {{ App\Support\Tampilan::pilihan($res, $c, App\Support\Tampilan::nilai($baris, $c)) }}
                                @if($url = App\Support\Tampilan::urlBerkas($baris, $c))
                                    <a class="berkas-tautan" href="{{ $url }}" target="_blank" rel="noopener">Berkas</a>
                                @endif
                            @endif
                        </td>
                    @endforeach
                    <td class="kanan aksi-baris">
                        <a class="tautan-aksi" href="{{ route($s.'.show', $id) }}">Lihat</a>
                        @if($canManage)
                            <a class="tautan-aksi" href="{{ route($s.'.edit', $id) }}">Ubah</a>
                            <form method="post" action="{{ route($s.'.destroy', $id) }}"
                                  data-konfirmasi="Hapus {{ $res['satu'] }} ini?">
                                @csrf @method('DELETE')
                                <button class="tautan-aksi tautan-bahaya" type="submit">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>

<div class="paging">{{ $rows->links() }}</div>
@endsection
