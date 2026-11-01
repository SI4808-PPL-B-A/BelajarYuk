<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'BelajarYuk') · BelajarYuk</title>
    <link rel="icon" href="{{ asset('logo-belajaryuk.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
@php
    $user = auth()->user();
    $peranLabel = ['admin' => 'Admin', 'pengajar' => 'Pengajar', 'siswa' => 'Siswa'][$user->peran] ?? $user->peran;
    $menu = collect(config('resources'))
        ->filter(fn ($r) => ! ($r['hide_menu'] ?? false) && in_array($user->peran, $r['read'], true))
        ->groupBy('kelompok');
    $notifikasi = App\Models\Notifikasi::where('id_penerima', $user->id_pengguna)->whereNull('dibaca_pada')->count();
@endphp
<body class="app peran-{{ $user->peran ?? '' }} @yield('kelas-body')">

<header class="topbar">
    <div class="topbar-kiri">
        <button class="toggle" data-togglesb aria-label="Buka menu">☰</button>
        <a class="merek" href="{{ route('beranda') }}">
            <img src="{{ asset('logo-belajaryuk.png') }}" alt="Logo BelajarYuk" class="merek-logo">
            <span class="merek-teks"><b>Belajar</b><i>Yuk</i></span>
        </a>
        <span class="merek-sub">Platform Pembelajaran Terpadu</span>
    </div>
    <div class="topbar-kanan">
        <a class="lonceng" href="{{ route('notifikasi.index') }}" title="Notifikasi">
            🔔@if($notifikasi)<span class="badge-n">{{ $notifikasi }}</span>@endif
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
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="btn-gelap" type="submit">Keluar</button>
        </form>
    </div>
</header>

<div class="kerangka">
    <aside class="sidebar" id="sidebar">
        <nav>
            <a class="tautan-beranda {{ request()->routeIs('beranda') ? 'aktif' : '' }}" href="{{ route('beranda') }}">
                Beranda <span class="poV">{{ $peranLabel }}</span>
            </a>
            @foreach($menu as $kelompok => $items)
                <div class="menu-grup">
                    <h4>{{ $kelompok }}</h4>
                    @foreach($items as $kunci => $r)
                        <a href="{{ route($r['slug'].'.index') }}"
                           class="menu-item {{ request()->is($r['slug'].'*') ? 'aktif' : '' }}">
                            <span class="menu-label">{{ $r['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="menu-grup menu-bawah">
            <a href="{{ route('profil.edit') }}"
               class="menu-item {{ request()->routeIs('profil.*') ? 'aktif' : '' }}">
                <span class="menu-label">Profil Saya</span>
            </a>
        </div>
    </aside>

    <main class="isi">
        @if(session('sukses'))
            <div class="pesan pesan-ok">{{ session('sukses') }}</div>
        @endif
        @if(session('gagal'))
            <div class="pesan pesan-gagal">{{ session('gagal') }}</div>
        @endif
        @if($errors->any())
            <div class="pesan pesan-gagal">
                <strong>Periksa kembali isian Anda:</strong>
                <ul>
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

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
    </main>
</div>

<script>
    document.querySelector('[data-togglesb]')?.addEventListener('click', function () {
        document.getElementById('sidebar').classList.toggle('terbuka');
    });

    // Posisi gulir menu disimpan antar halaman: berpindah modul tidak boleh
    // membuat daftar menu kembali ke atas, dan menu aktif tetap terlihat.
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
        // Klik tautan menu selalu menyimpan posisi, termasuk saat pindah halaman.
        sidebar.addEventListener('click', function (e) {
            if (e.target.closest('a')) { simpan(); }
        });
    })();

    document.querySelectorAll('[data-konfirmasi]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (!confirm(f.dataset.konfirmasi)) { e.preventDefault(); }
        });
    });

    // Penghitung panjang isian: batas maksimum dikunci lewat maxlength, sedangkan
    // peringatan baru muncul setelah pengguna mengetik dan batas minimum belum terpenuhi.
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

    // Tanggal dan jam dibaca gaya Indonesia dengan pola 24 jam. Isian tetap dikirim
    // apa adanya (format ISO), jadi hanya cara membacanya yang disesuaikan.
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

    // Formulir pengumpulan mengikuti cara yang diminta pengajar pada tugasnya.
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
@stack('skrip')
</body>
</html>
