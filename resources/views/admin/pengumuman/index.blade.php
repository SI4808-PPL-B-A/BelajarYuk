@extends('layouts.app')

@section('title', 'Kelola Pengumuman · BelajarYuk')

@section('content')
<div class="space-y-6">
    {{-- Hero Header Stitch --}}
    <section class="stitch-hero" style="margin-bottom:0;">
        <div>
            <span class="stitch-pil" style="margin-bottom:8px;">PBI-19 · Informasi Publik</span>
            <h1>Kelola Pengumuman</h1>
            <p>Buat, jadwalkan, tarik, dan arsipkan informasi resmi untuk siswa serta pengajar BelajarYuk.</p>
        </div>
        <div class="stitch-hero-aksi">
            <button type="button" onclick="openCreateModal()" class="tombol tombol-utama">
                <i data-lucide="plus" style="width:16px;height:16px;stroke-width:1.75;" aria-hidden="true"></i>
                <span>Buat Pengumuman</span>
            </button>
        </div>
    </section>

    {{-- Ringkasan KPI Stitch --}}
    @php
        $stat = $statistik ?? \App\Models\Pengumuman::statistikAdmin();
    @endphp
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="panel" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em;">Total</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:var(--ink); margin-top:6px;">{{ $stat['total'] }}</div>
        </div>
        <div class="panel" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:#16a34a; text-transform:uppercase; letter-spacing:0.04em;">Tayang</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:#16a34a; margin-top:6px;">{{ $stat['tayang'] }}</div>
        </div>
        <div class="panel" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:#2563eb; text-transform:uppercase; letter-spacing:0.04em;">Terjadwal</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:#2563eb; margin-top:6px;">{{ $stat['terjadwal'] }}</div>
        </div>
        <div class="panel" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em;">Draf</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:var(--ink); margin-top:6px;">{{ $stat['draf'] }}</div>
        </div>
        <div class="panel col-span-2 md:col-span-1" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:#d97706; text-transform:uppercase; letter-spacing:0.04em;">Arsip</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:#d97706; margin-top:6px;">{{ $stat['arsip'] }}</div>
        </div>
    </div>

    {{-- Filter Bar Stitch --}}
    <form method="GET" action="{{ route('admin.pengumuman.index') }}" class="panel" style="margin-bottom:0; padding:16px; display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
        <div style="position:relative; flex:1; min-width:220px;">
            <i data-lucide="search" aria-hidden="true" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); width:16px; height:16px; color:var(--muted); pointer-events:none;"></i>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul atau isi pengumuman..." style="padding-left:36px;">
        </div>
        <select name="sasaran" aria-label="Filter Sasaran" style="max-width:190px;">
            <option value="">Semua Sasaran</option>
            <option value="semua" @selected(request('sasaran') === 'semua')>Semua Pengguna</option>
            <option value="siswa" @selected(request('sasaran') === 'siswa')>Siswa</option>
            <option value="pengajar" @selected(request('sasaran') === 'pengajar')>Pengajar</option>
        </select>
        <select name="status" aria-label="Filter Status" style="max-width:170px;">
            <option value="">Semua Status</option>
            <option value="tayang" @selected(request('status') === 'tayang')>Tayang</option>
            <option value="terjadwal" @selected(in_array(request('status'), ['terjadwal', 'jadwal'], true))>Terjadwal</option>
            <option value="draf" @selected(request('status') === 'draf')>Draf</option>
            <option value="arsip" @selected(request('status') === 'arsip')>Arsip</option>
        </select>
        <button type="submit" class="tombol tombol-utama">Filter</button>
        @if(request()->hasAny(['search', 'sasaran', 'status']))
            <a href="{{ route('admin.pengumuman.index') }}" class="tombol tombol-halus">Reset</a>
        @endif
    </form>

    {{-- Tabel Daftar Pengumuman --}}
    <div class="panel" style="margin-bottom:0; padding:0; overflow:hidden;">
        <div style="overflow-x:auto;">
            <table class="tabel" style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid var(--garis); background:var(--surface-subtle);">
                        <th style="padding:14px 18px; text-align:left; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Judul &amp; Ringkasan</th>
                        <th style="padding:14px 18px; text-align:left; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Sasaran</th>
                        <th style="padding:14px 18px; text-align:left; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Tanggal Publikasi</th>
                        <th style="padding:14px 18px; text-align:left; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Status</th>
                        <th style="padding:14px 18px; text-align:right; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pengumumanList as $item)
                        @php
                            $badgeStyle = match($item->status) {
                                'tayang'    => 'background:rgba(22,163,74,0.14); color:#16a34a; border:1px solid rgba(22,163,74,0.35);',
                                'terjadwal' => 'background:rgba(37,99,235,0.14); color:#2563eb; border:1px solid rgba(37,99,235,0.35);',
                                'arsip'     => 'background:rgba(217,119,6,0.14); color:#d97706; border:1px solid rgba(217,119,6,0.35);',
                                default     => 'background:var(--surface-subtle); color:var(--muted); border:1px solid var(--garis);',
                            };
                        @endphp
                        <tr style="border-bottom:1px solid var(--garis);">
                            <td style="padding:14px 18px; vertical-align:top;">
                                <div style="font-weight:600; color:var(--ink); font-size:14px;">{{ $item->judul }}</div>
                                <div style="font-size:12.5px; color:var(--muted); margin-top:4px; line-height:1.45;">{{ Str::limit($item->isi, 95) }}</div>
                            </td>
                            <td style="padding:14px 18px; vertical-align:top; white-space:nowrap;">
                                <span class="stitch-pil" style="text-transform:capitalize;">{{ $item->peran_sasaran }}</span>
                            </td>
                            <td style="padding:14px 18px; vertical-align:top; white-space:nowrap; font-size:13px; color:var(--muted); font-variant-numeric:tabular-nums;">
                                {{ $item->tanggal_tayang ? $item->tanggal_tayang->format('d M Y, H:i') : '-' }}
                            </td>
                            <td style="padding:14px 18px; vertical-align:top; white-space:nowrap;">
                                <span style="display:inline-flex; align-items:center; padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; text-transform:capitalize; {{ $badgeStyle }}">
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td style="padding:14px 18px; vertical-align:top; text-align:right; white-space:nowrap;">
                                <div style="display:inline-flex; flex-wrap:wrap; justify-content:flex-end; gap:6px;">
                                    <button type="button" onclick='openEditModal(@json($item))' class="tombol tombol-halus tombol-kecil">
                                        Ubah
                                    </button>

                                    @if($item->status === 'tayang')
                                        <form method="POST" action="{{ route('admin.pengumuman.status', $item->id_pengumuman) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="draf">
                                            <button type="submit" class="tombol tombol-halus tombol-kecil" onclick="return confirm('Tarik pengumuman ini dari tayangan?')">
                                                Tarik
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.pengumuman.status', $item->id_pengumuman) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="tayang">
                                            <button type="submit" class="tombol tombol-utama tombol-kecil">
                                                Tayangkan
                                            </button>
                                        </form>
                                    @endif

                                    @if($item->status !== 'arsip')
                                        <form method="POST" action="{{ route('admin.pengumuman.status', $item->id_pengumuman) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="arsip">
                                            <button type="submit" class="tombol tombol-halus tombol-kecil" onclick="return confirm('Arsipkan pengumuman ini?')">
                                                Arsipkan
                                            </button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('admin.pengumuman.destroy', $item->id_pengumuman) }}" style="margin:0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tombol tombol-bahaya tombol-kecil" onclick="return confirm('Yakin ingin menghapus permanen pengumuman ini?')">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:36px 18px; text-align:center; color:var(--muted);">
                                Belum ada pengumuman yang sesuai. Klik <strong>Buat Pengumuman</strong> untuk menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pengumumanList->hasPages())
            <div style="padding:14px 18px; border-top:1px solid var(--garis);">
                {{ $pengumumanList->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Modal Tambah Pengumuman --}}
