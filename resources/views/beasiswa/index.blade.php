@extends('layouts.app')

@section('title', 'Beasiswa & Program Pendidikan · BelajarYuk')

@section('content')
<div class="space-y-6">
    {{-- Header Stitch --}}
    <section class="stitch-hero" style="margin-bottom:0;">
        <div>
            <span class="stitch-pil" style="margin-bottom:8px;">PBI-20 (BA-15) · Beasiswa &amp; Program</span>
            <h1>Beasiswa &amp; Program Pendidikan</h1>
            <p>Jelajahi peluang beasiswa, bantuan biaya pendidikan, dan program pengembangan diri yang sedang dibuka.</p>
        </div>
        <div class="stitch-hero-aksi">
            <span class="stitch-pil stitch-pil-gelap">{{ $programList->total() }} Program Dibuka</span>
        </div>
    </section>

    {{-- Filter & Pencarian Stitch --}}
    <form method="GET" action="{{ route($role . '.beasiswa.index') }}" class="panel" style="margin-bottom:0; padding:16px; display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
        <div style="position:relative; flex:1; min-width:220px;">
            <i data-lucide="search" aria-hidden="true" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); width:16px; height:16px; color:var(--muted); pointer-events:none;"></i>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama beasiswa, syarat, atau deskripsi..." style="padding-left:36px;">
        </div>
        <label style="display:inline-flex; align-items:center; gap:8px; font-size:13px; color:var(--ink); font-weight:500; cursor:pointer; padding:6px 10px; border:1px solid var(--garis); border-radius:8px; background:var(--surface-subtle);">
            <input type="checkbox" name="hanya_aktif" value="1" @checked(request()->boolean('hanya_aktif')) style="width:auto; margin:0;">
            <span>Hanya tenggat aktif</span>
        </label>
        <button type="submit" class="tombol tombol-utama">Cari</button>
        @if(request()->filled('q') || request()->boolean('hanya_aktif'))
            <a href="{{ route($role . '.beasiswa.index') }}" class="tombol tombol-halus">Reset</a>
        @endif
    </form>

    {{-- Grid Kartu Program --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($programList as $program)
            <article class="panel" style="margin-bottom:0; display:flex; flex-direction:column; justify-content:space-between; gap:16px;">
                <div>
                    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-bottom:12px;">
                        @if($program->isLewatTenggat())
                            <span style="display:inline-flex; align-items:center; padding:3px 10px; border-radius:9999px; font-size:11.5px; font-weight:600; background:rgba(220,38,38,0.14); color:#dc2626; border:1px solid rgba(220,38,38,0.35);">
                                Tenggat Lewat
                            </span>
                        @else
                            <span style="display:inline-flex; align-items:center; padding:3px 10px; border-radius:9999px; font-size:11.5px; font-weight:600; background:rgba(22,163,74,0.14); color:#16a34a; border:1px solid rgba(22,163,74,0.35);">
                                Dibuka
                            </span>
                        @endif
                        <span style="font-size:12px; font-weight:600; color:{{ $program->isLewatTenggat() ? '#dc2626' : 'var(--muted)' }}; font-variant-numeric:tabular-nums;">
                            {{ $program->labelTenggat() }}
                        </span>
                    </div>

                    <h2 style="font-family:'Plus Jakarta Sans',sans-serif; font-size:17px; font-weight:700; color:var(--ink); margin:0 0 8px;">
                        {{ $program->nama_program }}
                    </h2>

                    <p style="font-size:13.5px; color:var(--muted); margin:0; line-height:1.55;">
                        {{ Str::limit($program->deskripsi ?: 'Program beasiswa dan pengembangan pendidikan BelajarYuk.', 130) }}
                    </p>
                </div>

                <div style="padding-top:14px; border-top:1px solid var(--garis); display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;">
                    <span style="font-size:12px; color:var(--muted); font-variant-numeric:tabular-nums;">
                        Tenggat: {{ $program->tenggat ? $program->tenggat->format('d M Y') : 'Fleksibel' }}
                    </span>
                    <a href="{{ route($role . '.beasiswa.show', $program) }}" class="tombol tombol-utama tombol-kecil">
                        <span>Lihat Detail</span>
                        <i data-lucide="arrow-right" style="width:14px;height:14px;" aria-hidden="true"></i>
                    </a>
                </div>
            </article>
        @empty
            <div class="panel md:col-span-2 lg:col-span-3" style="margin-bottom:0; text-align:center; padding:42px 24px; color:var(--muted);">
                Belum ada program beasiswa yang sedang dibuka saat ini.
            </div>
        @endforelse
    </div>

    @if($programList->hasPages())
        <div>
            {{ $programList->links() }}
        </div>
    @endif
</div>
@endsection
