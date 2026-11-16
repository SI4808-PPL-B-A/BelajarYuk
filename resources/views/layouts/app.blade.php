<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'BelajarYuk - Platform Pembelajaran Terpadu')</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    * { box-sizing: border-box; }
    body {
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      color: #111;
      background-color: #fafafa;
    }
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
  </style>
</head>

<body class="min-h-screen flex flex-col md:flex-row">

  <!-- Sidebar -->
  <aside class="w-full md:w-64 bg-white border-r-2 border-black flex flex-col justify-between shrink-0 p-6 min-h-screen">
    <div>
      <div class="mb-8">
        <a href="{{ route(auth()->user()->role . '.dashboard') }}" class="text-2xl font-black tracking-tight">
          BelajarYuk
        </a>
        <div class="text-xs uppercase font-bold text-gray-500 tracking-wider mt-1">
          Peran: {{ auth()->user()->role }}
        </div>
      </div>

      <nav class="space-y-2 font-bold text-sm">

        @if(auth()->user()->role === 'admin')

          <a href="{{ route('admin.dashboard') }}"
             class="block px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100 {{ request()->routeIs('admin.dashboard') ? 'bg-black text-white hover:bg-gray-800' : '' }}">
            Dashboard
          </a>

          <div class="pt-2 text-xs font-bold text-gray-400 uppercase tracking-wider px-3">
            Modul Utama
          </div>

          <!-- PBI-01: Manajemen Data Siswa -->
          <a href="{{ route('admin.pengguna.index', 'siswa') }}"
             class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.pengguna.*') && request()->route('jenis') === 'siswa' ? 'bg-black text-white hover:bg-gray-800' : 'text-gray-700 hover:bg-gray-100' }}">
            Data Siswa
          </a>

          <!-- PBI-02: Manajemen Profil Pengajar -->
          <a href="{{ route('admin.pengguna.index', 'pengajar') }}"
             class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.pengguna.*') && request()->route('jenis') === 'pengajar' ? 'bg-black text-white hover:bg-gray-800' : 'text-gray-700 hover:bg-gray-100' }}">
            Profil Pengajar
          </a>

          <!-- PBI-03: Manajemen Keahlian Pengajar -->
          <a href="{{ route('admin.keahlian.index') }}"
             class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.keahlian.*') ? 'bg-black text-white hover:bg-gray-800' : 'text-gray-700 hover:bg-gray-100' }}">
            Keahlian
          </a>

          <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Akademik</span>
          <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Materi</span>
          <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Tugas</span>
          <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Kuis</span>
          <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Penilaian</span>
          <span class="block px-3 py-2 text-gray-400 cursor-not-allowed">Interaksi</span>

          <!-- PBI-19: Pengumuman -->
          <a href="{{ route('admin.pengumuman.index') }}"
             class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.pengumuman.*') ? 'bg-black text-white hover:bg-gray-800' : 'text-black hover:bg-gray-100 font-extrabold underline' }}">
            Konten (Pengumuman)
          </a>

        @elseif(auth()->user()->role === 'siswa')

          <a href="{{ route('siswa.dashboard') }}"
             class="block px-3 py-2 rounded-lg {{ request()->routeIs('siswa.dashboard') ? 'bg-black text-white hover:bg-gray-800' : 'text-gray-700 hover:bg-gray-100' }}">
            Dashboard Siswa
          </a>

          <a href="{{ route('siswa.pengumuman') }}"
             class="block px-3 py-2 rounded-lg {{ request()->routeIs('siswa.pengumuman') ? 'bg-black text-white hover:bg-gray-800' : 'text-black hover:bg-gray-100 font-extrabold underline' }}">
            Pengumuman
          </a>

        @elseif(auth()->user()->role === 'pengajar')

          <a href="{{ route('pengajar.dashboard') }}"
             class="block px-3 py-2 rounded-lg {{ request()->routeIs('pengajar.dashboard') ? 'bg-black text-white hover:bg-gray-800' : 'text-gray-700 hover:bg-gray-100' }}">
            Dashboard Pengajar
          </a>

          <a href="{{ route('pengajar.pengumuman') }}"
             class="block px-3 py-2 rounded-lg {{ request()->routeIs('pengajar.pengumuman') ? 'bg-black text-white hover:bg-gray-800' : 'text-black hover:bg-gray-100 font-extrabold underline' }}">
            Pengumuman
          </a>

        @endif

      </nav>
    </div>

    <!-- User Profile & Logout -->
    <div class="pt-6 border-t-2 border-black mt-6">
      <div class="mb-3">
        <div class="font-bold text-sm truncate">
          {{ auth()->user()->name }}
        </div>
        <div class="text-xs text-gray-600 truncate">
          {{ auth()->user()->email }}
        </div>
      </div>

      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit"
                class="w-full text-center py-2 px-3 btn-brutal bg-white hover:bg-red-50 hover:text-red-600 text-sm">
          Keluar (Logout)
        </button>
      </form>
    </div>
  </aside>

  <!-- Main Content Area -->
  <main class="flex-1 p-6 md:p-10 max-w-7xl mx-auto w-full">

    <!-- Flash Messages -->
    @if(session('success'))
      <div class="mb-6 p-4 bg-green-50 border-thick border-green-600 rounded-brutal text-green-900 font-medium flex items-center justify-between shadow-brutal">
        <div class="flex items-center gap-2">
          <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
          </svg>
          <span>{{ session('success') }}</span>
        </div>
      </div>
    @endif

    @if(session('error'))
      <div class="mb-6 p-4 bg-red-50 border-thick border-red-600 rounded-brutal text-red-900 font-medium flex items-center justify-between shadow-brutal">
        <div class="flex items-center gap-2">
          <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
          <span>{{ session('error') }}</span>
        </div>
      </div>
    @endif

    @if($errors->any())
      <div class="mb-6 p-4 bg-yellow-50 border-thick border-yellow-600 rounded-brutal text-yellow-900 text-sm shadow-brutal">
        <div class="font-bold mb-1">Perhatian:</div>
        <ul class="list-disc pl-5 space-y-1">
          @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    @yield('content')
  </main>

  @yield('scripts')

</body>
</html>
