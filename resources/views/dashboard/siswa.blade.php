@extends('layouts.app')

@section('title', 'Dashboard Siswa - BelajarYuk')

@section('content')
<style>
  /* Styling Khusus PBI-10 Tugas Siswa & Kalender */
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
  .action-link {
    color: #18181b;
    font-weight: 700;
    cursor: pointer;
    background: #f4f4f5;
    border: 1px solid #d4d4d8;
    border-radius: 6px;
    padding: 4px 12px;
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
</style>

@php
  $daftarTugas = $daftarTugas ?? \App\Models\Tugas::where('status', 'aktif')
      ->orderBy('batas_waktu', 'asc')
      ->get();
@endphp

<div class="space-y-6">
  <!-- Welcome Banner -->
  <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
    <div>
      <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-md bg-yellow-300 text-black border border-black">Siswa</span>
      <h1 class="text-3xl font-black tracking-tight mt-2">Halo, {{ auth()->user()->name }}!</h1>
      <p class="text-sm text-gray-600 mt-1">
        Selamat datang di ruang belajar digital BelajarYuk. Pantau pengumuman, materi, dan tugasmu di sini.
      </p>
    </div>
    <div>
      <a href="{{ route('siswa.pengumuman') }}" class="px-5 py-3 bg-black text-white btn-brutal inline-flex items-center gap-2 text-sm font-bold hover:bg-gray-800">
        Lihat Semua Pengumuman
      </a>
    </div>
  </div>

  <!-- Pengumuman Terbaru Widget -->
  <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal">
    <div class="flex items-center justify-between pb-4 border-b-2 border-black mb-4">
      <h2 class="text-lg font-black">Pengumuman Terbaru</h2>
      <a href="{{ route('siswa.pengumuman') }}" class="text-xs font-bold underline">Buka Semua</a>
    </div>

    @php
      $recentPengumuman = \App\Models\Pengumuman::tayang()->untukPeran('siswa')->latest('tanggal_tayang')->take(3)->get();
    @endphp

    <div class="space-y-3">
      @forelse($recentPengumuman as $announcement)
        <div class="p-4 border border-black rounded-lg hover:bg-yellow-50 transition">
          <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
            <span class="font-bold text-black uppercase">{{ $announcement->peran_sasaran === 'semua' ? 'Semua' : 'Khusus Siswa' }}</span>
            <span>{{ $announcement->tanggal_tayang ? $announcement->tanggal_tayang->format('d M Y, H:i') : '' }}</span>
          </div>
          <h3 class="font-bold text-gray-900">{{ $announcement->judul }}</h3>
          <p class="text-xs text-gray-700 mt-1 line-clamp-2">{{ $announcement->isi }}</p>
        </div>
      @empty
        <div class="text-center py-6 text-sm text-gray-500">
          Belum ada pengumuman baru untuk Anda.
        </div>
      @endforelse
    </div>
  </div>

  <!-- Section Tugas Siswa (PBI-10) & Kalender -->
  <div class="flex flex-col lg:flex-row gap-6 items-start">
    
    <!-- Kolom Kiri: Daftar Tugas Siswa -->
    <div class="flex-1 w-full min-w-0">
      <div class="pbi-card">
        <div class="card-header">
          <div>
            <span style="display:inline-block; padding:3px 10px; font-size:11px; font-weight:600; background:var(--surface-subtle); color:var(--primary); border:1px solid var(--garis); border-radius:9999px; margin-bottom:8px;">Penugasan dan Evaluasi</span>
            <h2 class="card-title">Tugas Siswa</h2>
            <p class="card-subtitle">Daftar tugas yang harus kamu kerjakan pada Kelas 7A–12D ({{ $daftarTugas->where('status', 'aktif')->count() }} tugas aktif).</p>
          </div>
        </div>

        <!-- Drill-Down Filter Kelas (7A-12D), Status & Pencarian Tugas Siswa -->
        <div style="margin-bottom:16px; padding:12px; border:1px solid var(--garis); border-radius:10px; background:var(--latar); display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between;">
          <input type="search" id="cariTugasSiswa" oninput="filterTabelTugasSiswa()" placeholder="Cari judul tugas atau kelas (7A–12D)…" style="flex:1; min-width:200px; padding:8px 12px; font-size:13px; border:1px solid var(--garis); border-radius:8px; background:var(--putih); color:var(--ink);">
          <select id="filterKelasTugasSiswa" onchange="filterTabelTugasSiswa()" style="max-width:190px; padding:8px 12px; font-size:13px; font-weight:500; border:1px solid var(--garis); border-radius:8px; background:var(--putih); color:var(--ink);">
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
          <select id="filterStatusTugasSiswa" onchange="filterTabelTugasSiswa()" style="max-width:150px; padding:8px 12px; font-size:13px; font-weight:500; border:1px solid var(--garis); border-radius:8px; background:var(--putih); color:var(--ink);">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="ditutup">Ditutup</option>
          </select>
        </div>

        <div class="table-wrap">
          <table class="pbi-table">
            <thead>
              <tr>
                <th style="width: 35%;">Judul Tugas</th>
                <th style="width: 15%;">Kelas</th>
                <th style="width: 25%;">Batas Waktu</th>
                <th style="width: 15%;">Status</th>
                <th style="width: 10%;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($daftarTugas as $tugas)
                @php
                  $labelMetode = ['berkas' => 'Unggah Berkas', 'tautan' => 'Tautan', 'ketikan' => 'Ketikan'][$tugas->metode_pengumpulan ?? 'berkas'] ?? 'Unggah Berkas';
                  $statusSaya = isset($pengumpulanSaya) ? $pengumpulanSaya->get($tugas->id_tugas) : null;
                @endphp
                <tr data-status="{{ $tugas->status }}">
                  <td>
                    <strong>{{ $tugas->judul }}</strong>
                    @if($tugas->deskripsi)
                      <div style="font-size: 12px; color: var(--muted); margin-top: 3px;">{{ Str::limit($tugas->deskripsi, 50) }}</div>
                    @endif
                    <div style="margin-top:5px;">
                      <span style="display:inline-block; padding:2px 7px; font-size:11px; font-weight:700; border:1px solid var(--garis-kuat); border-radius:5px; background:var(--surface-subtle); color:var(--ink);">Metode: {{ $labelMetode }}</span>
                    </div>
                    @if($tugas->lampiran)
                      <div>
                        <a href="{{ asset('storage/' . $tugas->lampiran) }}" target="_blank" class="file-badge" title="Klik untuk mengunduh berkas tugas">
                          📎 Unduh Berkas Tugas
                        </a>
                      </div>
                    @endif
                  </td>
                  <td><strong>{{ $tugas->kelas }}</strong></td>
                  <td>{{ $tugas->batas_waktu->format('d M H.i') }}</td>
                  <td>
                    <span class="badge-status {{ $tugas->status === 'aktif' ? 'aktif' : 'ditutup' }}">
                      {{ $tugas->status === 'aktif' ? 'Aktif' : 'Ditutup' }}
                    </span>
                    @if($statusSaya)
                      <div style="margin-top:4px; font-size:11px; font-weight:700; color:var(--ink);">
                        Status: {{ ucfirst(str_replace('_', ' ', $statusSaya->status)) }} (v{{ $statusSaya->versi }})
                      </div>
                    @endif
                  </td>
                  <td>
                    @if(Route::has('pengumpulan.index'))
                      <a href="{{ route('pengumpulan.index', ['tugas' => $tugas->id_tugas]) }}" class="action-link {{ $tugas->status === 'aktif' ? 'action-primary-link' : '' }}">
                        {{ $statusSaya ? 'Kelola Jawaban' : ($tugas->status === 'aktif' ? 'Kumpulkan Jawaban' : 'Lihat Detail') }}
                      </a>
                    @elseif($tugas->status === 'aktif')
                      <span class="action-link nb-badge-draft">Tersedia</span>
                    @else
                      <span style="color: var(--muted); font-size: 13px; font-weight: 600;">Selesai</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" style="text-align: center; color: #71717a; padding: 28px;">
                    Tidak ada tugas untuk saat ini.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Kolom Kanan: Kalender -->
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

<script>
  function filterTabelTugasSiswa() {
    const q = (document.getElementById('cariTugasSiswa')?.value || '').trim().toLowerCase();
    const kls = (document.getElementById('filterKelasTugasSiswa')?.value || '').trim().toLowerCase();
    const status = (document.getElementById('filterStatusTugasSiswa')?.value || '').trim().toLowerCase();
    document.querySelectorAll('.pbi-table tbody tr').forEach(tr => {
      if (tr.children.length < 2) return;
      const teks = tr.textContent.toLowerCase();
      const kolomKls = (tr.children[1]?.textContent || '').trim().toLowerCase();
      const rowStatus = (tr.dataset.status || '').toLowerCase();
      const cocokQ = !q || teks.includes(q);
      const cocokKls = !kls || kolomKls.includes(kls);
      const cocokStatus = !status || rowStatus === status;
      tr.style.display = (cocokQ && cocokKls && cocokStatus) ? '' : 'none';
    });
  }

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
