@extends('layouts.app')

@section('title', 'Dashboard Admin · BelajarYuk')

@section('content')
<div class="space-y-6">
    {{-- Hero Banner Stitch --}}
    <section class="stitch-hero" style="margin-bottom:0;">
        <div>
            <span class="stitch-pil" style="margin-bottom:8px;">Administrator</span>
            <h1>Selamat Datang, {{ auth()->user()->name }}!</h1>
            <p>Kelola ekosistem bimbingan belajar, tata kelola akun, kurikulum, serta publikasi informasi platform.</p>
        </div>
        <div class="stitch-hero-aksi">
            <a href="{{ route('admin.beasiswa.index') }}" class="tombol">
                <i data-lucide="graduation-cap" style="width:16px;height:16px;stroke-width:1.75;" aria-hidden="true"></i>
                <span>Kelola Beasiswa</span>
            </a>
            <a href="{{ route('admin.testimoni.index') }}" class="tombol">
                <i data-lucide="star" style="width:16px;height:16px;stroke-width:1.75;" aria-hidden="true"></i>
                <span>Moderasi Testimoni</span>
            </a>
            <a href="{{ route('admin.pengumuman.index') }}" class="tombol tombol-utama">
                <i data-lucide="megaphone" style="width:16px;height:16px;stroke-width:1.75;" aria-hidden="true"></i>
                <span>Buka Kelola Pengumuman</span>
            </a>
        </div>
    </section>

    {{-- Ringkasan KPI Stitch --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <div class="panel" style="margin-bottom:0; display:flex; flex-direction:column; justify-content:space-between; gap:12px;">
            <div>
                <span style="font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em;">Total Pengumuman</span>
                <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:30px; font-weight:700; color:var(--ink); margin-top:6px;">
                    {{ \App\Models\Pengumuman::count() }}
                </div>
                <div style="font-size:12.5px; color:var(--muted); margin-top:4px;">
                    {{ \App\Models\Pengumuman::where('status', 'tayang')->count() }} Tayang Aktif
                </div>
            </div>
            <a href="{{ route('admin.pengumuman.index') }}" class="tombol tombol-halus tombol-kecil" style="align-self:flex-start;">
                Lihat detail &rarr;
            </a>
        </div>

        <div class="panel" style="margin-bottom:0; display:flex; flex-direction:column; justify-content:space-between; gap:12px;">
            <div>
                <span style="font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em;">Beasiswa &amp; Program</span>
                <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:30px; font-weight:700; color:var(--ink); margin-top:6px;">
                    {{ \App\Models\ProgramPendidikan::count() }}
                </div>
                <div style="font-size:12.5px; color:var(--muted); margin-top:4px;">
                    {{ \App\Models\ProgramPendidikan::where('status', 'dibuka')->count() }} Program Sedang Dibuka
                </div>
            </div>
            <a href="{{ route('admin.beasiswa.index') }}" class="tombol tombol-halus tombol-kecil" style="align-self:flex-start;">
                Kelola Beasiswa (PBI-20) &rarr;
            </a>
        </div>

        <div class="panel" style="margin-bottom:0; display:flex; flex-direction:column; justify-content:space-between; gap:12px;">
            <div>
                <span style="font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em;">Testimoni &amp; Umpan Balik</span>
                <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:30px; font-weight:700; color:var(--ink); margin-top:6px;">
                    {{ \App\Models\Testimoni::count() }}
                </div>
                <div style="font-size:12.5px; color:var(--muted); margin-top:4px;">
                    {{ \App\Models\Testimoni::where('status_moderasi', 'menunggu')->count() }} Menunggu Moderasi
                </div>
            </div>
            <a href="{{ route('admin.testimoni.index') }}" class="tombol tombol-halus tombol-kecil" style="align-self:flex-start;">
                Moderasi Testimoni (PBI-21) &rarr;
            </a>
        </div>

        <div class="panel" style="margin-bottom:0; display:flex; flex-direction:column; justify-content:space-between; gap:12px;">
            <div>
                <span style="font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em;">Peran &amp; Pengguna</span>
                <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:30px; font-weight:700; color:var(--ink); margin-top:6px;">
                    {{ \App\Models\User::count() }}
                </div>
                <div style="font-size:12.5px; color:var(--muted); margin-top:4px;">Admin, Pengajar, &amp; Siswa terdaftar</div>
            </div>
            <a href="{{ route('admin.pengguna.index') }}" class="tombol tombol-halus tombol-kecil" style="align-self:flex-start;">
                Kelola Pengguna &rarr;
            </a>
        </div>

        <div class="panel" style="margin-bottom:0; display:flex; flex-direction:column; justify-content:space-between; gap:12px;">
            <div>
                <span style="font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em;">Bidang Keahlian</span>
                <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:30px; font-weight:700; color:var(--ink); margin-top:6px;">
                    {{ \App\Models\KeahlianPengajar::count() }}
                </div>
                <div style="font-size:12.5px; color:var(--muted); margin-top:4px;">Bidang keahlian pengajar terdaftar</div>
            </div>
            <a href="{{ route('admin.keahlian.index') }}" class="tombol tombol-halus tombol-kecil" style="align-self:flex-start;">
                Kelola Keahlian &rarr;
            </a>
        </div>

        <div class="panel" style="margin-bottom:0; display:flex; flex-direction:column; justify-content:space-between; gap:12px;">
            <div>
                <span style="font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em;">Status Sistem</span>
                <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:20px; font-weight:700; color:#16a34a; margin-top:10px; display:flex; align-items:center; gap:8px;">
                    <span style="width:10px; height:10px; border-radius:9999px; background:#16a34a; display:inline-block;"></span>
                    Status Sistem Aktif
                </div>
                <div style="font-size:12.5px; color:var(--muted); margin-top:6px;">Pengumuman, Beasiswa, &amp; Testimoni</div>
            </div>
        </div>
    </div>
</div>
@endsection
