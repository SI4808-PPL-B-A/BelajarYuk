@once
@push('gaya')
<style>
  .nb-card {
    border: 2px solid #18181b;
    border-radius: 12px;
    padding: 24px 28px;
    background: #fff;
    box-shadow: 4px 4px 0px #18181b;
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
    padding: 2px 9px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    background: #18181b;
    color: #fff;
    border-radius: 6px;
    margin-bottom: 6px;
  }
  .nb-title {
    font-size: 22px;
    font-weight: 900;
    color: #18181b;
    margin-bottom: 4px;
    letter-spacing: -0.3px;
  }
  .nb-subtitle {
    font-size: 14px;
    color: #71717a;
    line-height: 1.5;
  }
  .nb-btn-black {
    background: #18181b;
    color: #fff;
    border: 2px solid #18181b;
    border-radius: 8px;
    padding: 8px 16px;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
    box-shadow: 2px 2px 0px #18181b;
    transition: transform 0.1s, box-shadow 0.1s;
  }
  .nb-btn-black:hover {
    transform: translate(-1px, -1px);
    box-shadow: 3px 3px 0px #18181b;
  }
  .nb-btn-white {
    background: #fff;
    color: #18181b;
    border: 1.5px solid #18181b;
    border-radius: 8px;
    padding: 8px 14px;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
  }
  .nb-btn-white:hover {
    background: #f4f4f5;
  }
  .nb-filter-box {
    margin-bottom: 16px;
    padding: 12px;
    border: 2px solid #18181b;
    border-radius: 10px;
    background: #fafafa;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
  }
  .nb-input {
    padding: 7px 11px;
    font-size: 13px;
    border: 2px solid #18181b;
    border-radius: 8px;
    background: #fff;
    font-family: inherit;
    outline: none;
  }
  .nb-table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1.5px solid #18181b;
    border-radius: 8px;
  }
  table.nb-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 14px;
  }
  table.nb-table th {
    background: #f4f4f5;
    font-weight: 800;
    padding: 11px 14px;
    border-bottom: 1.5px solid #18181b;
    color: #18181b;
    white-space: nowrap;
  }
  table.nb-table td {
    padding: 13px 14px;
    border-bottom: 1px solid #e4e4e7;
    color: #18181b;
    vertical-align: middle;
    background: #fff;
  }
  table.nb-table tbody tr:last-child td {
    border-bottom: none;
  }
  table.nb-table tbody tr:hover td {
    background: #fafafa;
  }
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
    background: #fff;
    border: 2px solid #18181b;
    border-radius: 12px;
    width: 100%;
    max-width: 540px;
    padding: 26px;
    box-shadow: 6px 6px 0px #18181b;
    max-height: 90vh;
    overflow-y: auto;
  }
  .nb-form-group {
    margin-bottom: 14px;
  }
  .nb-form-group label {
    display: block;
    font-size: 13px;
    font-weight: 800;
    margin-bottom: 5px;
    color: #18181b;
  }
  .nb-form-group input,
  .nb-form-group textarea,
  .nb-form-group select {
    width: 100%;
    font: inherit;
    font-size: 14px;
    padding: 9px 12px;
    border: 1.5px solid #18181b;
    border-radius: 8px;
    outline: none;
    background: #fff;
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
  .weekday-sunday { color: #dc2626; }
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
  .calendar-day.sunday { color: #dc2626; }
  .calendar-day.holiday { color: #dc2626; font-weight: 800; background: #fee2e2; }
  .calendar-day.today { background: #18181b; color: #fff !important; font-weight: 800; }
  .holiday-dot {
    width: 4px;
    height: 4px;
    background: #dc2626;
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
