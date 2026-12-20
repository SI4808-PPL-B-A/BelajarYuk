@extends(view()->exists('layouts.app') ? 'layouts.app' : 'pengajar.konten._dasar')

@section('title', $materi->judul . ' · Materi Belajar - BelajarYuk')

@section('content')
<style>
  .pbi-card { border: 2px solid #18181b; border-radius: 12px; padding: 20px 24px; background: #fff; box-shadow: 4px 4px 0px #18181b; }
  .card-title { font-size: 22px; font-weight: 900; color: #18181b; margin-bottom: 4px; letter-spacing: -0.3px; }
  .btn-black { background: #18181b; color: #fff; border: 2px solid #18181b; border-radius: 8px; padding: 8px 16px; font-size: 13.5px; font-weight: 800; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; transition: transform 0.1s, box-shadow 0.1s; box-shadow: 2px 2px 0px #18181b; }
  .btn-black:hover { transform: translate(-1px, -1px); box-shadow: 3px 3px 0px #18181b; }
  .btn-secondary { background: #fff; color: #18181b; border: 1.5px solid #18181b; border-radius: 8px; padding: 8px 14px; font-weight: 800; font-size: 13.5px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
  .btn-secondary:hover { background: #f4f4f5; }
  .badge { display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 12px; font-weight: 800; border: 1.5px solid #18181b; background: #f4f4f5; color: #18181b; }
  .meta-pills { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
  .actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }

  .pdf-toolbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; padding: 12px 16px; background: #f4f4f5; border: 2px solid #18181b; border-radius: 10px; margin-bottom: 14px; }
  .pdf-stage { background: #52525b; border: 2px solid #18181b; border-radius: 10px; padding: 20px 12px; max-height: 78vh; overflow-y: auto; display: flex; flex-direction: column; align-items: center; gap: 16px; }
  .pdf-canvas-page { background: #fff; box-shadow: 0 4px 14px rgba(0,0,0,0.35); max-width: 100%; height: auto !important; display: block; }

  .video-frame-wrap { position: relative; width: 100%; padding-top: 56.25%; border: 2px solid #18181b; border-radius: 10px; overflow: hidden; background: #000; }
  .video-frame-wrap iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }

  .modul-bacaan { font-size: 15.5px; line-height: 1.8; color: #18181b; white-space: pre-line; padding: 8px 4px; }

  @media print {
    .topbar, .sidebar, .no-print { display: none !important; }
    .isi { padding: 0 !important; }
    .pbi-card { border: 0 !important; box-shadow: none !important; padding: 0 !important; }
    body { background: #fff !important; }
  }
</style>

<div class="space-y-6">
  <!-- Header Informasi Materi -->
  <div class="pbi-card">
    <div style="display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:14px; padding-bottom:14px; border-bottom:2px solid #18181b;">
      <div>
        <span style="display:inline-block; padding:2px 9px; font-size:11px; font-weight:800; text-transform:uppercase; background:#18181b; color:#fff; border-radius:6px;">
          Modul Konten Pembelajaran · PBI-07 Materi Belajar · Mode {{ ucfirst($peranKonten) }}
        </span>
        <h1 class="card-title" style="margin-top:6px;">{{ $materi->judul }}</h1>
        <div class="meta-pills">
          <span class="badge" style="background:#18181b; color:#fff;">{{ $namaMapel }}</span>
          @if($materi->topik?->bab)
            <span class="badge">Bab {{ $materi->topik->bab->urutan }}: {{ $materi->topik->bab->judul }}</span>
          @endif
          @if($materi->topik)
            <span class="badge">Topik {{ $materi->topik->urutan }}: {{ $materi->topik->judul }}</span>
          @endif
          <span class="badge">Tipe: {{ strtoupper($materi->tipe) }}</span>
        </div>
      </div>

      <div class="actions no-print">
        <a href="{{ route($prefixRute . '.index') }}" class="btn-secondary">&larr; Daftar Materi</a>
        @if($peranKonten === 'pengajar')
          <a href="{{ route('pengajar.konten.materi.edit', $materi) }}" class="btn-secondary">Ubah Materi</a>
        @endif
        @if($materi->tipe === 'pdf' && $materi->path_berkas)
          <a href="{{ route($prefixRute . '.materi.berkas', ['materi' => $materi, 'unduh' => 1]) }}" class="btn-black">
            Unduh PDF
          </a>
        @elseif($materi->tipe === 'teks')
          <button type="button" onclick="window.print()" class="btn-black">Cetak Modul Bacaan</button>
        @elseif($materi->tipe === 'video' && $materi->tautan)
          <a href="{{ $materi->tautan }}" target="_blank" rel="noopener" class="btn-black">Buka Tautan Asli</a>
        @endif
      </div>
    </div>

    <!-- Konten Pembaca Sesuai Tipe Materi -->
    <div style="margin-top: 18px;">
      @if($materi->tipe === 'pdf')
        @if($materi->path_berkas)
          <div class="pdf-toolbar no-print">
            <div style="font-size: 13.5px; font-weight: 800; color: #18181b;" id="pdfStatusText">
              Memuat dokumen PDF di dalam halaman...
            </div>
            <div class="actions">
              <button type="button" class="btn-secondary" onclick="ubahZoomPdf(-0.2)">Zoom &minus;</button>
              <span class="badge" id="pdfZoomLabel">120%</span>
              <button type="button" class="btn-secondary" onclick="ubahZoomPdf(0.2)">Zoom +</button>
            </div>
          </div>

          <div id="pdfStage" class="pdf-stage"></div>
        @else
          <div style="padding: 24px; text-align: center; color: #71717a;">Berkas PDF belum tersedia pada materi ini.</div>
        @endif

      @elseif($materi->tipe === 'video')
        @if($youtubeEmbedUrl)
          <div class="video-frame-wrap">
            <iframe src="{{ $youtubeEmbedUrl }}" title="{{ $materi->judul }}"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen></iframe>
          </div>
        @elseif($materi->tautan && preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $materi->tautan))
          <video controls style="width:100%; border:2px solid #18181b; border-radius:10px; background:#000;">
            <source src="{{ $materi->tautan }}">
          </video>
        @else
          <div style="padding: 24px; border: 2px dashed #18181b; border-radius: 10px; text-align: center; background: #fafafa;">
            <p style="font-weight: 700; margin-bottom: 12px;">Materi video ini menggunakan tautan eksternal:</p>
            <a href="{{ $materi->tautan }}" target="_blank" rel="noopener" class="btn-black">Tonton Video</a>
          </div>
        @endif

      @else
        <article class="modul-bacaan">{{ $materi->isi_teks ?: 'Belum ada isi teks pada materi ini.' }}</article>
      @endif
    </div>
  </div>
</div>

@if($materi->tipe === 'pdf' && $materi->path_berkas)
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
  const pdfRawUrl = @json(route($prefixRute . '.materi.berkas', ['materi' => $materi, 'mode' => 'raw']));
  const pdfInlineUrl = @json(route($prefixRute . '.materi.berkas', ['materi' => $materi]));
  let pdfDocInstance = null;
  let currentScale = 1.2;

  async function renderSemuaHalamanPdf() {
    const stage = document.getElementById('pdfStage');
    const statusEl = document.getElementById('pdfStatusText');
    document.getElementById('pdfZoomLabel').textContent = Math.round(currentScale * 100) + '%';

    if (!pdfDocInstance) return;
    stage.innerHTML = '';
    statusEl.textContent = 'Menampilkan ' + pdfDocInstance.numPages + ' halaman PDF';

    for (let num = 1; num <= pdfDocInstance.numPages; num++) {
      const page = await pdfDocInstance.getPage(num);
      const viewport = page.getViewport({ scale: currentScale });
      const canvas = document.createElement('canvas');
      canvas.className = 'pdf-canvas-page';
      canvas.width = viewport.width;
      canvas.height = viewport.height;
      stage.appendChild(canvas);
      await page.render({ canvasContext: canvas.getContext('2d'), viewport: viewport }).promise;
    }
  }

  function ubahZoomPdf(delta) {
    currentScale = Math.min(2.4, Math.max(0.6, +(currentScale + delta).toFixed(2)));
    renderSemuaHalamanPdf();
  }

  (async function muatPdfAntiAutoDownload() {
    const stage = document.getElementById('pdfStage');
    const statusEl = document.getElementById('pdfStatusText');
    try {
      if (!window.pdfjsLib) throw new Error('PDF.js tidak termuat');
      window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

      const resp = await fetch(pdfRawUrl, { credentials: 'same-origin' });
      if (!resp.ok) throw new Error('Gagal memuat berkas (' + resp.status + ')');
      const buffer = await resp.arrayBuffer();

      pdfDocInstance = await window.pdfjsLib.getDocument({ data: buffer }).promise;
      await renderSemuaHalamanPdf();
    } catch (err) {
      statusEl.textContent = 'Penampil PDF standar browser';
      stage.innerHTML = '<object data="' + pdfInlineUrl + '" type="application/pdf" style="width:100%; height:72vh; background:#fff; border-radius:6px;"><p style="color:#fff; padding:20px;">Browser tidak dapat menampilkan pratinjau langsung. Gunakan tombol <b>Unduh PDF</b> di kanan atas.</p></object>';
    }
  })();
</script>
@endif
@endsection
