@extends('layouts.app')

@section('title', 'Testimoni & Umpan Balik · BelajarYuk')

@section('content')
<div class="space-y-6">
    {{-- Header Stitch --}}
    <section class="stitch-hero" style="margin-bottom:0;">
        <div>
            <span class="stitch-pil" style="margin-bottom:8px;">PBI-21 (BA-16) · Testimoni &amp; Umpan Balik</span>
            <h1>Testimoni &amp; Penilaian BelajarYuk</h1>
            <p>Ulasan siswa yang telah dimoderasi mengenai pengalaman belajar, materi, serta pengajar di platform BelajarYuk.</p>
        </div>
        <div class="stitch-hero-aksi">
            <div style="padding:10px 18px; border-radius:var(--radius); border:1px solid var(--garis); background:var(--surface-subtle); text-align:center;">
                <div style="font-size:11px; font-weight:700; text-transform:uppercase; color:var(--muted);">Rating Platform</div>
                <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:22px; font-weight:700; color:#d97706; margin-top:2px;">{{ $rataRating }} / 5 ★</div>
                <div style="font-size:11.5px; color:var(--muted);">{{ $totalDisetujui }} ulasan disetujui</div>
            </div>
        </div>
    </section>

    {{-- Ringkasan Distribusi Rating + Form Ulasan Siswa --}}
    <div class="grid grid-cols-1 {{ $role === 'siswa' ? 'lg:grid-cols-12' : '' }} gap-6 items-start">
        <div class="panel {{ $role === 'siswa' ? 'lg:col-span-5' : '' }}" style="margin-bottom:0;">
            <h2 style="font-family:'Plus Jakarta Sans',sans-serif; font-size:17px; font-weight:700; color:var(--ink); margin:0 0 14px;">
                Distribusi Penilaian
            </h2>
            @php
                $distribusi = $distribusiRating ?? \App\Models\Testimoni::distribusiRatingDisetujui();
            @endphp
            <ul class="bar-list" style="margin:0;">
                @foreach($distribusi as $bintang => $info)
                    <li>
                        <span class="bar-label" style="min-width:66px; font-weight:600; color:var(--ink);">{{ $bintang }} ★</span>
                        <span class="bar-lintasan"><i style="width:{{ $info['persen'] }}%;"></i></span>
                        <span class="bar-nilai" style="min-width:68px; text-align:right;">{{ $info['jumlah'] }} ({{ $info['persen'] }}%)</span>
                    </li>
                @endforeach
            </ul>
        </div>

        @if($role === 'siswa')
            <div class="panel lg:col-span-7" style="margin-bottom:0;">
                <h2 style="font-family:'Plus Jakarta Sans',sans-serif; font-size:17px; font-weight:700; color:var(--ink); margin:0 0 4px;">
                    Tulis Testimoni &amp; Rating Anda
                </h2>
                <p style="font-size:12.5px; color:var(--muted); margin:0 0 16px;">
                    Testimoni yang Anda kirim akan ditinjau terlebih dahulu oleh Admin sebelum tayang ke pengguna lain.
                </p>

                <form method="POST" action="{{ route('siswa.testimoni.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Rating Layanan (1 sampai 5) *</label>
                        <select name="rating" required style="max-width:260px;">
                            <option value="5" @selected((string) old('rating', '5') === '5')>5 ★ - Sangat Memuaskan</option>
                            <option value="4" @selected((string) old('rating') === '4')>4 ★ - Memuaskan</option>
                            <option value="3" @selected((string) old('rating') === '3')>3 ★ - Cukup Baik</option>
                            <option value="2" @selected((string) old('rating') === '2')>2 ★ - Perlu Ditingkatkan</option>
                            <option value="1" @selected((string) old('rating') === '1')>1 ★ - Kurang Baik</option>
                        </select>
                    </div>

                    <div>
                        <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Ulasan Anda *</label>
                        <textarea name="ulasan"
                                  rows="3"
                                  minlength="10"
                                  maxlength="1000"
                                  required
                                  placeholder="Ceritakan pengalaman belajar, materi, pengajar, atau saran perbaikan aplikasi...">{{ old('ulasan') }}</textarea>
                    </div>

                    <button type="submit" class="tombol tombol-utama">
                        <i data-lucide="send" style="width:15px;height:15px;" aria-hidden="true"></i>
                        <span>Kirim Testimoni</span>
                    </button>
                </form>
            </div>
        @endif
    </div>

    {{-- Riwayat Testimoni Saya (Khusus Siswa) --}}
    @if($role === 'siswa' && $testimoniSaya->isNotEmpty())
        <div class="panel space-y-4" style="margin-bottom:0;">
            <h2 style="font-family:'Plus Jakarta Sans',sans-serif; font-size:18px; font-weight:700; color:var(--ink); margin:0;">
                Riwayat Testimoni Saya
            </h2>

            <div class="space-y-4">
                @foreach($testimoniSaya as $milik)
                    @php
                        $badgeStyle = match($milik->status_moderasi) {
                            'disetujui' => 'background:rgba(22,163,74,0.14); color:#16a34a; border:1px solid rgba(22,163,74,0.35);',
                            'ditolak'   => 'background:rgba(220,38,38,0.14); color:#dc2626; border:1px solid rgba(220,38,38,0.35);',
                            default     => 'background:rgba(217,119,6,0.14); color:#d97706; border:1px solid rgba(217,119,6,0.35);',
                        };
                    @endphp
                    <div style="border:1px solid var(--garis); border-radius:var(--radius); padding:16px; background:var(--latar);">
                        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
                            <span style="display:inline-flex; align-items:center; padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; background:rgba(217,119,6,0.14); color:#d97706; border:1px solid rgba(217,119,6,0.35);">
                                {{ $milik->rating }} / 5 ★
                            </span>
                            <span style="display:inline-flex; align-items:center; padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; text-transform:capitalize; {{ $badgeStyle }}">
                                Status: {{ $milik->status_moderasi }}
                            </span>
                        </div>
                        <p style="margin:0 0 12px; font-size:14px; color:var(--ink); line-height:1.55; white-space:pre-line;">{{ $milik->ulasan }}</p>

                        <div style="display:flex; flex-wrap:wrap; align-items:flex-start; gap:14px; padding-top:10px; border-top:1px solid var(--garis);">
                            <details>
                                <summary class="tombol-ubah-ulasan" style="font-size:12.5px; font-weight:600; color:#2563eb; cursor:pointer;">Ubah Ulasan</summary>
                                <form method="POST" action="{{ route('siswa.testimoni.update', $milik) }}" class="mt-3 space-y-2" style="min-width:280px;">
                                    @csrf
                                    @method('PUT')
                                    <select name="rating" required style="max-width:140px;">
                                        @for($r = 5; $r >= 1; $r--)
                                            <option value="{{ $r }}" @selected((int) $milik->rating === $r)>{{ $r }} ★</option>
                                        @endfor
                                    </select>
                                    <textarea name="ulasan" rows="2" required minlength="10" maxlength="1000">{{ $milik->ulasan }}</textarea>
                                    <button type="submit" class="tombol tombol-utama tombol-kecil">Simpan Perubahan</button>
                                </form>
                            </details>

                            <form method="POST" action="{{ route('siswa.testimoni.destroy', $milik) }}" style="margin:0;" onsubmit="return confirm('Hapus testimoni Anda ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="tombol tombol-bahaya tombol-kecil">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Galeri Testimoni Disetujui --}}
    <div class="space-y-4">
        <div class="panel" style="margin-bottom:0; padding:16px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
            <h2 style="font-family:'Plus Jakarta Sans',sans-serif; font-size:18px; font-weight:700; color:var(--ink); margin:0;">
                Ulasan Pengguna Terverifikasi
            </h2>

            <form method="GET" action="{{ route($role . '.testimoni.index') }}" style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari ulasan..." style="width:200px;">
                <select name="rating" aria-label="Filter Rating" style="width:150px;">
                    <option value="">Semua Rating</option>
                    @for($r = 5; $r >= 1; $r--)
                        <option value="{{ $r }}" @selected((string) request('rating') === (string) $r)>{{ $r }} Bintang</option>
                    @endfor
                </select>
                <button type="submit" class="tombol tombol-utama tombol-kecil">Filter</button>
                @if(request()->filled('rating') || request()->filled('q'))
                    <a href="{{ route($role . '.testimoni.index') }}" class="tombol tombol-halus tombol-kecil">Reset</a>
                @endif
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($testimoniPublik as $t)
                <article class="panel" style="margin-bottom:0; display:flex; flex-direction:column; justify-content:space-between; gap:16px;">
                    <div>
                        <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:12px;">
                            <span style="display:inline-flex; align-items:center; padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; background:rgba(217,119,6,0.14); color:#d97706; border:1px solid rgba(217,119,6,0.35);">
                                {{ $t->rating }} / 5 ★
                            </span>
                            <span style="font-size:12px; color:var(--muted); font-variant-numeric:tabular-nums;">
                                {{ $t->tayang_pada ? $t->tayang_pada->format('d M Y') : '' }}
                            </span>
                        </div>
                        <p style="margin:0; font-size:14px; color:var(--ink); line-height:1.6; white-space:pre-line;">
                            "{{ $t->ulasan }}"
                        </p>
                    </div>
                    <div style="padding-top:12px; border-top:1px solid var(--garis);">
                        <div style="font-size:14px; font-weight:700; color:var(--ink);">{{ $t->pengguna?->nama ?? 'Siswa BelajarYuk' }}</div>
                        <div style="font-size:11.5px; color:var(--muted); text-transform:uppercase; font-weight:600;">{{ $t->pengguna?->peran ?? 'Siswa' }}</div>
                    </div>
                </article>
            @empty
                <div class="panel md:col-span-2 lg:col-span-3" style="margin-bottom:0; text-align:center; padding:42px 24px; color:var(--muted);">
                    Belum ada testimoni yang ditayangkan.
                </div>
            @endforelse
        </div>

        @if($testimoniPublik->hasPages())
            <div>
                {{ $testimoniPublik->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
