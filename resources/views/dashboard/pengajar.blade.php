@extends('layouts.app')

@section('title', 'Dashboard Pengajar - BelajarYuk')

@section('content')
<style>
  /* Styling Khusus PBI-10 Tugas & Kalender */
  .pbi-card {
    border: 2px solid #18181b;
    border-radius: 12px;
    padding: 24px 28px;
    background: #fff;
    box-shadow: 4px 4px 0px #18181b;
  }
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 20px;
  }
  .card-title {
    font-size: 22px;
    font-weight: 900;
    color: #18181b;
    margin-bottom: 4px;
    letter-spacing: -0.3px;
  }
  .card-subtitle {
    font-size: 14px;
    color: #71717a;
    line-height: 1.5;
  }
  .btn-black {
    background: #18181b;
    color: #fff;
    border: 2px solid #18181b;
    border-radius: 8px;
    padding: 9px 18px;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
    transition: transform 0.1s, box-shadow 0.1s;
    box-shadow: 2px 2px 0px #18181b;
  }
  .btn-black:hover {
    transform: translate(-1px, -1px);
    box-shadow: 3px 3px 0px #18181b;
  }
  .table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1.5px solid #18181b;
    border-radius: 8px;
  }
  table.pbi-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 14px;
  }
  table.pbi-table th {
    background: #f4f4f5;
    font-weight: 800;
    padding: 12px 14px;
    border-bottom: 1.5px solid #18181b;
    color: #18181b;
    white-space: nowrap;
  }
  table.pbi-table td {
    padding: 14px;
    border-bottom: 1px solid #e4e4e7;
    color: #18181b;
    vertical-align: middle;
    background: #fff;
  }
  table.pbi-table tbody tr:last-child td {
    border-bottom: none;
  }
  table.pbi-table tbody tr:hover td {
    background: #fafafa;
  }
  .actions {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
  }
  .action-link {
    color: #18181b;
    font-weight: 700;
    cursor: pointer;
    background: #f4f4f5;
    border: 1px solid #d4d4d8;
    border-radius: 6px;
    padding: 4px 10px;
    font-size: 12px;
    font-family: inherit;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    transition: all 0.15s;
  }
  .action-link:hover {
    background: #18181b;
    color: #fff;
    border-color: #18181b;
  }
  .action-delete {
    color: #dc2626;
    background: #fee2e2;
    border-color: #fecaca;
  }
  .action-delete:hover {
    background: #dc2626;
    color: #fff;
    border-color: #dc2626;
  }
  .badge-status {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 800;
    border: 1.5px solid transparent;
  }
  .badge-status.aktif {
    background: #dcfce7;
    color: #166534;
    border-color: #86efac;
  }
  .badge-status.ditutup {
    background: #f4f4f5;
    color: #71717a;
    border-color: #d4d4d8;
  }
  .file-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-top: 6px;
    padding: 4px 10px;
    background: #f4f4f5;
    border: 1px solid #18181b;
    border-radius: 6px;
    font-size: 12px;
    color: #18181b;
    text-decoration: none;
    font-weight: 700;
    transition: all 0.15s;
  }
  .file-badge:hover {
    background: #e4e4e7;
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
  .modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 999;
    padding: 20px;
  }
  .modal-overlay.active {
    display: flex;
  }
  .modal-box {
    background: #fff;
    border: 2px solid #18181b;
    border-radius: 12px;
    width: 100%;
    max-width: 520px;
    padding: 28px;
    box-shadow: 6px 6px 0px #18181b;
    max-height: 90vh;
    overflow-y: auto;
  }
  .modal-title {
    font-size: 20px;
    font-weight: 900;
    margin-bottom: 4px;
  }
  .modal-subtitle {
    font-size: 13px;
    color: #71717a;
    margin-bottom: 20px;
  }
  .form-group {
    margin-bottom: 16px;
  }
  .form-group label {
    display: block;
    font-size: 13px;
    font-weight: 800;
    margin-bottom: 6px;
  }
  .form-group input,
  .form-group textarea,
  .form-group select {
    width: 100%;
    font: inherit;
    font-size: 14px;
    padding: 10px 12px;
    border: 1.5px solid #18181b;
    border-radius: 8px;
    outline: none;
  }
  .form-group input:focus,
  .form-group textarea:focus,
  .form-group select:focus {
    box-shadow: 2px 2px 0px #18181b;
  }
  .form-group input[type="file"] {
    padding: 8px;
    background: #fafafa;
    cursor: pointer;
  }
  .modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 24px;
  }
  .btn-secondary {
    background: #fff;
    color: #18181b;
    border: 1.5px solid #18181b;
    border-radius: 8px;
    padding: 9px 18px;
    font-weight: 800;
    font-size: 14px;
    cursor: pointer;
  }
  .btn-secondary:hover {
    background: #f4f4f5;
  }
</style>

@php
  $daftarTugas = $daftarTugas ?? \App\Models\Tugas::withCount('pengumpulan')
      ->where('user_id', auth()->id())
      ->orderBy('created_at', 'desc')
      ->get();
@endphp

<div class="space-y-6">
  <!-- Welcome Banner -->
  <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
    <div>
      <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-md bg-blue-300 text-black border border-black">Pengajar / Tutor</span>
      <h1 class="text-3xl font-black tracking-tight mt-2">Selamat Mengajar, {{ auth()->user()->name }}!</h1>
      <p class="text-sm text-gray-600 mt-1">
        Kelola kelas, materi pembelajaran, penugasan, dan pantau pengumuman koordinasi pengajar.
      </p>
    </div>
    <div>
      <a href="{{ route('pengajar.pengumuman') }}" class="px-5 py-3 bg-black text-white btn-brutal inline-flex items-center gap-2 text-sm font-bold hover:bg-gray-800">
        Pengumuman Pengajar
      </a>
    </div>
  </div>

  <!-- Pengumuman Koordinasi Pengajar Widget -->
  <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal">
    <div class="flex items-center justify-between pb-4 border-b-2 border-black mb-4">
      <h2 class="text-lg font-black">Pengumuman & Koordinasi</h2>
      <a href="{{ route('pengajar.pengumuman') }}" class="text-xs font-bold underline">Buka Semua</a>
    </div>

    @php
      $recentPengumuman = \App\Models\Pengumuman::tayang()->untukPeran('pengajar')->latest('tanggal_tayang')->take(3)->get();
    @endphp

    <div class="space-y-3">
      @forelse($recentPengumuman as $announcement)
        <div class="p-4 border border-black rounded-lg hover:bg-blue-50 transition">
          <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
            <span class="font-bold text-black uppercase">{{ $announcement->peran_sasaran === 'semua' ? 'Semua' : 'Khusus Pengajar' }}</span>
            <span>{{ $announcement->tanggal_tayang ? $announcement->tanggal_tayang->format('d M Y, H:i') : '' }}</span>
          </div>
          <h3 class="font-bold text-gray-900">{{ $announcement->judul }}</h3>
          <p class="text-xs text-gray-700 mt-1 line-clamp-2">{{ $announcement->isi }}</p>
        </div>
      @empty
        <div class="text-center py-6 text-sm text-gray-500">
          Belum ada pengumuman pengajar.
        </div>
      @endforelse
    </div>
  </div>

  <!-- Section Tugas (PBI-10) & Kalender -->
  <div class="flex flex-col lg:flex-row gap-6 items-start">
    
    <!-- Kolom Kiri: PBI-10 Kelola Tugas -->
    <div class="flex-1 w-full min-w-0">
      <div class="pbi-card">
        <div class="card-header">
          <div>
            <span style="display:inline-block; padding:3px 10px; font-size:11px; font-weight:600; background:var(--surface-subtle); color:var(--primary); border:1px solid var(--garis); border-radius:9999px; margin-bottom:8px;">Penugasan dan Evaluasi</span>
            <h2 class="card-title">Kelola Tugas</h2>
            <p class="card-subtitle">Buat tugas baru, edit informasi, perpanjang batas waktu, duplikat ke kelas lain, atau tutup tugas (Kelas 7A–12D).</p>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            @if(Route::has('tugas.ekspor'))
              <a href="{{ route('tugas.ekspor') }}" class="btn-secondary" style="text-decoration:none; display:inline-flex; align-items:center;">Ekspor CSV</a>
            @endif
            <button type="button" class="btn-black" onclick="openModal('modalCreate')">
              + Buat Tugas
            </button>
          </div>
        </div>

        <!-- Ringkasan Statistik -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
          <div style="border:1px solid var(--garis); border-radius:10px; padding:12px 14px; background:var(--putih);">
            <div style="font-size:11.5px; font-weight:500; color:var(--muted);">Total Tugas</div>
            <div style="font-family:'JetBrains Mono',monospace; font-size:24px; font-weight:600; color:var(--ink);">{{ $daftarTugas->count() }}</div>
          </div>
          <div style="border:1px solid var(--garis); border-radius:10px; padding:12px 14px; background:var(--latar);">
            <div style="font-size:11.5px; font-weight:500; color:var(--muted);">Aktif</div>
            <div style="font-family:'JetBrains Mono',monospace; font-size:24px; font-weight:600; color:var(--primary);">{{ $daftarTugas->where('status', 'aktif')->count() }}</div>
          </div>
          <div style="border:1px solid var(--garis); border-radius:10px; padding:12px 14px; background:var(--latar);">
            <div style="font-size:11.5px; font-weight:500; color:var(--muted);">Ditutup</div>
            <div style="font-family:'JetBrains Mono',monospace; font-size:24px; font-weight:600; color:var(--muted);">{{ $daftarTugas->where('status', '!=', 'aktif')->count() }}</div>
          </div>
          <div style="border:1px solid var(--garis); border-radius:10px; padding:12px 14px; background:var(--putih);">
            <div style="font-size:11.5px; font-weight:500; color:var(--muted);">Total Pengumpulan</div>
            <div style="font-family:'JetBrains Mono',monospace; font-size:24px; font-weight:600; color:var(--ink);">{{ $daftarTugas->sum('pengumpulan_count') }}</div>
          </div>
        </div>

        <!-- Drill-Down Filter Kelas (7A-12D), Status, Metode & Pencarian Tugas -->
        <div style="margin-bottom:16px; padding:12px; border:1px solid var(--garis); border-radius:10px; background:var(--latar);">
          <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between;">
            <input type="search" id="cariTugasPengajar" oninput="filterTabelTugasPengajar()" placeholder="Cari judul tugas, deskripsi, atau kelas (mis. 8A, 12D)…" style="flex:1; min-width:220px; padding:8px 12px; font-size:13px; border:1px solid var(--garis); border-radius:8px; background:var(--putih); color:var(--ink);">
            <select id="filterKelasTugasPengajar" onchange="filterTabelTugasPengajar()" style="max-width:190px; padding:8px 12px; font-size:13px; font-weight:500; border:1px solid var(--garis); border-radius:8px; background:var(--putih); color:var(--ink);">
              <option value="">Semua Kelas (7A–12D)</option>
              @foreach([7, 8, 9, 10, 11, 12] as $tk)
                <optgroup label="Kelas {{ $tk }} ({{ $tk <= 9 ? 'SMP' : 'SMA' }})">
                  <option value="{{ $tk }}">Semua Kelas {{ $tk }}</option>
                  @foreach(['A', 'B', 'C', 'D'] as $hrf)
                    <option value="{{ $tk }}{{ $hrf }}">Kelas {{ $tk }}{{ $hrf }}</option>
                  @endforeach
                </optgroup>
              @endforeach
            </select>
            <select id="filterStatusTugasPengajar" onchange="filterTabelTugasPengajar()" style="max-width:150px; padding:8px 12px; font-size:13px; font-weight:500; border:1px solid var(--garis); border-radius:8px; background:var(--putih); color:var(--ink);">
              <option value="">Semua Status</option>
              <option value="aktif">Aktif</option>
              <option value="ditutup">Ditutup</option>
            </select>
            <select id="filterMetodeTugasPengajar" onchange="filterTabelTugasPengajar()" style="max-width:170px; padding:8px 12px; font-size:13px; font-weight:500; border:1px solid var(--garis); border-radius:8px; background:var(--putih); color:var(--ink);">
              <option value="">Semua Metode</option>
              <option value="berkas">Unggah Berkas</option>
              <option value="tautan">Tautan</option>
              <option value="ketikan">Ketikan</option>
            </select>
          </div>
        </div>

        <div class="table-wrap">
          <table class="pbi-table">
            <thead>
              <tr>
                <th style="width: 28%;">Judul</th>
                <th style="width: 10%;">Kelas</th>
                <th style="width: 22%;">Batas Waktu</th>
                <th style="width: 12%;">Status</th>
                <th style="width: 28%;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($daftarTugas as $tugas)
                @php
                  $labelMetode = ['berkas' => 'Unggah Berkas', 'tautan' => 'Tautan', 'ketikan' => 'Ketikan'][$tugas->metode_pengumpulan ?? 'berkas'] ?? 'Unggah Berkas';
                @endphp
                <tr data-status="{{ $tugas->status }}" data-metode="{{ $tugas->metode_pengumpulan ?? 'berkas' }}">
                  <td>
                    <strong>{{ $tugas->judul }}</strong>
                    @if($tugas->deskripsi)
                      <div style="font-size: 12px; color: var(--muted); margin-top: 3px;">{{ Str::limit($tugas->deskripsi, 40) }}</div>
                    @endif
                    <div style="margin-top:5px; display:flex; flex-wrap:wrap; gap:5px; align-items:center;">
                      <span style="display:inline-block; padding:2px 7px; font-size:11px; font-weight:700; border:1px solid var(--garis-kuat); border-radius:5px; background:var(--surface-subtle); color:var(--ink);">Metode: {{ $labelMetode }}</span>
                      <span style="display:inline-block; padding:2px 7px; font-size:11px; font-weight:700; border:1px solid var(--garis-kuat); border-radius:5px; background:var(--putih); color:var(--ink);">{{ $tugas->pengumpulan_count ?? 0 }} terkumpul</span>
                    </div>

                    @if($tugas->lampiran)
                      <div>
                        <a href="{{ asset('storage/' . $tugas->lampiran) }}" target="_blank" class="file-badge" title="Klik untuk mengunduh lampiran">
                          📎 Unduh Dokumen
                        </a>
                      </div>
                    @endif
                  </td>
                  <td><strong>{{ $tugas->kelas }}</strong></td>
                  <td>{{ $tugas->batas_waktu->format('d M H.i') }}</td>
                  <td>
                    <span class="badge-status {{ $tugas->status === 'aktif' ? 'aktif' : 'ditutup' }}">
                      {{ ucfirst($tugas->status) }}
                    </span>
                  </td>
                  <td>
                    <div class="actions">
                      @if(Route::has('tugas.pengumpulan.index'))
                        <a href="{{ route('tugas.pengumpulan.index', $tugas->id_tugas) }}" class="action-link action-primary-link">
                          Lihat Pengumpulan
                        </a>
                      @endif

                      <button type="button" class="action-link"
                        onclick="openEditModal({{ $tugas->id }}, @js($tugas->judul), @js($tugas->kelas), @js($tugas->deskripsi), @js($tugas->lampiran ? asset('storage/' . $tugas->lampiran) : null), @js($tugas->metode_pengumpulan ?? 'berkas'))">
                        Ubah
                      </button>

                      <button type="button" class="action-link"
                        onclick="openPerpanjangModal({{ $tugas->id }}, @js($tugas->judul), '{{ $tugas->batas_waktu->format('Y-m-d\TH:i') }}')">
                        Perpanjang
                      </button>

                      @if(Route::has('tugas.duplikat'))
                        <button type="button" class="action-link"
                          onclick="openDuplikatModal({{ $tugas->id }}, @js($tugas->judul), '{{ $tugas->batas_waktu->format('Y-m-d\TH:i') }}')">
                          Duplikat
                        </button>
                      @endif

                      <form method="POST" action="{{ route('tugas.status', $tugas->id) }}" style="display:inline;">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="action-link">
                          {{ $tugas->status === 'aktif' ? 'Tutup' : 'Buka' }}
                        </button>
                      </form>

                      <form method="POST" action="{{ route('tugas.destroy', $tugas->id) }}" style="display:inline;"
                            onsubmit="return confirm('Apakah Anda yakin ingin menghapus tugas ini? Bila sudah ada pengumpulan siswa, status akan otomatis diubah menjadi Ditutup.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="action-link action-delete">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" style="text-align: center; color: #888; padding: 24px;">
                    Belum ada tugas yang dibuat. Silakan klik tombol <strong>+ Buat Tugas</strong>.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Kolom Kanan: Kalender Akademik -->
    <div class="w-full lg:w-80 shrink-0">
      <div class="calendar-card">
        <div class="calendar-top">
          <span class="calendar-month-year" id="calMonthYear">November 2026</span>
          <div style="display: flex; gap: 6px;">
            <button type="button" class="calendar-nav-btn" onclick="prevMonth()" title="Bulan sebelumnya">&lt;</button>
            <button type="button" class="calendar-nav-btn" onclick="nextMonth()" title="Bulan berikutnya">&gt;</button>
          </div>
        </div>

        <div class="calendar-weekdays">
          <span class="weekday-sunday">Min</span>
          <span>Sen</span>
          <span>Sel</span>
          <span>Rab</span>
          <span>Kam</span>
          <span>Jum</span>
          <span>Sab</span>
        </div>

        <div class="calendar-days" id="calendarDays">
          <!-- Render via JavaScript -->
        </div>
      </div>
    </div>

  </div>
</div>

<!-- Modal Buat Tugas -->
<div id="modalCreate" class="modal-overlay">
  <div class="modal-box">
    <h3 class="modal-title">Buat Tugas Baru</h3>
    <p class="modal-subtitle">Tugas baru akan langsung memicu notifikasi ke semua siswa di kelas penerima.</p>

    <form method="POST" action="{{ route('tugas.store') }}" enctype="multipart/form-data">
      @csrf
      <div class="form-group">
        <label for="create_judul">Judul Tugas *</label>
        <input type="text" id="create_judul" name="judul" placeholder="Contoh: Latihan Bab 2" required>
      </div>

      <div class="form-group">
        <label for="create_kelas">Kelas Penerima *</label>
        <select id="create_kelas" name="kelas" required>
          @foreach([7, 8, 9, 10, 11, 12] as $tk)
            <optgroup label="Kelas {{ $tk }} ({{ $tk <= 9 ? 'SMP' : 'SMA' }})">
              @foreach(['A', 'B', 'C', 'D'] as $hrf)
                <option value="{{ $tk }}{{ $hrf }}">Kelas {{ $tk }}{{ $hrf }}</option>
              @endforeach
            </optgroup>
          @endforeach
        </select>
      </div>

      <div class="form-group">
        <label for="create_batas_waktu">Batas Waktu (Deadline) *</label>
        <input type="datetime-local" id="create_batas_waktu" name="batas_waktu" required>
      </div>

      <div class="form-group">
        <label for="create_metode">Metode Pengumpulan Jawaban *</label>
        <select id="create_metode" name="metode_pengumpulan">
          <option value="berkas">Unggah Berkas (PDF/DOCX/PPT/Gambar)</option>
          <option value="tautan">Kirim Tautan (Link Video/Drive)</option>
          <option value="ketikan">Ketik Jawaban Langsung</option>
        </select>
      </div>

      <div class="form-group">
        <label for="create_deskripsi">Deskripsi / Petunjuk Pengerjaan</label>
        <textarea id="create_deskripsi" name="deskripsi" rows="3" placeholder="Tulis instruksi pengerjaan..."></textarea>
      </div>

      <div class="form-group">
        <label for="create_lampiran">Lampiran Dokumen Tugas (PDF, PNG, JPG, Word, dll)</label>
        <input type="file" id="create_lampiran" name="lampiran" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.zip">
        <small style="color: #666; font-size: 11px;">Unggah dokumen materi atau lembar soal (Maksimal 10MB).</small>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="closeModal('modalCreate')">Batal</button>
        <button type="submit" class="btn-black">Simpan & Terbitkan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Ubah Tugas -->
<div id="modalEdit" class="modal-overlay">
  <div class="modal-box">
    <h3 class="modal-title">Ubah Informasi Tugas</h3>
    <p class="modal-subtitle">Perbarui informasi judul, kelas, deskripsi, atau ganti berkas dokumen.</p>

    <form id="formEdit" method="POST" action="" enctype="multipart/form-data">
      @csrf
      @method('PUT')
      <div class="form-group">
        <label for="edit_judul">Judul Tugas *</label>
        <input type="text" id="edit_judul" name="judul" required>
      </div>

      <div class="form-group">
        <label for="edit_kelas">Kelas Penerima *</label>
        <select id="edit_kelas" name="kelas" required>
          @foreach([7, 8, 9, 10, 11, 12] as $tk)
            <optgroup label="Kelas {{ $tk }} ({{ $tk <= 9 ? 'SMP' : 'SMA' }})">
              @foreach(['A', 'B', 'C', 'D'] as $hrf)
                <option value="{{ $tk }}{{ $hrf }}">Kelas {{ $tk }}{{ $hrf }}</option>
              @endforeach
            </optgroup>
          @endforeach
        </select>
      </div>

      <div class="form-group">
        <label for="edit_metode">Metode Pengumpulan Jawaban</label>
        <select id="edit_metode" name="metode_pengumpulan">
          <option value="berkas">Unggah Berkas (PDF/DOCX/PPT/Gambar)</option>
          <option value="tautan">Kirim Tautan (Link Video/Drive)</option>
          <option value="ketikan">Ketik Jawaban Langsung</option>
        </select>
      </div>

      <div class="form-group">
        <label for="edit_deskripsi">Deskripsi</label>
        <textarea id="edit_deskripsi" name="deskripsi" rows="3"></textarea>
      </div>

      <div class="form-group">
        <label for="edit_lampiran">Ganti Dokumen Lampiran</label>
        <input type="file" id="edit_lampiran" name="lampiran" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.zip">
        <div id="edit_lampiran_preview" style="font-size: 12px; margin-top: 4px;"></div>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="closeModal('modalEdit')">Batal</button>
        <button type="submit" class="btn-black">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Perpanjang Batas Waktu -->
