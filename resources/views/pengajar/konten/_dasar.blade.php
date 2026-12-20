<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'BelajarYuk · Platform Pembelajaran Terpadu')</title>
  <script>window.tailwind = { config: { corePlugins: { preflight: false } } };</script>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    :root {
      --ink: #111111;
      --muted: #52525b;
      --garis: #111111;
      --garis-halus: #e4e4e7;
      --latar: #f7f7f7;
      --putih: #ffffff;
      --merah: #dc2626;
      --hijau: #15803d;
      --bayangan: 4px 4px 0px #111111;
      --bayangan-kecil: 2px 2px 0px #111111;
      --radius: 12px;
    }

    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body {
      font-family: "Segoe UI", Inter, system-ui, -apple-system, Roboto, "Helvetica Neue", sans-serif;
      color: var(--ink);
      background: var(--latar);
      font-size: 15px;
      line-height: 1.55;
    }
    a { color: inherit; text-decoration: none; }
    h1, h2, h3, h4 { margin: 0; font-weight: 800; letter-spacing: -.02em; color: var(--ink); }

    /* ── Topbar (identik dengan layouts/portal.blade.php di main) ── */
    .topbar {
      position: sticky; top: 0; z-index: 40;
      display: flex; align-items: center; justify-content: space-between;
      gap: 16px; height: 66px; padding: 0 22px;
      background: var(--putih); border-bottom: 2px solid var(--garis);
    }
    .topbar-kiri { display: flex; align-items: center; gap: 14px; min-width: 0; }
    .topbar-kanan { display: flex; align-items: center; gap: 12px; }
    .merek { display: flex; align-items: center; }
    .merek-logo-box {
      height: 36px; width: 36px; border-radius: 8px; border: 2px solid #111;
      background: #111; color: #fff; display: inline-flex; align-items: center; justify-content: center;
      font-weight: 900; font-size: 14px;
    }
    .merek-teks { font-size: 20px; letter-spacing: -.03em; margin-left: 8px; color: #111; }
    .merek-teks b { font-weight: 900; }
    .merek-teks i { font-style: normal; font-weight: 900; text-decoration: underline; text-decoration-thickness: 2.5px; text-underline-offset: 3px; }
    .merek-sub {
      font-size: 12px; font-weight: 600; color: var(--muted); padding-left: 14px;
      border-left: 2px solid var(--garis-halus);
    }
    .toggle {
      display: none; background: #fff; border: 2px solid var(--garis);
      border-radius: 8px; width: 36px; height: 34px; font-size: 16px; font-weight: 700; cursor: pointer;
      box-shadow: var(--bayangan-kecil);
    }
    .lonceng {
      position: relative; font-size: 17px; padding: 6px 8px;
      border: 2px solid var(--garis); border-radius: 8px; background: #fff;
      display: inline-flex; align-items: center; justify-content: center;
    }
    .akun-box {
      display: flex; align-items: center; gap: 10px; padding: 4px 12px 4px 5px;
      border: 2px solid var(--garis); border-radius: 999px; background: #fff;
    }
    .avatar-inisial {
      width: 32px; height: 32px; border-radius: 50%; border: 2px solid var(--garis);
      background: #111; color: #fff; font-weight: 800; font-size: 13px;
      display: inline-flex; align-items: center; justify-content: center;
    }
    .peran-chip {
      display: inline-block; padding: 2px 10px; border-radius: 6px;
      font-size: 10.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
      color: #fff; background: #111; border: 1.5px solid #111;
    }
    .peran-akun { display: flex; flex-direction: column; line-height: 1.2; }
    .peran-akun strong { font-size: 13.5px; color: var(--ink); font-weight: 700; }
    .peran-akun small { color: var(--muted); font-size: 11.5px; }

    /* ── Kerangka & Sidebar Drill-Down (identik dengan main) ── */
    .kerangka { display: flex; align-items: flex-start; min-height: calc(100vh - 66px); }
    .sidebar {
      width: 274px; flex: 0 0 274px; align-self: stretch;
      position: sticky; top: 66px; height: calc(100vh - 66px); overflow-y: auto;
      background: var(--putih); border-right: 2px solid var(--garis);
      color: var(--ink); padding: 18px 14px 28px;
    }
    .sidebar-cari-bungkus {
      margin-bottom: 14px; padding-bottom: 12px; border-bottom: 2px solid var(--garis-halus);
    }
    .sidebar-cari {
      width: 100%; padding: 8px 11px; font-size: 12.8px; font-weight: 600;
      border: 2px solid #111; border-radius: 8px; background: #fafafa;
      box-shadow: 2px 2px 0 #111; outline: none; font-family: inherit;
    }
    .sidebar-cari:focus { background: #fff; box-shadow: 3px 3px 0 #111; }
    .sidebar-kosong {
      font-size: 12.5px; font-weight: 700; color: var(--muted);
      text-align: center; padding: 12px 8px; margin: 0 0 12px;
      border: 1.5px dashed #111; border-radius: 8px; background: #fafafa;
    }
    .tautan-beranda {
      display: flex; align-items: center; justify-content: space-between;
      padding: 10px 13px; border-radius: 9px; font-weight: 800; color: #111;
      background: #fff; border: 2px solid #111; margin-bottom: 18px;
    }
    .poV { font-size: 10px; letter-spacing: .08em; text-transform: uppercase; font-weight: 800; opacity: .75; }

    details.menu-drilldown {
      border: 1.5px solid #111; border-radius: 10px; background: #fff;
      margin-bottom: 10px; overflow: hidden; box-shadow: 2px 2px 0 #111;
    }
    details.menu-drilldown > summary.menu-grup-kepala {
      list-style: none; cursor: pointer; user-select: none;
      display: flex; align-items: center; justify-content: space-between; gap: 8px;
      padding: 8px 11px; font-size: 11px; color: #111; font-weight: 900;
      background: #f4f4f5; border-bottom: 1.5px solid transparent; transition: background .12s;
    }
    details.menu-drilldown > summary.menu-grup-kepala::-webkit-details-marker { display: none; }
    details.menu-drilldown > summary.menu-grup-kepala:hover { background: #e4e4e7; }
    details.menu-drilldown[open] > summary.menu-grup-kepala { border-bottom-color: #111; }
    .menu-grup-info { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
    .menu-grup-judul { font-size: 11px; letter-spacing: .07em; text-transform: uppercase; font-weight: 900; color: #111; }
    .menu-grup-meta { font-size: 10.5px; font-weight: 700; color: #52525b; line-height: 1.25; }
    .menu-grup-panah { display: inline-block; font-size: 12px; line-height: 1; transition: transform .15s ease; }
    details.menu-drilldown:not([open]) > summary .menu-grup-panah { transform: rotate(-90deg); }
    .menu-grup-isi { padding: 6px 7px 7px; display: flex; flex-direction: column; gap: 2px; }

    .menu-item {
      display: flex; align-items: center; justify-content: space-between; gap: 8px;
      padding: 7px 10px; border-radius: 8px; font-size: 13.2px; font-weight: 600;
      color: #27272a; border: 1.5px solid transparent; margin-bottom: 1px; transition: .1s;
    }
    .menu-item:hover { background: #f4f4f5; border-color: #111; color: #111; }
    .menu-item.aktif {
      background: #111; color: #fff; border-color: #111; font-weight: 700;
      box-shadow: 2px 2px 0 #71717a;
    }
    .menu-item.nonaktif { opacity: 0.5; cursor: not-allowed; }
    .menu-item.nonaktif:hover { background: transparent; border-color: transparent; color: #27272a; }
    .menu-label { min-width: 0; display: flex; flex-direction: column; gap: 1px; }
    .menu-label b { font-weight: 700; font-size: 13px; line-height: 1.25; }
    .menu-item-pic { font-size: 10.8px; font-weight: 600; color: #71717a; line-height: 1.2; }
    .menu-item.aktif .menu-item-pic { color: #d4d4d8; }

    .isi { flex: 1; min-width: 0; padding: 24px 30px 44px; }

    /* ── Pesan & Panel Drill-Down (identik dengan public/css/app.css di main) ── */
    .pesan {
      padding: 12px 16px; border-radius: 10px; margin-bottom: 18px;
      font-size: 13.5px; font-weight: 600; border: 2px solid #111; box-shadow: 3px 3px 0 #111;
    }
    .pesan-ok { background: #dcfce7; color: #14532d; }
    .pesan-gagal { background: #fee2e2; color: #7f1d1d; }
    .pesan-gagal ul { margin: 6px 0 0 18px; padding: 0; }

    details.drill-panel {
      background: #fff; border: 2px solid #111; border-radius: 12px;
      box-shadow: 4px 4px 0 #111; overflow: hidden; margin-bottom: 14px;
    }
    details.drill-panel > summary.drill-kepala {
      list-style: none; cursor: pointer; user-select: none;
      display: flex; align-items: center; justify-content: space-between; gap: 12px;
      padding: 13px 18px; background: #f4f4f5; border-bottom: 2px solid transparent;
      font-weight: 800; font-size: 14.5px; color: #111; transition: background .12s;
    }
    details.drill-panel > summary.drill-kepala::-webkit-details-marker { display: none; }
    details.drill-panel > summary.drill-kepala:hover { background: #e4e4e7; }
    details.drill-panel[open] > summary.drill-kepala { border-bottom-color: #111; background: #fff; }
    .drill-kepala-kiri { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .drill-kepala-kanan { display: flex; align-items: center; gap: 10px; }
    .drill-lencana {
      display: inline-flex; align-items: center; padding: 2px 10px;
      border-radius: 999px; font-size: 11.5px; font-weight: 800;
      background: #111; color: #fff; border: 1.5px solid #111;
    }
    .drill-sublencana {
      display: inline-flex; align-items: center; padding: 2px 9px;
      border-radius: 6px; font-size: 11.5px; font-weight: 700;
      background: #f4f4f5; color: #111; border: 1.5px solid #111;
    }
    .drill-panah {
      display: inline-flex; align-items: center; justify-content: center;
      width: 26px; height: 26px; border: 1.5px solid #111; border-radius: 6px;
      background: #fff; font-size: 13px; font-weight: 900; transition: transform .15s ease;
    }
    details.drill-panel:not([open]) > summary.drill-kepala .drill-panah { transform: rotate(-90deg); }
    .drill-topik-wadah { padding: 14px 16px; display: grid; gap: 12px; background: #fafafa; }
    details.drill-subpanel {
      background: #fff; border: 2px solid #111; border-radius: 10px;
      box-shadow: 2px 2px 0 #111; overflow: hidden;
    }
    details.drill-subpanel > summary.drill-subkepala {
      list-style: none; cursor: pointer; user-select: none;
      display: flex; align-items: center; justify-content: space-between; gap: 10px;
      padding: 10px 14px; background: #f4f4f5; border-bottom: 1.5px solid transparent;
      font-weight: 800; font-size: 13.5px; color: #111;
    }
    details.drill-subpanel > summary.drill-subkepala::-webkit-details-marker { display: none; }
    details.drill-subpanel > summary.drill-subkepala:hover { background: #e4e4e7; }
    details.drill-subpanel[open] > summary.drill-subkepala { border-bottom-color: #111; background: #fff; }
    details.drill-subpanel:not([open]) > summary.drill-subkepala .drill-panah { transform: rotate(-90deg); }
    .drill-aksi-cepat { display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap; }

    /* Keselarasan kelas portal-konten seperti di main */
    .portal-konten .border-thick,
    .portal-konten .pbi-card,
    .portal-konten .calendar-card {
      border: 2px solid #111 !important;
      border-radius: 12px !important;
      box-shadow: 4px 4px 0 #111 !important;
    }
    .portal-konten .btn-brutal,
    .portal-konten .btn-black {
      border: 2px solid #111 !important;
      border-radius: 8px !important;
      font-weight: 700 !important;
      box-shadow: 2px 2px 0 #111 !important;
      transition: .12s ease !important;
    }
    .portal-konten .btn-brutal:hover,
    .portal-konten .btn-black:hover {
      transform: translate(-1px, -1px) !important;
      box-shadow: 3px 3px 0 #111 !important;
    }
    .portal-konten .table-wrap {
      border: 2px solid #111 !important;
      border-radius: 10px !important;
    }

    .sidebar-backdrop {
      display: none; position: fixed; inset: 0; top: 66px; z-index: 45;
      background: rgba(17, 17, 17, 0.45);
    }
    .sidebar-backdrop.aktif { display: block; }

    @media (max-width: 900px) {
      .merek-sub { display: none; }
      .toggle { display: inline-flex; align-items: center; justify-content: center; }
      .sidebar {
        position: fixed; left: 0; top: 66px; z-index: 50; width: min(280px, 84vw);
        transform: translateX(-105%); transition: transform .2s ease; box-shadow: 6px 0 0 #111;
      }
      .sidebar.terbuka { transform: none; }
      .isi { padding: 18px 16px 36px; max-width: 100vw; overflow-x: hidden; }
    }
  </style>
</head>
@php
  $peranAktif = request()->is('siswa/*') ? 'siswa' : (request()->is('admin/*') ? 'admin' : 'pengajar');
  $profilPeran = match ($peranAktif) {
    'siswa' => ['chip' => 'Siswa', 'inisial' => 'S', 'nama' => 'Siswa BelajarYuk', 'email' => 'siswa@belajaryuk.com', 'beranda' => route('siswa.konten.index')],
    'admin' => ['chip' => 'Admin', 'inisial' => 'A', 'nama' => 'Admin BelajarYuk', 'email' => 'admin@belajaryuk.com', 'beranda' => route('admin.konten.index')],
    default => ['chip' => 'Pengajar', 'inisial' => 'M', 'nama' => 'Muhammad Manhal S.', 'email' => 'pengajar@belajaryuk.com', 'beranda' => route('pengajar.konten.index')],
  };
@endphp
<body class="app peran-{{ $peranAktif }}">
  {{-- Layout cadangan standalone: dipakai hanya bila layouts.app (di main) belum ada --}}
  <header class="topbar">
    <div class="topbar-kiri">
      <button class="toggle" data-togglesb aria-label="Buka menu">☰</button>
      <a class="merek" href="{{ $profilPeran['beranda'] }}">
        <span class="merek-logo-box">BY</span>
        <span class="merek-teks"><b>Belajar</b><i>Yuk</i></span>
      </a>
      <span class="merek-sub">Platform Pembelajaran Terpadu</span>
    </div>
    <div class="topbar-kanan">
      <span class="lonceng" title="Notifikasi" aria-label="Notifikasi">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
          <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
      </span>
      <div class="akun-box">
        <span class="avatar-inisial">{{ $profilPeran['inisial'] }}</span>
        <span class="peran-chip">{{ $profilPeran['chip'] }}</span>
        <span class="peran-akun">
          <strong>{{ $profilPeran['nama'] }}</strong>
          <small>{{ $profilPeran['email'] }}</small>
        </span>
      </div>
    </div>
  </header>

  <div class="sidebar-backdrop" id="sidebar-backdrop"></div>
  <div class="kerangka">
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-cari-bungkus">
        <input type="search" id="cari-menu-sidebar" class="sidebar-cari" placeholder="Cari menu / PBI / PIC…" autocomplete="off">
      </div>
      <p id="sidebar-cari-kosong" class="sidebar-kosong" style="display:none;">Menu tidak ditemukan.</p>

      <nav id="sidebar-nav">
        <a class="tautan-beranda" href="{{ $profilPeran['beranda'] }}" data-menu-teks="beranda {{ $peranAktif }}">
          Beranda <span class="poV">{{ $profilPeran['chip'] }}</span>
        </a>

        <details class="menu-grup menu-drilldown" open>
          <summary class="menu-grup-kepala">
            <span class="menu-grup-info">
              <span class="menu-grup-judul">Konten Pembelajaran</span>
              <small class="menu-grup-meta">PBI-08{{ $peranAktif === 'pengajar' ? ', PBI-07 & PBI-09' : ' & PBI-07' }} · Muhammad Manhal Syariffudin</small>
            </span>
            <span class="menu-grup-panah" aria-hidden="true">▾</span>
          </summary>
          <div class="menu-grup-isi">
            <a href="{{ $profilPeran['beranda'] }}"
               data-menu-teks="pbi-08 pbi-07 bab topik materi belajar konten pembelajaran muhammad manhal syariffudin"
               class="menu-item {{ request()->routeIs($peranAktif . '.konten.*') ? 'aktif' : '' }}">
              <span class="menu-label">
                <b>PBI-08 &amp; PBI-07 · Bab, Topik &amp; Materi</b>
                <small class="menu-item-pic">PIC: Muhammad Manhal Syariffudin</small>
              </span>
            </a>
            @if($peranAktif === 'pengajar')
              <a href="{{ route('pengajar.soal.index') }}"
                 data-menu-teks="pbi-09 bank soal kunci jawaban pilihan ganda esai muhammad manhal syariffudin"
                 class="menu-item {{ request()->routeIs('pengajar.soal.*') ? 'aktif' : '' }}">
                <span class="menu-label">
                  <b>PBI-09 · Bank Soal &amp; Kunci Jawaban</b>
                  <small class="menu-item-pic">PIC: Muhammad Manhal Syariffudin</small>
                </span>
              </a>
            @endif
          </div>
        </details>

        <details class="menu-grup menu-drilldown">
          <summary class="menu-grup-kepala">
            <span class="menu-grup-info">
              <span class="menu-grup-judul">Modul Lainnya (Main)</span>
              <small class="menu-grup-meta">Aktif saat terintegrasi di branch main</small>
            </span>
            <span class="menu-grup-panah" aria-hidden="true">▾</span>
          </summary>
          <div class="menu-grup-isi">
            <span class="menu-item nonaktif" data-menu-teks="manajemen pengguna tiara">
              <span class="menu-label">
                <b>Manajemen Pengguna</b>
                <small class="menu-item-pic">PBI-01 &amp; PBI-02 · Tiara Nurul Islami</small>
              </span>
            </span>
            <span class="menu-item nonaktif" data-menu-teks="data induk akademik ramdani">
              <span class="menu-label">
                <b>Data Induk Akademik</b>
                <small class="menu-item-pic">PBI-04 s/d PBI-06 · Ramdani Cahyo B.</small>
              </span>
            </span>
            <span class="menu-item nonaktif" data-menu-teks="penugasan dan evaluasi tugas kuis bayu">
              <span class="menu-label">
                <b>Penugasan &amp; Evaluasi</b>
                <small class="menu-item-pic">PBI-10 · Bayu Samudera</small>
              </span>
            </span>
            <span class="menu-item nonaktif" data-menu-teks="presensi kehadiran hans">
              <span class="menu-label">
                <b>Penilaian &amp; Pemantauan</b>
                <small class="menu-item-pic">PBI-14 · Hans Dhika Slamet</small>
              </span>
            </span>
            <span class="menu-item nonaktif" data-menu-teks="forum diskusi dzakki">
              <span class="menu-label">
                <b>Interaksi &amp; Konsultasi</b>
                <small class="menu-item-pic">PBI-16 · Ahmad Dzakki Nafiis N.</small>
              </span>
            </span>
            <span class="menu-item nonaktif" data-menu-teks="pengumuman zacky">
              <span class="menu-label">
                <b>Informasi Publik</b>
                <small class="menu-item-pic">PBI-19 · Zacky Dhaffary</small>
              </span>
            </span>
          </div>
        </details>
      </nav>
    </aside>

    <main class="isi">
      @if(session('success'))
        <div class="pesan pesan-ok">{{ session('success') }}</div>
      @endif
      @if(isset($errors) && $errors->any())
        <div class="pesan pesan-gagal">
          <strong>Periksa kembali isian Anda:</strong>
          <ul>
            @foreach($errors->all() as $err)
              <li>{{ $err }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="portal-konten">
        @yield('content')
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

      const inputCari = document.getElementById('cari-menu-sidebar');
      const pesanKosong = document.getElementById('sidebar-cari-kosong');
      const grupList = Array.from(document.querySelectorAll('details.menu-drilldown'));
      inputCari?.addEventListener('input', function () {
        const q = inputCari.value.trim().toLowerCase();
        let totalCocok = 0;
        grupList.forEach(function (grup) {
          let grupCocok = false;
          grup.querySelectorAll('.menu-item').forEach(function (item) {
            const teks = ((item.dataset.menuTeks || '') + ' ' + item.textContent).toLowerCase();
            const cocok = !q || teks.includes(q);
            item.style.display = cocok ? '' : 'none';
            if (cocok) { grupCocok = true; totalCocok++; }
          });
          grup.style.display = grupCocok ? '' : 'none';
          if (q && grupCocok) grup.open = true;
        });
        if (pesanKosong) pesanKosong.style.display = totalCocok === 0 ? 'block' : 'none';
      });
    })();
  </script>
  @yield('scripts')
</body>
</html>
