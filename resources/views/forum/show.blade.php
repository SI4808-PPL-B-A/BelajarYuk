<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $topik->judul }} - Forum Diskusi BelajarYuk</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex">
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

    <main class="flex-1 p-6 md:p-10 max-w-5xl mx-auto">
        <a href="{{ route('forum.index') }}" class="inline-flex items-center text-sm text-blue-600 hover:underline mb-6">&larr; Kembali ke Daftar Topik</a>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6">
                {{ session('success') }}
            </div>
        @endif

        <!-- Detail Topik Utama -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 mb-8">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full {{ $topik->status === 'terbuka' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                        {{ ucfirst($topik->status) }}
                    </span>
                    <h2 class="text-2xl font-bold text-slate-900 mt-2">{{ $topik->judul }}</h2>
                    <p class="text-xs text-slate-400 mt-1">Dibuat oleh <strong class="text-slate-600">{{ $topik->pembuat->name ?? 'Pengguna' }}</strong></p>
                </div>

                @if(auth()->id() === $topik->id_pembuat || in_array(auth()->user()->role ?? '', ['pengajar', 'admin']))
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('forum.toggle-status', $topik->id_topik_diskusi) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="text-xs px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100">
                                {{ $topik->status === 'terbuka' ? 'Tutup Diskusi' : 'Buka Kembali' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('forum.destroy', $topik->id_topik_diskusi) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs px-3 py-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100">
                                Hapus Topik
                            </button>
                        </form>
                    </div>
                @endif
            </div>
            <div class="mt-4 text-slate-700 whitespace-pre-line border-t border-slate-100 pt-4">{{ $topik->isi }}</div>
        </div>

        <!-- Daftar Balasan -->
        <h3 class="text-lg font-bold text-slate-900 mb-4">Balasan Diskusi ({{ $topik->balasan->count() }})</h3>
        <div class="space-y-4 mb-8">
            @forelse($topik->balasan as $balasan)
                <div class="bg-white p-5 rounded-xl border {{ $balasan->diterima_sebagai_jawaban_utama ? 'border-emerald-500 ring-1 ring-emerald-500 bg-emerald-50/20' : 'border-slate-200' }}">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-sm text-slate-900">{{ $balasan->penulis->name ?? 'Pengguna' }}</span>
                            @if($balasan->diterima_sebagai_jawaban_utama)
                                <span class="bg-emerald-600 text-white text-xs px-2.5 py-0.5 rounded-full font-semibold">✓ Jawaban Utama Terverifikasi</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            @if((auth()->id() === $topik->id_pembuat || in_array(auth()->user()->role ?? '', ['pengajar', 'admin'])) && !$balasan->diterima_sebagai_jawaban_utama)
                                <form method="POST" action="{{ route('forum.balasan.jawaban-utama', [$topik->id_topik_diskusi, $balasan->id_balasan]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-xs text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1 rounded-lg font-medium">
                                        Tandai Jawaban Utama
                                    </button>
                                </form>
                            @endif
                            @if(auth()->id() === $balasan->id_penulis || in_array(auth()->user()->role ?? '', ['pengajar', 'admin']))
                                <form method="POST" action="{{ route('forum.balasan.destroy', [$topik->id_topik_diskusi, $balasan->id_balasan]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-red-600 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    <p class="text-slate-700 text-sm whitespace-pre-line">{{ $balasan->isi }}</p>
                </div>
            @empty
                <p class="text-slate-500 text-sm">Belum ada balasan pada topik ini.</p>
            @endforelse
        </div>

        <!-- Form Kirim Balasan -->
        @if($topik->status === 'terbuka')
            <form method="POST" action="{{ route('forum.balasan.store', $topik->id_topik_diskusi) }}" class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                @csrf
                <label class="block text-sm font-semibold text-slate-800 mb-2">Kirim Balasan / Tanggapan</label>
                <textarea name="isi" rows="3" required placeholder="Tulis balasan atau solusi Anda di sini..." class="w-full border border-slate-300 rounded-lg p-3 mb-3"></textarea>
                <button type="submit" class="bg-[#1e3a5f] hover:bg-blue-900 text-white px-5 py-2 rounded-lg text-sm font-medium">Kirim Balasan</button>
            </form>
        @else
            <div class="bg-slate-100 p-4 rounded-xl text-center text-slate-600 text-sm">
                Topik diskusi ini telah ditutup dan tidak menerima balasan baru.
            </div>
        @endif
    </main>
</body>
</html>