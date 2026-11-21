<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('judul')@yield('judul') · BelajarYuk@else@yield('title', 'BelajarYuk · Platform Pembelajaran Terpadu')@endif</title>
    <link rel="icon" href="{{ asset('logo-belajaryuk.png') }}" type="image/png">
    @hasSection('content')
        <script>window.tailwind = { config: { corePlugins: { preflight: false } } };</script>
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('gaya')
</head>
@php
    $user = auth()->user();
    $peran = $user?->peran ?? null;
    $peranLabel = ['admin' => 'Admin', 'pengajar' => 'Pengajar', 'siswa' => 'Siswa'][$peran] ?? 'Tamu';
    $menu = $user
        ? collect(config('resources'))
            ->filter(fn ($r) => ! ($r['hide_menu'] ?? false) && in_array($peran, $r['read'], true))
            ->groupBy('kelompok')
        : collect();
    $notifikasi = $user
        ? App\Models\Notifikasi::where('id_penerima', $user->id_pengguna)->whereNull('dibaca_pada')->count()
        : 0;
@endphp
<body class="app peran-{{ $peran ?? 'tamu' }} @yield('kelas-body')">

<header class="topbar">
    <div class="topbar-kiri">
        <button class="toggle" data-togglesb aria-label="Buka menu">☰</button>
        <a class="merek" href="{{ $user ? route('beranda') : url('/') }}">
            <img src="{{ asset('logo-belajaryuk.png') }}" alt="Logo BelajarYuk" class="merek-logo">
            <span class="merek-teks"><b>Belajar</b><i>Yuk</i></span>
        </a>
        <span class="merek-sub">Platform Pembelajaran Terpadu</span>
    </div>
    <div class="topbar-kanan">
        @if($user)
            <a class="lonceng" href="{{ route('notifikasi.index') }}" title="Notifikasi" aria-label="Notifikasi">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>@if($notifikasi)<span class="badge-n">{{ $notifikasi }}</span>@endif
            </a>
            <a class="akun-box" href="{{ route('profil.edit') }}">
                @if($user->foto_profil)
                    <img class="avatar avatar-topbar" src="{{ asset('uploads/profil/'.$user->foto_profil) }}" alt="Foto {{ $user->nama }}">
                @else
                    <span class="avatar avatar-topbar avatar-inisial">{{ Str::of($user->nama)->substr(0,1) }}</span>
                @endif
                <span class="peran-chip">{{ $peranLabel }}</span>
                <span class="peran-akun">
                    <strong>{{ $user->nama }}</strong>
                    <small>{{ $user->email }}</small>
                </span>
            </a>
            <form method="post" action="{{ route('keluar') }}">
                @csrf
                <button class="btn-gelap" type="submit">Keluar</button>
            </form>
        @else
            <a class="tombol tombol-utama" href="{{ route('login') }}">Masuk</a>
        @endif
    </div>
</header>

