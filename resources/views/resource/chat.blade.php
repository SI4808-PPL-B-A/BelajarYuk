@extends('layouts.app')

@section('title', 'Chat dengan ' . ($mitra['lawan'] ?? 'Rekan Bicara'))

@section('content')
@php
    $s = $res['route_prefix'] ?? $res['slug'];
    $slug = $res['slug'] ?? 'percakapan';
    $pk = $row->getKey();
    $terbuka = ($row->status ?? 'terbuka') === 'terbuka';
    $inisial = strtoupper(mb_substr($mitra['lawan'] ?? 'R', 0, 1));
    $pengirimMap = \App\Models\Pengguna::whereIn(
        'id_pengguna',
        $anak->pluck('id_pengguna_pengirim')->filter()->unique()->values()
    )->pluck('nama', 'id_pengguna');
@endphp

<div style="display:flex; flex-direction:column; gap:1rem; max-width:920px; margin:0 auto;">
    {{-- Navigasi Kembali --}}
    <div>
        <a href="{{ route($s . '.index') }}"
           style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.875rem; font-weight:700; color:#111; text-decoration:none; border-bottom:2px solid #111; padding-bottom:2px;">
            ← Kembali ke Daftar Percakapan
        </a>
    </div>

    {{-- Header Ruang Chat --}}
    <div style="background:#fff; border:2px solid #111; border-radius:12px; padding:1rem 1.25rem; box-shadow:4px 4px 0 #111; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem;">
        <div style="display:flex; align-items:center; gap:0.85rem;">
            <div style="width:46px; height:46px; border-radius:50%; background:{{ $terbuka ? '#111' : '#6b7280' }}; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:1.1rem; flex-shrink:0;">
                {{ $inisial }}
            </div>
            <div>
                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.45rem;">
                    <h1 style="margin:0; font-size:1.15rem; font-weight:800;">{{ $mitra['lawan'] ?? 'Rekan Bicara' }}</h1>
                    <span style="font-size:0.72rem; font-weight:700; padding:0.15rem 0.5rem; border:1.5px solid #111; border-radius:999px; background:#f3f4f6;">
                        {{ $mitra['peran'] ?? 'Peserta' }}
                    </span>
                    <span style="font-size:0.72rem; font-weight:700; padding:0.15rem 0.5rem; border:1.5px solid #111; border-radius:999px; background:{{ $terbuka ? '#dcfce7' : '#e5e7eb' }};">
                        {{ $terbuka ? 'Terbuka' : 'Tertutup' }}
                    </span>
                </div>
                <p style="margin:0.2rem 0 0; font-size:0.78rem; color:#555;">
                    Percakapan Pribadi 1-on-1 · Dibuka {{ $row->terbuka_pada ? \Illuminate\Support\Carbon::parse($row->terbuka_pada)->translatedFormat('d M Y H:i') : '—' }}
                </p>
            </div>
        </div>

        @if($canManage)
            <div style="display:flex; flex-wrap:wrap; gap:0.5rem; align-items:center;">
                <form method="POST" action="{{ url('/' . $slug . '/' . $pk) }}" style="margin:0;">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $terbuka ? 'tertutup' : 'terbuka' }}">
                    <button type="submit"
                            style="border:1.5px solid #111; border-radius:8px; padding:0.4rem 0.75rem; font-size:0.8rem; font-weight:700; background:#fff; color:#111; cursor:pointer;">
                        {{ $terbuka ? 'Tutup Percakapan' : 'Buka Kembali' }}
                    </button>
                </form>

                <form method="POST" action="{{ route($s . '.destroy', $pk) }}"
                      onsubmit="return confirm('Hapus percakapan ini beserta seluruh pesannya secara permanen?')"
                      style="margin:0;">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            style="border:1.5px solid #dc2626; border-radius:8px; padding:0.4rem 0.75rem; font-size:0.8rem; font-weight:700; background:#fff; color:#dc2626; cursor:pointer;">
                        Hapus Percakapan
                    </button>
                </form>
            </div>
        @endif
    </div>

    {{-- Area Bubble Pesan --}}
    <div id="ruang-pesan"
         style="background:#f9fafb; border:2px solid #111; border-radius:12px; padding:1.25rem; min-height:340px; max-height:520px; overflow-y:auto; display:flex; flex-direction:column; gap:0.85rem; box-shadow:4px 4px 0 #111;">
        @forelse($anak as $pesan)
            @php
                $milikSaya = (int) $pesan->id_pengguna_pengirim === (int) $saya;
                $namaPengirim = $milikSaya
                    ? 'Anda'
                    : ($pengirimMap[$pesan->id_pengguna_pengirim] ?? ($mitra['lawan'] ?? 'Pengirim'));
                $waktuKirim = $pesan->waktu_kirim
                    ? \Illuminate\Support\Carbon::parse($pesan->waktu_kirim)->translatedFormat('d M Y H:i')
                    : '';
                $waktuBaca = $pesan->dibaca_pada
                    ? \Illuminate\Support\Carbon::parse($pesan->dibaca_pada)->translatedFormat('H:i')
                    : null;
            @endphp

            <div style="display:flex; flex-direction:column; align-items:{{ $milikSaya ? 'flex-end' : 'flex-start' }};">
                <span style="font-size:0.72rem; font-weight:700; color:#555; margin-bottom:0.2rem; padding:0 0.25rem;">
                    {{ $namaPengirim }}
                </span>

                <div style="max-width:78%; padding:0.75rem 1rem; border-radius:12px; border:2px solid #111; background:{{ $milikSaya ? '#111' : '#fff' }}; color:{{ $milikSaya ? '#fff' : '#111' }}; box-shadow:2px 2px 0 {{ $milikSaya ? '#555' : '#111' }};">
                    <div style="font-size:0.92rem; line-height:1.5; white-space:pre-line; word-break:break-word;">{{ $pesan->isi }}</div>

                    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:flex-end; gap:0.5rem; margin-top:0.45rem; font-size:0.72rem; color:{{ $milikSaya ? '#d1d5db' : '#666' }};">
                        <span>{{ $waktuKirim }}</span>

                        @if($milikSaya)
                            @if($waktuBaca)
                                <span style="font-weight:700; color:#86efac;">✓✓ Dibaca {{ $waktuBaca }}</span>
                            @else
                                <span>✓ Terkirim</span>
                            @endif

                            @if($canManage)
                                <form method="POST"
                                      action="{{ url('/' . $slug . '/' . $pk . '/anak/' . $pesan->getKey()) }}"
                                      onsubmit="return confirm('Tarik / hapus pesan ini?')"
                                      style="margin:0; display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            style="background:transparent; border:none; padding:0; font-size:0.72rem; font-weight:700; color:#fca5a5; cursor:pointer; text-decoration:underline;">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div style="margin:auto; text-align:center; color:#555; padding:2rem 1rem;">
                <p style="margin:0; font-weight:700; font-size:0.95rem;">Belum ada pesan di percakapan ini.</p>
                <p style="margin:0.35rem 0 0; font-size:0.83rem;">
                    Tulis pesan pertama di bawah untuk memulai konsultasi pribadi dengan {{ $mitra['lawan'] ?? 'rekan bicara' }}.
                </p>
            </div>
        @endforelse
    </div>

    {{-- Kotak Kirim Pesan --}}
    <div style="background:#fff; border:2px solid #111; border-radius:12px; padding:1rem 1.25rem; box-shadow:4px 4px 0 #111;">
        @if($canManage && $terbuka)
            <form method="POST" action="{{ url('/' . $slug . '/' . $pk . '/anak') }}" style="display:flex; flex-direction:column; gap:0.75rem; margin:0;">
                @csrf
                <label for="isi-pesan" style="font-size:0.85rem; font-weight:800;">
                    Kirim Pesan Pribadi
                </label>
                <textarea id="isi-pesan"
                          name="isi"
                          rows="3"
                          required
                          placeholder="Tulis pesan untuk {{ $mitra['lawan'] ?? 'lawan bicara' }}..."
                          style="width:100%; box-sizing:border-box; border:2px solid #111; border-radius:8px; padding:0.65rem 0.85rem; font-size:0.9rem; resize:vertical;">{{ old('isi') }}</textarea>
                <div style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem;">
                    <span style="font-size:0.76rem; color:#555;">
                        Pesan bersifat privat dan hanya dapat dibaca oleh Anda dan {{ $mitra['lawan'] ?? 'peserta terkait' }}.
                    </span>
                    <button type="submit"
                            style="border:2px solid #111; border-radius:8px; padding:0.55rem 1.25rem; font-weight:800; font-size:0.875rem; background:#111; color:#fff; cursor:pointer; white-space:nowrap;">
                        Kirim Pesan →
                    </button>
                </div>
            </form>
        @elseif(!$terbuka)
            <div style="text-align:center; padding:0.5rem; color:#555; font-size:0.875rem; font-weight:600;">
                Percakapan ini berstatus <b>Tertutup</b>. Klik tombol <b>Buka Kembali</b> di atas jika ingin mengirim pesan lagi.
            </div>
        @else
            <div style="text-align:center; padding:0.5rem; color:#555; font-size:0.875rem;">
                Anda melihat percakapan ini dalam mode baca saja.
            </div>
        @endif
    </div>
</div>

<script>
    (function () {
        var box = document.getElementById('ruang-pesan');
        if (box) { box.scrollTop = box.scrollHeight; }
    })();
</script>
@endsection
