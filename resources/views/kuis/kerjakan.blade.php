@extends('layouts.app')

@section('title', 'Kerjakan Kuis · ' . $kuis->judul . ' · BelajarYuk')

@section('content')
@push('gaya')
<style>
  .nb-card {
    border: 1px solid var(--garis);
    border-radius: 12px;
    padding: 24px 28px;
    background: var(--putih);
    color: var(--ink);
  }
  .nb-chip {
    display: inline-block;
    padding: 3px 10px;
    font-size: 11px;
    font-weight: 600;
    background: var(--surface-subtle);
    color: var(--ink);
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
  .nb-btn-black {
    background: var(--primary);
    color: var(--putih);
    border: 1px solid var(--primary);
    border-radius: 8px;
    padding: 10px 18px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: background 150ms ease-out;
  }
  .nb-btn-black:hover {
    background: var(--primary-hover);
  }
  .nb-btn-white {
    background: var(--putih);
    color: var(--ink);
    border: 1px solid var(--garis);
    border-radius: 8px;
    padding: 9px 16px;
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
  }
  .nb-btn-white:hover {
    background: var(--surface-subtle);
  }
  .opsi-kartu {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 14px;
    border: 1px solid var(--garis);
    border-radius: 8px;
    background: var(--latar);
    color: var(--ink);
    cursor: pointer;
    transition: background 150ms ease-out, border-color 150ms ease-out;
  }
  .opsi-kartu:hover {
    background: var(--surface-subtle);
    border-color: var(--garis-kuat);
  }
  .opsi-kartu input[type="radio"] {
    margin-top: 3px;
    accent-color: var(--primary);
    width: 16px;
    height: 16px;
    flex-shrink: 0;
  }
  .nav-soal-btn {
    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--garis-kuat);
    border-radius: 8px;
    font-weight: 700;
    font-size: 13px;
    text-decoration: none;
    background: var(--putih);
    color: var(--ink);
    transition: background 150ms ease-out, color 150ms ease-out, border-color 150ms ease-out;
  }
  .nav-soal-btn.terjawab {
    background: var(--primary);
    border-color: var(--primary);
    color: var(--putih);
  }
  html[data-theme="dark"] .nav-soal-btn.terjawab,
  html[data-theme="dark"] .nb-btn-black {
    color: #09090B;
  }
  .kuis-input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--garis-kuat);
    border-radius: 8px;
    background: var(--latar);
    color: var(--ink);
    font: inherit;
  }
  .kuis-badge-tipe {
    padding: 2px 8px;
    border: 1px solid var(--garis-kuat);
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    background: var(--surface-subtle);
    color: var(--ink);
  }
  .kuis-badge-bobot {
    padding: 2px 8px;
    border: 1px solid var(--garis-kuat);
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    background: var(--putih);
    color: var(--ink);
  }
  .kuis-badge-warn {
    padding: 2px 8px;
    border: 1px solid #a16207;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    background: #fef9c3;
    color: #854d0e;
  }
  html[data-theme="dark"] .kuis-badge-warn {
    background: #422006;
    color: #fde047;
    border-color: #a16207;
  }
  #timerMundurKuis {
    font-family: "JetBrains Mono", ui-monospace, monospace;
    font-variant-numeric: tabular-nums;
  }
  .timer-kotak {
    border: 1px solid var(--garis-kuat);
    border-radius: 10px;
    padding: 10px 14px;
    background: #fef9c3;
  }
  html[data-theme="dark"] .timer-kotak {
    background: #422006;
    border-color: #a16207;
  }
  html[data-theme="dark"] .timer-kotak .timer-label {
    color: #fde047 !important;
  }
  html[data-theme="dark"] .timer-kotak #timerMundurKuis {
    color: #fef9c3 !important;
  }
  html[data-theme="dark"] .timer-kotak .timer-batas {
    color: #fcd34d !important;
  }
</style>
@endpush

