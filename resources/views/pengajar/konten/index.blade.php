@extends(view()->exists('layouts.app') ? 'layouts.app' : 'pengajar.konten._dasar')

@section('title', 'Materi Belajar & Bab dan Topik - BelajarYuk')

@section('content')
<style>
  /* Styling Khusus PBI-07, PBI-08 & Kalender (seragam dengan PBI-10 Bayu di main) */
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

<div class="space-y-6">
  <!-- Section Konten Pembelajaran (PBI-07 & PBI-08) & Kalender -->
  <div class="flex flex-col lg:flex-row gap-6 items-start">

    <!-- Kolom Kiri: PBI-07 Materi Belajar & PBI-08 Bab dan Topik -->
    <div class="flex-1 w-full min-w-0 space-y-6">

      <!-- Header Info Modul & Pencarian Konten -->
      <div class="pbi-card" style="padding:16px 20px;">
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:12px; padding-bottom:12px; border-bottom:2px solid #18181b;">
          <div>
            <span style="display:inline-block; padding:2px 9px; font-size:11px; font-weight:800; text-transform:uppercase; background:#18181b; color:#fff; border-radius:6px;">Modul Konten Pembelajaran · Sprint 1 (PBI-08 &amp; PBI-07)</span>
            <h2 class="card-title" style="margin-top:6px;">Alur Terpadu: Bab ➔ Topik ➔ Materi Belajar</h2>
            <div style="font-size:13px; color:#52525b; margin-top:2px; font-weight:600;">
              Penanggung Jawab: <b style="color:#18181b;">Muhammad Manhal Syariffudin</b> · Kelola Bab (PBI-08), Topik (PBI-08), dan Materi Belajar (PBI-07) dalam satu hierarki.
            </div>
          </div>
          <div style="display:flex; flex-wrap:wrap; gap:8px;">
            <button type="button" class="btn-secondary" onclick="openTambahBabModal()">+ 1. Tambah Bab</button>
            <button type="button" class="btn-black" onclick="openUnggahMateriModal()">+ 3. Unggah Materi</button>
          </div>
        </div>
        <input type="search" id="cariKontenLive" oninput="saringKontenLive(this.value)"
               placeholder="Cari bab, topik, judul materi, mata pelajaran, atau tipe (PDF/Video/Teks)…"
               style="width:100%; padding:8px 12px; font-size:13.5px; font-weight:600; border:2px solid #18181b; border-radius:8px;">
      </div>

      @php
        $materiByTopikId = $daftarMateri->groupBy('id_topik');
      @endphp

      <!-- HIERARKI 3-LEVEL GABUNGAN: BAB (PBI-08) ➔ TOPIK (PBI-08) ➔ MATERI BELAJAR (PBI-07) -->
      <div class="space-y-4">
        @forelse($daftarBab as $bab)
          @php
            $namaMapelBab = isset($mapelById[$bab->id_mapel])
              ? $mapelById[$bab->id_mapel]->nama
              : 'Mapel #' . $bab->id_mapel;
            $payloadBab = [
              'id_bab' => $bab->id_bab,
              'id_mapel' => $bab->id_mapel,
              'judul' => $bab->judul,
              'urutan' => $bab->urutan,
            ];
          @endphp
          <details class="drill-panel panel-konten-drill" open>
            <summary class="drill-kepala">
              <div class="drill-kepala-kiri">
                <span class="drill-sublencana" style="background:#111; color:#fff;">BAB {{ $bab->urutan }} · PBI-08</span>
                <span>{{ $bab->judul }}</span>
                <span class="drill-sublencana">{{ $namaMapelBab }}</span>
              </div>
              <div class="drill-kepala-kanan">
                <span class="drill-aksi-cepat" onclick="event.stopPropagation();">
                  <button type="button" class="action-link" onclick="openTambahTopikModal({{ $bab->id_bab }}, @js($bab->judul))">+ 2. Topik</button>
                  <button type="button" class="action-link" onclick='openEditBabModal(@json($payloadBab))'>Ubah Bab</button>
                  <form method="POST" action="{{ route('pengajar.konten.bab.destroy', $bab) }}" style="display:inline;" onsubmit="return confirm('Hapus bab ini?')">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="_from" value="index">
                    <button type="submit" class="action-link action-delete">Hapus</button>
                  </form>
                </span>
                <span class="drill-panah">▾</span>
              </div>
            </summary>

            <div class="drill-topik-wadah">
              @forelse($bab->topik as $topik)
                @php
                  $payloadTopik = [
                    'id_topik' => $topik->id_topik,
                    'judul' => $topik->judul,
                    'urutan' => $topik->urutan,
                  ];
                  $materiTopikIni = $materiByTopikId->get($topik->id_topik, collect());
                @endphp
                <details class="drill-subpanel" open>
                  <summary class="drill-subkepala">
                    <div class="drill-kepala-kiri">
                      <span class="drill-sublencana">TOPIK {{ $topik->urutan }} · PBI-08</span>
                      <span>{{ $topik->judul }}</span>
                    </div>
                    <div class="drill-kepala-kanan">
                      <span class="drill-aksi-cepat" onclick="event.stopPropagation();">
                        <button type="button" class="action-link" onclick='openEditTopikModal(@json($payloadTopik))'>Ubah Topik</button>
                        <form method="POST" action="{{ route('pengajar.konten.topik.destroy', $topik) }}" style="display:inline;" onsubmit="return confirm('Hapus topik ini?')">
                          @csrf
                          @method('DELETE')
                          <input type="hidden" name="_from" value="index">
                          <button type="submit" class="action-link action-delete">Hapus</button>
                        </form>
                      </span>
                      <span class="drill-panah">▾</span>
                    </div>
                  </summary>
                  <div class="table-wrap" style="border:0; border-radius:0;">
                    <table class="pbi-table">
                      <thead>
                        <tr>
                          <th style="width: 48%;">Materi Belajar (PBI-07)</th>
                          <th style="width: 18%;">Tipe</th>
                          <th style="width: 34%;">Aksi</th>
                        </tr>
                      </thead>
                      <tbody>
                        @forelse($materiTopikIni as $m)
                          @php
                            $payloadMateri = [
                              'id_materi' => $m->id_materi,
                              'id_topik' => $m->id_topik,
                              'id_mapel' => $bab->id_mapel,
                              'judul' => $m->judul,
                              'tipe' => $m->tipe,
                              'tautan' => $m->tautan,
                              'isi_teks' => $m->isi_teks,
                              'path_berkas' => $m->path_berkas,
                            ];
                          @endphp
                          <tr>
                            <td>
                              <strong>{{ $m->judul }}</strong>
                              @if($m->tipe === 'pdf' && $m->path_berkas)
                                <div>
                                  <a href="{{ asset('storage/'.$m->path_berkas) }}" target="_blank" class="file-badge">📎 Lihat PDF</a>
                                </div>
                              @elseif($m->tipe === 'video' && $m->tautan)
                                <div>
                                  <a href="{{ $m->tautan }}" target="_blank" rel="noopener" class="file-badge">🎬 Buka Video</a>
                                </div>
                              @endif
                            </td>
                            <td><strong>{{ strtoupper($m->tipe) }}</strong></td>
                            <td>
                              <div class="actions">
                                <button type="button" class="action-link" onclick='openEditMateriModal(@json($payloadMateri), false)'>Ubah</button>
                                @if($m->tipe === 'pdf')
                                  <button type="button" class="action-link" onclick='openEditMateriModal(@json($payloadMateri), true)'>Ganti berkas</button>
                                @endif
                                <form method="POST" action="{{ route('pengajar.konten.materi.destroy', $m) }}" style="display:inline;" onsubmit="return confirm('Hapus materi ini?')">
                                  @csrf
                                  @method('DELETE')
                                  <input type="hidden" name="_from" value="index">
                                  <button type="submit" class="action-link action-delete">Hapus</button>
                                </form>
                              </div>
                            </td>
                          </tr>
                        @empty
                          <tr>
                            <td colspan="3" style="text-align:center; color:#888; padding:14px;">
                              Belum ada materi pada topik ini. Klik <strong>+ 3. Unggah Materi</strong> untuk menambahkan.
                            </td>
                          </tr>
                        @endforelse
                      </tbody>
                    </table>
                  </div>
                </details>
              @empty
                <div style="padding:10px; color:#71717a; font-size:13px;">
                  Belum ada topik pada bab ini. Klik <strong>+ 2. Topik</strong> di atas untuk menambahkan topik.
                </div>
              @endforelse
            </div>
          </details>
        @empty
          <div class="pbi-card" style="text-align:center; color:#888; padding:24px;">
            Belum ada bab pembelajaran. Klik <strong>+ 1. Tambah Bab</strong> untuk memulai alur Bab ➔ Topik ➔ Materi Belajar.
          </div>
        @endforelse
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

