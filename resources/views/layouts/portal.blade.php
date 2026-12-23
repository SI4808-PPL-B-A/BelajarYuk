<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('judul')@yield('judul') · BelajarYuk@else@yield('title', 'BelajarYuk · Platform Pembelajaran Terpadu')@endif</title>
    <link rel="icon" href="{{ asset('logo-belajaryuk.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://unpkg.com">
    <link rel="dns-prefetch" href="https://cdn.tailwindcss.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @hasSection('content')
        <script>
            window.tailwind = {
                config: {
                    corePlugins: { preflight: false },
                    theme: {
                        extend: {
                            colors: {
                                'primary': '#18181B',
                                'on-primary': '#FFFFFF',
                                'primary-hover': '#27272A',
                                'primary-container': '#F4F4F5',
                                'on-primary-container': '#18181B',
                                'secondary': '#3F3F46',
                                'background': '#FAFAFA',
                                'surface': '#FFFFFF',
                                'surface-subtle': '#F4F4F5',
                                'on-surface': '#09090B',
                                'on-surface-variant': '#52525B',
                                'outline': '#E4E4E7',
                                'outline-strong': '#A1A1AA',
                            },
                            borderRadius: {
                                'sm': '4px',
                                'DEFAULT': '8px',
                                'md': '12px',
                                'lg': '16px',
                                'full': '9999px',
                            },
                            fontFamily: {
                                'headline': ['"Plus Jakarta Sans"', 'sans-serif'],
                                'title': ['"Plus Jakarta Sans"', 'sans-serif'],
                                'body': ['"Inter"', 'sans-serif'],
                                'mono': ['"JetBrains Mono"', 'monospace'],
                            },
                        },
                    },
                },
            };
        </script>
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <script>
        (function () {
            try {
                if (localStorage.getItem('belajaryuk_theme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('gaya')
</head>
@php
    $user = auth()->user();
    $peran = $user?->peran ?? null;
    $peranLabel = ['admin' => 'Admin', 'pengajar' => 'Pengajar', 'siswa' => 'Siswa'][$peran] ?? 'Tamu';
    $menu = $user
        ? collect(config('resources'))
            ->filter(fn ($r) => ! ($r['hide_menu'] ?? false)
                && ($r['pbi'] ?? null) !== 'PBI-19'
                && in_array($peran, $r['read'], true))
            ->groupBy('kelompok')
        : collect();
    if (in_array($peran, ['admin', 'pengajar'], true)) {
        $menu = $menu->map(function ($items, $kelompok) {
            return $kelompok === 'Penilaian dan Pemantauan'
                ? $items->reject(fn ($resource) => ($resource['pbi'] ?? null) === 'PBI-14')
                : $items;
        })->filter(fn ($items) => $items->isNotEmpty());
    }
    $notifikasi = $user
        ? App\Models\Notifikasi::where('id_penerima', $user->id_pengguna)->whereNull('dibaca_pada')->count()
        : 0;
@endphp
<body class="app peran-{{ $peran ?? 'tamu' }} @yield('kelas-body')">

<header class="topbar">
    <div class="topbar-kiri">
        <button class="toggle" data-togglesb aria-label="Buka menu"><i data-lucide="menu" class="menu-ikon"></i></button>
        <a class="merek" href="{{ $user ? route('beranda') : url('/') }}">
            <img src="{{ asset('logo-belajaryuk.png') }}" alt="Logo BelajarYuk" class="merek-logo">
            <span class="merek-stack">
                <span class="merek-teks">BelajarYuk</span>
                <span class="merek-sub-kecil">Platform Pembelajaran Terpadu</span>
            </span>
        </a>
    </div>
    <div class="topbar-tengah">
        <label class="sr-only" for="topbar-search-menu" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);">Cari menu atau kelas</label>
        <span class="topbar-cari-ikon" aria-hidden="true"><i data-lucide="search" style="width:17px;height:17px;stroke-width:1.75;"></i></span>
        <input type="search" id="topbar-search-menu" class="topbar-cari-input" placeholder="Cari tugas, kelas (7A–12D), atau materi..." autocomplete="off">
    </div>
    <div class="topbar-kanan">
        @if($user)
            <button type="button" id="btn-toggle-tema" class="tombol-tema" title="Aktifkan mode gelap" aria-label="Ubah mode gelap atau terang" aria-pressed="false">
                <i data-lucide="moon" class="ikon-tema-gelap" style="width:18px;height:18px;stroke-width:1.75;" aria-hidden="true"></i>
                <i data-lucide="sun" class="ikon-tema-terang" style="width:18px;height:18px;stroke-width:1.75;" aria-hidden="true"></i>
            </button>
            <a class="lonceng" href="{{ route('notifikasi.index') }}" title="Notifikasi" aria-label="Notifikasi">
                <i data-lucide="bell" style="width:19px;height:19px;stroke-width:1.75;"></i>@if($notifikasi)<span class="badge-n">{{ $notifikasi }}</span>@endif
            </a>
            <span class="topbar-pembatas" aria-hidden="true"></span>
            <a class="akun-box" href="{{ route('profil.edit') }}">
                @if($user->foto_profil)
                    <img class="avatar avatar-topbar" src="{{ asset('uploads/profil/'.$user->foto_profil) }}" alt="Foto {{ $user->nama }}">
                @else
                    <span class="avatar avatar-topbar avatar-inisial">{{ Str::of($user->nama)->substr(0,1) }}</span>
                @endif
                <span class="peran-akun">
                    <span class="peran-akun-baris">
                        <strong>{{ $user->nama }}</strong>
                        <span class="peran-chip">{{ $peranLabel }}</span>
                    </span>
                    <small>{{ $user->email }}</small>
                </span>
            </a>
            <form method="post" action="{{ route('keluar') }}">
                @csrf
                <button class="btn-keluar-ikon" type="submit" title="Keluar" aria-label="Keluar">
                    <i data-lucide="log-out" style="width:17px;height:17px;stroke-width:1.75;"></i>
                    <span class="btn-keluar-teks">Keluar</span>
                </button>
            </form>
        @else
            <a class="tombol tombol-utama" href="{{ route('login') }}">Masuk</a>
        @endif
    </div>
</header>

<div class="sidebar-backdrop" id="sidebar-backdrop"></div>
<div class="kerangka">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-cari-bungkus">
            <div class="sidebar-cari-kotak">
                <input type="search" id="cari-menu-sidebar" class="sidebar-cari" placeholder="Cari menu atau kelas (7A–12D)…" autocomplete="off" aria-label="Cari menu atau kelas">
            </div>
        </div>
        <p id="sidebar-cari-kosong" class="sidebar-kosong" style="display:none;">Menu atau kelas tidak ditemukan.</p>

        <nav id="sidebar-nav">
            @if($user)
                <a class="tautan-beranda {{ request()->routeIs('beranda') ? 'aktif' : '' }}" href="{{ route('beranda') }}" data-menu-teks="beranda dashboard utama {{ strtolower($peranLabel) }}">
                    <span class="menu-item-kiri">
                        <i data-lucide="layout-dashboard" class="menu-ikon" aria-hidden="true"></i>
                        <span>Beranda</span>
                    </span>
                    <span class="poV">{{ $peranLabel }}</span>
                </a>

                <details class="menu-grup menu-drilldown" data-grup-id="ruang-cepat" open>
                    <summary class="menu-grup-kepala">
                        <span class="menu-grup-info">
                            <span class="menu-grup-judul">Ruang Cepat</span>
                            <small class="menu-grup-meta">Pintasan Menu Utama</small>
                        </span>
                        <span class="menu-grup-panah" aria-hidden="true">▾</span>
                    </summary>
                    <div class="menu-grup-isi">
                        @if($peran === 'admin')
                            <a href="{{ route('admin.dashboard') }}" data-menu-teks="ringkasan admin dashboard statistik" class="menu-item {{ request()->routeIs('admin.dashboard') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="bar-chart-3" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Ringkasan Admin</b></span>
                                </span>
                            </a>
                            <a href="{{ route('admin.pengguna.index') }}" data-menu-teks="kelola pengguna siswa pengajar" class="menu-item {{ request()->routeIs('admin.pengguna.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="users" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Kelola Pengguna</b></span>
                                </span>
                            </a>
                            <a href="{{ route('admin.keahlian.index') }}" data-menu-teks="manajemen keahlian pengajar" class="menu-item {{ request()->routeIs('admin.keahlian.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="award" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Manajemen Keahlian Pengajar</b></span>
                                </span>
                            </a>
                            <a href="{{ route('akademik.index') }}" data-menu-teks="dashboard akademik jenjang mapel kelas" class="menu-item {{ request()->routeIs('akademik.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="school" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Dashboard Akademik</b></span>
                                </span>
                            </a>
                            <a href="{{ route('forum.index') }}" data-menu-teks="forum kelas diskusi" class="menu-item {{ request()->routeIs('forum.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="message-square" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Forum Kelas</b></span>
                                </span>
                            </a>
                            <a href="{{ route('kuis.index') }}" data-menu-teks="kuis dan ujian evaluasi admin" class="menu-item {{ request()->is('kuis*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="file-check-2" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Kuis dan Ujian</b></span>
                                </span>
                            </a>
                        @elseif($peran === 'pengajar')
                            <a href="{{ route('pengajar.dashboard') }}" data-menu-teks="dashboard tugas pengajar" class="menu-item {{ request()->routeIs('pengajar.dashboard', 'dashboard.pengajar') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="clipboard-list" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Dashboard Tugas</b></span>
                                </span>
                            </a>
                            <a href="{{ route('pengumpulan.index') }}" data-menu-teks="pengumpulan jawaban tugas pengajar" class="menu-item {{ request()->is('pengumpulan*', 'tugas/*/pengumpulan*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="upload-cloud" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Pengumpulan Jawaban</b></span>
                                </span>
                            </a>
                            <a href="{{ route('kuis.index') }}" data-menu-teks="kuis dan ujian evaluasi pengajar" class="menu-item {{ request()->is('kuis*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="file-check-2" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Kuis dan Ujian</b></span>
                                </span>
                            </a>
                            <a href="{{ route('materi.index') }}" data-menu-teks="kelola konten materi bab topik" class="menu-item {{ request()->is('materi*', 'bab*', 'topik*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="book-open" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Bab, Topik &amp; Materi Belajar</b></span>
                                </span>
                            </a>
                            <a href="{{ route('pengajar.soal.index') }}" data-menu-teks="bank soal dan kunci jawaban konten pembelajaran pengajar" class="menu-item {{ request()->routeIs('pengajar.soal.*') || request()->is('pengajar/soal*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="file-question" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Bank Soal &amp; Kunci Jawaban</b></span>
                                </span>
                            </a>
                            <a href="{{ route('forum.index') }}" data-menu-teks="forum kelas diskusi" class="menu-item {{ request()->routeIs('forum.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="message-square" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Forum Kelas</b></span>
                                </span>
                            </a>
                        @else
                            <a href="{{ route('siswa.dashboard') }}" data-menu-teks="dashboard tugas siswa" class="menu-item {{ request()->routeIs('siswa.dashboard', 'dashboard.siswa') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="clipboard-list" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Dashboard Tugas</b></span>
                                </span>
                            </a>
                            <a href="{{ route('pengumpulan.index') }}" data-menu-teks="pengumpulan jawaban tugas siswa" class="menu-item {{ request()->is('pengumpulan*', 'tugas/*/pengumpulan*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="upload-cloud" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Pengumpulan Jawaban</b></span>
                                </span>
                            </a>
                            <a href="{{ route('kuis.index') }}" data-menu-teks="kuis dan ujian evaluasi siswa" class="menu-item {{ request()->is('kuis*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="file-check-2" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Kuis dan Ujian</b></span>
                                </span>
                            </a>
                            <a href="{{ route('forum.index') }}" data-menu-teks="forum kelas diskusi" class="menu-item {{ request()->routeIs('forum.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="message-square" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Forum Kelas</b></span>
                                </span>
                            </a>
                        @endif
                    </div>
                </details>

                @php
                    $ikonSlug = [
                        'siswa' => 'users',
                        'pengajar' => 'graduation-cap',
                        'jenjang' => 'layers',
                        'mapel' => 'book-marked',
                        'kelas' => 'school',
                        'materi' => 'book-open',
                        'bab' => 'folder',
                        'topik' => 'file-text',
                        'tugas' => 'clipboard-list',
                        'absensi' => 'calendar-check',
                        'forum' => 'message-square',
                        'percakapan' => 'mail',
                        'bimbingan' => 'calendar-clock',
                        'pengumuman' => 'megaphone',
                        'audit' => 'shield-check',
                    ];
                @endphp
                @foreach($menu as $kelompok => $items)
                    @php
                        $grupSlug = Str::slug($kelompok);
                    @endphp
                    <details class="menu-grup menu-drilldown" data-grup-id="{{ $grupSlug }}" open>
                        <summary class="menu-grup-kepala">
                            <span class="menu-grup-info">
                                <span class="menu-grup-judul">{{ $kelompok }}</span>
                            </span>
                            <span class="menu-grup-panah" aria-hidden="true">▾</span>
                        </summary>
                        <div class="menu-grup-isi">
                            @foreach($items as $kunci => $r)
                                <a href="{{ route(($r['route_prefix'] ?? $r['slug']).'.index') }}"
                                   data-menu-teks="{{ strtolower($r['label'].' '.$kelompok.' '.$r['slug']) }}"
                                   class="menu-item {{ request()->is($r['slug'], $r['slug'].'/*') ? 'aktif' : '' }}">
                                    <span class="menu-item-kiri">
                                        <i data-lucide="{{ $ikonSlug[$r['slug']] ?? 'circle-dot' }}" class="menu-ikon" aria-hidden="true"></i>
                                        <span class="menu-label"><b>{{ $r['label'] }}</b></span>
                                    </span>
                                </a>

                                @if($r['slug'] === 'kelas')
                                    <details class="sub-drilldown" data-sub-drill="kelas" {{ request()->is('kelas', 'kelas/*') ? 'open' : '' }}>
                                        <summary class="sub-drill-kepala">
                                            <span>Telusuri Kelas (7A–12D)</span>
                                            <span class="menu-grup-panah" aria-hidden="true">▾</span>
                                        </summary>
                                        <div class="sub-drill-isi">
                                            @foreach([7, 8, 9, 10, 11, 12] as $tingkat)
                                                @php
                                                    $qSaatIni = request('q', '');
                                                    $tingkatAktif = request()->is('kelas*') && Str::contains($qSaatIni, "Kelas {$tingkat}");
                                                @endphp
                                                <details class="sub-drill-tingkat" data-menu-teks="kelas {{ $tingkat }} {{ $tingkat }}a {{ $tingkat }}b {{ $tingkat }}c {{ $tingkat }}d {{ $tingkat <= 9 ? 'smp' : 'sma' }}" {{ $tingkatAktif ? 'open' : '' }}>
                                                    <summary class="sub-drill-tingkat-kepala">
                                                        <span>Kelas {{ $tingkat }} <small>({{ $tingkat <= 9 ? 'SMP' : 'SMA' }})</small></span>
                                                        <span class="menu-grup-panah" aria-hidden="true">▾</span>
                                                    </summary>
                                                    <div class="sub-drill-rombel">
                                                        <a href="{{ route('kelas.index', ['q' => 'Kelas '.$tingkat]) }}"
                                                           class="rombel-pil {{ $qSaatIni === 'Kelas '.$tingkat ? 'aktif' : '' }}"
                                                           data-menu-teks="semua kelas {{ $tingkat }}">Semua</a>
                                                        @foreach(['A', 'B', 'C', 'D'] as $huruf)
                                                            @php $labelKls = "Kelas {$tingkat}{$huruf}"; @endphp
                                                            <a href="{{ route('kelas.index', ['q' => $labelKls]) }}"
                                                               class="rombel-pil {{ $qSaatIni === $labelKls ? 'aktif' : '' }}"
                                                               data-menu-teks="kelas {{ strtolower($tingkat.$huruf) }} {{ $tingkat }} {{ strtolower($huruf) }}">{{ $tingkat }}{{ $huruf }}</a>
                                                        @endforeach
                                                    </div>
                                                </details>
                                            @endforeach
                                        </div>
                                    </details>
                                @endif

                                @if($r['slug'] === 'materi' && $peran === 'pengajar')
                                    <a href="{{ route('pengajar.soal.index') }}"
                                       data-menu-teks="bank soal dan kunci jawaban konten pembelajaran"
                                       class="menu-item {{ request()->routeIs('pengajar.soal.*') || request()->is('pengajar/soal*') ? 'aktif' : '' }}">
                                        <span class="menu-item-kiri">
                                            <i data-lucide="file-question" class="menu-ikon" aria-hidden="true"></i>
                                            <span class="menu-label"><b>Bank Soal &amp; Kunci Jawaban</b></span>
                                        </span>
                                    </a>
                                @endif

                                @if($r['slug'] === 'tugas')
                                    <a href="{{ route('pengumpulan.index') }}"
                                       data-menu-teks="pengumpulan jawaban penugasan dan evaluasi tugas"
                                       class="menu-item {{ request()->is('pengumpulan*', 'tugas/*/pengumpulan*') ? 'aktif' : '' }}">
                                        <span class="menu-item-kiri">
                                            <i data-lucide="upload-cloud" class="menu-ikon" aria-hidden="true"></i>
                                            <span class="menu-label"><b>Pengumpulan Jawaban</b></span>
                                        </span>
                                    </a>
                                    <a href="{{ route('kuis.index') }}"
                                       data-menu-teks="kuis dan ujian penugasan dan evaluasi"
                                       class="menu-item {{ request()->is('kuis*') ? 'aktif' : '' }}">
                                        <span class="menu-item-kiri">
                                            <i data-lucide="file-check-2" class="menu-ikon" aria-hidden="true"></i>
                                            <span class="menu-label"><b>Kuis dan Ujian</b></span>
                                        </span>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </details>
                @endforeach

                @if(in_array($peran, ['admin', 'pengajar'], true))
                    <details class="menu-grup menu-drilldown" data-grup-id="penilaian-dan-pemantauan" open>
                        <summary class="menu-grup-kepala">
                            <span class="menu-grup-info">
                                <span class="menu-grup-judul">Penilaian dan Pemantauan</span>
                            </span>
                            <span class="menu-grup-panah" aria-hidden="true">▾</span>
                        </summary>
                        <div class="menu-grup-isi">
                            <a href="{{ route('grades.index') }}" data-menu-teks="nilai siswa penilaian dan pemantauan" class="menu-item {{ request()->routeIs('grades.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="award" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Nilai Siswa</b></span>
                                </span>
                            </a>
                            <a href="{{ route('absensi.index') }}" data-menu-teks="presensi kehadiran absensi penilaian dan pemantauan" class="menu-item {{ request()->routeIs('absensi.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="calendar-check" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Presensi Kehadiran</b></span>
                                </span>
                            </a>
                            <a href="{{ route('progress-notes.index') }}" data-menu-teks="catatan perkembangan penilaian dan pemantauan" class="menu-item {{ request()->routeIs('progress-notes.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="notebook-pen" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Catatan Perkembangan</b></span>
                                </span>
                            </a>
                        </div>
                    </details>
                @endif

                <details class="menu-grup menu-drilldown" data-grup-id="informasi-publik" open>
                    <summary class="menu-grup-kepala">
                        <span class="menu-grup-info">
                            <span class="menu-grup-judul">Informasi Publik</span>
                        </span>
                        <span class="menu-grup-panah" aria-hidden="true">▾</span>
                    </summary>
                    <div class="menu-grup-isi">
                        @if($peran === 'admin')
                            <a href="{{ route('admin.pengumuman.index') }}" data-menu-teks="kelola pengumuman informasi publik" class="menu-item {{ request()->routeIs('admin.pengumuman.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="megaphone" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Kelola Pengumuman</b></span>
                                </span>
                            </a>
                            <a href="{{ route('admin.beasiswa.index') }}" data-menu-teks="kelola beasiswa program pendidikan informasi publik" class="menu-item {{ request()->routeIs('admin.beasiswa.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="graduation-cap" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Kelola Beasiswa &amp; Program</b></span>
                                </span>
                            </a>
                            <a href="{{ route('admin.testimoni.index') }}" data-menu-teks="moderasi testimoni umpan balik rating informasi publik" class="menu-item {{ request()->routeIs('admin.testimoni.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="star" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Moderasi Testimoni</b></span>
                                </span>
                            </a>
                        @elseif($peran === 'pengajar')
                            <a href="{{ route('pengajar.pengumuman') }}" data-menu-teks="pengumuman informasi publik pengajar" class="menu-item {{ request()->routeIs('pengajar.pengumuman') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="megaphone" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Pengumuman</b></span>
                                </span>
                            </a>
                            <a href="{{ route('pengajar.beasiswa.index') }}" data-menu-teks="beasiswa program pendidikan informasi publik pengajar" class="menu-item {{ request()->routeIs('pengajar.beasiswa.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="graduation-cap" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Beasiswa &amp; Program</b></span>
                                </span>
                            </a>
                            <a href="{{ route('pengajar.testimoni.index') }}" data-menu-teks="testimoni umpan balik ulasan informasi publik pengajar" class="menu-item {{ request()->routeIs('pengajar.testimoni.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="star" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Testimoni &amp; Ulasan</b></span>
                                </span>
                            </a>
                        @else
                            <a href="{{ route('siswa.pengumuman') }}" data-menu-teks="pengumuman informasi publik siswa" class="menu-item {{ request()->routeIs('siswa.pengumuman') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="megaphone" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Pengumuman</b></span>
                                </span>
                            </a>
                            <a href="{{ route('siswa.beasiswa.index') }}" data-menu-teks="beasiswa program pendidikan informasi publik siswa" class="menu-item {{ request()->routeIs('siswa.beasiswa.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="graduation-cap" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Beasiswa &amp; Program</b></span>
                                </span>
                            </a>
                            <a href="{{ route('siswa.testimoni.index') }}" data-menu-teks="testimoni umpan balik ulasan informasi publik siswa" class="menu-item {{ request()->routeIs('siswa.testimoni.*') ? 'aktif' : '' }}">
                                <span class="menu-item-kiri">
                                    <i data-lucide="star" class="menu-ikon" aria-hidden="true"></i>
                                    <span class="menu-label"><b>Testimoni &amp; Ulasan</b></span>
                                </span>
                            </a>
                        @endif
                    </div>
                </details>
            @else
                <details class="menu-grup menu-drilldown" open>
                    <summary class="menu-grup-kepala">
                        <span class="menu-grup-info">
                            <span class="menu-grup-judul">Navigasi</span>
                            <small class="menu-grup-meta">Akses Cepat</small>
                        </span>
                        <span class="menu-grup-panah" aria-hidden="true">▾</span>
                    </summary>
                    <div class="menu-grup-isi">
                        <a href="{{ route('login') }}" data-menu-teks="masuk login" class="menu-item">
                            <span class="menu-label">
                                <b>Masuk</b>
                            </span>
                        </a>
                        <a href="{{ route('akademik.index') }}" data-menu-teks="data induk akademik" class="menu-item {{ request()->routeIs('akademik.*') ? 'aktif' : '' }}">
                            <span class="menu-label">
                                <b>Data Induk Akademik</b>
                            </span>
                        </a>
                    </div>
                </details>
            @endif
        </nav>
        @if($user)
            <div class="menu-grup menu-bawah">
                <a href="{{ route('profil.edit') }}"
                   data-menu-teks="profil saya akun kata sandi foto"
                   class="menu-item {{ request()->routeIs('profil.*') ? 'aktif' : '' }}">
                    <span class="menu-item-kiri">
                        <i data-lucide="settings" class="menu-ikon" aria-hidden="true"></i>
                        <span class="menu-label">
                            <b>Profil Saya</b>
                            <small class="menu-item-pic">Pengaturan Akun</small>
                        </span>
                    </span>
                </a>
            </div>
        @endif
    </aside>

    <main class="isi">
        <div class="isi-dalam">
        @if(session('sukses') || session('success'))
            <div class="pesan pesan-ok">{{ session('sukses') ?? session('success') }}</div>
        @endif
        @if(session('gagal') || session('error'))
            <div class="pesan pesan-gagal">{{ session('gagal') ?? session('error') }}</div>
        @endif
        @if(isset($errors) && $errors->any())
            <div class="pesan pesan-gagal">
                <strong>Periksa kembali isian Anda:</strong>
                <ul>
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @hasSection('isi')
            @unless(request()->routeIs('beranda'))
                <div class="halaman-kepala">
                    <div>
                        @hasSection('navigasi')
                            <div class="halaman-navigasi">@yield('navigasi')</div>
                        @endif
                        <h1>@yield('judul')</h1>
                        @hasSection('sub')<p class="halaman-sub">@yield('sub')</p>@endif
                    </div>
                    <div class="halaman-aksi">@yield('aksi')</div>
                </div>
            @endunless

            @yield('isi')
        @else
            <div class="portal-konten">
                @yield('content')
            </div>
        @endif
        </div>
    </main>
</div>

<script>
    (function () {
        const sb = document.getElementById('sidebar');
        const bd = document.getElementById('sidebar-backdrop');
        const toggle = () => {
            sb?.classList.toggle('terbuka');
            bd?.classList.toggle('aktif', sb?.classList.contains('terbuka'));
        };
        document.querySelector('[data-togglesb]')?.addEventListener('click', toggle);
        bd?.addEventListener('click', toggle);
    })();

    (function () {
        const sidebar = document.getElementById('sidebar');
        if (!sidebar) { return; }

        const kunci = 'gulir-sidebar';
        const simpan = function () { sessionStorage.setItem(kunci, String(sidebar.scrollTop)); };
        const disimpan = sessionStorage.getItem(kunci);

        if (disimpan !== null) {
            sidebar.scrollTop = parseInt(disimpan, 10) || 0;
        } else {
            const aktif = sidebar.querySelector('.menu-item.aktif');
            if (aktif) { sidebar.scrollTop = aktif.offsetTop - sidebar.clientHeight / 2; }
        }

        sidebar.addEventListener('scroll', simpan, { passive: true });
        sidebar.addEventListener('click', function (e) {
            if (e.target.closest('a')) { simpan(); }
        });

        // Simpan status buka/tutup tiap grup drill-down & filter pencarian menu sidebar
        const grupList = Array.from(sidebar.querySelectorAll('details.menu-drilldown'));
        grupList.forEach(function (det) {
            const id = det.dataset.grupId;
            if (!id) return;
            const adaAktif = det.querySelector('.menu-item.aktif, .rombel-pil.aktif');
            const tersimpan = sessionStorage.getItem('drill-grup-' + id);
            if (adaAktif) {
                det.open = true;
            } else if (tersimpan !== null) {
                det.open = tersimpan === '1';
            }
            det.addEventListener('toggle', function () {
                if (!inputCari || !inputCari.value.trim()) {
                    sessionStorage.setItem('drill-grup-' + id, det.open ? '1' : '0');
                }
            });
        });

        const inputCari = document.getElementById('cari-menu-sidebar');
        const inputCariTopbar = document.getElementById('topbar-search-menu');
        const pesanKosong = document.getElementById('sidebar-cari-kosong');
        const btnBukaSemua = document.getElementById('btn-buka-semua-menu');
        const btnTutupSemua = document.getElementById('btn-tutup-semua-menu');

        inputCariTopbar?.addEventListener('input', function () {
            if (inputCari) {
                inputCari.value = inputCariTopbar.value;
                inputCari.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });

        btnBukaSemua?.addEventListener('click', function () {
            sidebar.querySelectorAll('details.menu-drilldown, details.sub-drilldown, details.sub-drill-tingkat').forEach(function (d) {
                d.open = true;
            });
        });

        btnTutupSemua?.addEventListener('click', function () {
            sidebar.querySelectorAll('details.menu-drilldown').forEach(function (d) {
                if (!d.querySelector('.menu-item.aktif, .rombel-pil.aktif')) {
                    d.open = false;
                }
            });
        });

        inputCari?.addEventListener('input', function () {
            const q = inputCari.value.trim().toLowerCase();
            let totalCocok = 0;

            const berandaLink = sidebar.querySelector('.tautan-beranda');
            if (berandaLink) {
                const cocokBeranda = !q || (berandaLink.dataset.menuTeks || berandaLink.textContent).toLowerCase().includes(q);
                berandaLink.style.display = cocokBeranda ? '' : 'none';
                if (cocokBeranda) totalCocok++;
            }

            grupList.forEach(function (grup) {
                const judulGrup = (grup.querySelector('.menu-grup-judul')?.textContent || '').toLowerCase();
                const items = Array.from(grup.querySelectorAll('.menu-item'));
                let grupCocok = false;

                items.forEach(function (item) {
                    const teks = ((item.dataset.menuTeks || '') + ' ' + item.textContent + ' ' + judulGrup).toLowerCase();
                    const cocok = !q || teks.includes(q);
                    item.style.display = cocok ? '' : 'none';
                    if (cocok) {
                        grupCocok = true;
                        totalCocok++;
                    }
                });

                // Cek sub-drilldown kelas (7A - 12D)
                const subDrill = grup.querySelector('details.sub-drilldown');
                if (subDrill) {
                    let subCocok = false;
                    const tingkatDetails = Array.from(subDrill.querySelectorAll('details.sub-drill-tingkat'));
                    tingkatDetails.forEach(function (tk) {
                        const rombels = Array.from(tk.querySelectorAll('.rombel-pil'));
                        let tkCocok = false;
                        rombels.forEach(function (rb) {
                            const rbTeks = ((rb.dataset.menuTeks || '') + ' ' + rb.textContent).toLowerCase();
                            const c = !q || rbTeks.includes(q) || (tk.dataset.menuTeks || '').toLowerCase().includes(q);
                            rb.style.display = c ? '' : 'none';
                            if (c) tkCocok = true;
                        });
                        tk.style.display = tkCocok ? '' : 'none';
                        if (q && tkCocok) tk.open = true;
                        if (tkCocok) subCocok = true;
                    });
                    subDrill.style.display = subCocok ? '' : 'none';
                    if (q && subCocok) {
                        subDrill.open = true;
                        const kelasItem = grup.querySelector('a.menu-item[href*="/kelas"]');
                        if (kelasItem) kelasItem.style.display = '';
                        grupCocok = true;
                        totalCocok++;
                    }
                }

                grup.style.display = grupCocok ? '' : 'none';
                if (q && grupCocok) {
                    grup.open = true;
                }
            });

            if (pesanKosong) {
                pesanKosong.style.display = totalCocok === 0 ? 'block' : 'none';
            }
        });
    })();

    document.querySelectorAll('[data-konfirmasi]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (!confirm(f.dataset.konfirmasi)) { e.preventDefault(); }
        });
    });

    document.querySelectorAll('input[data-maks], textarea[data-maks], input[data-min]').forEach(function (el) {
        const keluaran = document.querySelector('[data-hitung="' + el.id + '"]');
        if (!keluaran) { return; }

        const min = parseInt(el.dataset.min || '0', 10);
        const maks = parseInt(el.dataset.maks || '0', 10);
        const digit = !!el.dataset.digit;
        const label = el.dataset.label || 'data ini';
        const satuan = digit ? 'digit' : 'karakter';

        function bersih() {
            keluaran.textContent = '';
            keluaran.classList.remove('kurang', 'cukup');
        }

        function perbarui() {
            if (digit) {
                const angka = el.value.replace(/\D/g, '');
                if (angka !== el.value) { el.value = angka; }
            }

            const n = el.value.length;
            bersih();
            if (n === 0) { return; }

            if (min && n < min) {
                keluaran.textContent = digit
                    ? 'Masukkan nomor ' + label + ' yang valid, ' + min + ' digit.'
                    : 'Masukkan ' + label + ' yang valid, minimal ' + min + ' karakter.';
                keluaran.classList.add('kurang');
                return;
            }

            if (min) {
                keluaran.textContent = digit
                    ? label + ' sudah sesuai.'
                    : label + ' sudah sesuai (' + n + ' ' + satuan + ').';
                keluaran.classList.add('cukup');
                return;
            }

            if (maks) { keluaran.textContent = n + ' / ' + maks + ' ' + satuan; }
        }

        el.addEventListener('input', perbarui);
        perbarui();
    });

    (function () {
        const bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
            'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const dua = (n) => String(n).padStart(2, '0');

        document.querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(function (el) {
            const keluaran = document.querySelector('[data-tanggal="' + el.id + '"]');
            if (!keluaran) { return; }

            function perbarui() {
                if (!el.value) { keluaran.textContent = ''; return; }
                const hanyaTanggal = el.value.length === 10;
                const d = new Date(el.value + (hanyaTanggal ? 'T00:00' : ''));
                if (isNaN(d)) { keluaran.textContent = ''; return; }

                const jam = d.getHours() + '.' + dua(d.getMinutes());
                keluaran.textContent = 'Dibaca sebagai ' + hari[d.getDay()] + ', ' + d.getDate() + ' '
                    + bulan[d.getMonth()] + ' ' + d.getFullYear()
                    + (hanyaTanggal ? '' : ' pukul ' + jam) + '.';
            }

            el.addEventListener('input', perbarui);
            perbarui();
        });
    })();

    (function () {
        const grid = document.querySelector('[data-metode-peta]');
        const pilih = grid && grid.querySelector('[data-tugas-pilih]');
        if (!pilih) { return; }

        const peta = JSON.parse(grid.dataset.metodePeta || '{}');
        const nama = { berkas: 'mengunggah berkas', tautan: 'menyalin tautan', ketikan: 'mengetik jawaban' };

        function terapkan() {
            const metode = peta[pilih.value];
            grid.querySelectorAll('[data-untuk]').forEach(function (medan) {
                const cocok = !metode || medan.dataset.untuk.split(' ').indexOf(metode) !== -1;
                medan.classList.toggle('medan-sumbat', !cocok);
                medan.querySelectorAll('input, textarea, select').forEach(function (el) { el.disabled = !cocok; });
            });

            let catatan = document.getElementById('catatan-metode');
            if (!catatan) {
                catatan = document.createElement('p');
                catatan.id = 'catatan-metode';
                catatan.className = 'pesan-isian catatan-metode';
                grid.parentNode.insertBefore(catatan, grid);
            }
            catatan.textContent = metode
                ? 'Pengajar meminta tugas ini dikumpulkan dengan ' + nama[metode] + '.'
                : 'Pilih tugas terlebih dahulu untuk melihat cara pengumpulannya.';
        }

        pilih.addEventListener('change', terapkan);
        terapkan();
    })();

    (function () {
        const btn = document.getElementById('btn-toggle-tema');
        if (!btn) { return; }

        function sinkronStatus() {
            const gelap = document.documentElement.getAttribute('data-theme') === 'dark';
            btn.setAttribute('aria-pressed', gelap ? 'true' : 'false');
            btn.setAttribute('title', gelap ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
        }

        btn.addEventListener('click', function () {
            const gelap = document.documentElement.getAttribute('data-theme') === 'dark';
            if (gelap) {
                document.documentElement.removeAttribute('data-theme');
                try { localStorage.setItem('belajaryuk_theme', 'light'); } catch (e) {}
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
                try { localStorage.setItem('belajaryuk_theme', 'dark'); } catch (e) {}
            }
            sinkronStatus();
        });

        sinkronStatus();
    })();
</script>
<script src="https://unpkg.com/lucide@latest"></script>
<script>if (window.lucide) { window.lucide.createIcons(); }</script>
@yield('scripts')
@stack('skrip')
</body>
</html>
