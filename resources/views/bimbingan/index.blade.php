@extends('layouts.portal')

@section('title', 'Penjadwalan Bimbingan — BelajarYuk')

@section('content')
<div class="bimbingan-page">
    <style>
        .bimbingan-page { max-width: 1120px; margin: 0 auto; }
        .b-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 14px; margin-bottom: 18px; }
        .b-title { margin: 0 0 4px; font-size: 1.55rem; font-weight: 800; color: #111; }
        .b-sub { margin: 0; color: #4b5563; font-size: 0.93rem; }
        .b-stats { display: flex; flex-wrap: wrap; gap: 10px; }
        .b-stat { background: #fff; border: 2px solid #111; border-radius: 10px; padding: 8px 14px; font-size: 0.85rem; font-weight: 700; box-shadow: 2px 2px 0 #111; }
        .b-stat span { display: block; font-size: 0.72rem; font-weight: 600; color: #555; text-transform: uppercase; letter-spacing: .03em; }
        .b-alert { border: 2px solid #111; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px; font-weight: 600; }
        .b-alert-ok { background: #dcfce7; color: #14532d; }
        .b-alert-err { background: #fee2e2; color: #7f1d1d; }
        .b-card { background: #fff; border: 2px solid #111; border-radius: 12px; padding: 18px; margin-bottom: 18px; box-shadow: 3px 3px 0 #111; }
        .b-card h2 { margin: 0 0 12px; font-size: 1.1rem; font-weight: 800; color: #111; }
        .b-form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; align-items: end; }
        .b-field label { display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 5px; color: #111; }
        .b-input, .b-select, .b-textarea { width: 100%; box-sizing: border-box; padding: 9px 11px; border: 1.5px solid #111; border-radius: 8px; font-size: 0.9rem; background: #fff; }
        .b-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 9px 14px; border: 1.5px solid #111; border-radius: 8px; font-size: 0.86rem; font-weight: 700; cursor: pointer; text-decoration: none; background: #111; color: #fff; }
        .b-btn:hover { opacity: 0.9; }
        .b-btn-outline { background: #fff; color: #111; }
        .b-btn-ok { background: #15803d; color: #fff; border-color: #111; }
        .b-btn-danger { background: #dc2626; color: #fff; border-color: #111; }
        .b-btn-sm { padding: 6px 10px; font-size: 0.8rem; }
        .b-slot-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 14px; }
        .b-slot { border: 1.5px solid #111; border-radius: 10px; padding: 14px; background: #fafafa; display: flex; flex-direction: column; gap: 8px; }
        .b-slot-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
        .b-badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 0.74rem; font-weight: 800; border: 1.5px solid #111; text-transform: capitalize; }
        .b-badge-terbuka, .b-badge-disetujui { background: #dcfce7; color: #14532d; }
        .b-badge-menunggu { background: #fef9c3; color: #713f12; }
        .b-badge-penuh, .b-badge-ditolak { background: #fee2e2; color: #7f1d1d; }
        .b-badge-tertutup, .b-badge-dibatalkan { background: #e5e7eb; color: #374151; }
        .b-meta { font-size: 0.84rem; color: #374151; }
        .b-table-wrap { overflow-x: auto; }
        .b-table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        .b-table th, .b-table td { border-bottom: 1.5px solid #e5e7eb; padding: 10px 8px; text-align: left; vertical-align: top; }
        .b-table th { border-bottom: 2px solid #111; font-size: 0.78rem; text-transform: uppercase; letter-spacing: .03em; }
        .b-actions { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .b-empty { padding: 18px; text-align: center; color: #6b7280; border: 1.5px dashed #9ca3af; border-radius: 10px; }
    </style>

    <div class="b-header">
        <div>
            <h1 class="b-title">Penjadwalan Bimbingan & Konsultasi</h1>
            <p class="b-sub">
                @if($peran === 'siswa')
                    Pilih jadwal pengajar yang tersedia, ajukan bimbingan, dan pantau status permintaan Anda.
                @elseif($peran === 'pengajar')
                    Buka slot jadwal bimbingan dan tindak lanjuti permintaan konsultasi dari siswa.
                @else
                    Pantau dan kelola seluruh slot serta permintaan bimbingan siswa dan pengajar.
                @endif
            </p>
        </div>
        <div class="b-stats">
            <div class="b-stat"><span>Slot Terbuka</span>{{ $ringkasan['slot_terbuka'] }}</div>
            <div class="b-stat"><span>Menunggu</span>{{ $ringkasan['menunggu'] }}</div>
            <div class="b-stat"><span>Disetujui</span>{{ $ringkasan['disetujui'] }}</div>
        </div>
    </div>

    @if(session('ok'))
        <div class="b-alert b-alert-ok">{{ session('ok') }}</div>
    @endif

    @if($errors->any())
        <div class="b-alert b-alert-err">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Buka Slot (Pengajar / Admin) --}}
    @if(in_array($peran, ['pengajar', 'admin'], true))
        <div class="b-card">
            <h2>Buka Slot Jadwal Bimbingan Baru</h2>
            <form method="POST" action="{{ route('bimbingan.slot.store') }}" class="b-form-grid">
                @csrf
                @if($peran === 'admin')
                    <div class="b-field">
                        <label for="id_pengajar">Pengajar</label>
                        <select id="id_pengajar" name="id_pengajar" class="b-select" required>
                            <option value="">-- Pilih Pengajar --</option>
                            @foreach($daftarPengajar as $p)
                                <option value="{{ $p->id_pengajar }}" @selected(old('id_pengajar') == $p->id_pengajar)>
                                    {{ $p->pengguna?->nama ?? ('Pengajar #' . $p->id_pengajar) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="b-field">
                    <label for="slot_waktu">Tanggal & Jam</label>
                    <input id="slot_waktu" type="datetime-local" name="slot_waktu" class="b-input" value="{{ old('slot_waktu') }}" required>
                </div>
                <div class="b-field">
                    <label for="topik_slot">Topik / Fokus (Opsional)</label>
                    <input id="topik_slot" type="text" name="topik" class="b-input" placeholder="Contoh: Konsultasi Matematika Bab 3" value="{{ old('topik') }}">
                </div>
                <div class="b-field">
                    <label for="kuota">Kuota Siswa</label>
                    <input id="kuota" type="number" name="kuota" min="1" max="20" class="b-input" value="{{ old('kuota', 1) }}" required>
                </div>
                <div>
                    <button type="submit" class="b-btn" style="width:100%;">+ Buka Slot</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Filter Pencarian --}}
    <div class="b-card">
        <form method="GET" action="{{ route('bimbingan.index') }}" class="b-form-grid">
            <div class="b-field">
                <label for="q">Cari Topik / Nama</label>
                <input id="q" type="text" name="q" class="b-input" placeholder="Cari topik, pengajar, atau siswa..." value="{{ $cari }}">
            </div>
            @if($peran !== 'pengajar')
                <div class="b-field">
                    <label for="filter_pengajar">Filter Pengajar</label>
                    <select id="filter_pengajar" name="pengajar" class="b-select">
                        <option value="">Semua Pengajar</option>
                        @foreach($daftarPengajar as $p)
                            <option value="{{ $p->id_pengajar }}" @selected((string) $filterPengajar === (string) $p->id_pengajar)>
                                {{ $p->pengguna?->nama ?? ('Pengajar #' . $p->id_pengajar) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="b-field">
                <label for="filter_status">Status Permintaan</label>
                <select id="filter_status" name="status" class="b-select">
                    <option value="">Semua Status</option>
                    @foreach(['menunggu', 'disetujui', 'ditolak', 'dibatalkan'] as $st)
                        <option value="{{ $st }}" @selected($filterStatus === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="b-actions">
                <button type="submit" class="b-btn">Terapkan</button>
                <a href="{{ route('bimbingan.index') }}" class="b-btn b-btn-outline">Reset</a>
            </div>
        </form>
    </div>

    {{-- Daftar Slot Tersedia --}}
    <div class="b-card">
        <h2>Jadwal Slot Bimbingan {{ $peran === 'pengajar' ? 'Saya' : 'Tersedia' }}</h2>
        @if($slots->isEmpty())
            <div class="b-empty">Belum ada slot bimbingan yang tersedia saat ini.</div>
        @else
            <div class="b-slot-grid">
                @foreach($slots as $slot)
                    @php
                        $terisi = (int) ($slot->terisi_count ?? 0);
                        $sisa = max(0, (int) $slot->kuota - $terisi);
                        $sudahDipesan = in_array($slot->id_slot, $slotDipesanSiswa, true);
                        $namaPengajar = $slot->pengajar?->pengguna?->nama ?? ('Pengajar #' . $slot->id_pengajar);
                    @endphp
                    <div class="b-slot">
                        <div class="b-slot-top">
                            <div>
                                <strong>{{ $namaPengajar }}</strong>
                                <div class="b-meta">{{ date('d M Y, H:i', strtotime($slot->slot_waktu)) }} WIB</div>
                            </div>
                            <span class="b-badge b-badge-{{ $slot->status }}">{{ $slot->status }}</span>
                        </div>

                        <div class="b-meta">
                            <strong>Topik:</strong> {{ $slot->topik ?: 'Bimbingan Umum' }}<br>
                            <strong>Kuota:</strong> {{ $terisi }} / {{ $slot->kuota }} terisi (sisa {{ $sisa }})
                        </div>

                        @if($peran === 'siswa')
                            @if($sudahDipesan)
                                <div class="b-meta" style="color:#15803d;font-weight:700;">Anda sudah memesan slot ini.</div>
                            @elseif($slot->status === 'terbuka' && $sisa > 0)
                                <form method="POST" action="{{ route('bimbingan.store') }}" style="display:flex;flex-direction:column;gap:8px;margin-top:4px;">
                                    @csrf
                                    <input type="hidden" name="id_slot" value="{{ $slot->id_slot }}">
                                    <input type="text" name="topik" class="b-input" placeholder="Topik yang ingin dikonsultasikan" value="{{ $slot->topik ?? '' }}" required>
                                    <input type="text" name="catatan_siswa" class="b-input" placeholder="Catatan tambahan (opsional)">
                                    <button type="submit" class="b-btn b-btn-sm">Ajukan Bimbingan</button>
                                </form>
                            @else
                                <div class="b-meta" style="color:#991b1b;font-weight:700;">Slot tidak dapat dipesan ({{ $slot->status }}).</div>
                            @endif
                        @elseif(in_array($peran, ['pengajar', 'admin'], true))
                            <div class="b-actions" style="margin-top:auto;">
                                <form method="POST" action="{{ route('bimbingan.slot.toggle', $slot) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="b-btn b-btn-outline b-btn-sm">
                                        {{ $slot->status === 'tertutup' ? 'Buka Kembali' : 'Tutup Slot' }}
                                    </button>
                                </form>
                                @if($terisi === 0)
                                    <form method="POST" action="{{ route('bimbingan.slot.destroy', $slot) }}" onsubmit="return confirm('Hapus slot ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="b-btn b-btn-danger b-btn-sm">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Daftar Permintaan Bimbingan --}}
    <div class="b-card">
        <h2>
            @if($peran === 'siswa')
                Status Permintaan Bimbingan Saya
            @elseif($peran === 'pengajar')
                Permintaan Bimbingan Masuk
            @else
                Seluruh Permintaan Bimbingan
            @endif
        </h2>

        @if($permintaan->isEmpty())
            <div class="b-empty">Belum ada permintaan bimbingan.</div>
        @else
            <div class="b-table-wrap">
                <table class="b-table">
                    <thead>
                        <tr>
                            <th>Jadwal</th>
                            <th>{{ $peran === 'siswa' ? 'Pengajar' : 'Siswa & Pengajar' }}</th>
                            <th>Topik & Catatan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($permintaan as $item)
                            @php
                                $namaSiswa = $item->siswa?->pengguna?->nama ?? ('Siswa #' . $item->id_siswa);
                                $namaPengajar = $item->pengajar?->pengguna?->nama ?? ('Pengajar #' . $item->id_pengajar);
                            @endphp
                            <tr>
                                <td>{{ date('d M Y, H:i', strtotime($item->slot_waktu)) }}</td>
                                <td>
                                    @if($peran === 'siswa')
                                        <strong>{{ $namaPengajar }}</strong>
                                    @else
                                        <strong>{{ $namaSiswa }}</strong>
                                        <div class="b-meta">Pengajar: {{ $namaPengajar }}</div>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $item->topik }}</strong>
                                    @if($item->catatan_siswa)
                                        <div class="b-meta">Siswa: {{ $item->catatan_siswa }}</div>
                                    @endif
                                    @if($item->catatan_pengajar)
                                        <div class="b-meta" style="color:#1d4ed8;">Pengajar: {{ $item->catatan_pengajar }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="b-badge b-badge-{{ $item->status }}">{{ $item->status }}</span>
                                </td>
                                <td>
                                    @if(in_array($peran, ['pengajar', 'admin'], true) && $item->status === 'menunggu')
                                        <form method="POST" action="{{ route('bimbingan.status', $item) }}" style="display:flex;flex-direction:column;gap:6px;min-width:190px;">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="catatan_pengajar" class="b-input" placeholder="Catatan pengajar (opsional)">
                                            <div class="b-actions">
                                                <button type="submit" name="status" value="disetujui" class="b-btn b-btn-ok b-btn-sm">Terima</button>
                                                <button type="submit" name="status" value="ditolak" class="b-btn b-btn-danger b-btn-sm">Tolak</button>
                                            </div>
                                        </form>
                                    @elseif($peran === 'siswa' && $item->status === 'menunggu')
                                        <form method="POST" action="{{ route('bimbingan.status', $item) }}" onsubmit="return confirm('Batalkan permintaan bimbingan ini?');">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="dibatalkan">
                                            <button type="submit" class="b-btn b-btn-outline b-btn-sm">Batalkan</button>
                                        </form>
                                    @else
                                        <span class="b-meta">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection