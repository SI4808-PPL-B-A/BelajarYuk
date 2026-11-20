<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'BelajarYuk - Platform Pembelajaran Terpadu')</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    * { box-sizing: border-box; }
    body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; color: #111; background-color: #fafafa; }
    .border-thick { border: 2px solid #111; }
    .rounded-brutal { border-radius: 12px; }
    .shadow-brutal { box-shadow: 4px 4px 0px #111; }
    .btn-brutal {
      border: 2px solid #111;
      border-radius: 8px;
      font-weight: 600;
      transition: all 0.15s ease;
    }
    .btn-brutal:hover {
      transform: translate(-1px, -1px);
      box-shadow: 2px 2px 0px #111;
    }
    .btn-brutal:active {
      transform: translate(1px, 1px);
      box-shadow: none;
    }

    /* ===== GRID LAYOUT & KALENDER ===== */
    .dashboard-grid {
      display: flex;
      gap: 28px;
      align-items: flex-start;
    }
    .grid-left {
      flex: 1;
      min-width: 0;
    }
    .grid-right {
      width: 320px;
      flex-shrink: 0;
    }
    @media (max-width: 1024px) {
      .dashboard-grid {
        flex-direction: column;
      }
      .grid-right {
        width: 100%;
      }
    }
    .calendar-card {
      border: 2px solid #18181b;
      border-radius: 12px;
      padding: 20px;
      background: #fff;
      box-shadow: 4px 4px 0px #18181b;
    }
    .calendar-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 16px;
    }
    .calendar-month-year {
      font-size: 16px;
      font-weight: 900;
      color: #18181b;
      letter-spacing: -0.3px;
    }
    .calendar-nav-btn {
      background: #fff;
      border: 1.5px solid #18181b;
      border-radius: 6px;
      width: 30px;
      height: 30px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-weight: 900;
      font-size: 14px;
      transition: all 0.15s;
    }
    .calendar-nav-btn:hover {
      background: #18181b;
      color: #fff;
    }
    .calendar-weekdays {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      text-align: center;
      font-size: 12px;
      font-weight: 800;
      margin-bottom: 8px;
      padding-bottom: 8px;
      border-bottom: 1.5px solid #18181b;
    }
    .weekday-sunday {
      color: #dc2626;
    }
    .calendar-days {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 4px;
      text-align: center;
    }
    .calendar-day {
      aspect-ratio: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      font-weight: 600;
      border-radius: 6px;
      position: relative;
    }
    .calendar-day.empty {
      cursor: default;
    }
    .calendar-day.sunday {
      color: #dc2626;
    }
    .calendar-day.holiday {
      color: #dc2626;
      font-weight: 800;
      background: #fee2e2;
    }
    .calendar-day.today {
      background: #18181b;
      color: #fff !important;
      font-weight: 800;
    }
    .holiday-dot {
      width: 4px;
      height: 4px;
      background: #dc2626;
      border-radius: 50%;
      position: absolute;
      bottom: 2px;
    }
  </style>
</head>
<body class="min-h-screen flex flex-col md:flex-row">
  {{-- Layout cadangan: dipakai hanya bila layouts.app (milik modul dashboard) belum ada. --}}
  <aside class="w-full md:w-64 bg-white border-r-2 border-black flex flex-col justify-between shrink-0 p-6 min-h-screen">
    <div>
      <div class="mb-8">
        <a href="{{ route('pengajar.konten.index') }}" class="text-2xl font-black tracking-tight">BelajarYuk</a>
        <div class="text-xs uppercase font-bold text-gray-500 tracking-wider mt-1">Peran: Pengajar</div>
      </div>

      <nav class="space-y-2 font-bold text-sm">
        <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Pengguna</span>
        <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Akademik</span>
        <a href="{{ route('pengajar.konten.index') }}" class="block px-3 py-2 rounded-lg bg-black text-white font-extrabold underline">
          Materi
        </a>
        <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Tugas</span>
        <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Kuis</span>
        <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Penilaian</span>
        <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Interaksi</span>
        <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Konten</span>
      </nav>
    </div>
  </aside>

  <main class="flex-1 p-6 md:p-10 max-w-7xl mx-auto w-full">
    @if(session('success'))
      <div class="mb-6 p-4 bg-green-50 border-thick border-green-600 rounded-brutal text-green-900 font-medium shadow-brutal">{{ session('success') }}</div>
    @endif
    @if($errors->any())
      <div class="mb-6 p-4 bg-yellow-50 border-thick border-yellow-600 rounded-brutal text-yellow-900 text-sm shadow-brutal">
        <div class="font-bold mb-1">Perhatian:</div>
        <ul class="list-disc pl-5 space-y-1">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
      </div>
    @endif

    @yield('content')
  </main>

  @yield('scripts')
</body>
</html>
