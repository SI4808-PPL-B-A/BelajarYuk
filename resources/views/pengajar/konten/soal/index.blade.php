@extends(view()->exists('layouts.app') ? 'layouts.app' : 'pengajar.konten._dasar')

@section('title', 'PBI-09 Bank Soal dan Kunci Jawaban - BelajarYuk')

@section('content')
<style>
  .pbi-card { border: 2px solid #18181b; border-radius: 12px; padding: 20px 24px; background: #fff; box-shadow: 4px 4px 0px #18181b; }
  .card-title { font-size: 22px; font-weight: 900; color: #18181b; margin-bottom: 4px; letter-spacing: -0.3px; }
  .btn-black { background: #18181b; color: #fff; border: 2px solid #18181b; border-radius: 8px; padding: 9px 18px; font-size: 14px; font-weight: 800; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; transition: transform 0.1s, box-shadow 0.1s; box-shadow: 2px 2px 0px #18181b; }
  .btn-black:hover { transform: translate(-1px, -1px); box-shadow: 3px 3px 0px #18181b; }
  .btn-secondary { background: #fff; color: #18181b; border: 1.5px solid #18181b; border-radius: 8px; padding: 9px 16px; font-weight: 800; font-size: 14px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; white-space: nowrap; }
  .btn-secondary:hover { background: #f4f4f5; }
  .table-wrap { width: 100%; overflow-x: auto; border: 2px solid #18181b; border-radius: 10px; background: #fff; }
  table.pbi-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
  table.pbi-table th { background: #f4f4f5; font-weight: 800; padding: 12px 14px; border-bottom: 2px solid #18181b; color: #18181b; white-space: nowrap; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
  table.pbi-table td { padding: 14px; border-bottom: 1.5px solid #e4e4e7; color: #18181b; vertical-align: middle; background: #fff; }
  table.pbi-table tbody tr:last-child td { border-bottom: none; }
  table.pbi-table tbody tr:hover td { background: #fafafa; }
  .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
  .action-soal { color: #fff; background: #18181b; border: 1.5px solid #18181b; border-radius: 6px; padding: 5px 12px; font-size: 12px; font-weight: 800; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; box-shadow: 2px 2px 0px #71717a; transition: all 0.15s; }
  .action-soal:hover { transform: translate(-1px, -1px); box-shadow: 3px 3px 0px #18181b; }
  .action-link { color: #18181b; font-weight: 700; cursor: pointer; background: #f4f4f5; border: 1.5px solid #18181b; border-radius: 6px; padding: 4px 10px; font-size: 12px; font-family: inherit; text-decoration: none; display: inline-flex; align-items: center; transition: all 0.15s; }
  .action-link:hover { background: #18181b; color: #fff; border-color: #18181b; }
  .action-delete { color: #dc2626; background: #fee2e2; border-color: #dc2626; }
  .action-delete:hover { background: #dc2626; color: #fff; border-color: #dc2626; }
  .badge { display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 12px; font-weight: 800; border: 1.5px solid #18181b; background: #f4f4f5; color: #18181b; }
  .badge-mudah { background: #dcfce7; color: #166534; border-color: #18181b; }
  .badge-menengah { background: #fef9c3; color: #854d0e; border-color: #18181b; }
  .badge-sulit { background: #fee2e2; color: #991b1b; border-color: #18181b; }
  .filter-bar { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-top: 14px; }
  .filter-bar input, .filter-bar select { font: inherit; font-size: 13.5px; font-weight: 600; padding: 8px 12px; border: 2px solid #18181b; border-radius: 8px; outline: none; background: #fff; width: 100%; }
  .filter-bar input:focus, .filter-bar select:focus { box-shadow: 2px 2px 0px #18181b; }

  /* Kalender Akademik (identik dengan pengajar/konten/index.blade.php di main) */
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
  .modal-box { background: #fff; border: 2px solid #18181b; border-radius: 12px; width: 100%; max-width: 540px; padding: 28px; box-shadow: 6px 6px 0px #18181b; max-height: 90vh; overflow-y: auto; }
  .modal-title { font-size: 20px; font-weight: 900; margin-bottom: 4px; }
  .modal-subtitle { font-size: 13px; color: #71717a; margin-bottom: 18px; }
  .form-group { margin-bottom: 15px; }
  .form-group label { display: block; font-size: 13px; font-weight: 800; margin-bottom: 6px; }
  .form-group input, .form-group textarea, .form-group select { width: 100%; font: inherit; font-size: 14px; padding: 10px 12px; border: 1.5px solid #18181b; border-radius: 8px; outline: none; background: #fff; }
  .form-group input:focus, .form-group textarea:focus, .form-group select:focus { box-shadow: 2px 2px 0px #18181b; }
  .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
  .modal-actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 22px; }
</style>

<div class="space-y-6">
  <div class="flex flex-col lg:flex-row gap-6 items-start">

    <!-- Kolom Kiri: Daftar Bank Soal -->
    <div class="flex-1 w-full min-w-0 space-y-6">

      <!-- Header Info Modul & Filter (seragam dengan pengajar/konten/index.blade.php di main) -->
      <div class="pbi-card" style="padding:16px 20px;">
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; padding-bottom:12px; border-bottom:2px solid #18181b;">
          <div>
            <span style="display:inline-block; padding:2px 9px; font-size:11px; font-weight:800; text-transform:uppercase; background:#18181b; color:#fff; border-radius:6px;">Modul Konten Pembelajaran · Sprint 2 (PBI-09)</span>
            <h2 class="card-title" style="margin-top:6px;">PBI-09 — Bank Soal dan Kunci Jawaban</h2>
            <div style="font-size:13px; color:#52525b; margin-top:2px; font-weight:600;">
              Penanggung Jawab: <b style="color:#18181b;">Muhammad Manhal Syariffudin</b> · Buat Bank Soal lalu klik menu <b>Soal</b> untuk mengisi butir soal Pilihan Ganda atau Esai.
            </div>
          </div>
          <div style="display:flex; flex-wrap:wrap; gap:8px;">
            <a href="{{ route('pengajar.konten.index') }}" class="btn-secondary">Bab, Topik &amp; Materi</a>
            <button type="button" class="btn-black" onclick="openBuatBankModal()">+ Buat Bank Soal</button>
          </div>
        </div>

        <form method="GET" action="{{ route('pengajar.soal.index') }}" class="filter-bar">
          <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau deskripsi bank soal...">
          <select name="id_mapel">
            <option value="">Semua mata pelajaran</option>
            @foreach($daftarMapel as $mp)
              <option value="{{ $mp->id_mapel }}" @selected(request('id_mapel') == $mp->id_mapel)>{{ $mp->nama }}</option>
            @endforeach
          </select>
          <select name="jenjang">
            <option value="">Semua jenjang</option>
            @foreach($daftarJenjang as $jenjang)
              <option value="{{ $jenjang }}" @selected(request('jenjang') === $jenjang)>{{ $jenjang }}</option>
            @endforeach
          </select>
          <select name="tingkat_kesulitan">
            <option value="">Semua kesulitan</option>
            @foreach($tingkatKesulitan as $nilai => $label)
              <option value="{{ $nilai }}" @selected(request('tingkat_kesulitan') === $nilai)>{{ $label }}</option>
            @endforeach
          </select>
          <div class="actions">
            <button type="submit" class="btn-black">Cari</button>
            @if(request()->hasAny(['q', 'id_mapel', 'jenjang', 'tingkat_kesulitan']))
              <a href="{{ route('pengajar.soal.index') }}" class="btn-secondary">Reset</a>
            @endif
          </div>
        </form>
      </div>

      <!-- Tabel Daftar Bank Soal -->
      <div class="pbi-card">
        <div class="table-wrap">
          <table class="pbi-table">
            <thead>
              <tr>
                <th style="width: 26%;">Nama Bank Soal</th>
                <th style="width: 16%;">Mata Pelajaran</th>
                <th style="width: 10%;">Jenjang</th>
                <th style="width: 12%;">Kesulitan</th>
                <th style="width: 8%;">Soal</th>
                <th style="width: 16%;">Aksi</th>
                <th style="width: 12%;">Cetak</th>
              </tr>
            </thead>
            <tbody>
              @forelse($daftarBankSoal as $bank)
                @php
                  $namaMapel = isset($mapelById[$bank->id_mapel]) ? $mapelById[$bank->id_mapel]->nama : ('Mapel #' . $bank->id_mapel);
                  $badgeKesulitan = match($bank->tingkat_kesulitan) {
                    'mudah' => 'badge-mudah',
                    'menengah' => 'badge-menengah',
                    'sulit' => 'badge-sulit',
                    default => '',
                  };
                  $payloadBank = [
                    'id_bank_soal' => $bank->id_bank_soal,
                    'nama' => $bank->nama,
                    'id_mapel' => $bank->id_mapel,
                    'jenjang' => $bank->jenjang,
                    'tingkat_kesulitan' => $bank->tingkat_kesulitan,
                    'deskripsi' => $bank->deskripsi,
                  ];
                @endphp
                <tr>
                  <td>
                    <strong>{{ $bank->nama }}</strong>
                    @if($bank->deskripsi)
                      <div style="font-size: 12px; color: #52525b; margin-top: 4px;">
                        {{ \Illuminate\Support\Str::limit($bank->deskripsi, 100) }}
                      </div>
                    @endif
                  </td>
                  <td><strong>{{ $namaMapel }}</strong></td>
                  <td><span class="badge">{{ $bank->jenjang }}</span></td>
                  <td>
                    <span class="badge {{ $badgeKesulitan }}">
                      {{ $tingkatKesulitan[$bank->tingkat_kesulitan] ?? ucfirst($bank->tingkat_kesulitan) }}
                    </span>
                  </td>
                  <td><strong>{{ $bank->jumlah_soal }} soal</strong></td>
                  <td>
                    <div class="actions">
                      <a href="{{ route('pengajar.soal.bank.show', $bank) }}" class="action-soal">
                        Soal
                      </a>
                      <button type="button" class="action-link" onclick='openUbahBankModal(@json($payloadBank))'>Ubah</button>
                      <form method="POST" action="{{ route('pengajar.soal.bank.destroy', $bank) }}" style="display:inline;"
                            onsubmit="return confirm('Hapus bank soal ini beserta seluruh soal di dalamnya?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="action-link action-delete">Hapus</button>
                      </form>
                    </div>
                  </td>
                  <td>
                    <a href="{{ route('pengajar.soal.bank.cetak', $bank) }}" target="_blank" rel="noopener" class="action-link">Cetak</a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" style="text-align:center; color:#71717a; padding:28px;">
                    Belum ada bank soal. Klik tombol <strong>+ Buat Bank Soal</strong> untuk membuat bank soal baru.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <!-- Kolom Kanan: Kalender Akademik (seragam dengan pengajar/konten/index.blade.php di main) -->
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

<!-- Modal Buat / Ubah Bank Soal -->
<div id="bankSoalModal" class="modal-overlay">
  <div class="modal-box">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
      <div>
        <h3 class="modal-title" id="bankModalTitle">Buat Bank Soal</h3>
        <p class="modal-subtitle">Isi informasi dasar bank soal sebelum menambahkan butir soal.</p>
      </div>
      <button type="button" onclick="closeBankModal()" style="background:none; border:none; font-size:22px; font-weight:900; cursor:pointer; line-height:1;">&times;</button>
    </div>

    <form id="bankSoalForm" method="POST" action="{{ route('pengajar.soal.bank.store') }}">
      @csrf
      <input type="hidden" name="_method" id="bankFormMethod" value="POST">

      <div class="form-group">
        <label for="bankNama">Nama Bank Soal</label>
        <input type="text" name="nama" id="bankNama" required placeholder="Contoh: Bank Soal Aljabar Kelas 8">
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="bankMapel">Mata Pelajaran</label>
          <select name="id_mapel" id="bankMapel" required>
            @foreach($daftarMapel as $mp)
              <option value="{{ $mp->id_mapel }}">{{ $mp->nama }}</option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label for="bankJenjang">Jenjang Pendidikan</label>
          <select name="jenjang" id="bankJenjang" required>
            @foreach($daftarJenjang as $jenjang)
              <option value="{{ $jenjang }}">{{ $jenjang }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="form-group">
        <label for="bankKesulitan">Tingkat Kesulitan</label>
        <select name="tingkat_kesulitan" id="bankKesulitan" required>
          @foreach($tingkatKesulitan as $nilai => $label)
            <option value="{{ $nilai }}">{{ $label }}</option>
          @endforeach
        </select>
      </div>

      <div class="form-group">
        <label for="bankDeskripsi">Deskripsi</label>
        <textarea name="deskripsi" id="bankDeskripsi" rows="3" placeholder="Tuliskan deskripsi singkat mengenai cakupan materi bank soal ini..."></textarea>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="closeBankModal()">Batal</button>
        <button type="submit" class="btn-black" id="bankSubmitBtn">Simpan Bank Soal</button>
      </div>
    </form>
  </div>
</div>

<script>
  const bankStoreUrl = @json(route('pengajar.soal.bank.store'));
  const bankUpdateUrlTemplate = @json(url('/pengajar/soal/bank/__ID__'));

  function openBuatBankModal() {
    document.getElementById('bankModalTitle').textContent = 'Buat Bank Soal';
    document.getElementById('bankSubmitBtn').textContent = 'Simpan Bank Soal';
    document.getElementById('bankSoalForm').action = bankStoreUrl;
    document.getElementById('bankFormMethod').value = 'POST';
    document.getElementById('bankNama').value = '';
    document.getElementById('bankKesulitan').value = 'mudah';
    document.getElementById('bankDeskripsi').value = '';
    document.getElementById('bankSoalModal').classList.add('active');
  }

  function openUbahBankModal(data) {
    document.getElementById('bankModalTitle').textContent = 'Ubah Bank Soal';
    document.getElementById('bankSubmitBtn').textContent = 'Simpan Perubahan';
    document.getElementById('bankSoalForm').action = bankUpdateUrlTemplate.replace('__ID__', data.id_bank_soal);
    document.getElementById('bankFormMethod').value = 'PUT';
    document.getElementById('bankNama').value = data.nama || '';
    document.getElementById('bankMapel').value = data.id_mapel || '';
    document.getElementById('bankJenjang').value = data.jenjang || '';
    document.getElementById('bankKesulitan').value = data.tingkat_kesulitan || 'mudah';
    document.getElementById('bankDeskripsi').value = data.deskripsi || '';
    document.getElementById('bankSoalModal').classList.add('active');
  }

  function closeBankModal() {
    document.getElementById('bankSoalModal').classList.remove('active');
  }

  document.getElementById('bankSoalModal').addEventListener('click', function (e) {
    if (e.target === this) closeBankModal();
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
