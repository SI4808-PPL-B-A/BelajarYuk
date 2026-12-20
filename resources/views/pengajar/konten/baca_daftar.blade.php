@extends(view()->exists('layouts.app') ? 'layouts.app' : 'pengajar.konten._dasar')

@section('title', 'PBI-08 & PBI-07 Konten Pembelajaran (' . ucfirst($peranKonten) . ') - BelajarYuk')

@section('content')
<style>
  .pbi-card { border: 2px solid #18181b; border-radius: 12px; padding: 20px 24px; background: #fff; box-shadow: 4px 4px 0px #18181b; }
  .card-title { font-size: 22px; font-weight: 900; color: #18181b; margin-bottom: 4px; letter-spacing: -0.3px; }
  .btn-black { background: #18181b; color: #fff; border: 2px solid #18181b; border-radius: 8px; padding: 6px 14px; font-size: 12.5px; font-weight: 800; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; box-shadow: 2px 2px 0px #18181b; transition: transform 0.1s, box-shadow 0.1s; }
  .btn-black:hover { transform: translate(-1px, -1px); box-shadow: 3px 3px 0px #18181b; }
  .table-wrap { width: 100%; overflow-x: auto; border: 1.5px solid #18181b; border-radius: 8px; }
  table.pbi-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
  table.pbi-table th { background: #f4f4f5; font-weight: 800; padding: 11px 14px; border-bottom: 1.5px solid #18181b; color: #18181b; white-space: nowrap; }
  table.pbi-table td { padding: 13px 14px; border-bottom: 1px solid #e4e4e7; color: #18181b; vertical-align: middle; background: #fff; }
  table.pbi-table tbody tr:last-child td { border-bottom: none; }
  table.pbi-table tbody tr:hover td { background: #fafafa; }

  .calendar-card { border: 2px solid #18181b; border-radius: 12px; padding: 20px; background: #fff; box-shadow: 4px 4px 0px #18181b; }
  .calendar-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
  .calendar-month-year { font-size: 16px; font-weight: 900; color: #18181b; }
  .calendar-nav-btn { background: #fff; border: 1.5px solid #18181b; border-radius: 6px; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; cursor: pointer; font-weight: 900; font-size: 14px; }
  .calendar-nav-btn:hover { background: #18181b; color: #fff; }
  .calendar-weekdays { display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; font-size: 12px; font-weight: 800; margin-bottom: 8px; padding-bottom: 8px; border-bottom: 1.5px solid #18181b; }
  .weekday-sunday { color: #dc2626; }
  .calendar-days { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; text-align: center; }
  .calendar-day { aspect-ratio: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: 13px; font-weight: 600; border-radius: 6px; position: relative; }
  .calendar-day.sunday { color: #dc2626; }
  .calendar-day.holiday { color: #dc2626; font-weight: 800; background: #fee2e2; }
  .calendar-day.today { background: #18181b; color: #fff !important; font-weight: 800; }
  .holiday-dot { width: 4px; height: 4px; background: #dc2626; border-radius: 50%; position: absolute; bottom: 2px; }
</style>

@php
  $materiByTopikId = $daftarMateri->groupBy('id_topik');
  $labelPeran = $peranKonten === 'admin' ? 'Admin (Mode Pantau Kurikulum)' : 'Siswa (Mode Belajar)';
@endphp

<div class="space-y-6">
  <div class="flex flex-col lg:flex-row gap-6 items-start">

    <!-- Kolom Kiri: Kurikulum Bab ➔ Topik ➔ Materi Belajar -->
    <div class="flex-1 w-full min-w-0 space-y-6">
      <div class="pbi-card" style="padding:16px 20px;">
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:12px; padding-bottom:12px; border-bottom:2px solid #18181b;">
          <div>
            <span style="display:inline-block; padding:2px 9px; font-size:11px; font-weight:800; text-transform:uppercase; background:#18181b; color:#fff; border-radius:6px;">
              Modul Konten Pembelajaran · PBI-08 &amp; PBI-07 · {{ $labelPeran }}
            </span>
            <h2 class="card-title" style="margin-top:6px;">Bab, Topik &amp; Materi Belajar</h2>
            <div style="font-size:13px; color:#52525b; margin-top:2px; font-weight:600;">
              Penanggung Jawab: <b style="color:#18181b;">Muhammad Manhal Syariffudin</b> · Pilih Bab dan Topik lalu klik <b>Baca Materi</b> untuk membuka PDF, Video, atau Teks di dalam halaman.
            </div>
          </div>
        </div>
        <input type="search" id="cariKontenBaca" oninput="saringKontenBaca(this.value)"
               placeholder="Cari bab, topik, judul materi, mata pelajaran, atau tipe (PDF/Video/Teks)…"
               style="width:100%; padding:8px 12px; font-size:13.5px; font-weight:600; border:2px solid #18181b; border-radius:8px;">
      </div>

      <div class="space-y-4">
        @forelse($daftarBab as $bab)
          @php
            $namaMapelBab = isset($mapelById[$bab->id_mapel]) ? $mapelById[$bab->id_mapel]->nama : ('Mapel #' . $bab->id_mapel);
          @endphp
          <details class="drill-panel panel-baca-drill" open>
            <summary class="drill-kepala">
              <div class="drill-kepala-kiri">
                <span class="drill-sublencana" style="background:#111; color:#fff;">BAB {{ $bab->urutan }} · PBI-08</span>
                <span>{{ $bab->judul }}</span>
                <span class="drill-sublencana">{{ $namaMapelBab }}</span>
              </div>
              <div class="drill-kepala-kanan">
                <span class="drill-panah">▾</span>
              </div>
            </summary>

            <div class="drill-topik-wadah">
              @forelse($bab->topik as $topik)
                @php
                  $materiTopikIni = $materiByTopikId->get($topik->id_topik, collect());
                @endphp
                <details class="drill-subpanel" open>
                  <summary class="drill-subkepala">
                    <div class="drill-kepala-kiri">
                      <span class="drill-sublencana">TOPIK {{ $topik->urutan }} · PBI-08</span>
                      <span>{{ $topik->judul }}</span>
                    </div>
                    <div class="drill-kepala-kanan">
                      <span class="drill-sublencana">{{ $materiTopikIni->count() }} materi</span>
                      <span class="drill-panah">▾</span>
                    </div>
                  </summary>

                  <div class="table-wrap" style="border:0; border-radius:0;">
                    <table class="pbi-table">
                      <thead>
                        <tr>
                          <th style="width: 56%;">Materi Belajar (PBI-07)</th>
                          <th style="width: 18%;">Tipe</th>
                          <th style="width: 26%;">Aksi</th>
                        </tr>
                      </thead>
                      <tbody>
                        @forelse($materiTopikIni as $m)
                          <tr>
                            <td><strong>{{ $m->judul }}</strong></td>
                            <td><strong>{{ strtoupper($m->tipe) }}</strong></td>
                            <td>
                              <a href="{{ route($prefixRute . '.materi.show', $m) }}" class="btn-black">
                                Baca Materi
                              </a>
                            </td>
                          </tr>
                        @empty
                          <tr>
                            <td colspan="3" style="text-align:center; color:#71717a; padding:14px;">
                              Belum ada materi pada topik ini.
                            </td>
                          </tr>
                        @endforelse
                      </tbody>
                    </table>
                  </div>
                </details>
              @empty
                <div style="padding:10px; color:#71717a; font-size:13px;">Belum ada topik pada bab ini.</div>
              @endforelse
            </div>
          </details>
        @empty
          <div class="pbi-card" style="text-align:center; color:#71717a; padding:24px;">
            Belum ada materi pembelajaran yang dipublikasikan.
          </div>
        @endforelse
      </div>
    </div>

    <!-- Kolom Kanan: Kalender Akademik -->
    <div class="w-full lg:w-80 shrink-0">
      <div class="calendar-card">
        <div class="calendar-top">
          <span class="calendar-month-year" id="calMonthYear">Desember 2026</span>
          <div style="display:flex; gap:6px;">
            <button type="button" class="calendar-nav-btn" onclick="prevMonth()">&lt;</button>
            <button type="button" class="calendar-nav-btn" onclick="nextMonth()">&gt;</button>
          </div>
        </div>
        <div class="calendar-weekdays">
          <span class="weekday-sunday">Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
        </div>
        <div class="calendar-days" id="calendarDays"></div>
      </div>
    </div>

  </div>
</div>

<script>
  function saringKontenBaca(nilai) {
    const q = (nilai || '').trim().toLowerCase();
    document.querySelectorAll('details.panel-baca-drill tbody tr').forEach(tr => {
      if (tr.children.length < 2) return;
      tr.style.display = (!q || tr.textContent.toLowerCase().includes(q)) ? '' : 'none';
    });
    if (q) document.querySelectorAll('details.panel-baca-drill').forEach(d => { d.open = true; });
  }

  const namaBulan = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
  const holidaysIndonesia = {"01-01":"Tahun Baru Masehi","01-16":"Isra Mi'raj","02-17":"Tahun Baru Imlek","03-19":"Hari Suci Nyepi","03-20":"Idul Fitri","03-21":"Cuti Bersama","04-03":"Wafat Yesus Kristus","05-01":"Hari Buruh","05-14":"Kenaikan Yesus Kristus","05-27":"Idul Adha","05-31":"Hari Raya Waisak","06-01":"Hari Lahir Pancasila","06-16":"Tahun Baru Islam","08-17":"HUT RI","08-25":"Maulid Nabi","12-25":"Hari Raya Natal"};
  let currentDate = new Date(), currentMonth = currentDate.getMonth(), currentYear = currentDate.getFullYear();
  function renderCalendar(month, year) {
    document.getElementById('calMonthYear').textContent = `${namaBulan[month]} ${year}`;
    const daysEl = document.getElementById('calendarDays');
    daysEl.innerHTML = '';
    const firstDay = new Date(year, month, 1).getDay();
    const totalDays = new Date(year, month + 1, 0).getDate();
    for (let i = 0; i < firstDay; i++) { const d = document.createElement('div'); d.className = 'calendar-day empty'; daysEl.appendChild(d); }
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