<div id="createModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div style="background:var(--putih); color:var(--ink); border:1px solid var(--garis); border-radius:var(--radius-lg); width:100%; max-width:540px; padding:24px; box-shadow:var(--bayangan-hover);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding-bottom:14px; border-bottom:1px solid var(--garis); margin-bottom:16px;">
            <h3 style="margin:0; font-family:'Plus Jakarta Sans',sans-serif; font-size:18px; font-weight:700; color:var(--ink);">Buat Pengumuman Baru</h3>
            <button type="button" onclick="closeCreateModal()" class="tombol tombol-halus tombol-kecil" aria-label="Tutup">&times;</button>
        </div>

        <form method="POST" action="{{ route('admin.pengumuman.store') }}" class="space-y-4">
            @csrf
            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Judul Pengumuman *</label>
                <input type="text" name="judul" required maxlength="150" placeholder="Misal: Libur Akhir Pekan">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Peran Sasaran *</label>
                    <select name="peran_sasaran" required>
                        <option value="semua">Semua Pengguna</option>
                        <option value="siswa">Khusus Siswa</option>
                        <option value="pengajar">Khusus Pengajar</option>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Status Publikasi</label>
                    <select name="status" required>
                        <option value="tayang">Langsung Tayang</option>
                        <option value="terjadwal">Jadwalkan</option>
                        <option value="draf">Simpan Sebagai Draf</option>
                    </select>
                </div>
            </div>

            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Tanggal &amp; Waktu Publikasi *</label>
                <input type="datetime-local" name="tanggal_tayang" required value="{{ now()->format('Y-m-d\TH:i') }}">
            </div>

            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Isi Pengumuman *</label>
                <textarea name="isi" rows="4" required placeholder="Tuliskan isi pengumuman lengkap..."></textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:14px; border-top:1px solid var(--garis);">
                <button type="button" onclick="closeCreateModal()" class="tombol tombol-halus">Batal</button>
                <button type="submit" class="tombol tombol-utama">Simpan Pengumuman</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Ubah Pengumuman --}}
