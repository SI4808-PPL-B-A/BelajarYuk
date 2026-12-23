@extends('layouts.app')

@section('title', 'Kelola Beasiswa & Program · BelajarYuk')

@section('content')
<div class="space-y-6">
    {{-- Hero Header Stitch --}}
    <section class="stitch-hero" style="margin-bottom:0;">
        <div>
            <span class="stitch-pil" style="margin-bottom:8px;">PBI-20 (BA-15) · Beasiswa &amp; Program</span>
            <h1>Kelola Beasiswa &amp; Program Pendidikan</h1>
            <p>Tambahkan, perbarui, ubah status, dan kelola informasi beasiswa serta program pendidikan untuk siswa dan pengajar.</p>
        </div>
        <div class="stitch-hero-aksi">
            <button type="button" onclick="openBeasiswaCreateModal()" class="tombol tombol-utama">
                <i data-lucide="plus" style="width:16px;height:16px;stroke-width:1.75;" aria-hidden="true"></i>
                <span>Tambah Program</span>
            </button>
        </div>
    </section>

    {{-- Ringkasan KPI Stitch --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="panel" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em;">Total Program</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:var(--ink); margin-top:6px;">{{ $statistik['total'] }}</div>
        </div>
        <div class="panel" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:#16a34a; text-transform:uppercase; letter-spacing:0.04em;">Dibuka</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:#16a34a; margin-top:6px;">{{ $statistik['dibuka'] }}</div>
        </div>
        <div class="panel" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:#dc2626; text-transform:uppercase; letter-spacing:0.04em;">Ditutup</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:#dc2626; margin-top:6px;">{{ $statistik['ditutup'] }}</div>
        </div>
        <div class="panel" style="margin-bottom:0; padding:18px;">
            <span style="font-size:12px; font-weight:600; color:#d97706; text-transform:uppercase; letter-spacing:0.04em;">Arsip</span>
            <div style="font-family:'Plus Jakarta Sans',sans-serif; font-size:28px; font-weight:700; color:#d97706; margin-top:6px;">{{ $statistik['arsip'] }}</div>
        </div>
    </div>

    {{-- Filter Bar Stitch --}}
    <form method="GET" action="{{ route('admin.beasiswa.index') }}" class="panel" style="margin-bottom:0; padding:16px; display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
        <div style="position:relative; flex:1; min-width:220px;">
            <i data-lucide="search" aria-hidden="true" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); width:16px; height:16px; color:var(--muted); pointer-events:none;"></i>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama program, deskripsi, atau persyaratan..." style="padding-left:36px;">
        </div>
        <select name="status" aria-label="Filter Status" style="max-width:170px;">
            <option value="">Semua Status</option>
            <option value="dibuka" @selected(request('status') === 'dibuka')>Dibuka</option>
            <option value="ditutup" @selected(request('status') === 'ditutup')>Ditutup</option>
            <option value="arsip" @selected(request('status') === 'arsip')>Arsip</option>
        </select>
        <select name="tenggat" aria-label="Filter Tenggat" style="max-width:180px;">
            <option value="">Semua Tenggat</option>
            <option value="aktif" @selected(request('tenggat') === 'aktif')>Tenggat Aktif</option>
            <option value="lewat" @selected(request('tenggat') === 'lewat')>Sudah Lewat</option>
        </select>
        <button type="submit" class="tombol tombol-utama">Filter</button>
        @if(request()->hasAny(['q', 'status', 'tenggat']))
            <a href="{{ route('admin.beasiswa.index') }}" class="tombol tombol-halus">Reset</a>
        @endif
    </form>

    {{-- Tabel Daftar Program Beasiswa --}}
    <div class="panel" style="margin-bottom:0; padding:0; overflow:hidden;">
        <div style="overflow-x:auto;">
            <table class="tabel" style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="border-bottom:1px solid var(--garis); background:var(--surface-subtle);">
                        <th style="padding:14px 18px; text-align:left; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Program &amp; Ringkasan</th>
                        <th style="padding:14px 18px; text-align:left; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Tenggat</th>
                        <th style="padding:14px 18px; text-align:left; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Status</th>
                        <th style="padding:14px 18px; text-align:right; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($programList as $item)
                        @php
                            $badgeStyle = match($item->status) {
                                'dibuka'  => 'background:rgba(22,163,74,0.14); color:#16a34a; border:1px solid rgba(22,163,74,0.35);',
                                'ditutup' => 'background:rgba(220,38,38,0.14); color:#dc2626; border:1px solid rgba(220,38,38,0.35);',
                                default   => 'background:rgba(217,119,6,0.14); color:#d97706; border:1px solid rgba(217,119,6,0.35);',
                            };
                        @endphp
                        <tr style="border-bottom:1px solid var(--garis);">
                            <td style="padding:14px 18px; vertical-align:top;">
                                <div style="font-weight:600; color:var(--ink); font-size:14.5px;">{{ $item->nama_program }}</div>
                                @if($item->deskripsi)
                                    <div style="font-size:12.5px; color:var(--muted); margin-top:4px; line-height:1.45;">{{ Str::limit($item->deskripsi, 95) }}</div>
                                @endif
                                @if($item->tautan_pendaftaran)
                                    <a href="{{ $item->tautan_pendaftaran }}" target="_blank" rel="noopener noreferrer" style="display:inline-flex; align-items:center; gap:4px; font-size:12px; color:var(--muted); margin-top:6px; text-decoration:underline;">
                                        <i data-lucide="external-link" style="width:12px;height:12px;" aria-hidden="true"></i>
                                        <span>{{ Str::limit($item->tautan_pendaftaran, 48) }}</span>
                                    </a>
                                @endif
                            </td>
                            <td style="padding:14px 18px; vertical-align:top; white-space:nowrap;">
                                <div style="font-size:13px; color:var(--ink); font-weight:500; font-variant-numeric:tabular-nums;">
                                    {{ $item->tenggat ? $item->tenggat->format('d M Y') : 'Tanpa tenggat' }}
                                </div>
                                <div style="font-size:11.5px; color:{{ $item->isLewatTenggat() ? '#dc2626' : 'var(--muted)' }}; margin-top:2px;">
                                    {{ $item->labelTenggat() }}
                                </div>
                            </td>
                            <td style="padding:14px 18px; vertical-align:top; white-space:nowrap;">
                                <span style="display:inline-flex; align-items:center; padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; text-transform:capitalize; {{ $badgeStyle }}">
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td style="padding:14px 18px; vertical-align:top; text-align:right; white-space:nowrap;">
                                @php
                                    $editPayload = [
                                        'id_program' => $item->id_program,
                                        'nama_program' => $item->nama_program,
                                        'deskripsi' => $item->deskripsi,
                                        'persyaratan' => $item->persyaratan,
                                        'tenggat' => $item->tenggat ? $item->tenggat->format('Y-m-d') : '',
                                        'tautan_pendaftaran' => $item->tautan_pendaftaran,
                                        'status' => $item->status,
                                    ];
                                @endphp
                                <div style="display:inline-flex; flex-wrap:wrap; justify-content:flex-end; gap:6px;">
                                    <button type="button"
                                            onclick='openBeasiswaEditModal(@json($editPayload))'
                                            class="tombol tombol-halus tombol-kecil">
                                        Ubah
                                    </button>

                                    @if($item->status !== 'dibuka')
                                        <form method="POST" action="{{ route('admin.beasiswa.status', $item) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="dibuka">
                                            <button type="submit" class="tombol tombol-utama tombol-kecil">Buka</button>
                                        </form>
                                    @endif

                                    @if($item->status !== 'ditutup')
                                        <form method="POST" action="{{ route('admin.beasiswa.status', $item) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="ditutup">
                                            <button type="submit" class="tombol tombol-halus tombol-kecil">Tutup</button>
                                        </form>
                                    @endif

                                    @if($item->status !== 'arsip')
                                        <form method="POST" action="{{ route('admin.beasiswa.status', $item) }}" style="margin:0;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="arsip">
                                            <button type="submit" class="tombol tombol-halus tombol-kecil">Arsipkan</button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('admin.beasiswa.destroy', $item) }}" style="margin:0;" onsubmit="return confirm('Hapus program beasiswa ini secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tombol tombol-bahaya tombol-kecil">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="padding:36px 18px; text-align:center; color:var(--muted);">
                                Belum ada program beasiswa yang sesuai filter. Klik <strong>Tambah Program</strong> untuk membuat baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($programList->hasPages())
            <div style="padding:14px 18px; border-top:1px solid var(--garis);">
                {{ $programList->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Modal Tambah Beasiswa --}}
<div id="beasiswaCreateModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div style="background:var(--putih); color:var(--ink); border:1px solid var(--garis); border-radius:var(--radius-lg); width:100%; max-width:580px; padding:24px; max-height:90vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding-bottom:14px; border-bottom:1px solid var(--garis); margin-bottom:16px;">
            <h3 style="margin:0; font-family:'Plus Jakarta Sans',sans-serif; font-size:18px; font-weight:700; color:var(--ink);">Tambah Program Beasiswa</h3>
            <button type="button" onclick="closeBeasiswaCreateModal()" class="tombol tombol-halus tombol-kecil" aria-label="Tutup">&times;</button>
        </div>

        <form method="POST" action="{{ route('admin.beasiswa.store') }}" class="space-y-4">
            @csrf
            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Nama Program *</label>
                <input type="text" name="nama_program" required maxlength="150" value="{{ old('nama_program') }}" placeholder="Contoh: Beasiswa Prestasi Pelajar 2026">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Tenggat Pendaftaran</label>
                    <input type="date" name="tenggat" value="{{ old('tenggat') }}">
                </div>
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Status *</label>
                    <select name="status" required>
                        <option value="dibuka" @selected(old('status', 'dibuka') === 'dibuka')>Dibuka</option>
                        <option value="ditutup" @selected(old('status') === 'ditutup')>Ditutup</option>
                        <option value="arsip" @selected(old('status') === 'arsip')>Arsip</option>
                    </select>
                </div>
            </div>

            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Tautan Pendaftaran (URL)</label>
                <input type="url" name="tautan_pendaftaran" maxlength="255" value="{{ old('tautan_pendaftaran') }}" placeholder="https://beasiswa.contoh.id/daftar">
            </div>

            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Deskripsi Program</label>
                <textarea name="deskripsi" rows="3" placeholder="Jelaskan manfaat, cakupan biaya, dan tujuan program...">{{ old('deskripsi') }}</textarea>
            </div>

            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Persyaratan</label>
                <textarea name="persyaratan" rows="3" placeholder="Tuliskan syarat dokumen, nilai minimum, atau kriteria peserta...">{{ old('persyaratan') }}</textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:14px; border-top:1px solid var(--garis);">
                <button type="button" onclick="closeBeasiswaCreateModal()" class="tombol tombol-halus">Batal</button>
                <button type="submit" class="tombol tombol-utama">Simpan Program</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Ubah Beasiswa --}}
