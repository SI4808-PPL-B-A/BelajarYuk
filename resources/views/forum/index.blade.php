@extends('layouts.app')

@section('title', 'Forum Diskusi Publik · BelajarYuk')

@section('content')
<div class="max-w-5xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <span class="inline-block px-2.5 py-1 text-xs font-extrabold uppercase rounded-md bg-black text-white mb-1.5">Modul Interaksi dan Konsultasi · Sprint 1 (PBI-16) · PIC: Ahmad Dzakki Nafiis Naaaifah</span>
                <h2 class="text-2xl font-black text-[#111]">PBI-16 Forum Diskusi Publik Kelas</h2>
                <p class="text-zinc-600 text-sm mt-1">Penanggung Jawab: <b>Ahmad Dzakki Nafiis Naaaifah</b> · Tanyakan materi pelajaran dan diskusikan bersama teman sekelas serta pengajar.</p>
            </div>
            <button onclick="document.getElementById('modalBuatTopik').classList.remove('hidden')" class="tombol tombol-utama">
                + Buat Topik Diskusi
            </button>
        </div>

        @if(session('success'))
            <div class="pesan pesan-ok">{{ session('success') }}</div>
        @endif

        <!-- Pencarian & Filter -->
        <form method="GET" action="{{ route('forum.index') }}" class="panel flex flex-col md:flex-row gap-3 mb-6">
            <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari judul atau isi diskusi..." class="flex-1">
            <select name="status" style="max-width:200px;">
                <option value="">Semua Status</option>
                <option value="terbuka" {{ request('status') === 'terbuka' ? 'selected' : '' }}>Terbuka</option>
                <option value="ditutup" {{ request('status') === 'ditutup' ? 'selected' : '' }}>Ditutup</option>
            </select>
            <button type="submit" class="tombol tombol-utama">Cari</button>
        </form>

        <!-- Daftar Topik Diskusi -->
        <div class="space-y-4">
            @forelse($daftarTopik as $topik)
                <div class="panel" style="margin-bottom:0;">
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

    <!-- Modal Popup Buat Topik Diskusi -->
    <div id="modalBuatTopik" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-black text-[#111]">Buat Topik Diskusi Baru</h3>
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
                    <button type="button" onclick="document.getElementById('modalBuatTopik').classList.add('hidden')" class="tombol">Batal</button>
                    <button type="submit" class="tombol tombol-utama">Kirim Topik</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection