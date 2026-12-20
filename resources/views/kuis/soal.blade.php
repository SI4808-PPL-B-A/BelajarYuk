@extends('layouts.app')

@section('title', 'Kelola Soal Kuis · ' . $kuis->judul . ' · BelajarYuk')

@section('content')
<div class="space-y-6">
  <div class="flex flex-col lg:flex-row gap-6 items-start">
    <div class="flex-1 w-full min-w-0 space-y-6">

      {{-- Daftar Butir Soal Terlampir --}}
      <div class="nb-card">
        <div class="nb-header">
          <div>
            <span class="nb-chip">PBI-12 Kelola Butir Soal · PIC: Bayu Samudera</span>
            <h1 class="nb-title">{{ $kuis->judul }}</h1>
            <p class="nb-subtitle">
              Kelas <b>{{ $kuis->kelas?->nama ?? '-' }}</b> · Status: <b>{{ ucfirst($kuis->status) }}</b> · Total Bobot: <b>{{ $kuis->totalBobot() }} poin</b>
            </p>
          </div>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            @if($kuis->soal->isNotEmpty())
              <a href="{{ route('kuis.kerjakan', $kuis->id_kuis) }}" class="nb-btn-black">Pratinjau Kuis</a>
            @endif
            <a href="{{ route('kuis.index') }}" class="nb-btn-white">← Daftar Kuis</a>
            <a href="{{ route('kuis.hasil', $kuis->id_kuis) }}" class="nb-btn-white">Lihat Hasil Siswa</a>
          </div>
        </div>

        <div class="nb-table-wrap">
          <table class="nb-table">
            <thead>
              <tr>
                <th style="width:170px;">Urut &amp; Bobot</th>
                <th>Pernyataan Soal &amp; Kunci</th>
                <th style="width:130px;">Tipe</th>
                <th style="width:90px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse($kuis->soal as $soal)
                @php
                  $ekstrak = \App\Support\EvaluasiHelper::extractPilihanGanda($soal);
                  $kunci = $soal->kunci->first();
                @endphp
                <tr>
                  <td>
                    <form method="POST" action="{{ route('kuis.soal.update', [$kuis->id_kuis, $soal->id_soal]) }}" style="display:flex; flex-direction:column; gap:4px;">
                      @csrf
                      @method('PATCH')
                      <div style="display:flex; gap:4px; align-items:center;">
                        <label style="font-size:11px; font-weight:700; width:36px;">Urut</label>
                        <input type="number" name="urutan" min="1" value="{{ $soal->pivot->urutan }}" required style="width:62px; padding:3px 6px; font-size:12px; border:1.5px solid #18181b; border-radius:6px;">
                      </div>
                      <div style="display:flex; gap:4px; align-items:center;">
                        <label style="font-size:11px; font-weight:700; width:36px;">Bobot</label>
                        <input type="number" name="bobot" min="1" max="100" value="{{ $soal->pivot->bobot }}" required style="width:62px; padding:3px 6px; font-size:12px; border:1.5px solid #18181b; border-radius:6px;">
                      </div>
                      <button type="submit" class="nb-action" style="justify-content:center;">Simpan Bobot</button>
                    </form>
                  </td>
                  <td>
                    <div style="font-weight:700; white-space:pre-line;">{{ $ekstrak['teks'] }}</div>
                    @if(! empty($ekstrak['opsi']))
                      <div style="margin-top:6px; font-size:12px; color:#52525b; display:grid; gap:2px;">
                        @foreach($ekstrak['opsi'] as $huruf => $teksOpsi)
                          <div><b>{{ $huruf }}.</b> {{ $teksOpsi }}</div>
                        @endforeach
                      </div>
                    @endif
                    @if($kunci)
                      <div style="margin-top:6px; font-size:12px;">
                        <span class="nb-badge nb-badge-ok">Kunci: {{ $kunci->jawaban_benar }}</span>
                      </div>
                    @endif
                  </td>
                  <td><span class="nb-badge">{{ \App\Support\EvaluasiHelper::labelTipeSoal($soal->tipe) }}</span></td>
                  <td>
                    <form method="POST" action="{{ route('kuis.soal.detach', [$kuis->id_kuis, $soal->id_soal]) }}" onsubmit="return confirm('Lepas butir soal ini dari kuis?')">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="nb-action nb-action-danger">Lepas</button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" style="text-align:center; padding:24px; color:#71717a;">
                    Kuis ini belum memiliki butir soal. Pilih dari Bank Soal atau buat soal cepat di bawah.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      {{-- Pilih Dari Bank Soal (Kompatibel dengan PBI-09) --}}
      <div class="nb-card">
        <h2 class="nb-title" style="font-size:18px;">Pilih dari Bank Soal</h2>
        <p class="nb-subtitle" style="margin-bottom:14px;">Lampirkan soal aktif yang sudah tersedia pada Bank Soal beserta bobot nilainya.</p>

        <form method="GET" action="{{ route('kuis.soal.index', $kuis->id_kuis) }}" style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:14px; padding:10px; border:1.5px solid #18181b; border-radius:8px; background:#fafafa;">
          <input type="search" name="cari_soal" value="{{ $cariSoal ?? '' }}" placeholder="Cari pernyataan soal di bank soal…" style="flex:1; min-width:190px; padding:6px 10px; font-size:13px; border:1.5px solid #18181b; border-radius:6px; background:#fff;">
          <select name="tipe_soal" style="padding:6px 10px; font-size:13px; font-weight:700; border:1.5px solid #18181b; border-radius:6px; background:#fff;">
            <option value="">Semua Tipe</option>
            <option value="pilihan_ganda" {{ ($tipeSoal ?? '') === 'pilihan_ganda' ? 'selected' : '' }}>Pilihan Ganda</option>
            <option value="benar_salah" {{ ($tipeSoal ?? '') === 'benar_salah' ? 'selected' : '' }}>Benar / Salah</option>
            <option value="isian" {{ ($tipeSoal ?? '') === 'isian' ? 'selected' : '' }}>Isian Singkat</option>
            <option value="uraian" {{ ($tipeSoal ?? '') === 'uraian' ? 'selected' : '' }}>Uraian</option>
          </select>
          <button type="submit" class="nb-btn-black" style="padding:6px 14px; font-size:13px;">Filter</button>
          @if(($cariSoal ?? '') !== '' || ($tipeSoal ?? '') !== '')
            <a href="{{ route('kuis.soal.index', $kuis->id_kuis) }}" class="nb-btn-white" style="padding:6px 12px; font-size:13px;">Reset</a>
          @endif
        </form>

        @if($bankSoalTersedia->isEmpty())
          <div style="padding:14px; border:1.5px dashed #18181b; border-radius:8px; background:#fafafa; font-size:13px; color:#52525b;">
            Semua butir soal aktif di Bank Soal sudah terlampir atau Bank Soal masih kosong. Gunakan formulir <b>Tambah Butir Soal Cepat</b> di bawah ini.
          </div>
        @else
          <form method="POST" action="{{ route('kuis.soal.attach', $kuis->id_kuis) }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            @csrf
            <div class="nb-form-group md:col-span-7" style="margin-bottom:0;">
              <label for="attach_id_soal">Butir Soal *</label>
              <select id="attach_id_soal" name="id_soal" required>
                @foreach($bankSoalTersedia as $bs)
                  @php
                    $prefixBank = (isset($bs->id_bank_soal) && isset($namaBankMap[$bs->id_bank_soal]))
                      ? '[' . $namaBankMap[$bs->id_bank_soal] . '] '
                      : '';
                  @endphp
                  <option value="{{ $bs->id_soal }}">
                    {{ $prefixBank }}[{{ \App\Support\EvaluasiHelper::labelTipeSoal($bs->tipe) }}] {{ Str::limit(preg_replace('/\s+/', ' ', $bs->pernyataan), 75) }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="nb-form-group md:col-span-2" style="margin-bottom:0;">
              <label for="attach_bobot">Bobot *</label>
              <input type="number" id="attach_bobot" name="bobot" min="1" max="100" value="20" required>
            </div>
            <div class="nb-form-group md:col-span-1" style="margin-bottom:0;">
              <label for="attach_urutan">Urut</label>
              <input type="number" id="attach_urutan" name="urutan" min="1" placeholder="Auto">
            </div>
            <div class="md:col-span-2">
              <button type="submit" class="nb-btn-black" style="width:100%; justify-content:center;">+ Lampirkan</button>
            </div>
          </form>
        @endif
      </div>

      {{-- Tambah Butir Soal Cepat --}}
      <div class="nb-card">
        <h2 class="nb-title" style="font-size:18px;">Tambah Butir Soal Cepat ke Kuis</h2>
        <p class="nb-subtitle" style="margin-bottom:14px;">Buat butir soal baru beserta kunci jawabannya dan langsung pasang ke kuis ini.</p>

        <form method="POST" action="{{ route('kuis.soal.create', $kuis->id_kuis) }}">
          @csrf
          <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="nb-form-group">
              <label for="baru_id_mapel">Mata Pelajaran *</label>
              <select id="baru_id_mapel" name="id_mapel" required>
                @foreach($daftarMapel as $mpl)
                  <option value="{{ $mpl->id_mapel }}" {{ (int) ($kuis->kelas?->id_mapel ?? 0) === (int) $mpl->id_mapel ? 'selected' : '' }}>
                    {{ $mpl->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="nb-form-group">
              <label for="baru_tipe_soal">Tipe Soal *</label>
              <select id="baru_tipe_soal" name="tipe" onchange="toggleOpsiSoal(this.value)" required>
                <option value="pilihan_ganda">Pilihan Ganda (Otomatis)</option>
                <option value="benar_salah">Benar / Salah (Otomatis)</option>
                <option value="isian">Isian Singkat (Otomatis)</option>
                <option value="uraian">Uraian / Esai (Manual)</option>
              </select>
            </div>
            <div class="nb-form-group">
              <label for="baru_bobot_soal">Bobot Nilai *</label>
              <input type="number" id="baru_bobot_soal" name="bobot" min="1" max="100" value="25" required>
            </div>
          </div>

          <div class="nb-form-group">
            <label for="baru_pernyataan">Pertanyaan Soal *</label>
            <textarea id="baru_pernyataan" name="pernyataan" rows="3" placeholder="Tulis pertanyaan soal di sini..." required></textarea>
          </div>

          <div id="blokOpsiPg" class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-3">
            <div class="nb-form-group" style="margin-bottom:0;">
              <label for="baru_opsi_a">Opsi A</label>
              <input type="text" id="baru_opsi_a" name="opsi_a" placeholder="Pilihan A">
            </div>
            <div class="nb-form-group" style="margin-bottom:0;">
              <label for="baru_opsi_b">Opsi B</label>
              <input type="text" id="baru_opsi_b" name="opsi_b" placeholder="Pilihan B">
            </div>
            <div class="nb-form-group" style="margin-bottom:0;">
              <label for="baru_opsi_c">Opsi C</label>
              <input type="text" id="baru_opsi_c" name="opsi_c" placeholder="Pilihan C">
            </div>
            <div class="nb-form-group" style="margin-bottom:0;">
              <label for="baru_opsi_d">Opsi D</label>
              <input type="text" id="baru_opsi_d" name="opsi_d" placeholder="Pilihan D">
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="nb-form-group">
              <label for="baru_kunci">Kunci Jawaban <span id="labelKunciHint">(A/B/C/D atau Benar/Salah atau teks)</span></label>
              <input type="text" id="baru_kunci" name="jawaban_benar" placeholder="Contoh: A atau Benar atau 12">
            </div>
            <div class="nb-form-group">
              <label for="baru_pembahasan">Pembahasan (Opsional)</label>
              <input type="text" id="baru_pembahasan" name="pembahasan" placeholder="Penjelasan singkat jawaban benar...">
            </div>
          </div>

          <div style="display:flex; justify-content:flex-end; margin-top:8px;">
            <button type="submit" class="nb-btn-black">+ Simpan &amp; Pasang Soal</button>
          </div>
        </form>
      </div>

    </div>

    @include('pengumpulan._kalender')
  </div>
</div>

<script>
  function toggleOpsiSoal(tipe) {
    const blok = document.getElementById('blokOpsiPg');
    const hint = document.getElementById('labelKunciHint');
    if (blok) blok.style.display = tipe === 'pilihan_ganda' ? 'grid' : 'none';
    if (hint) {
      hint.textContent = tipe === 'pilihan_ganda'
        ? '(isi huruf A, B, C, atau D)'
        : (tipe === 'benar_salah' ? '(isi Benar atau Salah)' : (tipe === 'uraian' ? '(opsional rubrik uraian)' : '(isi teks jawaban tepat)'));
    }
  }
</script>
@endsection
