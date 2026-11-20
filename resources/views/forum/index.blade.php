<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum Diskusi Publik - BelajarYuk</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex">
    <!-- Sidebar BelajarYuk -->
    <aside class="w-64 bg-[#1e3a5f] text-white min-h-screen p-6 hidden md:flex flex-col justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-wide mb-8">BelajarYuk</h1>
            <nav class="space-y-2">
                <a href="{{ url('/') }}" class="block px-4 py-2.5 rounded-lg hover:bg-white/10 transition">Dashboard</a>
                <a href="{{ route('forum.index') }}" class="block px-4 py-2.5 rounded-lg bg-blue-600 font-semibold">Forum Diskusi</a>
            </nav>
        </div>
        <div class="border-t border-white/20 pt-4 text-sm">
            <p class="font-medium">{{ auth()->user()->name }}</p>
            <p class="text-blue-200 uppercase text-xs mt-0.5">{{ auth()->user()->role ?? 'siswa' }}</p>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-6 md:p-10 max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">Forum Diskusi Publik Kelas</h2>
                <p class="text-slate-500 text-sm mt-1">Tanyakan materi pelajaran dan diskusikan bersama teman sekelas serta pengajar.</p>
            </div>
            <button onclick="document.getElementById('modalBuatTopik').classList.remove('hidden')" class="bg-[#1e3a5f] hover:bg-blue-900 text-white px-5 py-2.5 rounded-xl font-medium shadow-sm transition">
                + Buat Topik Diskusi
            </button>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6">
                {{ session('success') }}
            </div>
        @endif

        <!-- Pencarian & Filter -->
        <form method="GET" action="{{ route('forum.index') }}" class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 mb-6 flex flex-col md:flex-row gap-3">
            <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari judul atau isi diskusi..." class="flex-1 border border-slate-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
            <select name="status" class="border border-slate-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">Semua Status</option>
                <option value="terbuka" {{ request('status') === 'terbuka' ? 'selected' : '' }}>Terbuka</option>
                <option value="ditutup" {{ request('status') === 'ditutup' ? 'selected' : '' }}>Ditutup</option>
            </select>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg font-medium">Cari</button>
        </form>

        <!-- Daftar Topik Diskusi -->
        <div class="space-y-4">
            @forelse($daftarTopik as $topik)
                <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200 hover:border-blue-300 transition">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full {{ $topik->status === 'terbuka' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                    {{ ucfirst($topik->status) }}
                                </span>
                                @if($topik->balasan->where('diterima_sebagai_jawaban_utama', true)->count() > 0)
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-700">
                                        ✓ Terjawab
                                    </span>
                                @endif
                                <span class="text-xs text-slate-400">Oleh {{ $topik->pembuat->name ?? 'Pengguna' }}</span>
                            </div>
                            <a href="{{ route('forum.show', $topik->id_topik_diskusi) }}" class="text-lg font-bold text-slate-900 hover:text-blue-600">
                                {{ $topik->judul }}
                            </a>
                            <p class="text-slate-600 text-sm mt-2 line-clamp-2">{{ $topik->isi }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-block bg-slate-100 text-slate-700 text-xs font-medium px-3 py-1.5 rounded-lg">
                                {{ $topik->balasan->count() }} Balasan
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white p-12 rounded-xl border border-slate-200 text-center text-slate-500">
                    Belum ada topik diskusi. Jadilah yang pertama membuat topik diskusi!
                </div>
            @endforelse
        </div>
    </main>

    <!-- Modal Popup Buat Topik Diskusi -->
    <div id="modalBuatTopik" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-900">Buat Topik Diskusi Baru</h3>
                <button onclick="document.getElementById('modalBuatTopik').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form method="POST" action="{{ route('forum.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Judul Topik Pertanyaan</label>
                    <input type="text" name="judul" required maxlength="150" placeholder="Contoh: Bagaimana cara menghitung integral substitusi?" class="w-full border border-slate-300 rounded-lg px-3.5 py-2">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Isi Diskusi / Detail Pertanyaan</label>
                    <textarea name="isi" rows="4" required placeholder="Tuliskan detail pertanyaan atau materi yang ingin didiskusikan..." class="w-full border border-slate-300 rounded-lg px-3.5 py-2"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('modalBuatTopik').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-lg bg-[#1e3a5f] text-white font-medium">Kirim Topik</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>