<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - BelajarYuk</title>
    <style>
        :root { --line: #2b2b2b; --page: #f3f3f3; --text: #171717; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; background: var(--page); color: var(--text); font-family: Arial, Helvetica, sans-serif; }
        .sidebar { width: 220px; padding: 24px 20px; border-right: 1px solid rgba(0,0,0,.7); }
        .brand { margin: 0 0 28px; font-size: 2rem; }
        .nav { display: flex; flex-direction: column; gap: 14px; }
        .nav a { color: var(--text); text-decoration: none; }
        .nav a.active { font-weight: 700; }
        main { flex: 1; padding: 28px 42px 60px; }
        .panel { border: 3px solid var(--line); border-radius: 10px; padding: 18px; margin-bottom: 24px; }
        .panel-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .panel-header h1 { margin: 0; font-size: 1.25rem; }
        .muted { color: #4b4b4b; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { padding: 12px; border-bottom: 1px dashed rgba(0,0,0,.8); text-align: left; }
        th { border-bottom: 2px solid var(--line); }
        .btn, button.btn { border: 3px solid var(--line); border-radius: 8px; background: #1a1a1a; color: #fff; padding: 9px 14px; font-weight: 700; text-decoration: none; cursor: pointer; }
        .action { border: 0; background: transparent; color: var(--text); font-weight: 700; cursor: pointer; }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .field { display: flex; flex-direction: column; gap: 7px; }
        .field.full { grid-column: 1 / -1; }
        .field input, .field select, .field textarea { border: 3px solid var(--line); border-radius: 8px; padding: 10px 12px; background: rgba(255,255,255,.35); font: inherit; }
        .alert { border: 2px solid var(--line); padding: 10px 12px; margin-bottom: 16px; }
        @media (max-width: 900px) {
            body { display: block; }
            .sidebar { width: 100%; border-right: 0; border-bottom: 1px solid rgba(0,0,0,.7); }
            main { padding: 20px; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <h1 class="brand">BelajarYuk</h1>
        <nav class="nav">
            <a href="#">Pengguna</a>
            <a href="#">Akademik</a>
            <a href="#">Materi</a>
            <a href="#">Tugas</a>
            <a href="#">Kuis</a>
            <a href="{{ route('grades.index') }}" class="{{ request()->routeIs('grades.*') ? 'active' : '' }}">PBI-13 Nilai</a>
            <a href="{{ route('attendance.index') }}" class="{{ request()->routeIs('attendance.*') ? 'active' : '' }}">PBI-14 Absensi</a>
            <a href="{{ route('progress-notes.index') }}" class="{{ request()->routeIs('progress-notes.*') ? 'active' : '' }}">PBI-15 Catatan</a>
        </nav>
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
</body>
</html>
