<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Lembar Soal - {{ $bankSoal->nama }}</title>
  <style>
    @page { size: A4; margin: 18mm 16mm; }
    * { box-sizing: border-box; }
    body { font-family: "Times New Roman", Georgia, serif; color: #000; font-size: 12pt; line-height: 1.5; margin: 0; background: #f4f4f5; }
    .toolbar { position: sticky; top: 0; z-index: 10; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 20px; background: #fff; border-bottom: 2px solid #111; font-family: system-ui, "Segoe UI", sans-serif; font-size: 14px; }
    .toolbar button, .toolbar a { font: inherit; font-weight: 800; padding: 8px 16px; border: 2px solid #111; border-radius: 8px; background: #111; color: #fff; cursor: pointer; text-decoration: none; }
    .toolbar a { background: #fff; color: #111; }
    .toolbar .info { color: #52525b; font-weight: 600; }
    .halaman { width: 210mm; max-width: 100%; margin: 16px auto; padding: 18mm 16mm; background: #fff; border: 1px solid #d4d4d8; }
    .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 14px; }
    .kop h1 { font-size: 16pt; margin: 0 0 2px; text-transform: uppercase; letter-spacing: .5px; }
    .kop .sub { font-size: 11pt; }
    .identitas { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 24px; margin-bottom: 14px; font-size: 11pt; }
    .identitas .garis { border-bottom: 1px solid #000; min-height: 20px; }
    .petunjuk { border: 1px solid #000; padding: 6px 10px; margin-bottom: 16px; font-size: 10.5pt; }
    .soal { margin-bottom: 14px; page-break-inside: avoid; break-inside: avoid; }
    .soal-baris { display: flex; gap: 8px; }
    .soal-no { min-width: 26px; font-weight: bold; }
    .soal-isi { flex: 1; white-space: pre-line; }
    .bobot { font-size: 10pt; color: #333; white-space: nowrap; }
    .opsi { margin: 4px 0 0 34px; }
    .opsi div { margin-bottom: 2px; }
    .isian { margin: 8px 0 0 34px; }
    .isian .garis { border-bottom: 1px dotted #000; height: 22px; }
    .esai-garis { margin: 6px 0 0 34px; }
    .esai-garis div { border-bottom: 1px dotted #000; height: 26px; }
    .kosong { text-align: center; padding: 30px; border: 1px dashed #000; }
    @media print {
      body { background: #fff; }
      .toolbar { display: none; }
      .halaman { width: auto; margin: 0; padding: 0; border: 0; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <span class="info">Pratinjau lembar soal. Di dialog cetak, pilih <b>Save as PDF</b> untuk menyimpan PDF atau pilih printer untuk mencetak.</span>
    <span style="display:flex; gap:8px;">
      <a href="{{ route('pengajar.soal.index') }}">Kembali</a>
      <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </span>
  </div>

  <div class="halaman">
    <div class="kop">
      <h1>Lembar Soal</h1>
      <div class="sub">
        {{ $bankSoal->nama }} &middot; {{ $namaMapel }} &middot; Jenjang {{ $bankSoal->jenjang }}
        &middot; Tingkat {{ $tingkatKesulitan[$bankSoal->tingkat_kesulitan] ?? ucfirst($bankSoal->tingkat_kesulitan) }}
      </div>
    </div>

    <div class="identitas">
      <div>Nama : <span class="garis" style="display:inline-block; width:70%;"></span></div>
      <div>Hari / Tanggal : <span class="garis" style="display:inline-block; width:55%;"></span></div>
      <div>Kelas : <span class="garis" style="display:inline-block; width:70%;"></span></div>
      <div>Nilai : <span class="garis" style="display:inline-block; width:70%;"></span></div>
    </div>

    <div class="petunjuk">
      <b>Petunjuk:</b> Bacalah setiap soal dengan teliti. Jumlah soal: {{ $daftarSoal->count() }}.
      Total bobot: {{ $totalBobot }}.
    </div>

    @forelse($daftarSoal as $i => $s)
      <div class="soal">
        <div class="soal-baris">
          <div class="soal-no">{{ $i + 1 }}.</div>
          <div class="soal-isi">{{ $s->pernyataan }}</div>
          <div class="bobot">[{{ $s->bobot ?? 10 }}]</div>
        </div>

        @if($s->tipe === 'pilihan_ganda')
          <div class="opsi">
            @foreach(['A' => $s->opsi_a, 'B' => $s->opsi_b, 'C' => $s->opsi_c, 'D' => $s->opsi_d] as $huruf => $isi)
              <div>{{ $huruf }}. {{ $isi }}</div>
            @endforeach
          </div>
        @elseif($s->tipe === 'benar_salah')
          <div class="opsi">
            <div>Jawaban: &nbsp; Benar &nbsp; / &nbsp; Salah <span style="font-size:10pt;">(lingkari salah satu)</span></div>
          </div>
        @elseif($s->tipe === 'isian')
          <div class="isian"><div class="garis"></div></div>
        @else
          <div class="esai-garis">
            <div></div><div></div><div></div><div></div>
          </div>
        @endif
      </div>
    @empty
      <div class="kosong">Belum ada soal aktif pada bank soal ini.</div>
    @endforelse
  </div>
</body>
</html>
