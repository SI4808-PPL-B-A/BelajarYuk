@extends('layouts.app')

@section('title', 'PBI-11 Pengumpulan Jawaban · BelajarYuk')

@section('content')
@php
  $isSiswa = ($peran ?? 'siswa') === 'siswa';
@endphp

<div class="space-y-6">
  <div class="flex flex-col lg:flex-row gap-6 items-start">
    <div class="flex-1 w-full min-w-0">
      <div class="nb-card">
        <div class="nb-header">
          <div>
            <span class="nb-chip">Modul Penugasan dan Evaluasi · Sprint 2 (PBI-11) · PIC: Bayu Samudera</span>
            <h1 class="nb-title">PBI-11 Pengumpulan Jawaban</h1>
            <p class="nb-subtitle">
              @if($isSiswa)
                Penanggung Jawab: <b>Bayu Samudera</b> · Kumpulkan jawaban tugas (berkas, tautan, atau ketikan), simpan draf, kirim revisi versi terbaru, atau tarik draf pengumpulan.
              @else
                Penanggung Jawab: <b>Bayu Samudera</b> · Pantau seluruh pengumpulan jawaban siswa lintas kelas 7A–12D beserta status ketepatan waktu dan riwayat revisi.
              @endif
            </p>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            @if($isSiswa)
              <a href="{{ route('siswa.dashboard') }}" class="nb-btn-white">← Dashboard Tugas</a>
            @else
              <a href="{{ route('pengajar.dashboard') }}" class="nb-btn-white">← Kelola Tugas</a>
            @endif
          </div>
        </div>

        {{-- Filter & Pencarian --}}
        <form method="GET" action="{{ route('pengumpulan.index') }}" class="nb-filter-box">
          <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="{{ $isSiswa ? 'Cari judul tugas atau kelas (7A–12D)…' : 'Cari nama siswa, NIS, atau judul tugas…' }}" class="nb-input" style="flex:1; min-width:200px;">

          <select name="kelas" class="nb-input" style="font-weight:700;">
            <option value="">Semua Kelas (7A–12D)</option>
            @foreach([7, 8, 9, 10, 11, 12] as $tk)
              <optgroup label="Kelas {{ $tk }} ({{ $tk <= 9 ? 'SMP' : 'SMA' }})">
                <option value="{{ $tk }}" {{ ($filterKelas ?? '') === (string) $tk ? 'selected' : '' }}>Semua Kelas {{ $tk }}</option>
                @foreach(['A', 'B', 'C', 'D'] as $hrf)
                  @php $valKls = $tk . $hrf; @endphp
                  <option value="{{ $valKls }}" {{ ($filterKelas ?? '') === $valKls ? 'selected' : '' }}>Kelas {{ $valKls }}</option>
                @endforeach
              </optgroup>
            @endforeach
          </select>

          @if(! $isSiswa && isset($daftarTugasOpsi))
            <select name="tugas" class="nb-input" style="font-weight:700; max-width:220px;">
              <option value="">Semua Tugas</option>
              @foreach($daftarTugasOpsi as $tOpsi)
                <option value="{{ $tOpsi->id_tugas }}" {{ (int) ($filterTugas ?? 0) === (int) $tOpsi->id_tugas ? 'selected' : '' }}>
                  {{ Str::limit($tOpsi->judul, 35) }} ({{ $tOpsi->kelas }})
                </option>
              @endforeach
            </select>
          @endif

          <select name="status" class="nb-input" style="font-weight:700;">
            <option value="">Semua Status</option>
            @if($isSiswa)
              <option value="belum" {{ ($filterStatus ?? '') === 'belum' ? 'selected' : '' }}>Belum Mengumpulkan</option>
            @endif
            <option value="draf" {{ ($filterStatus ?? '') === 'draf' ? 'selected' : '' }}>Draf</option>
            <option value="tepat_waktu" {{ ($filterStatus ?? '') === 'tepat_waktu' ? 'selected' : '' }}>Tepat Waktu</option>
            <option value="terlambat" {{ ($filterStatus ?? '') === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
            <option value="terkirim" {{ ($filterStatus ?? '') === 'terkirim' ? 'selected' : '' }}>Terkirim</option>
          </select>

          <button type="submit" class="nb-btn-black">Cari</button>
          @if(($q ?? '') !== '' || ($filterKelas ?? '') !== '' || ($filterStatus ?? '') !== '' || !empty($filterTugas))
            <a href="{{ route('pengumpulan.index') }}" class="nb-btn-white">Reset</a>
          @endif
        </form>

        @if($isSiswa)
          {{-- TAMPILAN SISWA --}}
          <div class="nb-table-wrap">
            <table class="nb-table">
              <thead>
                <tr>
                  <th>Tugas &amp; Metode</th>
                  <th>Kelas</th>
                  <th>Batas Waktu</th>
                  <th>Status &amp; Versi</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse($daftarTugas as $tugas)
                  @php
                    $kumpul = $pengumpulanAktif->get($tugas->id_tugas);
                    $metode = $tugas->metode_pengumpulan ?: 'berkas';
                    $labelMetode = \App\Support\EvaluasiHelper::labelMetode($metode);
                    $statusKumpul = $kumpul?->status;
                    $kelasBadge = match($statusKumpul) {
                      'tepat_waktu', 'terkirim' => 'nb-badge-ok',
                      'terlambat' => 'nb-badge-late',
                      'draf' => 'nb-badge-draft',
                      default => 'nb-badge-muted',
                    };
                    $riwayatTugas = ($riwayatSaya->get($tugas->id_tugas) ?? collect());
                  @endphp
                  <tr>
                    <td>
                      <strong>{{ $tugas->judul }}</strong>
                      <div style="margin-top:4px; display:flex; gap:6px; flex-wrap:wrap;">
                        <span class="nb-badge">{{ $labelMetode }}</span>
                        @if($tugas->status !== 'aktif')
                          <span class="nb-badge nb-badge-muted">Tugas Ditutup</span>
                        @endif
                      </div>
                      @if($kumpul?->catatan)
                        <div style="font-size:12px; color:#52525b; margin-top:4px;">Catatan: {{ Str::limit($kumpul->catatan, 60) }}</div>
                      @endif
                      @if($kumpul?->isi_teks)
                        <div style="font-size:12px; color:#18181b; margin-top:4px; background:#f4f4f5; padding:6px 8px; border-radius:6px; border:1px solid #d4d4d8;">
                          {{ Str::limit($kumpul->isi_teks, 90) }}
                        </div>
                      @endif
                    </td>
                    <td><strong>{{ $tugas->kelas }}</strong></td>
                    <td>
                      <div>{{ $tugas->batas_waktu ? $tugas->batas_waktu->translatedFormat('d M Y H.i') : '-' }}</div>
                      @if($kumpul?->waktu_kirim)
                        <div style="font-size:11px; color:#71717a; margin-top:2px;">Dikirim: {{ $kumpul->waktu_kirim->translatedFormat('d M Y H.i') }}</div>
                      @endif
                    </td>
                    <td>
                      <span class="nb-badge {{ $kelasBadge }}">
                        {{ \App\Support\EvaluasiHelper::labelStatusPengumpulan($statusKumpul) }}
                      </span>
                      @if($kumpul)
                        <div style="font-size:12px; font-weight:700; margin-top:4px;">
                          Versi {{ $kumpul->versi }}
                          @if($riwayatTugas->count() > 1)
                            <span style="color:#71717a; font-weight:500;">({{ $riwayatTugas->count() }} riwayat)</span>
                          @endif
                        </div>
                        @if($kumpul->nilai !== null)
                          <div style="margin-top:4px; display:flex; gap:4px; flex-wrap:wrap;">
                            <span class="nb-badge nb-badge-ok">Nilai: {{ $kumpul->nilai }}/100</span>
                            <span class="nb-badge nb-badge-muted">Terkunci (Sudah Dinilai)</span>
                          </div>
                        @endif
                      @endif
                    </td>
                    <td>
                      <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                        @if($tugas->status === 'aktif' && (! $kumpul || $kumpul->nilai === null))
                          @if(! $kumpul)
                            <button type="button" class="nb-btn-black"
                              onclick="bukaModalKumpul({{ $tugas->id_tugas }}, @js($tugas->judul), @js($metode), '', '', '', '', '{{ route('pengumpulan.store', $tugas->id_tugas) }}', 'POST')">
                              Kumpulkan
                            </button>
                          @else
                            <button type="button" class="nb-action"
                              onclick="bukaModalKumpul({{ $tugas->id_tugas }}, @js($tugas->judul), @js($metode), @js($kumpul->tautan ?? ''), @js($kumpul->isi_teks ?? ''), @js($kumpul->catatan ?? ''), @js($kumpul->resolvedFilePath() ? basename($kumpul->resolvedFilePath()) : ''), '{{ route('pengumpulan.update', $kumpul->id_pengumpulan) }}', 'PUT')">
                              {{ $kumpul->isDraf() ? 'Lanjutkan Draf' : 'Ubah / Revisi' }}
                            </button>
                          @endif
                        @endif

                        @if($kumpul && $kumpul->resolvedFilePath())
                          <a href="{{ route('pengumpulan.download', $kumpul->id_pengumpulan) }}" class="nb-action">Unduh</a>
                        @endif

                        @if($kumpul && $kumpul->tautan)
                          <a href="{{ $kumpul->tautan }}" target="_blank" rel="noopener noreferrer" class="nb-action">Buka Tautan</a>
                        @endif

                        @if($kumpul && $kumpul->isDraf() && $kumpul->nilai === null)
                          <form method="POST" action="{{ route('pengumpulan.destroy', $kumpul->id_pengumpulan) }}" style="display:inline;" onsubmit="return confirm('Tarik dan hapus draf pengumpulan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="nb-action nb-action-danger">Tarik Draf</button>
                          </form>
                        @endif
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" style="text-align:center; padding:28px; color:#71717a;">
                      Tidak ada tugas yang sesuai dengan filter saat ini.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        @else
          {{-- TAMPILAN PENGAJAR / ADMIN --}}
          <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
            <div style="border:2px solid #18181b; border-radius:10px; padding:10px 14px; background:#fff;">
              <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#71717a;">Total Entri</div>
              <div style="font-size:22px; font-weight:900; color:#18181b;">{{ $daftarPengumpulan->count() }}</div>
            </div>
            <div style="border:2px solid #166534; border-radius:10px; padding:10px 14px; background:#dcfce7;">
              <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#166534;">Tepat Waktu</div>
              <div style="font-size:22px; font-weight:900; color:#166534;">{{ $daftarPengumpulan->where('status', 'tepat_waktu')->count() }}</div>
            </div>
            <div style="border:2px solid #991b1b; border-radius:10px; padding:10px 14px; background:#fee2e2;">
              <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#991b1b;">Terlambat</div>
              <div style="font-size:22px; font-weight:900; color:#991b1b;">{{ $daftarPengumpulan->where('status', 'terlambat')->count() }}</div>
            </div>
            <div style="border:2px solid #075985; border-radius:10px; padding:10px 14px; background:#e0f2fe;">
              <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#075985;">Draf</div>
              <div style="font-size:22px; font-weight:900; color:#075985;">{{ $daftarPengumpulan->where('status', 'draf')->count() }}</div>
            </div>
          </div>

          <div class="nb-table-wrap">
            <table class="nb-table">
              <thead>
                <tr>
                  <th>Siswa</th>
                  <th>Tugas &amp; Kelas</th>
                  <th>Isi Jawaban</th>
                  <th>Versi &amp; Waktu Kirim</th>
                  <th>Status</th>
                  <th>Aksi</th>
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
                    <td>
                      <strong>{{ $item->tugas?->judul ?? '-' }}</strong>
                      <div style="font-size:12px; color:#71717a; margin-top:2px;">
                        Kelas {{ $item->tugas?->kelas ?? '-' }} · {{ \App\Support\EvaluasiHelper::labelMetode($item->tugas?->metode_pengumpulan) }}
                      </div>
                    </td>
                    <td>
                      @if($item->resolvedFilePath())
                        <a href="{{ route('pengumpulan.download', $item->id_pengumpulan) }}" class="nb-action">📎 Unduh Berkas</a>
                      @endif
                      @if($item->tautan)
                        <a href="{{ $item->tautan }}" target="_blank" rel="noopener noreferrer" class="nb-action">🔗 Buka Tautan</a>
                      @endif
                      @if($item->isi_teks)
                        <div style="font-size:12px; margin-top:4px; background:#f4f4f5; padding:6px 8px; border-radius:6px; border:1px solid #d4d4d8;">
                          {{ Str::limit($item->isi_teks, 80) }}
                        </div>
                      @endif
                      @if($item->catatan)
                        <div style="font-size:11px; color:#71717a; margin-top:3px;">Catatan: {{ Str::limit($item->catatan, 50) }}</div>
                      @endif
                    </td>
                    <td>
                      <strong>v{{ $item->versi }}</strong>
                      <div style="font-size:12px; color:#71717a;">
                        {{ $item->waktu_kirim ? $item->waktu_kirim->translatedFormat('d M Y H.i') : 'Belum dikirim' }}
                      </div>
                    </td>
                    <td>
                      <span class="nb-badge {{ $kelasBadge }}">{{ $item->labelStatus() }}</span>
                      @if($item->nilai !== null)
                        <div style="margin-top:4px;">
                          <span class="nb-badge nb-badge-ok">Nilai: {{ $item->nilai }}/100</span>
                        </div>
                      @endif
                    </td>
                    <td>
                      @if($item->tugas)
                        <a href="{{ route('tugas.pengumpulan.index', $item->tugas->id_tugas) }}" class="nb-action">Rekap Tugas</a>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="6" style="text-align:center; padding:28px; color:#71717a;">
                      Belum ada pengumpulan jawaban yang sesuai filter.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>

    @include('pengumpulan._kalender')
  </div>
</div>

@if($isSiswa)
  {{-- Modal Adaptif Kumpul / Ubah Jawaban --}}
  <div id="modalKumpulJawaban" class="nb-modal-overlay">
    <div class="nb-modal-box">
      <h3 class="nb-title" style="font-size:19px;" id="modalKumpulJudul">Kumpulkan Jawaban</h3>
      <p class="nb-subtitle" style="margin-bottom:16px;" id="modalKumpulSub"></p>

      <form id="formKumpulJawaban" method="POST" action="" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="_method" id="kumpulMethod" value="POST">

        <div class="nb-form-group" id="grupBerkas" style="display:none;">
          <label for="kumpulBerkas">Unggah Berkas Jawaban (PDF, Word, Excel, PPT, Gambar, ZIP)</label>
          <input type="file" id="kumpulBerkas" name="berkas" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.zip">
          <small style="display:block; font-size:11px; color:#52525b; margin-top:4px;">Ukuran maksimal berkas 10 MB. Pastikan nama file jelas sebelum dikirim.</small>
          <div id="infoBerkasLama" style="font-size:12px; color:#52525b; margin-top:4px;"></div>
        </div>

        <div class="nb-form-group" id="grupTautan" style="display:none;">
          <label for="kumpulTautan">Tautan Jawaban (URL Google Drive / Video / Repositori)</label>
          <input type="url" id="kumpulTautan" name="tautan" placeholder="https://drive.google.com/...">
        </div>

        <div class="nb-form-group" id="grupTeks" style="display:none;">
          <label for="kumpulTeks">Ketikan Jawaban Langsung</label>
          <textarea id="kumpulTeks" name="isi_teks" rows="5" placeholder="Tulis jawaban lengkap Anda di sini..."></textarea>
        </div>

        <div class="nb-form-group">
          <label for="kumpulCatatan">Catatan untuk Pengajar (Opsional)</label>
          <textarea id="kumpulCatatan" name="catatan" rows="2" placeholder="Tambahkan catatan singkat jika perlu..."></textarea>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:20px; flex-wrap:wrap;">
          <button type="button" class="nb-btn-white" onclick="tutupModalKumpul()">Batal</button>
          <button type="submit" name="aksi" value="draf" class="nb-btn-white">Simpan Draf</button>
          <button type="submit" name="aksi" value="kirim" class="nb-btn-black">Kirim Jawaban</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function bukaModalKumpul(idTugas, judul, metode, tautan, isiTeks, catatan, namaBerkasLama, actionUrl, method) {
      document.getElementById('formKumpulJawaban').action = actionUrl;
      document.getElementById('kumpulMethod').value = method;
      document.getElementById('modalKumpulJudul').textContent = (method === 'PUT' ? 'Ubah / Revisi Jawaban: ' : 'Kumpulkan Jawaban: ') + judul;

      const labelMetode = metode === 'tautan' ? 'Kirim Tautan' : (metode === 'ketikan' ? 'Ketikan Langsung' : 'Unggah Berkas');
      document.getElementById('modalKumpulSub').textContent = 'Metode yang diminta pengajar: ' + labelMetode;

      document.getElementById('grupBerkas').style.display = metode === 'berkas' ? 'block' : 'none';
      document.getElementById('grupTautan').style.display = metode === 'tautan' ? 'block' : 'none';
      document.getElementById('grupTeks').style.display = metode === 'ketikan' ? 'block' : 'none';

      document.getElementById('kumpulTautan').value = tautan || '';
      document.getElementById('kumpulTeks').value = isiTeks || '';
      document.getElementById('kumpulCatatan').value = catatan || '';
      document.getElementById('infoBerkasLama').textContent = namaBerkasLama ? ('Berkas saat ini: ' + namaBerkasLama + ' (unggah file baru untuk mengganti)') : '';

      document.getElementById('modalKumpulJawaban').classList.add('active');
    }

    function tutupModalKumpul() {
      document.getElementById('modalKumpulJawaban').classList.remove('active');
    }

    window.addEventListener('click', function (e) {
      const overlay = document.getElementById('modalKumpulJawaban');
      if (e.target === overlay) tutupModalKumpul();
    });

    @if(($tugasDipilihId ?? 0) > 0 && isset($daftarTugas))
      @php
        $tugasAuto = $daftarTugas->firstWhere('id_tugas', $tugasDipilihId);
        $kumpulAuto = $tugasAuto ? $pengumpulanAktif->get($tugasAuto->id_tugas) : null;
      @endphp
      @if($tugasAuto && $tugasAuto->status === 'aktif' && (! $kumpulAuto || $kumpulAuto->nilai === null))
        window.addEventListener('DOMContentLoaded', function () {
          bukaModalKumpul(
            {{ $tugasAuto->id_tugas }},
            @js($tugasAuto->judul),
            @js($tugasAuto->metode_pengumpulan ?: 'berkas'),
            @js($kumpulAuto?->tautan ?? ''),
            @js($kumpulAuto?->isi_teks ?? ''),
            @js($kumpulAuto?->catatan ?? ''),
            @js($kumpulAuto?->resolvedFilePath() ? basename($kumpulAuto->resolvedFilePath()) : ''),
            '{{ $kumpulAuto ? route('pengumpulan.update', $kumpulAuto->id_pengumpulan) : route('pengumpulan.store', $tugasAuto->id_tugas) }}',
            '{{ $kumpulAuto ? 'PUT' : 'POST' }}'
          );
        });
      @endif
    @endif
  </script>
@endif
@endsection
