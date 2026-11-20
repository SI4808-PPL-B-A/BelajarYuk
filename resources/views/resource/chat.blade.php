@extends('layouts.app')

@php
    $s = $res['slug'];
    $id = $row->{$row->getKeyName()};
@endphp

@section('judul', 'Percakapan dengan ' . $mitra['lawan'])
@section('sub', $res['label'])
@section('kelas-body', 'hal-chat')

@section('navigasi')
    <a class="kembali" href="{{ route($s.'.index') }}">← Kembali ke daftar {{ strtolower($res['label']) }}</a>
@endsection

@section('isi')
<div class="chat-kemasan panel">
    <div class="chat-kepala">
        <span class="avatar avatar-inisial">{{ Str::of($mitra['lawan'])->substr(0, 1) }}</span>
        <div>
            <b>{{ $mitra['lawan'] }}</b>
            <small>{{ $mitra['peran'] }} · percakapan dibuka {{ App\Support\Tampilan::tanggal($row->terbuka_pada) }}</small>
        </div>
    </div>

    <div class="chat-riwayat" id="chat-riwayat">
        @if($anak->isEmpty())
            <p class="kosong">Belum ada pesan. Kirim pesan pertama untuk memulai.</p>
        @else
            @php $hariLalu = null; @endphp
            @foreach($anak as $m)
                @php
                    $waktu = $m->waktu_kirim ?? $m->created_at;
                    $hari = App\Support\Tampilan::tanggal($waktu, true, false);
                    $milikSaya = (int) $m->id_pengguna_pengirim === (int) $saya;
                @endphp
                @if($hari !== $hariLalu)
                    <div class="chat-hari">{{ $hari }}</div>
                    @php $hariLalu = $hari; @endphp
                @endif
                <div class="gelembung {{ $milikSaya ? 'gelembung-saya' : 'gelembung-lawan' }}">
                    <p>{{ $m->isi }}</p>
                    <small>
                        {{ Str::afterLast((string) App\Support\Tampilan::tanggal($waktu), ' ') }}
                        @if($milikSaya && $m->dibaca_pada)<b class="dibaca">dibaca</b>@endif
                    </small>
                </div>
            @endforeach
        @endif
    </div>

    @if($canManage)
        <form class="chat-composer" method="post" action="{{ route($s.'.anak.store', $id) }}">
            @csrf
            <input type="hidden" name="id_pengguna_pengirim" value="{{ $saya }}">
            <textarea name="isi" rows="2" required placeholder="Tulis pesan…">{{ old('isi') }}</textarea>
            <button class="tombol tombol-utama" type="submit">Kirim</button>
        </form>
        @error('isi')<em class="salah">{{ $message }}</em>@enderror
    @else
        <p class="lesak chat-baca">Percakapan ini hanya dapat dibaca dari akun Anda.</p>
    @endif
</div>
@endsection

@push('skrip')
<script>
    // Riwayat dibuka pada pesan terakhir, seperti aplikasi pesan pada umumnya.
    const riwayat = document.getElementById('chat-riwayat');
    if (riwayat) { riwayat.scrollTop = riwayat.scrollHeight; }
</script>
@endpush