<!-- ========================================== -->
<!-- MODAL UNGGAH / UBAH MATERI (SESUAI MOCKUP) -->
<!-- ========================================== -->
<div id="materiModal" class="modal-overlay">
  <div class="modal-box">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
      <h3 id="materiModalTitle" class="modal-title" style="margin-bottom:0;">Unggah Materi</h3>
      <button type="button" onclick="closeMateriModal()" style="font-size:18px; font-weight:900; background:none; border:none; cursor:pointer;">X</button>
    </div>

    <form id="materiForm" method="POST" action="{{ route('pengajar.konten.materi.store.quick') }}" enctype="multipart/form-data">
      @csrf
      <input type="hidden" name="_method" id="materi_method" value="POST">
      <input type="hidden" name="_from" value="index">

      <div class="form-group">
        <label for="materi_judul">Judul</label>
        <input type="text" id="materi_judul" name="judul" required placeholder="Persamaan Linear">
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div class="form-group">
          <label for="materi_tipe">Tipe</label>
          <select id="materi_tipe" name="tipe" required onchange="toggleMateriInputByTipe()">
            <option value="pdf">PDF</option>
            <option value="video">Video</option>
            <option value="teks">Teks</option>
          </select>
        </div>
        <div class="form-group">
          <label for="materi_mapel">Mata pelajaran</label>
          <select id="materi_mapel" name="id_mapel" onchange="filterTopikByMapel()">
            @foreach($daftarMapel as $mp)
              <option value="{{ $mp->id_mapel }}">{{ $mp->nama }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="form-group">
        <label for="materi_topik">Bab atau topik</label>
        <select id="materi_topik" name="id_topik" required>
          <option value="">-- Pilih bab / topik --</option>
          @foreach($daftarBab as $bab)
            @foreach($bab->topik as $topik)
              <option value="{{ $topik->id_topik }}" data-mapel="{{ $bab->id_mapel }}">
                {{ $bab->judul }} — {{ $topik->judul }}
              </option>
            @endforeach
          @endforeach
        </select>
      </div>

      <div id="field_pdf" class="form-group">
        <label>Berkas PDF (validasi tipe dan ukuran)</label>
        <div style="border: 2px dashed #18181b; border-radius: 8px; padding: 10px 12px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
          <span id="pdf_file_label" style="font-size: 14px; color: #71717a; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Pilih file PDF</span>
          <label class="btn-secondary" style="padding: 6px 14px; margin: 0; shrink: 0;">
            Pilih
            <input type="file" id="materi_berkas" name="berkas" accept="application/pdf" style="display: none;"
                   onchange="document.getElementById('pdf_file_label').textContent = this.files[0]?.name || 'Pilih file PDF'">
          </label>
        </div>
      </div>

      <div id="field_video" class="form-group" style="display:none;">
        <label for="materi_tautan">Tautan Video</label>
        <input type="url" id="materi_tautan" name="tautan" placeholder="https://www.youtube.com/watch?v=...">
      </div>

      <div id="field_teks" class="form-group" style="display:none;">
        <label for="materi_isi_teks">Isi Materi Teks</label>
        <textarea id="materi_isi_teks" name="isi_teks" rows="4" placeholder="Tulis isi materi pembelajaran..."></textarea>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="closeMateriModal()">Batal</button>
        <button type="submit" id="materiSubmitBtn" class="btn-black">Unggah</button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================== -->
<!-- MODAL TAMBAH / UBAH BAB                    -->
<!-- ========================================== -->
<div id="babModal" class="modal-overlay">
  <div class="modal-box">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
      <h3 id="babModalTitle" class="modal-title" style="margin-bottom:0;">Tambah Bab</h3>
      <button type="button" onclick="closeBabModal()" style="font-size:18px; font-weight:900; background:none; border:none; cursor:pointer;">X</button>
    </div>

    <form id="babForm" method="POST" action="{{ route('pengajar.konten.bab.store.quick') }}">
      @csrf
      <input type="hidden" name="_method" id="bab_method" value="POST">
      <input type="hidden" name="_from" value="index">

      <div class="form-group">
        <label for="bab_mapel">Mata pelajaran</label>
        <select id="bab_mapel" name="id_mapel" required>
          @foreach($daftarMapel as $mp)
            <option value="{{ $mp->id_mapel }}">{{ $mp->nama }}</option>
          @endforeach
        </select>
      </div>

      <div class="form-group">
        <label for="bab_judul">Judul Bab</label>
        <input type="text" id="bab_judul" name="judul" required placeholder="Bab 1 Bilangan">
      </div>

      <div class="form-group">
        <label for="bab_urutan">Urutan</label>
        <input type="number" id="bab_urutan" name="urutan" min="1" placeholder="Otomatis bila dikosongkan">
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="closeBabModal()">Batal</button>
        <button type="submit" class="btn-black">Simpan Bab</button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================== -->
<!-- MODAL TAMBAH / UBAH TOPIK                  -->
<!-- ========================================== -->
<div id="topikModal" class="modal-overlay">
  <div class="modal-box">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
      <h3 id="topikModalTitle" class="modal-title" style="margin-bottom:0;">Tambah Topik</h3>
      <button type="button" onclick="closeTopikModal()" style="font-size:18px; font-weight:900; background:none; border:none; cursor:pointer;">X</button>
    </div>

    <form id="topikForm" method="POST" action="">
      @csrf
      <input type="hidden" name="_method" id="topik_method" value="POST">
      <input type="hidden" name="_from" value="index">

      <div class="form-group">
        <label for="topik_judul">Judul Topik</label>
        <input type="text" id="topik_judul" name="judul" required placeholder="Pengertian Persamaan Linear">
      </div>

      <div class="form-group">
        <label for="topik_urutan">Urutan</label>
        <input type="number" id="topik_urutan" name="urutan" min="1" placeholder="Otomatis bila dikosongkan">
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="closeTopikModal()">Batal</button>
        <button type="submit" class="btn-black">Simpan Topik</button>
      </div>
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script>
  const storeMateriUrl = @json(route('pengajar.konten.materi.store.quick'));
  const baseMateriUrl = @json(url('/pengajar/konten/materi'));
  const storeBabUrl = @json(route('pengajar.konten.bab.store.quick'));
  const baseBabUrl = @json(url('/pengajar/konten/bab'));
  const baseTopikUrl = @json(url('/pengajar/konten/topik'));

  function toggleMateriInputByTipe() {
    const tipe = document.getElementById('materi_tipe').value;
    document.getElementById('field_pdf').style.display = tipe === 'pdf' ? 'block' : 'none';
    document.getElementById('field_video').style.display = tipe === 'video' ? 'block' : 'none';
    document.getElementById('field_teks').style.display = tipe === 'teks' ? 'block' : 'none';
  }

  function togglePanelKonten(buka) {
    document.querySelectorAll('details.panel-konten-drill').forEach(d => { d.open = buka; });
  }

  function saringKontenLive(nilai) {
    const q = (nilai || '').trim().toLowerCase();
    document.querySelectorAll('details.panel-konten-drill tbody tr').forEach(tr => {
      if (tr.children.length < 2) return;
      tr.style.display = (!q || tr.textContent.toLowerCase().includes(q)) ? '' : 'none';
    });
    if (q) togglePanelKonten(true);
  }

  function filterTopikByMapel() {
    const mapelId = document.getElementById('materi_mapel').value;
    const select = document.getElementById('materi_topik');
    Array.from(select.options).forEach(opt => {
      if (!opt.value) return;
      const cocok = !mapelId || opt.dataset.mapel === mapelId;
      opt.hidden = !cocok;
    });
  }

  function openUnggahMateriModal() {
    document.getElementById('materiModalTitle').textContent = 'Unggah Materi';
    document.getElementById('materiSubmitBtn').textContent = 'Unggah';
    document.getElementById('materiForm').action = storeMateriUrl;
    document.getElementById('materi_method').value = 'POST';
    document.getElementById('materi_judul').value = '';
    document.getElementById('materi_tipe').value = 'pdf';
    document.getElementById('materi_tautan').value = '';
    document.getElementById('materi_isi_teks').value = '';
    document.getElementById('materi_berkas').value = '';
    document.getElementById('pdf_file_label').textContent = 'Pilih file PDF';
    toggleMateriInputByTipe();
    filterTopikByMapel();
    document.getElementById('materiModal').classList.add('active');
  }

  function openEditMateriModal(item, fokusBerkas) {
    document.getElementById('materiModalTitle').textContent = fokusBerkas ? 'Ganti Berkas Materi' : 'Ubah Materi';
    document.getElementById('materiSubmitBtn').textContent = 'Simpan';
    document.getElementById('materiForm').action = `${baseMateriUrl}/${item.id_materi}`;
    document.getElementById('materi_method').value = 'PUT';
    document.getElementById('materi_judul').value = item.judul || '';
    document.getElementById('materi_tipe').value = item.tipe || 'pdf';
    if (item.id_mapel) {
      document.getElementById('materi_mapel').value = String(item.id_mapel);
    }
    filterTopikByMapel();
    document.getElementById('materi_topik').value = String(item.id_topik || '');
    document.getElementById('materi_tautan').value = item.tautan || '';
    document.getElementById('materi_isi_teks').value = item.isi_teks || '';
    document.getElementById('materi_berkas').value = '';
    document.getElementById('pdf_file_label').textContent = item.path_berkas ? item.path_berkas.split('/').pop() : 'Pilih file PDF';
    toggleMateriInputByTipe();
    document.getElementById('materiModal').classList.add('active');
  }

  function closeMateriModal() {
    document.getElementById('materiModal').classList.remove('active');
  }

  function openTambahBabModal() {
    document.getElementById('babModalTitle').textContent = 'Tambah Bab';
    document.getElementById('babForm').action = storeBabUrl;
    document.getElementById('bab_method').value = 'POST';
    document.getElementById('bab_judul').value = '';
    document.getElementById('bab_urutan').value = '';
    document.getElementById('babModal').classList.add('active');
  }

  function openEditBabModal(bab) {
    document.getElementById('babModalTitle').textContent = 'Ubah Bab';
    document.getElementById('babForm').action = `${baseBabUrl}/${bab.id_bab}`;
    document.getElementById('bab_method').value = 'PUT';
    document.getElementById('bab_mapel').value = String(bab.id_mapel);
    document.getElementById('bab_judul').value = bab.judul || '';
    document.getElementById('bab_urutan').value = bab.urutan || 1;
    document.getElementById('babModal').classList.add('active');
  }

  function closeBabModal() {
    document.getElementById('babModal').classList.remove('active');
  }

  function openTambahTopikModal(idBab, judulBab) {
    document.getElementById('topikModalTitle').textContent = `Tambah Topik — ${judulBab}`;
    document.getElementById('topikForm').action = `${baseBabUrl}/${idBab}/topik`;
    document.getElementById('topik_method').value = 'POST';
    document.getElementById('topik_judul').value = '';
    document.getElementById('topik_urutan').value = '';
    document.getElementById('topikModal').classList.add('active');
  }

  function openEditTopikModal(topik) {
    document.getElementById('topikModalTitle').textContent = 'Ubah Topik';
    document.getElementById('topikForm').action = `${baseTopikUrl}/${topik.id_topik}`;
    document.getElementById('topik_method').value = 'PUT';
    document.getElementById('topik_judul').value = topik.judul || '';
    document.getElementById('topik_urutan').value = topik.urutan || 1;
    document.getElementById('topikModal').classList.add('active');
  }

  function closeTopikModal() {
    document.getElementById('topikModal').classList.remove('active');
  }

  window.onclick = function(event) {
    if (event.target.classList && event.target.classList.contains('modal-overlay')) {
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

  /* Arahkan Lihat PDF / Buka Video & tambah tombol Baca ke Pembaca Materi aplikasi */
  document.querySelectorAll('form[action*="/materi/"]').forEach(function (f) {
    const m = f.action.match(/\/materi\/(\d+)$/);
    if (!m) return;
    const bacaUrl = f.action;
    const tr = f.closest('tr');
    if (!tr) return;
    tr.querySelectorAll('a.file-badge').forEach(function (a) {
      a.href = bacaUrl;
      a.removeAttribute('target');
    });
    const actions = f.closest('.actions');
    if (actions && !actions.querySelector('[data-baca-materi]')) {
      const btn = document.createElement('a');
      btn.href = bacaUrl;
      btn.className = 'action-link';
      btn.dataset.bacaMateri = '1';
      btn.textContent = 'Baca';
      actions.insertBefore(btn, actions.firstChild);
    }
  });
</script>
@endsection
