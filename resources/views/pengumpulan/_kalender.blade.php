@once
@push('gaya')
<style>
  .nb-card {
    border: 1px solid var(--garis);
    border-radius: 12px;
    padding: 24px 28px;
    background: var(--putih);
    color: var(--ink);
  }
  .nb-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 20px;
    flex-wrap: wrap;
  }
  .nb-chip {
    display: inline-block;
    padding: 3px 10px;
    font-size: 11px;
    font-weight: 600;
    background: var(--surface-subtle);
    color: var(--primary);
    border: 1px solid var(--garis);
    border-radius: 9999px;
    margin-bottom: 8px;
  }
  .nb-title {
    font-family: "Plus Jakarta Sans", "Inter", sans-serif;
    font-size: 22px;
    font-weight: 700;
    color: var(--ink);
    margin-bottom: 4px;
    letter-spacing: -0.02em;
  }
  .nb-subtitle {
    font-size: 14px;
    color: var(--muted);
    line-height: 1.5;
  }
  .nb-btn-black {
    background: var(--primary);
    color: var(--putih);
    border: 1px solid var(--primary);
    border-radius: 8px;
    padding: 8px 16px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
    transition: background 150ms ease-out;
  }
  .nb-btn-black:hover {
    background: var(--primary-hover);
  }
  html[data-theme="dark"] .nb-btn-black {
    color: #09090B;
  }
  .nb-btn-white {
    background: var(--putih);
    color: var(--ink);
    border: 1px solid var(--garis);
    border-radius: 8px;
    padding: 8px 14px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
    transition: background 150ms ease-out;
  }
  .nb-btn-white:hover {
    background: var(--surface-subtle);
  }
  .nb-filter-box {
    margin-bottom: 16px;
    padding: 12px;
    border: 1px solid var(--garis);
    border-radius: 10px;
    background: var(--latar);
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
  }
  .nb-input {
    padding: 7px 11px;
    font-size: 13px;
    border: 1px solid var(--garis-kuat);
    border-radius: 8px;
    background: var(--putih);
    color: var(--ink);
    font-family: inherit;
    outline: none;
  }
  .nb-table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid var(--garis);
    border-radius: 10px;
    background: var(--putih);
  }
  table.nb-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 14px;
  }
  table.nb-table th {
    background: var(--surface-subtle);
    font-weight: 600;
    padding: 11px 14px;
    border-bottom: 1px solid var(--garis);
    color: var(--muted);
    white-space: nowrap;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.02em;
  }
  table.nb-table td {
    padding: 13px 14px;
    border-bottom: 1px solid var(--garis);
    color: var(--ink);
    vertical-align: middle;
    background: var(--putih);
  }
  table.nb-table tbody tr:last-child td {
    border-bottom: none;
  }
  table.nb-table tbody tr:hover td {
    background: var(--latar);
  }
  /* Reusable KPI & helper classes for dark-mode-safe evaluasi views */
  .nb-kpi {
    border: 1px solid var(--garis);
    border-radius: 10px;
    padding: 12px 14px;
    background: var(--putih);
    color: var(--ink);
  }
  .nb-kpi-subtle {
    background: var(--latar);
  }
  .nb-kpi-label {
    font-size: 11.5px;
    font-weight: 600;
    color: var(--muted);
  }
  .nb-kpi-value {
    font-family: "JetBrains Mono", monospace;
    font-size: 24px;
    font-weight: 700;
    color: var(--ink);
  }
  .nb-kpi-ok { border: 1.5px solid #166534; border-radius: 10px; padding: 12px 14px; background: #dcfce7; color: #166534; }
  .nb-kpi-late { border: 1.5px solid #991b1b; border-radius: 10px; padding: 12px 14px; background: #fee2e2; color: #991b1b; }
  .nb-kpi-draft { border: 1.5px solid #075985; border-radius: 10px; padding: 12px 14px; background: #e0f2fe; color: #075985; }
  .nb-kpi-warn { border: 1.5px solid #854d0e; border-radius: 10px; padding: 12px 14px; background: #fef9c3; color: #854d0e; }
  .nb-kpi-neutral { border: 1.5px solid var(--garis-kuat); border-radius: 10px; padding: 12px 14px; background: var(--surface-subtle); color: var(--ink); }
  html[data-theme="dark"] .nb-kpi-ok { background: #052e16; border-color: #166534; color: #86efac; }
  html[data-theme="dark"] .nb-kpi-late { background: #450a0a; border-color: #991b1b; color: #fca5a5; }
  html[data-theme="dark"] .nb-kpi-draft { background: #082f49; border-color: #0369a1; color: #7dd3fc; }
  html[data-theme="dark"] .nb-kpi-warn { background: #422006; border-color: #a16207; color: #fde047; }
  .nb-sub-box { border: 1px solid var(--garis); border-radius: 10px; padding: 16px; background: var(--latar); color: var(--ink); }
  .nb-sub-box-surface { border: 1px solid var(--garis); border-radius: 8px; padding: 12px; background: var(--putih); color: var(--ink); }
  .nb-details-box { border: 1px solid var(--garis); border-radius: 10px; padding: 12px 14px; background: var(--latar); color: var(--ink); }
  .nb-details-warn { border: 1.5px solid #a16207; border-radius: 10px; padding: 14px 16px; background: #fef9c3; color: #854d0e; }
  html[data-theme="dark"] .nb-details-warn { background: #422006; border-color: #a16207; color: #fde047; }
  .nb-student-pill { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border: 1px solid var(--garis-kuat); border-radius: 8px; background: var(--putih); color: var(--ink); font-size: 13px; font-weight: 700; }
  .nb-code-preview { font-size: 12px; color: var(--ink); margin-top: 4px; background: var(--surface-subtle); padding: 6px 8px; border-radius: 6px; border: 1px solid var(--garis); }
  .nb-mini-input { padding: 4px 6px; font-size: 12px; border: 1px solid var(--garis-kuat); border-radius: 6px; background: var(--putih); color: var(--ink); }
  .nb-text-warn { color: #854d0e; }
  html[data-theme="dark"] .nb-text-warn { color: #fde047; }
  .nb-muted { color: var(--muted); }
  .nb-badge {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 800;
    border: 1.5px solid #18181b;
    background: #f4f4f5;
    color: #18181b;
    white-space: nowrap;
  }
  .nb-badge-ok { background: #dcfce7; color: #166534; border-color: #166534; }
  .nb-badge-warn { background: #fef9c3; color: #854d0e; border-color: #854d0e; }
  .nb-badge-late { background: #fee2e2; color: #991b1b; border-color: #991b1b; }
  .nb-badge-draft { background: #e0f2fe; color: #075985; border-color: #075985; }
  .nb-badge-muted { background: #f4f4f5; color: #71717a; border-color: #d4d4d8; }
  .nb-action {
    color: #18181b;
    font-weight: 700;
    cursor: pointer;
    background: #f4f4f5;
    border: 1.5px solid #18181b;
    border-radius: 6px;
    padding: 5px 10px;
    font-size: 12px;
    font-family: inherit;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    white-space: nowrap;
  }
  .nb-action:hover {
    background: #18181b;
    color: #fff;
  }
  .nb-action-danger {
    color: #dc2626;
    background: #fee2e2;
    border-color: #dc2626;
  }
  .nb-action-danger:hover {
    background: #dc2626;
    color: #fff;
  }
  .nb-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 999;
    padding: 20px;
  }
  .nb-modal-overlay.active {
    display: flex;
  }
  .nb-modal-box {
    background: var(--putih);
    color: var(--ink);
    border: 1px solid var(--garis);
    border-radius: 14px;
    width: 100%;
    max-width: 540px;
    padding: 26px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
    max-height: 90vh;
    overflow-y: auto;
  }
  .nb-form-group {
    margin-bottom: 14px;
  }
  .nb-form-group label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 5px;
    color: var(--ink);
  }
  .nb-form-group input,
  .nb-form-group textarea,
  .nb-form-group select {
    width: 100%;
    font: inherit;
    font-size: 14px;
    padding: 9px 12px;
    border: 1px solid var(--garis-kuat);
    border-radius: 8px;
    outline: none;
    background: var(--putih);
    color: var(--ink);
  }
  .calendar-card {
    border: 1px solid var(--garis);
    border-radius: 12px;
    padding: 20px;
    background: var(--putih);
    color: var(--ink);
  }
  .calendar-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
  }
  .calendar-month-year {
    font-size: 16px;
    font-weight: 700;
    color: var(--ink);
  }
  .calendar-nav-btn {
    background: var(--putih);
    color: var(--ink);
    border: 1px solid var(--garis);
    border-radius: 8px;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-weight: 700;
    font-size: 14px;
  }
  .calendar-nav-btn:hover {
    background: var(--surface-subtle);
    color: var(--ink);
  }
  .calendar-weekdays {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    text-align: center;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 8px;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--garis);
    color: var(--muted);
  }
  .weekday-sunday { color: var(--merah); }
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
    border-radius: 8px;
    position: relative;
    color: var(--ink);
  }
  .calendar-day.sunday { color: var(--merah); }
  .calendar-day.holiday { color: var(--merah); font-weight: 800; background: #fee2e2; }
  .calendar-day.today { background: var(--primary); color: #fff !important; font-weight: 800; }
  html[data-theme="dark"] .calendar-day.holiday { background: #450a0a; color: #fca5a5; }
  html[data-theme="dark"] .calendar-day.today { background: var(--primary); color: #09090B !important; }
  .holiday-dot {
    width: 4px;
    height: 4px;
    background: var(--merah);
    border-radius: 50%;
    position: absolute;
    bottom: 2px;
  }
</style>
@endpush
@endonce

<div class="w-full lg:w-80 shrink-0">
  <div class="calendar-card">
    <div class="calendar-top">
      <span class="calendar-month-year" id="nbCalMonthYear">Desember 2026</span>
      <div style="display:flex; gap:6px;">
        <button type="button" class="calendar-nav-btn" onclick="nbPrevMonth()" title="Bulan sebelumnya">&lt;</button>
        <button type="button" class="calendar-nav-btn" onclick="nbNextMonth()" title="Bulan berikutnya">&gt;</button>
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
    <div class="calendar-days" id="nbCalendarDays"></div>
  </div>
</div>

@once
<script>
  (function () {
    const namaBulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const holidays = {
      '01-01': 'Tahun Baru Masehi',
      '05-01': 'Hari Buruh Internasional',
      '06-01': 'Hari Lahir Pancasila',
      '08-17': 'Hari Kemerdekaan RI',
      '12-25': 'Hari Raya Natal'
    };
    const now = new Date();
    let curMonth = now.getMonth();
    let curYear = now.getFullYear();

    function render() {
      const title = document.getElementById('nbCalMonthYear');
      const daysEl = document.getElementById('nbCalendarDays');
      if (!title || !daysEl) return;
      title.textContent = namaBulan[curMonth] + ' ' + curYear;
      daysEl.innerHTML = '';

      const firstDay = new Date(curYear, curMonth, 1).getDay();
      const totalDays = new Date(curYear, curMonth + 1, 0).getDate();

      for (let i = 0; i < firstDay; i++) {
        const empty = document.createElement('div');
        empty.className = 'calendar-day';
        daysEl.appendChild(empty);
      }
      for (let d = 1; d <= totalDays; d++) {
        const cell = document.createElement('div');
        cell.className = 'calendar-day';
        cell.textContent = d;

        const dow = new Date(curYear, curMonth, d).getDay();
        const key = String(curMonth + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
        if (dow === 0) cell.classList.add('sunday');
        if (holidays[key]) {
          cell.classList.add('holiday');
          cell.title = holidays[key];
          const dot = document.createElement('div');
          dot.className = 'holiday-dot';
          cell.appendChild(dot);
        }
        if (d === now.getDate() && curMonth === now.getMonth() && curYear === now.getFullYear()) {
          cell.classList.add('today');
          cell.title = 'Hari Ini';
        }
        daysEl.appendChild(cell);
      }
    }

    window.nbPrevMonth = function () {
      curMonth--;
      if (curMonth < 0) { curMonth = 11; curYear--; }
      render();
    };
    window.nbNextMonth = function () {
      curMonth++;
      if (curMonth > 11) { curMonth = 0; curYear++; }
      render();
    };

    render();
  })();
</script>
@endonce
