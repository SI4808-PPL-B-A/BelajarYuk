@extends('layouts.app')

@section('title', 'Forum & Pengumuman · BelajarYuk')

@section('content')
@php
    $pengumumanTerbaru = \App\Models\Pengumuman::where('status', 'tayang')
        ->orderByDesc('tanggal_tayang')
        ->take(4)
        ->get();
@endphp
<div class="space-y-6">
    {{-- Header (Screen 8: Forum & Pengumuman Stitch) --}}
    <section class="stitch-hero" style="margin-bottom:0;">
        <div>
            <h1>Forum Diskusi &amp; Pengumuman</h1>
            <p>Ruang tanya jawab akademik kelas dan papan informasi resmi dari pengajar serta admin.</p>
        </div>
        <button type="button" onclick="document.getElementById('modalBuatTopik').classList.remove('hidden')" class="tombol tombol-utama">
            <i data-lucide="plus" style="width:16px;height:16px;stroke-width:1.75;" aria-hidden="true"></i>
            <span>Buat Topik Diskusi</span>
        </button>
    </section>

    @if(session('success'))
        <div class="pesan pesan-ok">{{ session('success') }}</div>
    @endif

    {{-- Filter Bar Stitch --}}
    <form method="GET" action="{{ route('forum.index') }}" class="panel" style="margin-bottom:0; padding:16px; display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
        <div style="position:relative; flex:1; min-width:220px;">
            <i data-lucide="search" aria-hidden="true" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); width:17px; height:17px; color:var(--muted); pointer-events:none;"></i>
            <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari judul diskusi atau pengumuman..." style="padding-left:38px;">
        </div>
        <select name="status" aria-label="Filter Status Topik" style="max-width:200px;">
            <option value="">Semua Status</option>
            <option value="terbuka" {{ request('status') === 'terbuka' ? 'selected' : '' }}>Terbuka</option>
            <option value="ditutup" {{ request('status') === 'ditutup' ? 'selected' : '' }}>Ditutup</option>
        </select>
        <button type="submit" class="tombol tombol-utama">Terapkan</button>
    </form>

    {{-- Two Column: Forum Topics (7 cols) & Pengumuman (5 cols) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <section class="lg:col-span-7 space-y-4">
            <h2 style="font-size:20px; font-weight:600; margin:0;">Topik Diskusi Kelas</h2>

            @forelse($daftarTopik as $topik)
                <article class="panel" style="margin-bottom:0;">
                    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span class="stitch-pil {{ $topik->status === 'terbuka' ? 'stitch-pil-gelap' : '' }}">
                                {{ ucfirst($topik->status) }}
                            </span>
                            @if($topik->balasan->where('diterima_sebagai_jawaban_utama', true)->count() > 0)
                                <span class="stitch-pil">Terjawab</span>
                            @endif
                        </div>
                        <span style="font-size:12px; color:var(--muted); font-variant-numeric:tabular-nums;">
                            {{ $topik->balasan->count() }} Balasan
                        </span>
                    </div>
                    <a href="{{ route('forum.show', $topik->id_topik_diskusi) }}" style="font-family:'Plus Jakarta Sans',sans-serif; font-size:16px; font-weight:600; color:var(--ink); display:block; margin-bottom:6px;">
                        {{ $topik->judul }}
                    </a>
                    <p style="font-size:14px; color:var(--muted); margin:0 0 10px; line-height:1.55;" class="line-clamp-2">{{ $topik->isi }}</p>
                    <span style="font-size:12px; color:var(--muted);">Oleh {{ $topik->pembuat->name ?? $topik->pembuat->nama ?? 'Pengguna' }}</span>
                </article>
            @empty
                <div class="panel" style="text-align:center; padding:36px 24px; color:var(--muted);">
                    Belum ada topik diskusi. Jadilah yang pertama membuat topik diskusi!
                </div>
            @endforelse
        </section>

        <section class="lg:col-span-5 space-y-4">
            <h2 style="font-size:20px; font-weight:600; margin:0;">Pengumuman Terbaru</h2>

            @forelse($pengumumanTerbaru as $p)
                <article class="panel" style="margin-bottom:0;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:8px;">
                        <span class="stitch-pil">{{ ucfirst($p->sasaran ?? 'Umum') }}</span>
                        <span style="font-size:12px; color:var(--muted); font-variant-numeric:tabular-nums;">
                            {{ App\Support\Tampilan::nilai($p, 'tanggal_tayang') }}
                        </span>
                    </div>
                    <a href="{{ route('pengumuman.show', $p->id_pengumuman) }}" style="font-family:'Plus Jakarta Sans',sans-serif; font-size:15.5px; font-weight:600; color:var(--ink); display:block; margin-bottom:6px;">
                        {{ $p->judul }}
                    </a>
                    <p style="font-size:13.5px; color:var(--muted); margin:0; line-height:1.55;">{{ \Illuminate\Support\Str::limit($p->isi, 140) }}</p>
                </article>
            @empty
                <div class="panel" style="text-align:center; padding:28px 20px; color:var(--muted);">
                    Belum ada pengumuman yang tayang saat ini.
                </div>
            @endforelse
        </section>
    </div>

    {{-- Modal Popup Buat Topik Diskusi Baru --}}
    <div id="modalBuatTopik" class="hidden fixed inset-0 flex items-center justify-center p-4 z-50" style="background:rgba(9,9,11,0.4);">
        <div class="bg-surface border border-outline rounded-lg max-w-lg w-full p-6" style="box-shadow:0 10px 15px -3px rgba(0,0,0,0.08),0 4px 6px -2px rgba(0,0,0,0.04);">
            <div style="display:flex; align-items:center; justify-content:space-between; padding-bottom:14px; border-bottom:1px solid var(--garis); margin-bottom:18px;">
                <h3 style="margin:0; font-size:18px; font-weight:600;">Buat Topik Diskusi Baru</h3>
                <button type="button" onclick="document.getElementById('modalBuatTopik').classList.add('hidden')" aria-label="Tutup modal" style="background:transparent; border:0; cursor:pointer; color:var(--muted); width:36px; height:36px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center;">
                    <i data-lucide="x" style="width:18px;height:18px;"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('forum.store') }}" class="space-y-4">
                @csrf
                <div class="medan">
                    <label>Judul Topik Pertanyaan</label>
                    <input type="text" name="judul" required maxlength="150" placeholder="Contoh: Bagaimana cara kerja migrasi tabel Laravel?">
                </div>
                <div class="medan">
                    <label>Isi Diskusi / Detail Pertanyaan</label>
                    <textarea name="isi" rows="4" required placeholder="Tuliskan detail pertanyaan atau materi yang ingin didiskusikan..."></textarea>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:14px; border-top:1px solid var(--garis);">
                    <button type="button" onclick="document.getElementById('modalBuatTopik').classList.add('hidden')" class="tombol">Batal</button>
                    <button type="submit" class="tombol tombol-utama">Kirim Topik</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