<div id="beasiswaEditModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div style="background:var(--putih); color:var(--ink); border:1px solid var(--garis); border-radius:var(--radius-lg); width:100%; max-width:580px; padding:24px; max-height:90vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding-bottom:14px; border-bottom:1px solid var(--garis); margin-bottom:16px;">
            <h3 style="margin:0; font-family:'Plus Jakarta Sans',sans-serif; font-size:18px; font-weight:700; color:var(--ink);">Ubah Program Beasiswa</h3>
            <button type="button" onclick="closeBeasiswaEditModal()" class="tombol tombol-halus tombol-kecil" aria-label="Tutup">&times;</button>
        </div>

        <form id="beasiswaEditForm" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Nama Program *</label>
                <input type="text" id="edit_nama_program" name="nama_program" required maxlength="150">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Tenggat Pendaftaran</label>
                    <input type="date" id="edit_tenggat" name="tenggat">
                </div>
                <div>
                    <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Status *</label>
                    <select id="edit_status" name="status" required>
                        <option value="dibuka">Dibuka</option>
                        <option value="ditutup">Ditutup</option>
                        <option value="arsip">Arsip</option>
                    </select>
                </div>
            </div>

            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Tautan Pendaftaran (URL)</label>
                <input type="url" id="edit_tautan_pendaftaran" name="tautan_pendaftaran" maxlength="255">
            </div>

            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Deskripsi Program</label>
                <textarea id="edit_deskripsi" name="deskripsi" rows="3"></textarea>
            </div>

            <div>
                <label style="display:block; font-size:12.5px; font-weight:600; color:var(--muted); margin-bottom:6px;">Persyaratan</label>
                <textarea id="edit_persyaratan" name="persyaratan" rows="3"></textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:14px; border-top:1px solid var(--garis);">
                <button type="button" onclick="closeBeasiswaEditModal()" class="tombol tombol-halus">Batal</button>
                <button type="submit" class="tombol tombol-utama">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function openBeasiswaCreateModal() {
        document.getElementById('beasiswaCreateModal').classList.remove('hidden');
    }
    function closeBeasiswaCreateModal() {
        document.getElementById('beasiswaCreateModal').classList.add('hidden');
    }
    function openBeasiswaEditModal(item) {
        document.getElementById('beasiswaEditForm').action = `/admin/beasiswa/${item.id_program}`;
        document.getElementById('edit_nama_program').value = item.nama_program || '';
        document.getElementById('edit_tenggat').value = item.tenggat || '';
        document.getElementById('edit_status').value = item.status || 'dibuka';
        document.getElementById('edit_tautan_pendaftaran').value = item.tautan_pendaftaran || '';
        document.getElementById('edit_deskripsi').value = item.deskripsi || '';
        document.getElementById('edit_persyaratan').value = item.persyaratan || '';
        document.getElementById('beasiswaEditModal').classList.remove('hidden');
    }
    function closeBeasiswaEditModal() {
        document.getElementById('beasiswaEditModal').classList.add('hidden');
    }
</script>
@endsection
