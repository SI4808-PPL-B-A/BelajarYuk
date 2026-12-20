@extends('layouts.app')

@section('title', 'PBI-12 Kuis dan Ujian · BelajarYuk')

@section('content')
@php
  $isPengajar = in_array($peran ?? 'siswa', ['pengajar', 'admin'], true);
@endphp

<div class="space-y-6">
  <div class="flex flex-col lg:flex-row gap-6 items-start">
    <div class="flex-1 w-full min-w-0">
      <div class="nb-card">
        <div class="nb-header">
          <div>
            <span class="nb-chip">Modul Penugasan dan Evaluasi · Sprint 2 (PBI-12) · PIC: Bayu Samudera</span>
            <h1 class="nb-title">PBI-12 Kuis dan Ujian</h1>
            <p class="nb-subtitle">
              @if($isPengajar)
                Penanggung Jawab: <b>Bayu Samudera</b> · Buat kuis/ujian per kelas, atur jadwal, pilih butir soal &amp; bobot nilai, serta nilai jawaban uraian siswa.
              @else
                Penanggung Jawab: <b>Bayu Samudera</b> · Kerjakan kuis dan ujian sesuai jadwal kelas serta pantau skor otomatis dan penilaian pengajar.
              @endif
            </p>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            @if($isPengajar)
              <button type="button" class="nb-btn-black" onclick="document.getElementById('modalBuatKuis').classList.add('active')">
                + Buat Kuis
              </button>
            @endif
            <a href="{{ route('pengumpulan.index') }}" class="nb-btn-white">Pengumpulan (PBI-11)</a>
          </div>
        </div>

        {{-- Kartu Ringkasan KPI PBI-12 --}}
        @if(isset($ringkasan))
          <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
            <div style="border:2px solid #18181b; border-radius:10px; padding:10px 12px; background:#fff;">
              <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#71717a;">Total Kuis</div>
              <div style="font-size:22px; font-weight:900;">{{ $ringkasan['total'] ?? 0 }}</div>
            </div>
            <div style="border:2px solid #166534; border-radius:10px; padding:10px 12px; background:#dcfce7;">
              <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#166534;">Kuis Aktif</div>
              <div style="font-size:22px; font-weight:900; color:#166534;">{{ $ringkasan['aktif'] ?? 0 }}</div>
            </div>
            @if($isPengajar)
              <div style="border:2px solid #854d0e; border-radius:10px; padding:10px 12px; background:#fef9c3;">
                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#854d0e;">Draf</div>
                <div style="font-size:22px; font-weight:900; color:#854d0e;">{{ $ringkasan['draf'] ?? 0 }}</div>
              </div>
              <div style="border:2px solid #075985; border-radius:10px; padding:10px 12px; background:#e0f2fe;">
                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#075985;">Total Peserta</div>
                <div style="font-size:22px; font-weight:900; color:#075985;">{{ $ringkasan['total_peserta'] ?? 0 }}</div>
              </div>
            @else
              <div style="border:2px solid #075985; border-radius:10px; padding:10px 12px; background:#e0f2fe;">
                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#075985;">Sudah Dikerjakan</div>
                <div style="font-size:22px; font-weight:900; color:#075985;">{{ $ringkasan['sudah_dikerjakan'] ?? 0 }}</div>
              </div>
              <div style="border:2px solid #71717a; border-radius:10px; padding:10px 12px; background:#f4f4f5;">
                <div style="font-size:11px; font-weight:800; text-transform:uppercase; color:#52525b;">Belum Dikerjakan</div>
                <div style="font-size:22px; font-weight:900; color:#52525b;">{{ $ringkasan['belum_dikerjakan'] ?? 0 }}</div>
              </div>
            @endif
          </div>
        @endif

        {{-- Filter Kuis --}}
        <form method="GET" action="{{ route('kuis.index') }}" class="nb-filter-box">
          <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="Cari judul kuis atau nama kelas (mis. 8A, 10A)…" class="nb-input" style="flex:1; min-width:200px;">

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

          <select name="status" class="nb-input" style="font-weight:700;">
            <option value="">Semua Status</option>
            @if($isPengajar)
              <option value="draf" {{ ($filterStatus ?? '') === 'draf' ? 'selected' : '' }}>Draf</option>
            @endif
            <option value="aktif" {{ ($filterStatus ?? '') === 'aktif' ? 'selected' : '' }}>Aktif</option>
            <option value="selesai" {{ ($filterStatus ?? '') === 'selesai' ? 'selected' : '' }}>Selesai</option>
          </select>

          <button type="submit" class="nb-btn-black">Cari</button>
          @if(($q ?? '') !== '' || ($filterKelas ?? '') !== '' || ($filterStatus ?? '') !== '')
            <a href="{{ route('kuis.index') }}" class="nb-btn-white">Reset</a>
          @endif
        </form>

        <div class="nb-table-wrap">
          <table class="nb-table">
            <thead>
              <tr>
                <th>Judul Kuis &amp; Kelas</th>
                <th>Jadwal Mulai – Selesai</th>
                <th>Soal &amp; Bobot</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse($daftarKuis as $kuis)
                @php
                  $statusBadge = match($kuis->status) {
                    'aktif' => 'nb-badge-ok',
                    'selesai' => 'nb-badge-muted',
                    default => 'nb-badge-draft',
                  };
                  $totalBobot = $kuis->totalBobot();
                  $jumlahPeserta = $pesertaPerKuis[$kuis->id_kuis] ?? 0;
                  $infoSaya = $statusPengerjaanSaya->get($kuis->id_kuis);
                @endphp
                <tr>
                  <td>
                    <strong>{{ $kuis->judul }}</strong>
                    <div style="font-size:12px; color:#52525b; margin-top:3px;">
                      {{ $kuis->kelas?->nama ?? '-' }}
                      @if($kuis->kelas?->mataPelajaran)
                        · {{ $kuis->kelas->mataPelajaran->nama }}
                      @endif
                    </div>
                  </td>
                  <td>
                    <div style="font-size:12px;">
                      <b>Mulai:</b> {{ $kuis->mulai_pada ? $kuis->mulai_pada->translatedFormat('d M Y H.i') : 'Fleksibel' }}
                    </div>
                    <div style="font-size:12px; margin-top:2px;">
                      <b>Selesai:</b> {{ $kuis->selesai_pada ? $kuis->selesai_pada->translatedFormat('d M Y H.i') : 'Tanpa batas' }}
                    </div>
                  </td>
                  <td>
                    <strong>{{ $kuis->soal_count }} soal</strong> ({{ $totalBobot }} poin)
                    @if($isPengajar)
                      <div style="font-size:12px; color:#71717a; margin-top:2px;">{{ $jumlahPeserta }} peserta</div>
                    @endif
                  </td>
                  <td>
                    <span class="nb-badge {{ $statusBadge }}">{{ ucfirst($kuis->status) }}</span>
                    @if(! $isPengajar && $infoSaya)
                      <div style="font-size:11px; font-weight:800; color:#166534; margin-top:4px;">
                        Skor: {{ number_format($infoSaya['totalSkor'], 0) }} / {{ $totalBobot }}
                        @if($infoSaya['menunggu'])
                          <span style="color:#854d0e;">(+Uraian)</span>
                        @endif
                      </div>
                    @endif
                  </td>
                  <td>
                    <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                      @if($isPengajar)
                        <a href="{{ route('kuis.soal.index', $kuis->id_kuis) }}" class="nb-btn-black" style="padding:5px 10px; font-size:12px;">
                          Kelola Soal
                        </a>
                        <a href="{{ route('kuis.hasil', $kuis->id_kuis) }}" class="nb-action">
                          Hasil &amp; Nilai
                        </a>
                        <button type="button" class="nb-action"
                          onclick="bukaModalEditKuis({{ $kuis->id_kuis }}, @js($kuis->judul), {{ (int) $kuis->id_kelas }}, @js($kuis->mulai_pada?->format('Y-m-d\TH:i') ?? ''), @js($kuis->selesai_pada?->format('Y-m-d\TH:i') ?? ''), @js($kuis->status))">
                          Ubah
                        </button>
                        <button type="button" class="nb-action"
                          onclick="bukaModalDuplikatKuis({{ $kuis->id_kuis }}, @js($kuis->judul), {{ (int) $kuis->id_kelas }})">
                          Duplikat
                        </button>
                        @if($kuis->status !== 'aktif')
                          <form method="POST" action="{{ route('kuis.status', $kuis->id_kuis) }}" style="display:inline;">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="aktif">
                            <button type="submit" class="nb-action">Aktifkan</button>
                          </form>
                        @else
                          <form method="POST" action="{{ route('kuis.status', $kuis->id_kuis) }}" style="display:inline;">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="selesai">
                            <button type="submit" class="nb-action">Selesaikan</button>
                          </form>
                        @endif
                        <form method="POST" action="{{ route('kuis.destroy', $kuis->id_kuis) }}" style="display:inline;" onsubmit="return confirm('Hapus kuis ini? Bila aktif dan sudah ada jawaban siswa, status akan diubah menjadi Selesai.')">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="nb-action nb-action-danger">Hapus</button>
                        </form>
                      @else
                        @if($infoSaya)
                          <a href="{{ route('kuis.hasil', $kuis->id_kuis) }}" class="nb-btn-black" style="padding:5px 10px; font-size:12px;">
                            Lihat Hasil
                          </a>
                        @elseif($kuis->sedangBerlangsung() && $kuis->soal_count > 0)
                          <a href="{{ route('kuis.kerjakan', $kuis->id_kuis) }}" class="nb-btn-black" style="padding:5px 10px; font-size:12px;">
                            Kerjakan Kuis
                          </a>
                        @elseif($kuis->soal_count === 0)
                          <span class="nb-badge nb-badge-muted">Soal belum tersedia</span>
                        @else
                          <span class="nb-badge nb-badge-muted">Di luar jadwal</span>
                        @endif
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" style="text-align:center; padding:28px; color:#71717a;">
                    Belum ada kuis yang sesuai filter saat ini.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    @include('pengumpulan._kalender')
  </div>
