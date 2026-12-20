<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') · BelajarYuk</title>
    <link rel="icon" href="{{ asset('logo-belajaryuk.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://unpkg.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script>
        (function () {
            try {
                if (localStorage.getItem('belajaryuk_theme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>
    <style>
        :root {
            --bg: #FAFAFA;
            --surface: #FFFFFF;
            --subtle: #F4F4F5;
            --line: #E4E4E7;
            --line-strong: #A1A1AA;
            --text: #09090B;
            --muted: #52525B;
            --primary: #18181B;
            --primary-hover: #27272A;
        }
        html[data-theme="dark"] {
            --bg: #09090B;
            --surface: #18181B;
            --subtle: #27272A;
            --line: #27272A;
            --line-strong: #52525B;
            --text: #FAFAFA;
            --muted: #A1A1AA;
            --primary: #FAFAFA;
            --primary-hover: #E4E4E7;
            color-scheme: dark;
        }
        html[data-theme="dark"] .btn,
        html[data-theme="dark"] button.btn {
            color: #09090B;
        }
        html[data-theme="dark"] .brand-logo {
            background: #FFFFFF;
            padding: 2px;
        }
        .brand-logo {
            width: 34px;
            height: 34px;
            object-fit: contain;
            border-radius: 8px;
            flex-shrink: 0;
        }
        .tombol-tema-pbi {
            margin-top: auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 9px 12px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: var(--bg);
            color: var(--text);
            font: inherit;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: background 150ms ease-out, border-color 150ms ease-out;
        }
        .tombol-tema-pbi:hover { background: var(--subtle); }
        .tombol-tema-pbi .ikon-tema-terang { display: none; }
        html[data-theme="dark"] .tombol-tema-pbi .ikon-tema-gelap { display: none; }
        html[data-theme="dark"] .tombol-tema-pbi .ikon-tema-terang { display: inline-flex; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            background: var(--bg);
            color: var(--text);
            font-family: "Inter", system-ui, -apple-system, sans-serif;
            font-size: 14px;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3, .brand {
            font-family: "Plus Jakarta Sans", "Inter", sans-serif;
            letter-spacing: -0.02em;
        }
        .sidebar {
            width: 256px;
            flex: 0 0 256px;
            padding: 20px 16px;
            background: var(--surface);
            border-right: 1px solid var(--line);
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .brand-link {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text);
            padding: 4px 8px;
        }
        .brand-box {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: var(--primary);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .brand {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            line-height: 1.1;
        }
        .brand-sub {
            display: block;
            font-size: 11px;
            color: var(--muted);
            font-weight: 500;
        }
        .nav { display: flex; flex-direction: column; gap: 4px; }
        .nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 8px;
            color: var(--muted);
            text-decoration: none;
            font-weight: 500;
            font-size: 13.5px;
            transition: background 150ms ease-out, color 150ms ease-out;
        }
        .nav a svg { width: 17px; height: 17px; stroke-width: 1.75; flex-shrink: 0; }
        .nav a:hover { background: var(--subtle); color: var(--text); }
        .nav a.active { background: var(--subtle); color: var(--text); font-weight: 600; }
        main { flex: 1; min-width: 0; padding: 28px 32px 56px; max-width: 1200px; }
        .panel {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 22px 24px;
            margin-bottom: 20px;
        }
        .panel-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 16px; flex-wrap: wrap; }
        .panel-header h1 { margin: 0; font-size: 22px; font-weight: 700; }
        .muted { color: var(--muted); font-size: 13.5px; margin: 4px 0 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13.5px; }
        th, td { padding: 11px 14px; border-bottom: 1px solid var(--line); text-align: left; }
        th {
            background: var(--subtle);
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }
        tbody tr:last-child td { border-bottom: 0; }
        tbody tr:hover td { background: var(--bg); }
        .btn, button.btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border: 1px solid var(--primary);
            border-radius: 8px;
            background: var(--primary);
            color: #fff;
            padding: 9px 16px;
            font-weight: 600;
            font-size: 13.5px;
            text-decoration: none;
            cursor: pointer;
            transition: background 150ms ease-out;
        }
        .btn:hover, button.btn:hover { background: var(--primary-hover); }
        .action {
            border: 1px solid var(--line);
            border-radius: 6px;
            background: var(--surface);
            color: var(--text);
            padding: 5px 10px;
            font-weight: 600;
            font-size: 12.5px;
            cursor: pointer;
            transition: background 150ms ease-out;
        }
        .action:hover { background: var(--subtle); }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .field { display: flex; flex-direction: column; gap: 6px; font-size: 13px; font-weight: 600; color: var(--text); }
        .field.full { grid-column: 1 / -1; }
        .field input, .field select, .field textarea {
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 9px 12px;
            background: var(--surface);
            color: var(--text);
            font: inherit;
            font-weight: 400;
            font-size: 14px;
            transition: border-color 150ms ease-out, box-shadow 150ms ease-out;
        }
        .field input:focus, .field select:focus, .field textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--subtle);
        }
        .alert {
            border: 1px solid var(--line);
            border-radius: 10px;
            background: var(--subtle);
            color: var(--text);
            padding: 12px 14px;
            margin-bottom: 16px;
            font-size: 13.5px;
            font-weight: 500;
        }
        .alert ul { margin: 6px 0 0 18px; padding: 0; }
        @media (max-width: 900px) {
            body { display: block; }
            .sidebar { width: 100%; border-right: 0; border-bottom: 1px solid var(--line); }
            .nav { flex-direction: row; flex-wrap: wrap; }
            main { padding: 20px 16px 40px; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    @php
        $peranPbi = auth()->user()?->peran ?? 'pengajar';
        $ruteTugasPbi = Route::has($peranPbi . '.dashboard') ? route($peranPbi . '.dashboard') : route('tugas.index');
    @endphp
    <aside class="sidebar">
        <a class="brand-link" href="{{ route('beranda') }}">
            <img src="{{ asset('logo-belajaryuk.png') }}" alt="Logo BelajarYuk" class="brand-logo">
            <span>
                <span class="brand">BelajarYuk</span>
                <span class="brand-sub">Platform Pembelajaran</span>
            </span>
        </a>
        <nav class="nav">
            <a href="{{ route('beranda') }}" class="{{ request()->routeIs('beranda') ? 'active' : '' }}"><i data-lucide="layout-dashboard"></i>Beranda</a>
            <a href="{{ $ruteTugasPbi }}"><i data-lucide="clipboard-list"></i>Tugas</a>
            <a href="{{ route('kuis.index') }}"><i data-lucide="file-check-2"></i>Kuis &amp; Ujian</a>
            <a href="{{ route('materi.index') }}"><i data-lucide="book-open"></i>Materi Belajar</a>
            <a href="{{ route('grades.index') }}" class="{{ request()->routeIs('grades.*') ? 'active' : '' }}"><i data-lucide="award"></i>Nilai Siswa</a>
            <a href="{{ route('absensi.index') }}" class="{{ request()->routeIs('absensi.*') ? 'active' : '' }}"><i data-lucide="calendar-check"></i>Absensi Kelas</a>
            <a href="{{ route('progress-notes.index') }}" class="{{ request()->routeIs('progress-notes.*') ? 'active' : '' }}"><i data-lucide="notebook-pen"></i>Catatan Perkembangan</a>
            <a href="{{ route('forum.index') }}"><i data-lucide="message-square"></i>Forum Kelas</a>
        </nav>
        <button type="button" id="btn-toggle-tema" class="tombol-tema-pbi" title="Aktifkan mode gelap" aria-label="Ubah mode gelap atau terang" aria-pressed="false">
            <i data-lucide="moon" class="ikon-tema-gelap" style="width:16px;height:16px;"></i>
            <i data-lucide="sun" class="ikon-tema-terang" style="width:16px;height:16px;"></i>
            <span id="label-toggle-tema">Mode Gelap</span>
        </button>
    </aside>
    <main>
        @if(session('success'))
            <div class="alert">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>
    <script>
        (function () {
            const btn = document.getElementById('btn-toggle-tema');
            const label = document.getElementById('label-toggle-tema');
            if (!btn) return;
            function sinkron() {
                const gelap = document.documentElement.getAttribute('data-theme') === 'dark';
                btn.setAttribute('aria-pressed', gelap ? 'true' : 'false');
                btn.setAttribute('title', gelap ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
                if (label) label.textContent = gelap ? 'Mode Terang' : 'Mode Gelap';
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
                sinkron();
            });
            sinkron();
        })();
    </script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>if (window.lucide) { window.lucide.createIcons(); }</script>
</body>
</html>