<div id="editModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div style="background:var(--putih); color:var(--ink); border:1px solid var(--garis); border-radius:var(--radius-lg); width:100%; max-width:540px; padding:24px; box-shadow:var(--bayangan-hover);">
        <div style="display:flex; justify-content:space-between; align-items:center; padding-bottom:14px; border-bottom:1px solid var(--garis); margin-bottom:16px;">
            <h3 style="margin:0; font-family:'Plus Jakarta Sans',sans-serif; font-size:18px; font-weight:700; color:var(--ink);">Ubah Pengumuman</h3>
            <button type="button" onclick="closeEditModal()" class="tombol tombol-halus tombol-kecil" aria-label="Tutup">&times;</button>
        </div>

        <form id="editForm" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Judul Pengumuman *</label>
                <input type="text" id="edit_judul" name="judul" required maxlength="150">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Peran Sasaran *</label>
                    <select id="edit_peran_sasaran" name="peran_sasaran" required>
                        <option value="semua">Semua Pengguna</option>
                        <option value="siswa">Khusus Siswa</option>
                        <option value="pengajar">Khusus Pengajar</option>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Status *</label>
                    <select id="edit_status" name="status" required>
                        <option value="tayang">Tayang</option>
                        <option value="terjadwal">Terjadwal</option>
                        <option value="draf">Draf</option>
                        <option value="arsip">Arsip</option>
                    </select>
                </div>
            </div>

            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Tanggal &amp; Waktu Publikasi *</label>
                <input type="datetime-local" id="edit_tanggal_tayang" name="tanggal_tayang" required>
            </div>

            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Isi Pengumuman *</label>
                <textarea id="edit_isi" name="isi" rows="4" required></textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:14px; border-top:1px solid var(--garis);">
                <button type="button" onclick="closeEditModal()" class="tombol tombol-halus">Batal</button>
                <button type="submit" class="tombol tombol-utama">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function openCreateModal() {
        document.getElementById('createModal').classList.remove('hidden');
    }
    function closeCreateModal() {
        document.getElementById('createModal').classList.add('hidden');
    }
    function openEditModal(item) {
        const form = document.getElementById('editForm');
        form.action = `/admin/pengumuman/${item.id_pengumuman}`;
        document.getElementById('edit_judul').value = item.judul || '';
        document.getElementById('edit_peran_sasaran').value = item.peran_sasaran || 'semua';
        document.getElementById('edit_status').value = item.status || 'tayang';
        document.getElementById('edit_isi').value = item.isi || '';

        if (item.tanggal_tayang) {
            const dt = new Date(item.tanggal_tayang);
            document.getElementById('edit_tanggal_tayang').value = dt.toISOString().slice(0, 16);
        }

        document.getElementById('editModal').classList.remove('hidden');
    }
    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }
</script>
@endsection
