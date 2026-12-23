@extends('layouts.app')

@section('title', 'Moderasi Testimoni & Umpan Balik · BelajarYuk')

@section('content')
<div class="space-y-6">
    {{-- Header Stitch --}}
    <section class="stitch-hero" style="margin-bottom:0;">
        <div>
            <span class="stitch-pil" style="margin-bottom:8px;">PBI-21 (BA-16) · Moderasi Ulasan</span>
            <h1>Moderasi Testimoni &amp; Umpan Balik</h1>
            <p>Tinjau ulasan dan rating dari siswa, setujui testimoni yang layak tayang, atau tolak dan hapus ulasan yang melanggar ketentuan.</p>
        </div>
    </section>

    {{-- Statistik KPI Stitch --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="panel" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em;">Total Ulasan</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:var(--ink); margin-top:6px;">{{ $statistik['total'] }}</div>
        </div>
        <div class="panel" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:#d97706; text-transform:uppercase; letter-spacing:0.04em;">Menunggu</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:#d97706; margin-top:6px;">{{ $statistik['menunggu'] }}</div>
        </div>
        <div class="panel" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:#16a34a; text-transform:uppercase; letter-spacing:0.04em;">Disetujui</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:#16a34a; margin-top:6px;">{{ $statistik['disetujui'] }}</div>
        </div>
        <div class="panel" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:#dc2626; text-transform:uppercase; letter-spacing:0.04em;">Ditolak</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:#dc2626; margin-top:6px;">{{ $statistik['ditolak'] }}</div>
        </div>
        <div class="panel col-span-2 md:col-span-1" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em;">Rata-rata Rating</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:var(--ink); margin-top:6px;">
                {{ $statistik['rata_rating'] }} <span style="font-size:14px; color:#d97706;">/ 5 ★</span>
            </div>
        </div>
    </div>

    {{-- Filter Bar Stitch --}}
    <form method="GET" action="{{ route('admin.testimoni.index') }}" class="panel" style="margin-bottom:0; padding:16px; display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
        <div style="position:relative; flex:1; min-width:220px;">
            <i data-lucide="search" aria-hidden="true" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); width:16px; height:16px; color:var(--muted); pointer-events:none;"></i>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama pengirim, email, atau ulasan..." style="padding-left:36px;">
        </div>
        <select name="status" aria-label="Filter Status" style="max-width:170px;">
            <option value="">Semua Status</option>
            <option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu</option>
            <option value="disetujui" @selected(request('status') === 'disetujui')>Disetujui</option>
            <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
        </select>
        <select name="rating" aria-label="Filter Rating" style="max-width:160px;">
            <option value="">Semua Rating</option>
            @for($r = 5; $r >= 1; $r--)
                <option value="{{ $r }}" @selected((string) request('rating') === (string) $r)>{{ $r }} Bintang</option>
            @endfor
        </select>
        <button type="submit" class="tombol tombol-utama">Filter</button>
        @if(request()->filled('q') || request()->filled('status') || request()->filled('rating'))
            <a href="{{ route('admin.testimoni.index') }}" class="tombol tombol-halus">Reset</a>
        @endif
    </form>

    {{-- Tabel Moderasi Testimoni --}}
    <div class="panel" style="margin-bottom:0; padding:0; overflow:hidden;">
        <div style="overflow-x:auto;">
            <table class="tabel" style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid var(--garis); background:var(--surface-subtle);">
                        <th style="padding:14px 18px; text-align:left; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Pengirim</th>
                        <th style="padding:14px 18px; text-align:left; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Rating</th>
                        <th style="padding:14px 18px; text-align:left; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Ulasan</th>
                        <th style="padding:14px 18px; text-align:left; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Status</th>
                        <th style="padding:14px 18px; text-align:right; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Aksi Moderasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($testimoniList as $item)
                        @php
                            $badgeStyle = match($item->status_moderasi) {
                                'disetujui' => 'background:rgba(22,163,74,0.14); color:#16a34a; border:1px solid rgba(22,163,74,0.35);',
                                'ditolak'   => 'background:rgba(220,38,38,0.14); color:#dc2626; border:1px solid rgba(220,38,38,0.35);',
                                default     => 'background:rgba(217,119,6,0.14); color:#d97706; border:1px solid rgba(217,119,6,0.35);',
                            };
                        @endphp
                        <tr style="border-bottom:1px solid var(--garis);">
                            <td style="padding:14px 18px; vertical-align:top; white-space:nowrap;">
                                <div style="font-weight:600; color:var(--ink); font-size:14px;">{{ $item->pengguna?->nama ?? 'Pengguna' }}</div>
                                <div style="font-size:12px; color:var(--muted); margin-top:2px;">{{ $item->pengguna?->email ?? '-' }}</div>
                            </td>
                            <td style="padding:14px 18px; vertical-align:top; white-space:nowrap;">
                                <span style="display:inline-flex; align-items:center; padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; background:rgba(217,119,6,0.14); color:#d97706; border:1px solid rgba(217,119,6,0.35);">
                                    {{ $item->rating ?? '-' }} / 5 ★
                                </span>
                            </td>
                            <td style="padding:14px 18px; vertical-align:top; max-width:440px;">
                                <p style="margin:0; font-size:13.5px; color:var(--ink); line-height:1.55; white-space:pre-line;">{{ $item->ulasan }}</p>
                                @if($item->tayang_pada)
                                    <div style="font-size:11.5px; color:var(--muted); margin-top:6px;">
                                        Tayang: {{ $item->tayang_pada->format('d M Y H:i') }}
                                    </div>
                                @endif
                            </td>
                            <td style="padding:14px 18px; vertical-align:top; white-space:nowrap;">
                                <span style="display:inline-flex; align-items:center; padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; text-transform:capitalize; {{ $badgeStyle }}">
                                    {{ $item->status_moderasi }}
                                </span>
                            </td>
                            <td style="padding:14px 18px; vertical-align:top; text-align:right; white-space:nowrap;">
                                <div style="display:inline-flex; flex-wrap:wrap; justify-content:flex-end; gap:6px;">
                                    @if($item->status_moderasi !== 'disetujui')
                                        <form method="POST" action="{{ route('admin.testimoni.moderate', $item) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status_moderasi" value="disetujui">
                                            <button type="submit" class="tombol tombol-utama tombol-kecil">Setujui</button>
                                        </form>
                                    @endif

                                    @if($item->status_moderasi !== 'ditolak')
                                        <form method="POST" action="{{ route('admin.testimoni.moderate', $item) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status_moderasi" value="ditolak">
                                            <button type="submit" class="tombol tombol-halus tombol-kecil">Tolak</button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('admin.testimoni.destroy', $item) }}" style="margin:0;" onsubmit="return confirm('Yakin ingin menghapus testimoni ini secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tombol tombol-bahaya tombol-kecil">Hapus Permanen</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:36px 18px; text-align:center; color:var(--muted);">
                                Belum ada testimoni atau umpan balik yang masuk.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($testimoniList->hasPages())
            <div style="padding:14px 18px; border-top:1px solid var(--garis);">
                {{ $testimoniList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
