@extends('layouts.app')

@section('title', $topik->judul . ' · Forum Diskusi BelajarYuk')

@section('content')
<style>
  .fm-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background: rgba(15, 23, 42, 0.55);
  }
  .fm-modal-backdrop.show {
    display: flex;
  }
  .fm-modal {
    width: 100%;
    max-width: 500px;
    background: #ffffff;
    color: #0f172a;
    border: 1.5px solid #0f172a;
    border-radius: 18px;
    padding: 24px 26px;
    box-shadow: 4px 6px 0 #0f172a;
  }
  .fm-modal-title {
    margin: 0 0 10px;
    font-size: 1.25rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.3;
  }
  .fm-modal-desc {
    margin: 0 0 22px;
    font-size: 0.95rem;
    line-height: 1.55;
    color: #475569;
  }
  .fm-modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
  }
  .fm-btn {
    padding: 9px 18px;
    border-radius: 10px;
    font-size: 0.92rem;
    font-weight: 600;
    border: 1.5px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    cursor: pointer;
  }
  .fm-btn:hover {
    background: #f8fafc;
  }
  .fm-btn-danger {
    background: #dc2626;
    color: #ffffff;
    border: 1.5px solid #0f172a;
    font-weight: 700;
  }
  .fm-btn-danger:hover {
    background: #b91c1c;
  }
</style>

<div class="max-w-4xl mx-auto">
        <a href="{{ route('forum.index') }}" class="kembali mb-4">&larr; Kembali ke Daftar Topik</a>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6">
                {{ session('success') }}
            </div>
        @endif

        <!-- Detail Topik Utama -->
        <div class="panel mb-6">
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
                        <button
                            type="button"
                            class="text-xs px-3 py-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100"
                            data-delete-action="{{ route('forum.destroy', $topik->id_topik_diskusi) }}"
                            data-delete-title="Hapus topik diskusi secara permanen?"
                            data-delete-desc="Topik &quot;{{ $topik->judul }}&quot; beserta seluruh balasannya akan dihapus permanen dan tidak dapat dikembalikan."
                            onclick="fmOpenDeleteModal(this)"
                        >
                            Hapus Topik
                        </button>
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
                                <button
                                    type="button"
                                    class="text-xs text-red-600 hover:underline"
                                    data-delete-action="{{ route('forum.balasan.destroy', [$topik->id_topik_diskusi, $balasan->id_balasan]) }}"
                                    data-delete-title="Hapus balasan secara permanen?"
                                    data-delete-desc="Balasan ini akan dihapus permanen dan tidak dapat dikembalikan."
                                    onclick="fmOpenDeleteModal(this)"
                                >
                                    Hapus
                                </button>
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
            <form method="POST" action="{{ route('forum.balasan.store', $topik->id_topik_diskusi) }}" class="panel">
                @csrf
                <label class="block text-sm font-semibold text-slate-800 mb-2">Kirim Balasan / Tanggapan</label>
                <textarea name="isi" rows="3" required placeholder="Tulis balasan atau solusi Anda di sini..." class="w-full border border-slate-300 rounded-lg p-3 mb-3"></textarea>
                <button type="submit" class="tombol tombol-utama">Kirim Balasan</button>
            </form>
        @else
            <div class="bg-slate-100 p-4 rounded-xl text-center text-slate-600 text-sm">
                Topik diskusi ini telah ditutup dan tidak menerima balasan baru.
            </div>
        @endif
</div>

<div class="fm-modal-backdrop" id="fmDeleteModal" onclick="if (event.target === this) fmCloseDeleteModal()">
    <div class="fm-modal" role="dialog" aria-modal="true" aria-labelledby="fmDeleteModalTitle">
        <h3 class="fm-modal-title" id="fmDeleteModalTitle">Hapus topik diskusi secara permanen?</h3>
        <p class="fm-modal-desc" id="fmDeleteModalDesc">Topik diskusi beserta seluruh balasannya akan dihapus permanen dan tidak dapat dikembalikan.</p>
        <div class="fm-modal-actions">
            <button type="button" class="fm-btn" onclick="fmCloseDeleteModal()">Batal</button>
            <form method="POST" id="fmDeleteForm" action="" style="margin:0;">
                @csrf
                @method('DELETE')
                <button type="submit" class="fm-btn fm-btn-danger">Ya, Hapus Permanen</button>
            </form>
        </div>
    </div>
</div>

<script>
    function fmOpenDeleteModal(btn) {
        const modal = document.getElementById('fmDeleteModal');
        const form = document.getElementById('fmDeleteForm');
        const title = document.getElementById('fmDeleteModalTitle');
        const desc = document.getElementById('fmDeleteModalDesc');
        if (!modal || !form) return;
        form.action = btn.getAttribute('data-delete-action') || '';
        if (title) title.textContent = btn.getAttribute('data-delete-title') || 'Hapus data secara permanen?';
        if (desc) desc.textContent = btn.getAttribute('data-delete-desc') || 'Data ini akan dihapus permanen dan tidak dapat dikembalikan.';
        modal.classList.add('show');
    }

    function fmCloseDeleteModal() {
        const modal = document.getElementById('fmDeleteModal');
        if (modal) modal.classList.remove('show');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') fmCloseDeleteModal();
    });
</script>
@endsection