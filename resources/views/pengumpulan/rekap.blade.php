@extends('layouts.app')

@section('title', 'Rekap Pengumpulan · ' . $tugas->judul . ' · BelajarYuk')

@section('content')
<div class="space-y-6">
  <div class="flex flex-col lg:flex-row gap-6 items-start">
    <div class="flex-1 w-full min-w-0">
      <div class="nb-card">
        <div class="nb-header">
          <div>
            <span class="nb-chip">PBI-11 Rekap per Tugas · PIC: Bayu Samudera</span>
            <h1 class="nb-title">{{ $tugas->judul }}</h1>
            <p class="nb-subtitle">
              Kelas <b>{{ $tugas->kelas }}</b> · Metode: <b>{{ \App\Support\EvaluasiHelper::labelMetode($tugas->metode_pengumpulan) }}</b> · Tenggat: <b>{{ $tugas->batas_waktu ? $tugas->batas_waktu->translatedFormat('d M Y H.i') : '-' }}</b>
            </p>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('tugas.pengumpulan.ekspor', $tugas->id_tugas) }}" class="nb-btn-black">Ekspor CSV</a>
            <a href="{{ route('pengumpulan.index') }}" class="nb-btn-white">← Semua Pengumpulan</a>
            <a href="{{ route('pengajar.dashboard') }}" class="nb-btn-white">Dashboard Tugas</a>
          </div>
        </div>

        {{-- Kartu Statistik Neo-Brutalism --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
          <div style="border:2px solid #18181b; border-radius:10px; padding:12px 14px; background:#fff;">
            <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#71717a;">Total Pengumpulan</div>
            <div style="font-size:24px; font-weight:900; color:#18181b;">{{ $statistik['total'] ?? 0 }}</div>
          </div>
          <div style="border:2px solid #166534; border-radius:10px; padding:12px 14px; background:#dcfce7;">
            <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#166534;">Tepat Waktu</div>
            <div style="font-size:24px; font-weight:900; color:#166534;">{{ $statistik['tepat_waktu'] ?? 0 }}</div>
          </div>
          <div style="border:2px solid #991b1b; border-radius:10px; padding:12px 14px; background:#fee2e2;">
            <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#991b1b;">Terlambat</div>
            <div style="font-size:24px; font-weight:900; color:#991b1b;">{{ $statistik['terlambat'] ?? 0 }}</div>
          </div>
          <div style="border:2px solid #075985; border-radius:10px; padding:12px 14px; background:#e0f2fe;">
            <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#075985;">Draf</div>
            <div style="font-size:24px; font-weight:900; color:#075985;">{{ $statistik['draf'] ?? 0 }}</div>
          </div>
        </div>

        {{-- Filter per Tugas --}}
        <form method="GET" action="{{ route('tugas.pengumpulan.index', $tugas->id_tugas) }}" class="nb-filter-box">
          <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="Cari nama siswa atau NIS…" class="nb-input" style="flex:1; min-width:200px;">
          <select name="status" class="nb-input" style="font-weight:700;">
            <option value="">Semua Status</option>
            <option value="tepat_waktu" {{ ($filterStatus ?? '') === 'tepat_waktu' ? 'selected' : '' }}>Tepat Waktu</option>
            <option value="terlambat" {{ ($filterStatus ?? '') === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
            <option value="draf" {{ ($filterStatus ?? '') === 'draf' ? 'selected' : '' }}>Draf</option>
            <option value="terkirim" {{ ($filterStatus ?? '') === 'terkirim' ? 'selected' : '' }}>Terkirim</option>
          </select>
          <button type="submit" class="nb-btn-black">Saring</button>
          @if(($q ?? '') !== '' || ($filterStatus ?? '') !== '')
            <a href="{{ route('tugas.pengumpulan.index', $tugas->id_tugas) }}" class="nb-btn-white">Reset</a>
          @endif
        </form>

        <div class="nb-table-wrap">
          <table class="nb-table">
            <thead>
              <tr>
                <th>Siswa</th>
                <th>Versi</th>
                <th>Waktu Kirim</th>
                <th>Jawaban &amp; Catatan</th>
                <th>Status</th>
                <th>Nilai (0–100)</th>
              </tr>
            </thead>
            <tbody>
              @forelse($daftarPengumpulan as $item)
                @php
                  $kelasBadge = match($item->status) {
                    'tepat_waktu', 'terkirim' => 'nb-badge-ok',
                    'terlambat' => 'nb-badge-late',
                    'draf' => 'nb-badge-draft',
                    default => 'nb-badge-muted',
                  };
                @endphp
                <tr>
                  <td>
                    <strong>{{ $item->siswa?->pengguna?->nama ?? 'Siswa' }}</strong>
                    <div style="font-size:12px; color:#71717a;">NIS: {{ $item->siswa?->nis ?? '-' }}</div>
                  </td>
                  <td><strong>v{{ $item->versi }}</strong></td>
                  <td>{{ $item->waktu_kirim ? $item->waktu_kirim->translatedFormat('d M Y H.i') : 'Belum dikirim' }}</td>
                  <td>
                    <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                      @if($item->resolvedFilePath())
                        <a href="{{ route('pengumpulan.download', $item->id_pengumpulan) }}" class="nb-action">📎 Unduh Berkas</a>
                      @endif
                      @if($item->tautan)
                        <a href="{{ $item->tautan }}" target="_blank" rel="noopener noreferrer" class="nb-action">🔗 Buka Tautan</a>
                      @endif
                      @if($item->isi_teks)
                        <button type="button" class="nb-action"
                          onclick="bukaPratinjauJawaban(@js($item->siswa?->pengguna?->nama ?? 'Siswa'), @js($item->isi_teks), @js($item->catatan ?? ''))">
                          👁 Lihat Ketikan
                        </button>
                      @endif
                    </div>
                    @if($item->catatan)
                      <div style="font-size:12px; color:#52525b; margin-top:4px;">Catatan: {{ $item->catatan }}</div>
                    @endif
                  </td>
                  <td>
                    <span class="nb-badge {{ $kelasBadge }}">{{ $item->labelStatus() }}</span>
                  </td>
                  <td>
                    <form method="POST" action="{{ route('pengumpulan.nilai', $item->id_pengumpulan) }}" style="display:flex; gap:4px; align-items:center;">
                      @csrf
                      @method('PATCH')
                      <input type="number" name="nilai" min="0" max="100" value="{{ $item->nilai }}" placeholder="0–100" required style="width:70px; padding:4px 6px; font-size:12px; border:1.5px solid #18181b; border-radius:6px;">
                      <button type="submit" class="nb-action">Simpan</button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" style="text-align:center; padding:28px; color:#71717a;">
                    Belum ada siswa yang mengumpulkan jawaban untuk tugas ini.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        {{-- Daftar Siswa Belum Mengumpulkan --}}
        @if(isset($belumMengumpulkan) && $belumMengumpulkan->isNotEmpty())
          <details style="margin-top:16px; border:2px solid #18181b; border-radius:10px; padding:12px 14px; background:#fafafa;">
            <summary style="cursor:pointer; font-weight:800; font-size:14px;">
              Siswa Belum Mengumpulkan ({{ $belumMengumpulkan->count() }} siswa)
            </summary>
            <div style="margin-top:10px; display:flex; flex-wrap:wrap; gap:6px;">
              @foreach($belumMengumpulkan as $sb)
                <span class="nb-badge nb-badge-warn">
                  {{ $sb->pengguna?->nama ?? 'Siswa' }} ({{ $sb->nis }})
                </span>
              @endforeach
            </div>
          </details>
        @endif
      </div>
    </div>

    @include('pengumpulan._kalender')
  </div>
</div>

{{-- Modal Pratinjau Ketikan Jawaban --}}
<div id="modalPratinjauKetikan" class="nb-modal-overlay">
  <div class="nb-modal-box">
    <h3 class="nb-title" style="font-size:18px;" id="pratinjauNama">Pratinjau Jawaban</h3>
    <div id="pratinjauIsi" style="margin-top:12px; padding:12px; border:1.5px solid #18181b; border-radius:8px; background:#fafafa; white-space:pre-wrap; font-size:14px;"></div>
    <div id="pratinjauCatatan" style="margin-top:10px; font-size:12px; color:#52525b;"></div>
    <div style="display:flex; justify-content:flex-end; margin-top:16px;">
      <button type="button" class="nb-btn-black" onclick="document.getElementById('modalPratinjauKetikan').classList.remove('active')">Tutup</button>
    </div>
  </div>
</div>

<script>
  function bukaPratinjauJawaban(nama, isi, catatan) {
    document.getElementById('pratinjauNama').textContent = 'Jawaban Ketikan · ' + nama;
    document.getElementById('pratinjauIsi').textContent = isi || '-';
    document.getElementById('pratinjauCatatan').textContent = catatan ? ('Catatan siswa: ' + catatan) : '';
    document.getElementById('modalPratinjauKetikan').classList.add('active');
  }
</script>
@endsection
