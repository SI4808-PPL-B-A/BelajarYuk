@extends('layouts.app')

@section('title', ($res['pbi'] ?? 'PBI-17') . ' — ' . ($res['label'] ?? 'Percakapan Pribadi'))

@section('content')
@php
    $s = $res['route_prefix'] ?? $res['slug'];
    $user = auth()->user();
    $rows->getCollection()->loadMissing(['siswa.pengguna', 'pengajar.pengguna', 'pesan']);

    $daftarPengajar = collect();
    $terbukaPerPengajar = collect();
    if ($user && $user->isSiswa()) {
        $siswaId = optional($user->siswa)->id_siswa;
        $daftarPengajar = \App\Models\Pengajar::with('pengguna')
            ->get()
            ->sortBy(fn ($p) => strtolower($p->pengguna?->nama ?? ''));
        if ($siswaId) {
            $terbukaPerPengajar = \App\Models\PercakapanPribadi::where('id_siswa', $siswaId)
                ->where('status', 'terbuka')
                ->pluck('id_percakapan', 'id_pengajar');
        }
    }
@endphp

<div style="display:flex; flex-direction:column; gap:1.25rem;">
    {{-- Header --}}
    <div style="display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:1rem;">
        <div>
            <h1 style="margin:0; font-size:1.5rem; font-weight:800;">
                {{ $res['pbi'] ?? 'PBI-17' }} — {{ $res['label'] ?? 'Percakapan Pribadi' }}
            </h1>
            <p style="margin:0.25rem 0 0; font-size:0.85rem; color:#555;">
                {{ $res['pbi'] ?? 'PBI-17' }} &middot; {{ $res['kelompok'] ?? 'Interaksi dan Konsultasi' }} ({{ $res['pbi'] ?? 'PBI-17' }}) &middot; Penanggung Jawab: {{ $res['pic'] ?? 'Ahmad Dzakki Nafiis Naaaifah' }} (Sprint 2)
            </p>
            <div style="display:flex; flex-wrap:wrap; gap:0.5rem; margin-top:0.75rem; align-items:center;">
                <span style="background:#fef3c7; border:1.5px solid #111; border-radius:8px; padding:0.3rem 0.75rem; font-size:0.8rem; color:#111;">
                    Modul: <strong>{{ $res['kelompok'] ?? 'Interaksi dan Konsultasi' }} ({{ $res['pbi'] ?? 'PBI-17' }})</strong> &middot; PIC: <strong>{{ $res['pic'] ?? 'Ahmad Dzakki Nafiis Naaaifah' }}</strong>
                </span>
                <span style="background:#fff; border:1.5px solid #111; border-radius:8px; padding:0.3rem 0.75rem; font-size:0.8rem; color:#111;">
                    Menampilkan <strong>{{ $rows->count() }}</strong> percakapan
                </span>
                @if($canManage)
                    <span style="background:#dcfce7; border:1.5px solid #111; border-radius:8px; padding:0.3rem 0.75rem; font-size:0.8rem; font-weight:700; color:#14532d;">
                        Peran Anda dapat mengubah data
                    </span>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route($s . '.index') }}" style="display:flex; gap:0.5rem; align-items:center;">
            <input type="text"
                   name="q"
                   value="{{ $cari ?? '' }}"
                   placeholder="Cari percakapan pribadi..."
                   style="border:2px solid #111; border-radius:8px; padding:0.45rem 0.75rem; font-size:0.875rem; background:#fff;">
            <button type="submit"
                    style="border:2px solid #111; border-radius:8px; padding:0.45rem 0.9rem; font-weight:700; background:#fff; cursor:pointer;">
                Cari
            </button>
            @if($canManage && ((auth()->user()?->peran ?? auth()->user()?->role) === 'siswa'))
                <a href="{{ route($s . '.create') }}"
                   style="border:2px solid #111; border-radius:8px; padding:0.45rem 0.9rem; font-weight:700; background:#111; color:#fff; text-decoration:none; white-space:nowrap;">
                    + Percakapan Baru
                </a>
            @endif
        </form>
    </div>

    {{-- Panel Mulai Chat Cepat (Khusus Siswa) --}}
    @if($user && $user->isSiswa() && $daftarPengajar->isNotEmpty())
        <div style="background:#fff; border:2px solid #111; border-radius:12px; padding:1rem 1.25rem; box-shadow:4px 4px 0 #111;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.75rem;">
                <div>
                    <h2 style="margin:0; font-size:1rem; font-weight:800;">Mulai Chat dengan Pengajar</h2>
                    <p style="margin:0.15rem 0 0; font-size:0.8rem; color:#555;">
                        Pilih pengajar untuk langsung membuka ruang percakapan pribadi 1-on-1.
                    </p>
                </div>
                <span style="font-size:0.75rem; font-weight:700; background:#f3f4f6; border:1.5px solid #111; border-radius:999px; padding:0.2rem 0.65rem;">
                    {{ $daftarPengajar->count() }} Pengajar
                </span>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(230px, 1fr)); gap:0.75rem;">
                @foreach($daftarPengajar as $pengajar)
                    @php
                        $namaPengajar = $pengajar->pengguna?->nama ?? ('Pengajar #' . $pengajar->id_pengajar);
                        $inisial = strtoupper(mb_substr($namaPengajar, 0, 1));
                        $idTerbuka = $terbukaPerPengajar->get($pengajar->id_pengajar);
                    @endphp
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem; border:1.5px solid #111; border-radius:10px; padding:0.65rem 0.85rem; background:#fafafa;">
                        <div style="display:flex; align-items:center; gap:0.6rem; min-width:0;">
                            <div style="width:36px; height:36px; border-radius:50%; background:#111; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:0.9rem; flex-shrink:0;">
                                {{ $inisial }}
                            </div>
                            <div style="min-width:0;">
                                <div style="font-weight:700; font-size:0.875rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    {{ $namaPengajar }}
                                </div>
                                <div style="font-size:0.75rem; color:#555;">
                                    {{ $pengajar->pendidikan_terakhir ?: 'Pengajar' }}
                                </div>
                            </div>
                        </div>

                        @if($idTerbuka)
                            <a href="{{ route($s . '.show', $idTerbuka) }}"
                               style="border:1.5px solid #111; border-radius:8px; padding:0.35rem 0.65rem; font-size:0.78rem; font-weight:700; background:#dcfce7; color:#111; text-decoration:none; white-space:nowrap;">
                                Lanjutkan
                            </a>
                        @else
                            <form method="POST" action="{{ route($s . '.store') }}" style="margin:0;">
                                @csrf
                                <input type="hidden" name="id_pengajar" value="{{ $pengajar->id_pengajar }}">
                                <input type="hidden" name="status" value="terbuka">
                                <button type="submit"
                                        style="border:1.5px solid #111; border-radius:8px; padding:0.35rem 0.65rem; font-size:0.78rem; font-weight:700; background:#111; color:#fff; cursor:pointer; white-space:nowrap;">
                                    Chat
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Daftar Percakapan --}}
    <div style="background:#fff; border:2px solid #111; border-radius:12px; padding:1rem 1.25rem; box-shadow:4px 4px 0 #111;">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.85rem;">
            <h2 style="margin:0; font-size:1rem; font-weight:800;">Daftar Percakapan Anda</h2>
            <span style="font-size:0.78rem; font-weight:700; color:#444;">
                {{ $rows->total() }} percakapan
            </span>
        </div>

        @forelse($rows as $row)
            @php
                $mitra = \App\Support\Tampilan::mitra($row);
                $info = \App\Support\Tampilan::pesanTerakhir($row, (int) $saya);
                $terbuka = ($row->status ?? 'terbuka') === 'terbuka';
                $inisial = strtoupper(mb_substr($mitra['lawan'], 0, 1));
            @endphp
            <a href="{{ route($s . '.show', $row->getKey()) }}"
               style="display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:0.85rem 1rem; margin-bottom:0.65rem; border:1.5px solid #111; border-radius:10px; text-decoration:none; color:#111; background:{{ $info['belum'] > 0 ? '#fefce8' : '#fff' }};">
                <div style="display:flex; align-items:center; gap:0.85rem; min-width:0; flex:1;">
                    <div style="width:42px; height:42px; border-radius:50%; background:{{ $terbuka ? '#111' : '#6b7280' }}; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:1rem; flex-shrink:0;">
                        {{ $inisial }}
                    </div>
                    <div style="min-width:0; flex:1;">
                        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.45rem;">
                            <span style="font-weight:800; font-size:0.95rem;">{{ $mitra['lawan'] }}</span>
                            <span style="font-size:0.7rem; font-weight:700; padding:0.1rem 0.45rem; border:1px solid #111; border-radius:999px; background:#f3f4f6;">
                                {{ $mitra['peran'] }}
                            </span>
                            <span style="font-size:0.7rem; font-weight:700; padding:0.1rem 0.45rem; border:1px solid #111; border-radius:999px; background:{{ $terbuka ? '#dcfce7' : '#e5e7eb' }};">
                                {{ $terbuka ? 'Terbuka' : 'Tertutup' }}
                            </span>
                        </div>
                        <div style="margin-top:0.25rem; font-size:0.85rem; color:#444; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            {{ \Illuminate\Support\Str::limit($info['teks'], 95) }}
                        </div>
                    </div>
                </div>

                <div style="display:flex; flex-direction:column; align-items:flex-end; gap:0.35rem; flex-shrink:0;">
                    <span style="font-size:0.75rem; color:#666;">
                        {{ $info['waktu'] ? \Illuminate\Support\Carbon::parse($info['waktu'])->translatedFormat('d M Y H:i') : '—' }}
                    </span>
                    <div style="display:flex; align-items:center; gap:0.4rem;">
                        @if($info['belum'] > 0)
                            <span style="font-size:0.72rem; font-weight:800; background:#111; color:#fff; border-radius:999px; padding:0.15rem 0.55rem;">
                                {{ $info['belum'] }} baru
                            </span>
                        @endif
                        <span style="font-size:0.8rem; font-weight:700; border:1.5px solid #111; border-radius:8px; padding:0.25rem 0.65rem; background:#fff;">
                            Buka Chat →
                        </span>
                    </div>
                </div>
            </a>
        @empty
            <div style="padding:1.5rem; text-align:center; border:1.5px dashed #999; border-radius:10px; color:#555; font-size:0.9rem;">
                Belum ada percakapan pribadi.
                @if($user && $user->isSiswa())
                    Klik tombol <b>Chat</b> pada salah satu pengajar di atas untuk memulai konsultasi.
                @endif
            </div>
        @endforelse

     @if($rows->hasPages())
            <div style="margin-top:1rem;">
                {{ $rows->links() }}
            </div>
       @endif
    </div>
</div>
@endsection