<div class="sidebar-backdrop" id="sidebar-backdrop"></div>
<div class="kerangka">
    <aside class="sidebar" id="sidebar">
        <nav>
            @if($user)
                <a class="tautan-beranda {{ request()->routeIs('beranda') ? 'aktif' : '' }}" href="{{ route('beranda') }}">
                    Beranda <span class="poV">{{ $peranLabel }}</span>
                </a>

                <div class="menu-grup">
                    <h4>Ruang Cepat</h4>
                    @if($peran === 'admin')
                        <a href="{{ route('admin.dashboard') }}" class="menu-item {{ request()->routeIs('admin.dashboard') ? 'aktif' : '' }}">
                            <span class="menu-label">Ringkasan Admin</span>
                        </a>
                        <a href="{{ route('admin.pengguna.index') }}" class="menu-item {{ request()->routeIs('admin.pengguna.*') ? 'aktif' : '' }}">
                            <span class="menu-label">Kelola Pengguna</span>
                        </a>
                        <a href="{{ route('akademik.index') }}" class="menu-item {{ request()->routeIs('akademik.*') ? 'aktif' : '' }}">
                            <span class="menu-label">Dashboard Akademik</span>
                        </a>
                        <a href="{{ route('admin.pengumuman.index') }}" class="menu-item {{ request()->routeIs('admin.pengumuman.*') ? 'aktif' : '' }}">
                            <span class="menu-label">Kelola Pengumuman</span>
                        </a>
                        <a href="{{ route('attendance.index') }}" class="menu-item {{ request()->routeIs('attendance.*') ? 'aktif' : '' }}">
                            <span class="menu-label">Presensi Kehadiran</span>
                        </a>
                        <a href="{{ route('forum.index') }}" class="menu-item {{ request()->routeIs('forum.*') ? 'aktif' : '' }}">
                            <span class="menu-label">Forum Kelas</span>
                        </a>
                    @elseif($peran === 'pengajar')
                        <a href="{{ route('pengajar.dashboard') }}" class="menu-item {{ request()->routeIs('pengajar.dashboard', 'dashboard.pengajar') ? 'aktif' : '' }}">
                            <span class="menu-label">Dashboard Tugas</span>
                        </a>
                        @if(Route::has('pengajar.konten.index'))
                            <a href="{{ route('pengajar.konten.index') }}" class="menu-item {{ request()->routeIs('pengajar.konten.*') ? 'aktif' : '' }}">
                                <span class="menu-label">Kelola Konten &amp; Materi</span>
                            </a>
                        @endif
                        <a href="{{ route('attendance.index') }}" class="menu-item {{ request()->routeIs('attendance.*') ? 'aktif' : '' }}">
                            <span class="menu-label">Presensi Kehadiran</span>
                        </a>
                        <a href="{{ route('pengajar.pengumuman') }}" class="menu-item {{ request()->routeIs('pengajar.pengumuman') ? 'aktif' : '' }}">
                            <span class="menu-label">Pengumuman</span>
                        </a>
                        <a href="{{ route('forum.index') }}" class="menu-item {{ request()->routeIs('forum.*') ? 'aktif' : '' }}">
                            <span class="menu-label">Forum Kelas</span>
                        </a>
                    @else
                        <a href="{{ route('siswa.dashboard') }}" class="menu-item {{ request()->routeIs('siswa.dashboard', 'dashboard.siswa') ? 'aktif' : '' }}">
                            <span class="menu-label">Dashboard Tugas</span>
                        </a>
                        <a href="{{ route('siswa.pengumuman') }}" class="menu-item {{ request()->routeIs('siswa.pengumuman') ? 'aktif' : '' }}">
                            <span class="menu-label">Pengumuman</span>
                        </a>
                        <a href="{{ route('forum.index') }}" class="menu-item {{ request()->routeIs('forum.*') ? 'aktif' : '' }}">
                            <span class="menu-label">Forum Kelas</span>
                        </a>
                    @endif
                </div>

                @foreach($menu as $kelompok => $items)
                    <div class="menu-grup">
                        <h4>{{ $kelompok }}</h4>
                        @foreach($items as $kunci => $r)
                            <a href="{{ route(($r['route_prefix'] ?? $r['slug']).'.index') }}"
                               class="menu-item {{ request()->is($r['slug'], $r['slug'].'/*') ? 'aktif' : '' }}">
                                <span class="menu-label">{{ $r['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            @else
                <div class="menu-grup">
                    <h4>Navigasi</h4>
                    <a href="{{ route('login') }}" class="menu-item">
                        <span class="menu-label">Masuk</span>
                    </a>
                    <a href="{{ route('akademik.index') }}" class="menu-item {{ request()->routeIs('akademik.*') ? 'aktif' : '' }}">
                        <span class="menu-label">Data Induk Akademik</span>
                    </a>
                    <a href="{{ route('attendance.index') }}" class="menu-item {{ request()->routeIs('attendance.*') ? 'aktif' : '' }}">
                        <span class="menu-label">Presensi Kehadiran</span>
                    </a>
                </div>
            @endif
        </nav>
        @if($user)
            <div class="menu-grup menu-bawah">
                <a href="{{ route('profil.edit') }}"
                   class="menu-item {{ request()->routeIs('profil.*') ? 'aktif' : '' }}">
                    <span class="menu-label">Profil Saya</span>
                </a>
            </div>
        @endif
    </aside>

    <main class="isi">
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

            @yield('isi')
        @else
            <div class="portal-konten">
                @yield('content')
            </div>
        @endif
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
</script>
@yield('scripts')
@stack('skrip')
</body>
</html>
