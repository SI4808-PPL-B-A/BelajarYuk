@extends('layouts.app')

@section('title', $program->nama_program . ' · Beasiswa BelajarYuk')

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route($role . '.beasiswa.index') }}" class="tombol tombol-halus tombol-kecil">
            <i data-lucide="arrow-left" style="width:14px;height:14px;" aria-hidden="true"></i>
            <span>Kembali ke Daftar Beasiswa</span>
        </a>
    </div>

    {{-- Header Detail Program Stitch --}}
    <section class="stitch-hero" style="margin-bottom:0;">
        <div>
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-bottom:10px;">
                @if($program->isLewatTenggat())
                    <span style="display:inline-flex; align-items:center; padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; background:rgba(220,38,38,0.14); color:#dc2626; border:1px solid rgba(220,38,38,0.35);">
                        Status: Tenggat Lewat
                    </span>
                @else
                    <span style="display:inline-flex; align-items:center; padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; background:rgba(22,163,74,0.14); color:#16a34a; border:1px solid rgba(22,163,74,0.35);">
                        Status: Dibuka
                    </span>
                @endif
                <span class="stitch-pil">
                    {{ $program->labelTenggat() }}
                </span>
            </div>
            <h1>{{ $program->nama_program }}</h1>
            <p>
                Tenggat pendaftaran:
                <strong style="color:var(--ink);">{{ $program->tenggat ? $program->tenggat->format('d F Y') : 'Tanpa batas waktu' }}</strong>
            </p>
        </div>

        @if($program->tautan_pendaftaran)
            <div class="stitch-hero-aksi">
                @if($program->isLewatTenggat())
                    <button type="button" disabled class="tombol tombol-halus" style="opacity:0.6; cursor:not-allowed;">
                        <i data-lucide="clock-alert" style="width:15px;height:15px;" aria-hidden="true"></i>
                        <span>Pendaftaran Berakhir</span>
                    </button>
                @else
                    <button type="button" id="btn-salin-tautan" data-url="{{ $program->tautan_pendaftaran }}" onclick="salinTautanBeasiswa(this.dataset.url)" class="tombol tombol-halus">
                        <i data-lucide="copy" style="width:15px;height:15px;" aria-hidden="true"></i>
                        <span id="label-salin-tautan">Salin Tautan</span>
                    </button>
                    <a href="{{ $program->tautan_pendaftaran }}" target="_blank" rel="noopener noreferrer" class="tombol tombol-utama">
                        <span>Daftar Sekarang</span>
                        <i data-lucide="external-link" style="width:15px;height:15px;" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        @endif
    </section>

    {{-- Konten Detail 2 Kolom --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="panel lg:col-span-7" style="margin-bottom:0;">
            <h2 style="font-family:'Plus Jakarta Sans',sans-serif; font-size:17px; font-weight:700; color:var(--ink); margin:0 0 12px; display:flex; align-items:center; gap:8px;">
                <i data-lucide="file-text" style="width:18px;height:18px;color:var(--muted);" aria-hidden="true"></i>
                <span>Deskripsi Program</span>
            </h2>
            <p style="font-size:14px; color:var(--muted); line-height:1.7; white-space:pre-line; margin:0;">
                {{ $program->deskripsi ?: 'Belum ada rincian deskripsi tambahan untuk program ini.' }}
            </p>
        </div>

        <div class="panel lg:col-span-5" style="margin-bottom:0;">
            <h2 style="font-family:'Plus Jakarta Sans',sans-serif; font-size:17px; font-weight:700; color:var(--ink); margin:0 0 12px; display:flex; align-items:center; gap:8px;">
                <i data-lucide="check-circle-2" style="width:18px;height:18px;color:var(--muted);" aria-hidden="true"></i>
                <span>Persyaratan Pendaftaran</span>
            </h2>
            <p style="font-size:14px; color:var(--muted); line-height:1.7; white-space:pre-line; margin:0;">
                {{ $program->persyaratan ?: 'Tidak ada persyaratan khusus yang dicantumkan.' }}
            </p>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function salinTautanBeasiswa(url) {
        const label = document.getElementById('label-salin-tautan');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).catch(function () {});
        }
        if (label) {
            label.textContent = 'Tautan Disalin!';
            setTimeout(function () {
                label.textContent = 'Salin Tautan';
            }, 2200);
        }
    }
</script>
@endsection