<div class="space-y-6" style="max-width:920px;">
  {{-- Header Info Kuis & Timer Mundur --}}
  <div class="nb-card">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap;">
      <div>
        <span class="nb-chip">Pengerjaan Kuis &amp; Ujian</span>
        <h1 class="nb-title">{{ $kuis->judul }}</h1>
        <p style="font-size:14px; color:var(--muted);">
          Kelas <b>{{ $kuis->kelas?->nama ?? '-' }}</b> ·
          Total <b>{{ $kuis->soal->count() }} soal</b> ·
          Bobot Total <b>{{ $kuis->totalBobot() }} poin</b>
        </p>
      </div>
      <div style="text-align:right;">
        @if($kuis->selesai_pada)
          <div class="timer-kotak">
            <div class="timer-label" style="font-size:11px; font-weight:800; text-transform:uppercase; color:#854d0e;">Sisa Waktu</div>
            <div id="timerMundurKuis" data-deadline="{{ $kuis->selesai_pada->toIso8601String() }}" style="font-size:18px; font-weight:900; color:#18181b;">
              Menghitung...
            </div>
            <div class="timer-batas" style="font-size:11px; color:#52525b;">Batas: {{ $kuis->selesai_pada->translatedFormat('d M Y H.i') }}</div>
          </div>
        @endif
      </div>
    </div>
  </div>

  {{-- Panel Navigasi Nomor Soal & Progres Pengerjaan --}}
  <div class="nb-card" style="padding:16px 22px;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:10px;">
      <strong style="font-size:14px;">Navigasi Nomor Soal</strong>
      <span id="progresTerjawab" class="kuis-badge-tipe" style="padding:3px 10px; font-size:12px;">
        0 / {{ $kuis->soal->count() }} terjawab
      </span>
    </div>
    <div style="display:flex; gap:6px; flex-wrap:wrap;">
      @foreach($kuis->soal as $idx => $sNav)
        <a href="#soal-{{ $idx + 1 }}" data-nav-soal="{{ $sNav->id_soal }}" class="nav-soal-btn">
          {{ $idx + 1 }}
        </a>
      @endforeach
    </div>
  </div>

  {{-- Formulir Pengerjaan --}}
  <form id="formKerjakanKuis" method="POST" action="{{ route('kuis.submit', $kuis->id_kuis) }}" class="space-y-5">
    @csrf

    @foreach($kuis->soal as $idx => $soal)
      @php
        $ekstrak = \App\Support\EvaluasiHelper::extractPilihanGanda($soal);
      @endphp
      <div id="soal-{{ $idx + 1 }}" class="nb-card" data-kartu-soal="{{ $soal->id_soal }}" style="padding:20px 24px;">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px; flex-wrap:wrap;">
          <span style="font-weight:900; font-size:15px;">Soal #{{ $idx + 1 }}</span>
          <div style="display:flex; gap:6px; align-items:center;">
            <span class="kuis-badge-tipe">
              {{ \App\Support\EvaluasiHelper::labelTipeSoal($soal->tipe) }}
            </span>
            <span class="kuis-badge-bobot">
              Bobot {{ $soal->pivot->bobot }} poin
            </span>
            @if($soal->tipe === 'uraian')
              <span class="kuis-badge-warn">
                Dinilai manual oleh pengajar
              </span>
            @endif
          </div>
        </div>

        <div style="font-size:15px; font-weight:700; color:var(--ink); white-space:pre-line; margin-bottom:14px;">{{ $ekstrak['teks'] }}</div>

        @if($soal->tipe === 'pilihan_ganda')
          <div class="space-y-2">
            @forelse($ekstrak['opsi'] as $huruf => $teksOpsi)
              <label class="opsi-kartu">
                <input type="radio" name="jawaban[{{ $soal->id_soal }}]" value="{{ $huruf }}">
                <span><strong>{{ $huruf }}.</strong> {{ $teksOpsi }}</span>
              </label>
            @empty
              @foreach(['A', 'B', 'C', 'D'] as $huruf)
                <label class="opsi-kartu">
                  <input type="radio" name="jawaban[{{ $soal->id_soal }}]" value="{{ $huruf }}">
                  <span>Pilihan {{ $huruf }}</span>
                </label>
              @endforeach
            @endforelse
          </div>
        @elseif($soal->tipe === 'benar_salah')
          <div class="grid grid-cols-2 gap-3">
            <label class="opsi-kartu">
              <input type="radio" name="jawaban[{{ $soal->id_soal }}]" value="Benar">
              <span><strong>Benar</strong></span>
            </label>
            <label class="opsi-kartu">
              <input type="radio" name="jawaban[{{ $soal->id_soal }}]" value="Salah">
              <span><strong>Salah</strong></span>
            </label>
          </div>
        @elseif($soal->tipe === 'isian')
          <input type="text" name="jawaban[{{ $soal->id_soal }}]" class="kuis-input" placeholder="Ketik jawaban singkat Anda di sini...">
        @else
          <textarea name="jawaban[{{ $soal->id_soal }}]" rows="4" class="kuis-input" placeholder="Tulis jawaban uraian lengkap Anda di sini..."></textarea>
        @endif
      </div>
    @endforeach

    <div class="nb-card" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
      <a href="{{ route('kuis.index') }}" class="nb-btn-white">← Kembali ke Daftar Kuis</a>
      <button type="submit" id="btnSubmitKuis" class="nb-btn-black">
        Kirim Jawaban Kuis
      </button>
    </div>
  </form>
