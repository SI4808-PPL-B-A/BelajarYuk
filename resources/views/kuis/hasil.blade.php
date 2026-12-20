@extends('layouts.app')

@section('title', 'Hasil & Penilaian Kuis · ' . $kuis->judul . ' · BelajarYuk')

@section('content')
@php
  $isSiswa = ($peran ?? 'siswa') === 'siswa';
@endphp

<div class="space-y-6">
  <div class="flex flex-col lg:flex-row gap-6 items-start">
    <div class="flex-1 w-full min-w-0 space-y-6">

      <div class="nb-card">
        <div class="nb-header">
          <div>
            <span class="nb-chip">PBI-12 Hasil &amp; Penilaian Kuis · PIC: Bayu Samudera</span>
            <h1 class="nb-title">{{ $kuis->judul }}</h1>
            <p class="nb-subtitle">
              Kelas <b>{{ $kuis->kelas?->nama ?? '-' }}</b> · Bobot Maksimal: <b>{{ $totalBobot }} poin</b>
            </p>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            @if(! $isSiswa)
              <a href="{{ route('kuis.hasil.ekspor', $kuis->id_kuis) }}" class="nb-btn-black">Ekspor Hasil CSV</a>
              <a href="{{ route('kuis.soal.index', $kuis->id_kuis) }}" class="nb-btn-white">Kelola Soal</a>
            @endif
            <button type="button" onclick="window.print()" class="nb-btn-white">Cetak Hasil</button>
            <a href="{{ route('kuis.index') }}" class="nb-btn-white">← Daftar Kuis</a>
          </div>
        </div>

        @if($isSiswa)
          {{-- TAMPILAN HASIL SISWA --}}
          @php
            $persen = $totalBobot > 0 ? round(($totalSkor / $totalBobot) * 100, 1) : 0;
          @endphp
          <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-5">
            <div style="border:2px solid #18181b; border-radius:10px; padding:14px; background:#fff;">
              <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#71717a;">Total Skor Diperoleh</div>
              <div style="font-size:26px; font-weight:900; color:#18181b;">{{ number_format($totalSkor, 1) }} / {{ $totalBobot }}</div>
            </div>
            <div style="border:2px solid #166534; border-radius:10px; padding:14px; background:#dcfce7;">
              <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#166534;">Persentase Nilai</div>
              <div style="font-size:26px; font-weight:900; color:#166534;">{{ $persen }}%</div>
              @if(isset($predikat))
                <span class="nb-badge nb-badge-ok" style="margin-top:4px;">{{ $predikat }}</span>
              @endif
            </div>
            <div style="border:2px solid {{ $adaMenunggu ? '#854d0e' : '#18181b' }}; border-radius:10px; padding:14px; background:{{ $adaMenunggu ? '#fef9c3' : '#f4f4f5' }};">
              <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#18181b;">Status Penilaian</div>
              <div style="font-size:15px; font-weight:900; margin-top:4px; color:#18181b;">
                {{ $adaMenunggu ? 'Sebagian Uraian Menunggu Pengajar' : 'Penilaian Lengkap' }}
              </div>
            </div>
          </div>

          <div class="space-y-4">
            @foreach($kuis->soal as $idx => $soal)
              @php
                $ekstrak = \App\Support\EvaluasiHelper::extractPilihanGanda($soal);
                $jwb = $jawabanSaya->get($soal->id_soal);
                $kunci = $soal->kunci->first();
                $bobot = (float) ($soal->pivot->bobot ?? 0);
                $badgeJwb = $jwb?->skor === null
                  ? 'nb-badge-warn'
                  : ($jwb->skor >= $bobot && $bobot > 0 ? 'nb-badge-ok' : ($jwb->skor > 0 ? 'nb-badge-draft' : 'nb-badge-late'));
              @endphp
              <div style="border:1.5px solid #18181b; border-radius:10px; padding:16px; background:#fafafa;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px; flex-wrap:wrap;">
                  <strong>Soal #{{ $idx + 1 }} ({{ \App\Support\EvaluasiHelper::labelTipeSoal($soal->tipe) }})</strong>
                  <span class="nb-badge {{ $badgeJwb }}">
                    @if($jwb?->skor === null)
                      Menunggu Penilaian (Bobot {{ $bobot }})
                    @else
                      Skor: {{ number_format($jwb->skor, 1) }} / {{ $bobot }} · {{ $jwb->penilaian }}
                    @endif
                  </span>
                </div>
                <div style="font-weight:700; margin-bottom:8px; white-space:pre-line;">{{ $ekstrak['teks'] }}</div>
                <div style="font-size:13px;">
                  <b>Jawaban Anda:</b> {{ $jwb?->pilihan_terpilih !== '' && $jwb?->pilihan_terpilih !== null ? $jwb->pilihan_terpilih : '(Tidak dijawab)' }}
                </div>
                @if($kunci && ($kuis->sudahBerakhir() || $jwb?->skor !== null))
                  <div style="font-size:13px; margin-top:4px; color:#166534;">
                    <b>Kunci / Referensi:</b> {{ $kunci->jawaban_benar }}
                    @if($kunci->pembahasan)
                      <div style="color:#52525b; margin-top:2px;">Pembahasan: {{ $kunci->pembahasan }}</div>
                    @endif
                  </div>
                @endif
              </div>
            @endforeach
          </div>
        @else
          {{-- TAMPILAN REKAP & PENILAIAN PENGAJAR / ADMIN --}}
          @if(isset($analitik))
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
              <div style="border:2px solid #18181b; border-radius:10px; padding:12px 14px; background:#fff;">
                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#71717a;">Peserta Mengerjakan</div>
                <div style="font-size:24px; font-weight:900; color:#18181b;">{{ $analitik['jumlah_peserta'] }}</div>
              </div>
              <div style="border:2px solid #075985; border-radius:10px; padding:12px 14px; background:#e0f2fe;">
                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#075985;">Rata-Rata Kelas</div>
                <div style="font-size:24px; font-weight:900; color:#075985;">{{ number_format($analitik['rata_rata'], 1) }}</div>
              </div>
              <div style="border:2px solid #166534; border-radius:10px; padding:12px 14px; background:#dcfce7;">
                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#166534;">Skor Tertinggi</div>
                <div style="font-size:24px; font-weight:900; color:#166534;">{{ number_format($analitik['tertinggi'], 1) }}</div>
              </div>
              <div style="border:2px solid #991b1b; border-radius:10px; padding:12px 14px; background:#fee2e2;">
                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#991b1b;">Skor Terendah</div>
                <div style="font-size:24px; font-weight:900; color:#991b1b;">{{ number_format($analitik['terendah'], 1) }}</div>
              </div>
            </div>
          @endif

          <div class="nb-table-wrap mb-6">
            <table class="nb-table">
              <thead>
                <tr>
                  <th>Nama Siswa</th>
                  <th>Soal Dijawab</th>
                  <th>Total Skor Sementara</th>
                  <th>Status Uraian</th>
                </tr>
              </thead>
              <tbody>
                @forelse($rekapPerSiswa as $rekap)
                  <tr>
                    <td>
                      <strong>{{ $rekap['siswa']?->pengguna?->nama ?? 'Siswa' }}</strong>
                      <div style="font-size:12px; color:#71717a;">NIS: {{ $rekap['siswa']?->nis ?? '-' }}</div>
                    </td>
                    <td>{{ $rekap['jumlahSoal'] }} butir</td>
                    <td><strong>{{ number_format($rekap['totalSkor'], 1) }} / {{ $totalBobot }}</strong></td>
                    <td>
                      @if($rekap['menunggu'] > 0)
                        <span class="nb-badge nb-badge-warn">{{ $rekap['menunggu'] }} uraian perlu dinilai</span>
                      @else
                        <span class="nb-badge nb-badge-ok">Selesai dinilai</span>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" style="text-align:center; padding:24px; color:#71717a;">
                      Belum ada siswa yang mengerjakan kuis ini.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          @if(isset($analisisSoal) && ! empty($analisisSoal) && $kuis->soal->isNotEmpty())
            <details style="margin-bottom:20px; border:2px solid #18181b; border-radius:10px; padding:14px; background:#fff;">
              <summary style="cursor:pointer; font-weight:800; font-size:14px;">
                Analisis Tingkat Kebenaran per Butir Soal ({{ $kuis->soal->count() }} butir)
              </summary>
              <div class="nb-table-wrap mt-3">
                <table class="nb-table">
                  <thead>
                    <tr>
                      <th>Urut</th>
                      <th>Pernyataan Singkat</th>
                      <th>Tipe</th>
                      <th>Benar Penuh</th>
                      <th>Persentase</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($kuis->soal as $idx => $sItem)
                      @php $stSoal = $analisisSoal[$sItem->id_soal] ?? ['dijawab' => 0, 'benar' => 0, 'persentase' => 0]; @endphp
                      <tr>
                        <td><strong>#{{ $idx + 1 }}</strong></td>
                        <td>{{ Str::limit($sItem->pernyataan, 75) }}</td>
                        <td><span class="nb-badge">{{ \App\Support\EvaluasiHelper::labelTipeSoal($sItem->tipe) }}</span></td>
                        <td>{{ $stSoal['benar'] }} / {{ $stSoal['dijawab'] }}</td>
                        <td><strong>{{ $stSoal['persentase'] }}%</strong></td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </details>
          @endif

          @foreach($rekapPerSiswa as $rekap)
            @php
              $persenSiswa = $totalBobot > 0 ? round(($rekap['totalSkor'] / $totalBobot) * 100, 1) : 0.0;
              $predikatSiswa = app(\App\Services\KuisGradingService::class)->tentukanPredikat($persenSiswa);
            @endphp
            <div style="border:2px solid #18181b; border-radius:10px; padding:16px; margin-bottom:16px; background:#fafafa;">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px;">
                <div>
                  <strong style="font-size:16px;">{{ $rekap['siswa']?->pengguna?->nama ?? 'Siswa' }}</strong>
                  <span style="font-size:12px; color:#71717a;">(NIS: {{ $rekap['siswa']?->nis ?? '-' }})</span>
                </div>
                <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                  <span class="nb-badge nb-badge-ok">Total Skor: {{ number_format($rekap['totalSkor'], 1) }} / {{ $totalBobot }} ({{ $persenSiswa }}%)</span>
                  <span class="nb-badge">{{ $predikatSiswa }}</span>
                </div>
              </div>

              <div class="space-y-3">
                @foreach($kuis->soal as $idx => $soal)
                  @php
                    $jwb = $rekap['jawaban']->get($soal->id_soal);
                    $bobot = (float) ($soal->pivot->bobot ?? 0);
                  @endphp
                  @if($jwb)
                    <div style="border:1.5px solid #18181b; border-radius:8px; padding:12px; background:#fff;">
                      <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
                        <strong>Soal #{{ $idx + 1 }} · {{ \App\Support\EvaluasiHelper::labelTipeSoal($soal->tipe) }} (Bobot {{ $bobot }})</strong>
                        <span class="nb-badge {{ $jwb->skor === null ? 'nb-badge-warn' : 'nb-badge-ok' }}">
                          {{ $jwb->skor === null ? 'Belum Dinilai' : 'Skor: ' . number_format($jwb->skor, 1) . ' · ' . $jwb->penilaian }}
                        </span>
                      </div>
                      <div style="font-size:13px; color:#52525b; margin-bottom:4px;">{{ Str::limit($soal->pernyataan, 120) }}</div>
                      <div style="font-size:13px; background:#f4f4f5; padding:8px; border-radius:6px; border:1px solid #d4d4d8;">
                        <b>Jawaban Siswa:</b> {{ $jwb->pilihan_terpilih !== '' && $jwb->pilihan_terpilih !== null ? $jwb->pilihan_terpilih : '(Kosong)' }}
                      </div>

                      @if($soal->tipe === 'uraian' || $jwb->skor === null)
                        <form method="POST" action="{{ route('kuis.jawaban.nilai', [$kuis->id_kuis, $jwb->id_jawaban]) }}" class="grid grid-cols-1 md:grid-cols-12 gap-2 items-end mt-3">
                          @csrf
                          @method('PATCH')
                          <div class="nb-form-group md:col-span-3" style="margin-bottom:0;">
                            <label>Skor (0–{{ $bobot }})</label>
                            <input type="number" name="skor" step="0.5" min="0" max="{{ $bobot }}" value="{{ $jwb->skor ?? $bobot }}" required>
                          </div>
                          <div class="nb-form-group md:col-span-6" style="margin-bottom:0;">
                            <label>Catatan Penilaian</label>
                            <input type="text" name="penilaian" value="{{ $jwb->skor !== null ? $jwb->penilaian : 'Penjelasan sudah tepat' }}" placeholder="Komentar pengajar...">
                          </div>
                          <div class="md:col-span-3">
                            <button type="submit" class="nb-btn-black" style="width:100%; justify-content:center;">Simpan Nilai</button>
                          </div>
                        </form>
                      @endif
                    </div>
                  @endif
                @endforeach
              </div>
            </div>
          @endforeach

          @if(isset($belumMengerjakan) && $belumMengerjakan->isNotEmpty())
            <details style="border:2px solid #18181b; border-radius:10px; padding:14px 16px; background:#fef9c3; margin-top:16px;" open>
              <summary style="font-weight:900; font-size:14px; cursor:pointer;">
                Siswa Belum Mengerjakan ({{ $belumMengerjakan->count() }} siswa)
              </summary>
              <div style="margin-top:10px; display:flex; flex-wrap:wrap; gap:8px;">
                @foreach($belumMengerjakan as $sBelum)
                  <span style="display:inline-flex; align-items:center; gap:6px; padding:5px 10px; border:1.5px solid #18181b; border-radius:8px; background:#fff; font-size:13px; font-weight:700;">
                    {{ $sBelum->pengguna?->nama ?? 'Siswa' }}
                    <small style="color:#71717a;">({{ $sBelum->nis ?? '-' }})</small>
                  </span>
                @endforeach
              </div>
            </details>
          @endif
        @endif
      </div>

    </div>

    @include('pengumpulan._kalender')
  </div>
</div>
@endsection
