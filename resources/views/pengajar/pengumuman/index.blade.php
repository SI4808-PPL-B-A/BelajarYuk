@extends('layouts.app')

@section('title', 'Pengumuman Pengajar · BelajarYuk')

@section('content')
<div class="space-y-6">
    {{-- Header Stitch --}}
    <section class="stitch-hero" style="margin-bottom:0;">
        <div>
            <span class="stitch-pil" style="margin-bottom:8px;">PBI-19 · Koordinasi Pengajar</span>
            <h1>Pengumuman &amp; Koordinasi Pengajar</h1>
            <p>Informasi kurikulum, jadwal kegiatan akademik, dan pengumuman resmi untuk dewan pengajar.</p>
        </div>
    </section>

    {{-- Pencarian Stitch --}}
    <form method="GET" action="{{ route('pengajar.pengumuman') }}" class="panel" style="margin-bottom:0; padding:16px; display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
        <div style="position:relative; flex:1; min-width:220px;">
            <i data-lucide="search" aria-hidden="true" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); width:16px; height:16px; color:var(--muted); pointer-events:none;"></i>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul atau isi pengumuman..." style="padding-left:36px;">
        </div>
        <button type="submit" class="tombol tombol-utama">Cari</button>
        @if(request()->filled('search'))
            <a href="{{ route('pengajar.pengumuman') }}" class="tombol tombol-halus">Reset</a>
        @endif
    </form>

    {{-- Daftar Kartu Pengumuman --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($pengumumanList as $item)
            <article class="panel" style="margin-bottom:0; display:flex; flex-direction:column; justify-content:space-between; gap:16px;">
                <div>
                    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-bottom:12px;">
                        <span class="stitch-pil {{ $item->peran_sasaran === 'pengajar' ? 'stitch-pil-gelap' : '' }}">
                            {{ $item->peran_sasaran === 'semua' ? 'Semua Pengguna' : 'Khusus Pengajar' }}
                        </span>
                        <span style="font-size:12px; color:var(--muted); font-variant-numeric:tabular-nums;">
                            {{ $item->tanggal_tayang ? $item->tanggal_tayang->format('d M Y, H:i') : '' }}
                        </span>
                    </div>

                    <h2 style="font-family:'Plus Jakarta Sans',sans-serif; font-size:17px; font-weight:700; color:var(--ink); margin:0 0 8px;">
                        {{ $item->judul }}
                    </h2>
                    <p style="font-size:14px; color:var(--muted); margin:0; line-height:1.6; white-space:pre-line;">{{ $item->isi }}</p>
                </div>

                <div style="padding-top:12px; border-top:1px solid var(--garis); display:flex; align-items:center; justify-content:space-between; font-size:12.5px; color:var(--muted);">
                    <span>Diterbitkan oleh: {{ $item->pembuat ? $item->pembuat->name : 'Pengelola' }}</span>
                    <span style="color:#16a34a; font-weight:600;">● Terbit</span>
                </div>
            </article>
        @empty
            <div class="panel md:col-span-2" style="margin-bottom:0; text-align:center; padding:40px 24px; color:var(--muted);">
                Tidak ada pengumuman untuk pengajar saat ini.
            </div>
        @endforelse
    </div>

    @if($pengumumanList->hasPages())
        <div>
            {{ $pengumumanList->links() }}
        </div>
    @endif
</div>
@endsection