</div>

@if($isPengajar)
  {{-- Modal Buat Kuis --}}
  <div id="modalBuatKuis" class="nb-modal-overlay">
    <div class="nb-modal-box">
      <h3 class="nb-title" style="font-size:19px;">Buat Kuis / Ujian Baru</h3>
      <p class="nb-subtitle" style="margin-bottom:16px;">Setelah disimpan, Anda dapat langsung memilih atau menambahkan butir soal.</p>

      <form method="POST" action="{{ route('kuis.store') }}">
        @csrf
        <div class="nb-form-group">
          <label for="buat_judul_kuis">Judul Kuis / Ujian *</label>
          <input type="text" id="buat_judul_kuis" name="judul" placeholder="Contoh: Kuis Harian Bab 1 Aljabar" required>
        </div>
        <div class="nb-form-group">
          <label for="buat_id_kelas">Kelas Tujuan *</label>
          <select id="buat_id_kelas" name="id_kelas" required>
            @foreach($daftarKelas as $kls)
              <option value="{{ $kls->id_kelas }}">{{ $kls->nama }} ({{ $kls->mataPelajaran?->nama ?? '-' }})</option>
            @endforeach
          </select>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div class="nb-form-group">
            <label for="buat_mulai_pada">Jadwal Mulai</label>
            <input type="datetime-local" id="buat_mulai_pada" name="mulai_pada" value="{{ now()->format('Y-m-d\TH:i') }}">
          </div>
          <div class="nb-form-group">
            <label for="buat_selesai_pada">Jadwal Selesai</label>
            <input type="datetime-local" id="buat_selesai_pada" name="selesai_pada" value="{{ now()->addDays(2)->format('Y-m-d\TH:i') }}">
          </div>
        </div>
        <div class="nb-form-group">
          <label for="buat_status_kuis">Status Publikasi *</label>
          <select id="buat_status_kuis" name="status" required>
            <option value="aktif">Aktif (Langsung tayang sesuai jadwal)</option>
            <option value="draf">Draf (Disimpan sebelum tayang)</option>
            <option value="selesai">Selesai</option>
          </select>
        </div>
        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:18px;">
          <button type="button" class="nb-btn-white" onclick="document.getElementById('modalBuatKuis').classList.remove('active')">Batal</button>
          <button type="submit" class="nb-btn-black">Simpan &amp; Kelola Soal</button>
        </div>
      </form>
    </div>
  </div>

  {{-- Modal Ubah Kuis --}}
  <div id="modalEditKuis" class="nb-modal-overlay">
    <div class="nb-modal-box">
      <h3 class="nb-title" style="font-size:19px;">Ubah Jadwal &amp; Info Kuis</h3>
      <form id="formEditKuis" method="POST" action="">
        @csrf
        @method('PUT')
        <div class="nb-form-group">
          <label for="edit_judul_kuis">Judul Kuis / Ujian *</label>
          <input type="text" id="edit_judul_kuis" name="judul" required>
        </div>
        <div class="nb-form-group">
          <label for="edit_id_kelas">Kelas Tujuan *</label>
          <select id="edit_id_kelas" name="id_kelas" required>
            @foreach($daftarKelas as $kls)
              <option value="{{ $kls->id_kelas }}">{{ $kls->nama }} ({{ $kls->mataPelajaran?->nama ?? '-' }})</option>
            @endforeach
          </select>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div class="nb-form-group">
            <label for="edit_mulai_pada">Jadwal Mulai</label>
            <input type="datetime-local" id="edit_mulai_pada" name="mulai_pada">
          </div>
          <div class="nb-form-group">
            <label for="edit_selesai_pada">Jadwal Selesai</label>
            <input type="datetime-local" id="edit_selesai_pada" name="selesai_pada">
          </div>
        </div>
        <div class="nb-form-group">
          <label for="edit_status_kuis">Status *</label>
          <select id="edit_status_kuis" name="status" required>
            <option value="draf">Draf</option>
            <option value="aktif">Aktif</option>
            <option value="selesai">Selesai</option>
          </select>
        </div>
        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:18px;">
          <button type="button" class="nb-btn-white" onclick="document.getElementById('modalEditKuis').classList.remove('active')">Batal</button>
          <button type="submit" class="nb-btn-black">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  {{-- Modal Duplikat Kuis --}}
  <div id="modalDuplikatKuis" class="nb-modal-overlay">
    <div class="nb-modal-box">
      <h3 class="nb-title" style="font-size:19px;">Duplikat Paket Kuis</h3>
      <p class="nb-subtitle" style="margin-bottom:14px;">Salin seluruh butir soal &amp; bobot kuis ini ke kelas lain sebagai Draf.</p>
      <form id="formDuplikatKuis" method="POST" action="">
        @csrf
        <div class="nb-form-group">
          <label for="dup_judul_kuis">Judul Kuis Baru *</label>
          <input type="text" id="dup_judul_kuis" name="judul" required>
        </div>
        <div class="nb-form-group">
          <label for="dup_id_kelas">Kelas Tujuan *</label>
          <select id="dup_id_kelas" name="id_kelas" required>
            @foreach($daftarKelas as $kls)
              <option value="{{ $kls->id_kelas }}">{{ $kls->nama }} ({{ $kls->mataPelajaran?->nama ?? '-' }})</option>
            @endforeach
          </select>
        </div>
        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:18px;">
          <button type="button" class="nb-btn-white" onclick="document.getElementById('modalDuplikatKuis').classList.remove('active')">Batal</button>
          <button type="submit" class="nb-btn-black">Duplikat Kuis</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function bukaModalEditKuis(id, judul, idKelas, mulai, selesai, status) {
      document.getElementById('formEditKuis').action = '/kuis/' + id;
      document.getElementById('edit_judul_kuis').value = judul;
      document.getElementById('edit_id_kelas').value = idKelas;
      document.getElementById('edit_mulai_pada').value = mulai || '';
      document.getElementById('edit_selesai_pada').value = selesai || '';
      document.getElementById('edit_status_kuis').value = status;
      document.getElementById('modalEditKuis').classList.add('active');
    }

    function bukaModalDuplikatKuis(id, judul, idKelas) {
      document.getElementById('formDuplikatKuis').action = '/kuis/' + id + '/duplikat';
      document.getElementById('dup_judul_kuis').value = judul + ' (Salinan)';
      document.getElementById('dup_id_kelas').value = idKelas;
      document.getElementById('modalDuplikatKuis').classList.add('active');
    }

    window.addEventListener('click', function (e) {
      if (e.target.classList.contains('nb-modal-overlay')) {
        e.target.classList.remove('active');
      }
    });
  </script>
@endif
@endsection