<div id="modalPerpanjang" class="modal-overlay">
  <div class="modal-box">
    <h3 class="modal-title">Perpanjang Batas Waktu</h3>
    <p class="modal-subtitle" id="perpanjang_tugas_name"></p>

    <form id="formPerpanjang" method="POST" action="">
      @csrf
      @method('PATCH')
      <div class="form-group">
        <label for="perpanjang_batas_waktu">Batas Waktu Baru *</label>
        <input type="datetime-local" id="perpanjang_batas_waktu" name="batas_waktu" required>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="closeModal('modalPerpanjang')">Batal</button>
        <button type="submit" class="btn-black">Perpanjang</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Duplikat Tugas ke Kelas Lain -->
<div id="modalDuplikat" class="modal-overlay">
  <div class="modal-box">
    <h3 class="modal-title">Duplikat Tugas</h3>
    <p class="modal-subtitle" id="duplikat_tugas_name"></p>

    <form id="formDuplikat" method="POST" action="">
      @csrf
      <div class="form-group">
        <label for="duplikat_kelas">Kelas Tujuan *</label>
        <select id="duplikat_kelas" name="kelas" required>
          @foreach([7, 8, 9, 10, 11, 12] as $tk)
            <optgroup label="Kelas {{ $tk }} ({{ $tk <= 9 ? 'SMP' : 'SMA' }})">
              @foreach(['A', 'B', 'C', 'D'] as $hrf)
                <option value="{{ $tk }}{{ $hrf }}">Kelas {{ $tk }}{{ $hrf }}</option>
              @endforeach
            </optgroup>
          @endforeach
        </select>
      </div>

      <div class="form-group">
        <label for="duplikat_batas_waktu">Batas Waktu Baru</label>
        <input type="datetime-local" id="duplikat_batas_waktu" name="batas_waktu">
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="closeModal('modalDuplikat')">Batal</button>
        <button type="submit" class="btn-black">Duplikat Tugas</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openModal(id) {
    document.getElementById(id).classList.add('active');
  }

  function filterTabelTugasPengajar() {
    const q = (document.getElementById('cariTugasPengajar')?.value || '').trim().toLowerCase();
    const kls = (document.getElementById('filterKelasTugasPengajar')?.value || '').trim().toLowerCase();
    const status = (document.getElementById('filterStatusTugasPengajar')?.value || '').trim().toLowerCase();
    const metode = (document.getElementById('filterMetodeTugasPengajar')?.value || '').trim().toLowerCase();
    document.querySelectorAll('.pbi-table tbody tr').forEach(tr => {
      if (tr.children.length < 2) return;
      const teks = tr.textContent.toLowerCase();
      const kolomKls = (tr.children[1]?.textContent || '').trim().toLowerCase();
      const rowStatus = (tr.dataset.status || '').toLowerCase();
      const rowMetode = (tr.dataset.metode || '').toLowerCase();
      const cocokQ = !q || teks.includes(q);
      const cocokKls = !kls || kolomKls.includes(kls);
      const cocokStatus = !status || rowStatus === status;
      const cocokMetode = !metode || rowMetode === metode;
      tr.style.display = (cocokQ && cocokKls && cocokStatus && cocokMetode) ? '' : 'none';
    });
  }

  function closeModal(id) {
    document.getElementById(id).classList.remove('active');
  }

  function openEditModal(id, judul, kelas, deskripsi, lampiranUrl, metode) {
    document.getElementById('formEdit').action = `/tugas/${id}`;
    document.getElementById('edit_judul').value = judul;
    document.getElementById('edit_kelas').value = kelas;
    document.getElementById('edit_deskripsi').value = deskripsi || '';
    const metodeEl = document.getElementById('edit_metode');
    if (metodeEl) {
      metodeEl.value = metode || 'berkas';
    }
    
    const previewEl = document.getElementById('edit_lampiran_preview');
    if (lampiranUrl) {
      previewEl.innerHTML = `<a href="${lampiranUrl}" target="_blank" style="color:var(--ink); text-decoration:underline;">📎 Lihat dokumen lampiran saat ini</a>`;
    } else {
      previewEl.innerHTML = `<span style="color:var(--muted);">Belum ada berkas lampiran.</span>`;
    }

    openModal('modalEdit');
  }

  function openPerpanjangModal(id, judul, batasWaktuIso) {
    document.getElementById('formPerpanjang').action = `/tugas/${id}/perpanjang`;
    document.getElementById('perpanjang_tugas_name').textContent = `Tugas: ${judul}`;
    document.getElementById('perpanjang_batas_waktu').value = batasWaktuIso;
    openModal('modalPerpanjang');
  }

  function openDuplikatModal(id, judul, batasWaktuIso) {
    document.getElementById('formDuplikat').action = `/tugas/${id}/duplikat`;
    document.getElementById('duplikat_tugas_name').textContent = `Salin tugas: ${judul}`;
    document.getElementById('duplikat_batas_waktu').value = batasWaktuIso;
    openModal('modalDuplikat');
  }

  window.onclick = function(event) {
    if (event.target.classList.contains('modal-overlay')) {
      event.target.classList.remove('active');
    }
  };

  /* Kalender Indonesia JS */
  const namaBulan = [
    "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember"
  ];

  const holidaysIndonesia = {
    "01-01": "Tahun Baru Masehi",
    "01-16": "Isra Mi'raj Nabi Muhammad SAW",
    "02-17": "Tahun Baru Imlek 2577",
    "03-19": "Hari Suci Nyepi (Saka 1948)",
    "03-20": "Hari Raya Idul Fitri 1447 H",
    "03-21": "Cuti Bersama Idul Fitri",
    "04-03": "Wafat Yesus Kristus",
    "05-01": "Hari Buruh Internasional",
    "05-14": "Kenaikan Yesus Kristus",
    "05-27": "Hari Raya Idul Adha 1447 H",
    "05-31": "Hari Raya Waisak 2570 BE",
    "06-01": "Hari Lahir Pancasila",
    "06-16": "Tahun Baru Islam 1448 H",
    "08-17": "Hari Kemerdekaan RI",
    "08-25": "Maulid Nabi Muhammad SAW",
    "12-25": "Hari Raya Natal",
  };

  let currentDate = new Date();
  let currentMonth = currentDate.getMonth();
  let currentYear = currentDate.getFullYear();

  function renderCalendar(month, year) {
    const monthYearEl = document.getElementById('calMonthYear');
    const daysEl = document.getElementById('calendarDays');

    if (!monthYearEl || !daysEl) return;

    monthYearEl.textContent = `${namaBulan[month]} ${year}`;
    daysEl.innerHTML = '';

    const firstDay = new Date(year, month, 1).getDay();
    const totalDays = new Date(year, month + 1, 0).getDate();

    for (let i = 0; i < firstDay; i++) {
      const emptyDiv = document.createElement('div');
      emptyDiv.className = 'calendar-day empty';
      daysEl.appendChild(emptyDiv);
    }

    const today = new Date();

    for (let day = 1; day <= totalDays; day++) {
      const dayDiv = document.createElement('div');
      dayDiv.className = 'calendar-day';
      dayDiv.textContent = day;

      const dayOfWeek = new Date(year, month, day).getDay();
      const monthKey = String(month + 1).padStart(2, '0');
      const dayKey = String(day).padStart(2, '0');
      const holidayKey = `${monthKey}-${dayKey}`;

      if (dayOfWeek === 0) {
        dayDiv.classList.add('sunday');
      }

      if (holidaysIndonesia[holidayKey]) {
        dayDiv.classList.add('holiday');
        dayDiv.title = holidaysIndonesia[holidayKey];
        const dot = document.createElement('div');
        dot.className = 'holiday-dot';
        dayDiv.appendChild(dot);
      }

      if (day === today.getDate() && month === today.getMonth() && year === today.getFullYear()) {
        dayDiv.classList.add('today');
        dayDiv.title = 'Hari Ini';
      }

      daysEl.appendChild(dayDiv);
    }
  }

  function prevMonth() {
    currentMonth--;
    if (currentMonth < 0) {
      currentMonth = 11;
      currentYear--;
    }
    renderCalendar(currentMonth, currentYear);
  }

  function nextMonth() {
    currentMonth++;
    if (currentMonth > 11) {
      currentMonth = 0;
      currentYear++;
    }
    renderCalendar(currentMonth, currentYear);
  }

  renderCalendar(currentMonth, currentYear);
</script>
@endsection