</div>

<script>
  (function () {
    const form = document.getElementById('formKerjakanKuis');
    const btn = document.getElementById('btnSubmitKuis');
    if (!form) return;
    let sedangMengirim = false;

    form.addEventListener('submit', function (e) {
      if (sedangMengirim) {
        e.preventDefault();
        return;
      }
      if (!confirm('Kirim semua jawaban kuis sekarang? Jawaban tidak dapat diubah setelah dikirim.')) {
        e.preventDefault();
        return;
      }
      sedangMengirim = true;
      if (btn) {
        btn.disabled = true;
        btn.textContent = 'Mengirim...';
      }
    });
  })();

  (function () {
    const el = document.getElementById('timerMundurKuis');
    if (!el) return;
    const deadlineMs = Date.parse(el.getAttribute('data-deadline'));
    if (Number.isNaN(deadlineMs)) return;

    function tick() {
      const diff = Math.max(0, Math.floor((deadlineMs - Date.now()) / 1000));
      const h = Math.floor(diff / 3600);
      const m = Math.floor((diff % 3600) / 60);
      const s = diff % 60;
      el.textContent = [h, m, s].map(v => String(v).padStart(2, '0')).join(':');
      if (diff <= 0) {
        el.textContent = '00:00:00 (Waktu Habis)';
      }
    }
    tick();
    setInterval(tick, 1000);
  })();

  (function () {
    const totalSoal = {{ $kuis->soal->count() }};
    const badge = document.getElementById('progresTerjawab');
    const form = document.getElementById('formKerjakanKuis');
    if (!form || !badge) return;

    function perbaruiProgres() {
      let terjawab = 0;
      document.querySelectorAll('[data-kartu-soal]').forEach(kartu => {
        const idSoal = kartu.getAttribute('data-kartu-soal');
        const inputs = kartu.querySelectorAll('input, textarea');
        let terisi = false;
        inputs.forEach(inp => {
          if (inp.type === 'radio' && inp.checked) terisi = true;
          if (inp.type !== 'radio' && inp.value.trim() !== '') terisi = true;
        });
        const nav = document.querySelector(`[data-nav-soal="${idSoal}"]`);
        if (nav) {
          nav.classList.toggle('terjawab', terisi);
        }
        if (terisi) terjawab++;
      });
      badge.textContent = `${terjawab} / ${totalSoal} terjawab`;
    }

    form.addEventListener('input', perbaruiProgres);
    form.addEventListener('change', perbaruiProgres);
    perbaruiProgres();
  })();
</script>
@endsection
