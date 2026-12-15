@extends(view()->exists('layouts.app') ? 'layouts.app' : 'pengajar.konten._dasar')

@section('title', 'PBI-09 Soal · ' . $bankSoal->nama . ' - BelajarYuk')

@section('content')
<style>
  .pbi-card { border: 2px solid #18181b; border-radius: 12px; padding: 20px 24px; background: #fff; box-shadow: 4px 4px 0px #18181b; }
  .card-title { font-size: 22px; font-weight: 900; color: #18181b; margin-bottom: 4px; letter-spacing: -0.3px; }
  .btn-black { background: #18181b; color: #fff; border: 2px solid #18181b; border-radius: 8px; padding: 9px 18px; font-size: 14px; font-weight: 800; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; transition: transform 0.1s, box-shadow 0.1s; box-shadow: 2px 2px 0px #18181b; }
  .btn-black:hover { transform: translate(-1px, -1px); box-shadow: 3px 3px 0px #18181b; }
  .btn-secondary { background: #fff; color: #18181b; border: 1.5px solid #18181b; border-radius: 8px; padding: 9px 16px; font-weight: 800; font-size: 14px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
  .btn-secondary:hover { background: #f4f4f5; }
  .meta-pills { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
  .badge { display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 12px; font-weight: 800; border: 1.5px solid #18181b; background: #f4f4f5; color: #18181b; }
  .badge-mudah { background: #dcfce7; color: #166534; border-color: #18181b; }
  .badge-menengah { background: #fef9c3; color: #854d0e; border-color: #18181b; }
  .badge-sulit { background: #fee2e2; color: #991b1b; border-color: #18181b; }
  .badge-aktif { background: #dcfce7; color: #166534; border-color: #18181b; }
  .badge-arsip { background: #f4f4f5; color: #71717a; border-color: #18181b; }
  .filter-bar { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; margin-top: 14px; }
  .filter-bar input, .filter-bar select { font: inherit; font-size: 13.5px; font-weight: 600; padding: 8px 12px; border: 2px solid #18181b; border-radius: 8px; outline: none; background: #fff; width: 100%; }
  .filter-bar input:focus, .filter-bar select:focus { box-shadow: 2px 2px 0px #18181b; }
  .soal-list { display: flex; flex-direction: column; gap: 14px; }
  .soal-item { border: 2px solid #18181b; border-radius: 12px; padding: 18px 20px; background: #fff; box-shadow: 4px 4px 0px #18181b; }
  .soal-item-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 2px solid #18181b; }
  .opsi-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 12px; }
  @media (max-width: 640px) { .opsi-grid { grid-template-columns: 1fr; } }
  .opsi-pill { border: 1.5px solid #18181b; border-radius: 8px; padding: 8px 12px; font-size: 13px; background: #fafafa; display: flex; align-items: flex-start; gap: 8px; }
  .opsi-pill.benar { background: #dcfce7; color: #14532d; font-weight: 800; box-shadow: 2px 2px 0px #18181b; }
  .penjelasan-box { margin-top: 12px; padding: 10px 12px; border-radius: 8px; background: #f4f4f5; border: 1.5px solid #18181b; font-size: 13px; color: #27272a; }
  .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
  .action-link { color: #18181b; font-weight: 700; cursor: pointer; background: #f4f4f5; border: 1.5px solid #18181b; border-radius: 6px; padding: 4px 10px; font-size: 12px; font-family: inherit; text-decoration: none; display: inline-flex; align-items: center; transition: all 0.15s; }
  .action-link:hover { background: #18181b; color: #fff; border-color: #18181b; }
  .action-delete { color: #dc2626; background: #fee2e2; border-color: #dc2626; }
  .action-delete:hover { background: #dc2626; color: #fff; border-color: #dc2626; }

  /* Kalender Akademik */
  .calendar-card { border: 2px solid #18181b; border-radius: 12px; padding: 20px; background: #fff; box-shadow: 4px 4px 0px #18181b; }
  .calendar-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
  .calendar-month-year { font-size: 16px; font-weight: 900; color: #18181b; letter-spacing: -0.3px; }
  .calendar-nav-btn { background: #fff; border: 1.5px solid #18181b; border-radius: 6px; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; cursor: pointer; font-weight: 900; font-size: 14px; transition: all 0.15s; }
  .calendar-nav-btn:hover { background: #18181b; color: #fff; }
  .calendar-weekdays { display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; font-size: 12px; font-weight: 800; margin-bottom: 8px; padding-bottom: 8px; border-bottom: 1.5px solid #18181b; }
  .weekday-sunday { color: #dc2626; }
  .calendar-days { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; text-align: center; }
  .calendar-day { aspect-ratio: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: 13px; font-weight: 600; border-radius: 6px; position: relative; }
  .calendar-day.empty { cursor: default; }
  .calendar-day.sunday { color: #dc2626; }
  .calendar-day.holiday { color: #dc2626; font-weight: 800; background: #fee2e2; }
  .calendar-day.today { background: #18181b; color: #fff !important; font-weight: 800; }
  .holiday-dot { width: 4px; height: 4px; background: #dc2626; border-radius: 50%; position: absolute; bottom: 2px; }

  .modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; z-index: 999; padding: 20px; }
  .modal-overlay.active { display: flex; }
  .modal-box { background: #fff; border: 2px solid #18181b; border-radius: 12px; width: 100%; max-width: 620px; padding: 28px; box-shadow: 6px 6px 0px #18181b; max-height: 92vh; overflow-y: auto; }
  .modal-box-sm { max-width: 460px; }
  .modal-title { font-size: 20px; font-weight: 900; margin-bottom: 4px; }
  .modal-subtitle { font-size: 13px; color: #71717a; margin-bottom: 18px; }
  .method-card { width: 100%; text-align: left; border: 2px solid #18181b; border-radius: 10px; padding: 16px 18px; background: #fff; cursor: pointer; transition: all 0.15s; box-shadow: 3px 3px 0px #18181b; }
  .method-card:hover { background: #fafafa; transform: translate(-1px, -1px); box-shadow: 4px 4px 0px #18181b; }
  .tipe-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 16px; }
  .tipe-tab { border: 2px solid #18181b; border-radius: 8px; padding: 10px 14px; font-weight: 800; font-size: 14px; cursor: pointer; background: #fff; color: #18181b; text-align: center; transition: all 0.15s; }
  .tipe-tab.active { background: #18181b; color: #fff; box-shadow: 2px 2px 0px #18181b; }
  .form-group { margin-bottom: 15px; }
  .form-group label { display: block; font-size: 13px; font-weight: 800; margin-bottom: 6px; }
  .form-group input[type="text"], .form-group input[type="number"], .form-group textarea, .form-group select { width: 100%; font: inherit; font-size: 14px; padding: 10px 12px; border: 1.5px solid #18181b; border-radius: 8px; outline: none; background: #fff; }
  .form-group input:focus, .form-group textarea:focus, .form-group select:focus { box-shadow: 2px 2px 0px #18181b; }
  .opsi-input-row { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
  .opsi-radio-label { display: inline-flex; align-items: center; gap: 6px; font-weight: 800; font-size: 13px; min-width: 92px; padding: 8px 10px; border: 1.5px solid #18181b; border-radius: 8px; background: #f4f4f5; cursor: pointer; white-space: nowrap; }
  .info-manual-box { padding: 10px 14px; border: 1.5px dashed #18181b; border-radius: 8px; background: #fafafa; font-size: 13px; color: #27272a; margin-bottom: 15px; }
  .form-hint { font-size: 12px; color: #71717a; margin-top: 4px; }
  .modal-actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 22px; }
</style>

@php
  $badgeKesulitan = match($bankSoal->tingkat_kesulitan) {
    'mudah' => 'badge-mudah',
    'menengah' => 'badge-menengah',
    'sulit' => 'badge-sulit',
    default => '',
  };
@endphp

<div class="space-y-6">
  <div class="flex flex-col lg:flex-row gap-6 items-start">

    <!-- Kolom Kiri: Info Bank Soal & Daftar Butir Soal -->
    <div class="flex-1 w-full min-w-0 space-y-6">

      <!-- Header Info Bank Soal (seragam dengan main) -->
      <div class="pbi-card" style="padding:16px 20px;">
        <div style="display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:12px; padding-bottom:12px; border-bottom:2px solid #18181b;">
          <div>
            <span style="display:inline-block; padding:2px 9px; font-size:11px; font-weight:800; text-transform:uppercase; background:#18181b; color:#fff; border-radius:6px;">Modul Konten Pembelajaran · Sprint 2 (PBI-09) · Bank Soal</span>
            <h1 class="card-title" style="margin-top:6px;">{{ $bankSoal->nama }}</h1>
            <div style="font-size:13px; color:#52525b; margin-top:2px; font-weight:600;">
              Penanggung Jawab: <b style="color:#18181b;">Muhammad Manhal Syariffudin</b>
              @if($bankSoal->deskripsi) · {{ $bankSoal->deskripsi }} @endif
            </div>
            <div class="meta-pills">
              <span class="badge" style="background:#18181b; color:#fff;">{{ $namaMapel }}</span>
              <span class="badge">Jenjang: {{ $bankSoal->jenjang }}</span>
              <span class="badge {{ $badgeKesulitan }}">
                Kesulitan: {{ $tingkatKesulitan[$bankSoal->tingkat_kesulitan] ?? ucfirst($bankSoal->tingkat_kesulitan) }}
              </span>
              <span class="badge">Total Bobot Aktif: {{ $totalBobotAktif }}</span>
            </div>
          </div>

          <div class="actions">
            <a href="{{ route('pengajar.soal.index') }}" class="btn-secondary">&larr; Daftar Bank Soal</a>
            <button type="button" class="btn-black" onclick="openMetodeModal()">+ Tambah Soal</button>
          </div>
        </div>

        <form method="GET" action="{{ route('pengajar.soal.bank.show', $bankSoal) }}" class="filter-bar">
          <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari teks soal...">
          <select name="tipe">
            <option value="">Semua tipe soal</option>
            @foreach($tipeSoal as $nilai => $label)
              <option value="{{ $nilai }}" @selected(request('tipe') === $nilai)>{{ $label }}</option>
            @endforeach
          </select>
          <select name="status">
            <option value="aktif" @selected(request('status', 'aktif') === 'aktif')>Status: Aktif</option>
            <option value="arsip" @selected(request('status') === 'arsip')>Status: Arsip</option>
          </select>
          <div class="actions">
            <button type="submit" class="btn-black">Filter</button>
            @if(request()->hasAny(['q', 'tipe', 'status']))
              <a href="{{ route('pengajar.soal.bank.show', $bankSoal) }}" class="btn-secondary">Reset</a>
            @endif
          </div>
        </form>
      </div>

      <!-- Daftar Butir Soal -->
      <div class="soal-list">
        @forelse($daftarSoal as $idx => $s)
          @php
            $kunci = $s->kunci->first();
            $sudahDipakai = in_array((int) $s->id_soal, $dipakai, true);
            $payloadSoal = [
              'id_soal' => $s->id_soal,
              'tipe' => $s->tipe,
              'id_topik' => $s->id_topik,
              'pernyataan' => $s->pernyataan,
              'bobot' => $s->bobot ?? 10,
              'opsi_a' => $s->opsi_a,
              'opsi_b' => $s->opsi_b,
              'opsi_c' => $s->opsi_c,
              'opsi_d' => $s->opsi_d,
              'jawaban_benar' => $kunci?->jawaban_benar,
              'pembahasan' => $kunci?->pembahasan,
              'dipakai' => $sudahDipakai,
            ];
          @endphp
          <div class="soal-item">
            <div class="soal-item-head">
              <div class="actions">
                <span class="badge" style="background:#18181b; color:#fff;">SOAL {{ $idx + 1 }}</span>
                <span class="badge">{{ $tipeSoal[$s->tipe] ?? $s->tipe }}</span>
                <span class="badge">Bobot: {{ $s->bobot ?? 10 }} / 100</span>
                <span class="badge {{ $s->status === 'aktif' ? 'badge-aktif' : 'badge-arsip' }}">{{ ucfirst($s->status) }} · v{{ $s->versi }}</span>
                @if($s->topik)
                  <span style="font-size: 12px; color: #52525b; font-weight: 700;">
                    {{ $s->topik->bab?->judul }} &mdash; {{ $s->topik->judul }}
                  </span>
                @endif
              </div>

              <div class="actions">
                @if($s->status === 'aktif')
                  <button type="button" class="action-link" onclick='openUbahSoalModal(@json($payloadSoal))'>Ubah</button>
                  <form method="POST" action="{{ route('pengajar.soal.destroy', [$bankSoal, $s]) }}" style="display:inline;"
                        onsubmit="return confirm('{{ $sudahDipakai ? 'Soal sudah dipakai kuis dan akan diarsipkan. Lanjutkan?' : 'Hapus soal ini dari bank soal?' }}')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="action-link action-delete">{{ $sudahDipakai ? 'Arsipkan' : 'Hapus' }}</button>
                  </form>
                @else
                  <span style="font-size: 12px; color: #71717a;">Diarsipkan</span>
                @endif
              </div>
            </div>

            <div style="font-size: 15px; line-height: 1.6; white-space: pre-line; font-weight: 600;">{{ $s->pernyataan }}</div>

            @if($s->tipe === 'pilihan_ganda')
              @php $hurufBenar = strtoupper((string) ($kunci?->jawaban_benar ?? '')); @endphp
              <div class="opsi-grid">
                @foreach(['A' => $s->opsi_a, 'B' => $s->opsi_b, 'C' => $s->opsi_c, 'D' => $s->opsi_d] as $huruf => $isiOpsi)
                  <div class="opsi-pill {{ $hurufBenar === $huruf ? 'benar' : '' }}">
                    <strong>{{ $huruf }}.</strong>
                    <span>{{ $isiOpsi ?? '-' }}</span>
                    @if($hurufBenar === $huruf)
                      <span style="margin-left:auto; font-size:11px; font-weight:900;">&#10003; Kunci</span>
                    @endif
                  </div>
                @endforeach
              </div>
            @elseif($s->tipe === 'benar_salah')
              <div class="opsi-grid">
                @foreach(['Benar', 'Salah'] as $pilihan)
                  <div class="opsi-pill {{ ($kunci?->jawaban_benar === $pilihan) ? 'benar' : '' }}">
                    <span>{{ $pilihan }}</span>
                    @if($kunci?->jawaban_benar === $pilihan)
                      <span style="margin-left:auto; font-size:11px; font-weight:900;">&#10003; Kunci</span>
                    @endif
                  </div>
                @endforeach
              </div>
            @elseif($s->tipe === 'isian')
              <div class="opsi-pill benar" style="margin-top: 12px;">
                <strong>Kunci Isian:</strong>
                <span>{{ $kunci?->jawaban_benar ?? '-' }}</span>
              </div>
            @else
              <div style="margin-top: 10px; font-size: 12px; color: #52525b; font-style: italic;">
                Tipe Esai &mdash; jawaban akan diketik secara manual oleh peserta ujian.
              </div>
            @endif

            @if($kunci?->pembahasan)
              <div class="penjelasan-box">
                <strong>Penjelasan Jawaban:</strong> {{ $kunci->pembahasan }}
              </div>
            @endif
          </div>
        @empty
          <div class="pbi-card" style="text-align: center; color: #71717a; padding: 28px;">
            Belum ada soal di dalam bank soal ini. Klik tombol <strong>+ Tambah Soal</strong> untuk menambahkan soal.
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
        <div class="calendar-days" id="calendarDays"></div>
      </div>
    </div>

  </div>
</div>

<!-- Modal 1: Pilih Metode Penambahan Soal -->
<div id="metodeModal" class="modal-overlay">
  <div class="modal-box modal-box-sm">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
      <div>
        <h3 class="modal-title">Pilih Metode Penambahan Soal</h3>
        <p class="modal-subtitle">Pilih cara menambahkan butir soal ke dalam <strong>{{ $bankSoal->nama }}</strong>.</p>
      </div>
      <button type="button" onclick="closeMetodeModal()" style="background:none; border:none; font-size:22px; font-weight:900; cursor:pointer; line-height:1;">&times;</button>
    </div>

    <button type="button" class="method-card" onclick="pilihTambahManual()">
      <div style="font-size: 15px; font-weight: 900; color: #18181b; margin-bottom: 4px;">
        + Tambah Soal (Manual)
      </div>
      <div style="font-size: 13px; color: #52525b;">
        Buat soal Pilihan Ganda, Benar/Salah, Isian Singkat, atau Esai lengkap dengan kunci, bobot, dan penjelasan melalui formulir.
      </div>
    </button>

    <div class="modal-actions">
      <button type="button" class="btn-secondary" onclick="closeMetodeModal()">Tutup</button>
    </div>
  </div>
</div>

<!-- Modal 2: Form Tambah / Ubah Soal Secara Manual -->
<div id="soalManualModal" class="modal-overlay">
  <div class="modal-box">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
      <div>
        <h3 class="modal-title" id="soalModalTitle">Tambah Soal Manual</h3>
        <p class="modal-subtitle" id="soalModalSubtitle">Pilih tipe soal, lalu lengkapi detail soal, kunci jawaban, dan bobotnya.</p>
      </div>
      <button type="button" onclick="closeSoalModal()" style="background:none; border:none; font-size:22px; font-weight:900; cursor:pointer; line-height:1;">&times;</button>
    </div>

    <form id="soalManualForm" method="POST" action="{{ route('pengajar.soal.store', $bankSoal) }}">
      @csrf
      <input type="hidden" name="_method" id="soalFormMethod" value="POST">
      <input type="hidden" name="tipe" id="soalTipeInput" value="pilihan_ganda">

      <!-- Pilihan Tipe Soal: Pilihan Ganda atau Esai -->
      <div class="form-group">
        <label>Tipe Soal</label>
        <div class="tipe-tabs">
          <button type="button" id="tabPilihanGanda" class="tipe-tab active" onclick="setTipeSoal('pilihan_ganda')">
            Pilihan Ganda
          </button>
          <button type="button" id="tabBenarSalah" class="tipe-tab" onclick="setTipeSoal('benar_salah')">
            Benar / Salah
          </button>
          <button type="button" id="tabIsian" class="tipe-tab" onclick="setTipeSoal('isian')">
            Isian Singkat
          </button>
          <button type="button" id="tabEsai" class="tipe-tab" onclick="setTipeSoal('uraian')">
            Esai
          </button>
        </div>
      </div>

      @if($daftarTopik->isNotEmpty())
        <div class="form-group">
          <label for="soalTopik">Topik Terkait (Opsional)</label>
          <select name="id_topik" id="soalTopik">
            <option value="">-- Tanpa topik khusus --</option>
            @foreach($daftarTopik as $tp)
              <option value="{{ $tp->id_topik }}">{{ $tp->bab?->judul }} &mdash; {{ $tp->judul }}</option>
            @endforeach
          </select>
        </div>
      @endif

      <div class="form-group">
        <label for="soalPernyataan">Teks Soal</label>
        <textarea name="pernyataan" id="soalPernyataan" rows="3" required placeholder="Masukkan teks pertanyaan soal di sini..."></textarea>
      </div>

      <!-- Bagian Khusus Pilihan Ganda -->
      <div id="bagianPilihanGanda">
        <div class="form-group">
          <label>Opsi Jawaban (A, B, C, D) &amp; Kunci Jawaban Benar</label>
          @foreach(['A' => 'a', 'B' => 'b', 'C' => 'c', 'D' => 'd'] as $huruf => $kode)
            <div class="opsi-input-row">
              <label class="opsi-radio-label">
                <input type="radio" name="jawaban_benar" value="{{ $huruf }}" id="radioKunci{{ $huruf }}" {{ $huruf === 'A' ? 'checked' : '' }}>
                <span>Opsi {{ $huruf }}</span>
              </label>
              <input type="text" name="opsi_{{ $kode }}" id="inputOpsi{{ $huruf }}" placeholder="Masukkan teks opsi jawaban {{ $huruf }}...">
            </div>
          @endforeach
          <div class="form-hint">Pilih tombol bulat pada huruf opsi (A/B/C/D) yang merupakan kunci jawaban benar.</div>
        </div>
      </div>

      <!-- Bagian Khusus Benar / Salah -->
      <div id="bagianBenarSalah" style="display:none;">
        <div class="form-group">
          <label>Kunci Jawaban</label>
          <div class="opsi-input-row">
            <label class="opsi-radio-label" style="flex:1;">
              <input type="radio" name="jawaban_benar" value="Benar" id="radioBS_Benar" checked disabled>
              <span>Benar</span>
            </label>
            <label class="opsi-radio-label" style="flex:1;">
              <input type="radio" name="jawaban_benar" value="Salah" id="radioBS_Salah" disabled>
              <span>Salah</span>
            </label>
          </div>
          <div class="form-hint">Pilih apakah pernyataan di atas Benar atau Salah.</div>
        </div>
      </div>

      <!-- Bagian Khusus Isian Singkat -->
      <div id="bagianIsian" style="display:none;">
        <div class="form-group">
          <label for="inputKunciIsian">Kunci Jawaban Isian</label>
          <input type="text" name="jawaban_benar" id="inputKunciIsian" placeholder="Masukkan jawaban yang benar..." disabled>
          <div class="form-hint">Jawaban singkat yang dianggap benar saat dinilai otomatis.</div>
        </div>
      </div>

      <!-- Info Khusus Esai -->
      <div id="bagianInfoEsai" class="info-manual-box" style="display:none;">
        <strong>Catatan Soal Esai:</strong> Jawaban nantinya akan diketik secara manual oleh peserta ujian.
      </div>

      <div class="form-group">
        <label for="soalBobot">Bobot Soal <span style="font-weight: 600; color: #71717a;">(Skala 0 &ndash; 100)</span></label>
        <input type="number" name="bobot" id="soalBobot" min="0" max="100" value="10" placeholder="0 - 100" required>
        <div class="form-hint">Masukkan bobot nilai soal dengan skala dari 0 sampai 100.</div>
      </div>

      <div class="form-group">
        <label for="soalPembahasan" id="labelPembahasan">Penjelasan (Opsional)</label>
        <textarea name="pembahasan" id="soalPembahasan" rows="3" placeholder="Tambahkan penjelasan atau pembahasan jawaban..."></textarea>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="closeSoalModal()">Batal</button>
        <button type="submit" class="btn-black" id="soalSubmitBtn">Simpan Soal</button>
      </div>
    </form>
  </div>
</div>

<script>
  const soalStoreUrl = @json(route('pengajar.soal.store', $bankSoal));
  const soalUpdateUrlTemplate = @json(url('/pengajar/soal/bank/' . $bankSoal->id_bank_soal . '/soal/__ID__'));

  function openMetodeModal() {
    document.getElementById('metodeModal').classList.add('active');
  }

  function closeMetodeModal() {
    document.getElementById('metodeModal').classList.remove('active');
  }

  function pilihTambahManual() {
    closeMetodeModal();
    openTambahSoalManual();
  }

  function setTipeSoal(tipe) {
    const isPG = tipe === 'pilihan_ganda';
    const isBS = tipe === 'benar_salah';
    const isIsian = tipe === 'isian';
    const isEsai = tipe === 'uraian';
    document.getElementById('soalTipeInput').value = tipe;
    document.getElementById('tabPilihanGanda').classList.toggle('active', isPG);
    document.getElementById('tabBenarSalah').classList.toggle('active', isBS);
    document.getElementById('tabIsian').classList.toggle('active', isIsian);
    document.getElementById('tabEsai').classList.toggle('active', isEsai);

    // Tampilkan hanya bagian sesuai tipe; input pada bagian tersembunyi dinonaktifkan agar tidak terkirim.
    const bagian = [
      ['bagianPilihanGanda', isPG, 'block'],
      ['bagianBenarSalah', isBS, 'block'],
      ['bagianIsian', isIsian, 'block'],
      ['bagianInfoEsai', isEsai, 'block'],
    ];
    bagian.forEach(function (b) {
      const el = document.getElementById(b[0]);
      el.style.display = b[1] ? b[2] : 'none';
      el.querySelectorAll('input').forEach(function (i) { i.disabled = !b[1]; });
    });

    ['A', 'B', 'C', 'D'].forEach(function (h) {
      document.getElementById('inputOpsi' + h).required = isPG;
    });
    document.getElementById('inputKunciIsian').required = isIsian;

    const pembahasan = document.getElementById('soalPembahasan');
    const labelPembahasan = document.getElementById('labelPembahasan');
    if (!isEsai) {
      labelPembahasan.textContent = 'Penjelasan (Opsional)';
      pembahasan.required = false;
      pembahasan.placeholder = 'Tambahkan penjelasan jawaban jika diperlukan...';
    } else {
      labelPembahasan.textContent = 'Penjelasan Jawaban';
      pembahasan.required = true;
      pembahasan.placeholder = 'Berikan penjelasan atau pedoman jawaban untuk soal esai ini...';
    }
  }

  function openTambahSoalManual() {
    document.getElementById('soalModalTitle').textContent = 'Tambah Soal Manual';
    document.getElementById('soalModalSubtitle').textContent = 'Pilih tipe soal, lalu lengkapi detail soal, kunci jawaban, dan bobotnya.';
    document.getElementById('soalSubmitBtn').textContent = 'Simpan Soal';
    document.getElementById('soalManualForm').action = soalStoreUrl;
    document.getElementById('soalFormMethod').value = 'POST';

    document.getElementById('soalPernyataan').value = '';
    document.getElementById('soalBobot').value = 10;
    document.getElementById('soalPembahasan').value = '';
    const topikEl = document.getElementById('soalTopik');
    if (topikEl) topikEl.value = '';

    ['A', 'B', 'C', 'D'].forEach(function (h) {
      document.getElementById('inputOpsi' + h).value = '';
    });
    document.getElementById('radioKunciA').checked = true;
    document.getElementById('radioBS_Benar').checked = true;
    document.getElementById('inputKunciIsian').value = '';

    setTipeSoal('pilihan_ganda');
    document.getElementById('soalManualModal').classList.add('active');
  }

  function openUbahSoalModal(data) {
    document.getElementById('soalModalTitle').textContent = 'Ubah Soal';
    document.getElementById('soalModalSubtitle').textContent = data.dipakai
      ? 'Soal ini sudah dipakai kuis. Menyimpan perubahan akan membuat versi baru dan mengarsipkan versi lama.'
      : 'Perbarui detail pertanyaan, opsi, bobot, atau penjelasan soal.';
    document.getElementById('soalSubmitBtn').textContent = 'Simpan Perubahan';
    document.getElementById('soalManualForm').action = soalUpdateUrlTemplate.replace('__ID__', data.id_soal);
    document.getElementById('soalFormMethod').value = 'PUT';

    document.getElementById('soalPernyataan').value = data.pernyataan || '';
    document.getElementById('soalBobot').value = (data.bobot !== undefined && data.bobot !== null) ? data.bobot : 10;
    document.getElementById('soalPembahasan').value = data.pembahasan || '';
    const topikEl = document.getElementById('soalTopik');
    if (topikEl) topikEl.value = data.id_topik || '';

    document.getElementById('inputOpsiA').value = data.opsi_a || '';
    document.getElementById('inputOpsiB').value = data.opsi_b || '';
    document.getElementById('inputOpsiC').value = data.opsi_c || '';
    document.getElementById('inputOpsiD').value = data.opsi_d || '';

    const kunci = (data.jawaban_benar || 'A').toUpperCase();
    const radio = document.getElementById('radioKunci' + (['A', 'B', 'C', 'D'].includes(kunci) ? kunci : 'A'));
    if (radio) radio.checked = true;

    document.getElementById('radioBS_' + (data.jawaban_benar === 'Salah' ? 'Salah' : 'Benar')).checked = true;
    document.getElementById('inputKunciIsian').value = data.tipe === 'isian' ? (data.jawaban_benar || '') : '';

    setTipeSoal(['pilihan_ganda', 'benar_salah', 'isian', 'uraian'].includes(data.tipe) ? data.tipe : 'uraian');
    document.getElementById('soalManualModal').classList.add('active');
  }

  function closeSoalModal() {
    document.getElementById('soalManualModal').classList.remove('active');
  }

  document.getElementById('metodeModal').addEventListener('click', function (e) {
    if (e.target === this) closeMetodeModal();
  });

  document.getElementById('soalManualModal').addEventListener('click', function (e) {
    if (e.target === this) closeSoalModal();
  });

  const namaBulan = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
  const holidaysIndonesia = {"01-01":"Tahun Baru Masehi","01-16":"Isra Mi'raj","02-17":"Tahun Baru Imlek","03-19":"Hari Suci Nyepi","03-20":"Idul Fitri","03-21":"Cuti Bersama","04-03":"Wafat Yesus Kristus","05-01":"Hari Buruh","05-14":"Kenaikan Yesus Kristus","05-27":"Idul Adha","05-31":"Hari Raya Waisak","06-01":"Hari Lahir Pancasila","06-16":"Tahun Baru Islam","08-17":"HUT RI","08-25":"Maulid Nabi","12-25":"Hari Raya Natal"};
  let currentDate = new Date(), currentMonth = currentDate.getMonth(), currentYear = currentDate.getFullYear();
  function renderCalendar(month, year) {
    document.getElementById('calMonthYear').textContent = `${namaBulan[month]} ${year}`;
    const daysEl = document.getElementById('calendarDays');
    daysEl.innerHTML = '';
    const firstDay = new Date(year, month, 1).getDay();
    const totalDays = new Date(year, month + 1, 0).getDate();
    for (let i = 0; i < firstDay; i++) {
      const d = document.createElement('div'); d.className = 'calendar-day empty'; daysEl.appendChild(d);
    }
    const today = new Date();
    for (let day = 1; day <= totalDays; day++) {
      const d = document.createElement('div'); d.className = 'calendar-day'; d.textContent = day;
      const dow = new Date(year, month, day).getDay();
      const key = `${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
      if (dow === 0) d.classList.add('sunday');
      if (holidaysIndonesia[key]) { d.classList.add('holiday'); d.title = holidaysIndonesia[key]; const dot = document.createElement('div'); dot.className = 'holiday-dot'; d.appendChild(dot); }
      if (day === today.getDate() && month === today.getMonth() && year === today.getFullYear()) { d.classList.add('today'); d.title = 'Hari Ini'; }
      daysEl.appendChild(d);
    }
  }
  function prevMonth() { if (--currentMonth < 0) { currentMonth = 11; currentYear--; } renderCalendar(currentMonth, currentYear); }
  function nextMonth() { if (++currentMonth > 11) { currentMonth = 0; currentYear++; } renderCalendar(currentMonth, currentYear); }
  renderCalendar(currentMonth, currentYear);
</script>
@endsection
