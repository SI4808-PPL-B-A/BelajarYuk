@extends(view()->exists('layouts.app') ? 'layouts.app' : 'pengajar.konten._dasar')

@section('title', $materi->judul . ' · Materi Belajar - BelajarYuk')

@section('content')
<style>
  .pdf-toolbar {
    display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
    gap: 10px; padding: 12px 16px; background: #FAFAFA;
    border: 1px solid #E4E4E7; border-radius: 10px; margin-bottom: 14px;
  }
  .pdf-stage {
    background: #52525B; border: 1px solid #E4E4E7; border-radius: 10px;
    padding: 20px 12px; max-height: 78vh; overflow-y: auto;
    display: flex; flex-direction: column; align-items: center; gap: 16px;
  }
  .pdf-canvas-page { background: #fff; box-shadow: 0 4px 14px rgba(0,0,0,0.28); max-width: 100%; height: auto !important; display: block; }
  .video-frame-wrap { position: relative; width: 100%; padding-top: 56.25%; border: 1px solid #E4E4E7; border-radius: 10px; overflow: hidden; background: #000; }
  .video-frame-wrap iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
  .modul-bacaan { font-size: 15px; line-height: 1.75; color: #09090B; white-space: pre-line; max-width: 68ch; }
  .kurikulum-item {
    display: flex; align-items: center; justify-content: space-between; gap: 10px;
    padding: 11px 13px; border-radius: 8px; border: 1px solid #E4E4E7;
    background: #FFFFFF; color: #52525B; font-size: 13.5px; text-decoration: none;
    transition: background 150ms ease-out, border-color 150ms ease-out;
  }
  .kurikulum-item:hover { background: #F4F4F5; color: #09090B; }
  .kurikulum-item.aktif { border: 2px solid #18181B; background: #F4F4F5; color: #09090B; font-weight: 600; }
  @media print {
    .topbar, .sidebar, .no-print, #curriculum-panel { display: none !important; }
    .isi { padding: 0 !important; }
    .panel { border: 0 !important; padding: 0 !important; }
    body { background: #fff !important; }
  }
</style>

@php
  $babAktif = $materi->topik?->bab;
  $topikSaudara = $babAktif
    ? $babAktif->topik()->with('materi')->orderBy('urutan')->get()
    : collect();
@endphp

<div class="space-y-6">
  {{-- Breadcrumb & Header (Screen 6: Materi Pembelajaran Stitch) --}}
  <section class="stitch-hero no-print" style="margin-bottom:0;">
    <div>
      <div style="font-size:12.5px; color:var(--muted); margin-bottom:4px;">
        {{ $namaMapel }}
        @if($babAktif) · Bab {{ $babAktif->urutan }}: {{ $babAktif->judul }} @endif
        @if($materi->topik) · Topik {{ $materi->topik->urutan }} @endif
      </div>
      <h1 style="font-size:26px;">{{ $materi->judul }}</h1>
    </div>
    <div class="stitch-hero-aksi">
      <button type="button" id="focus-mode-btn" class="tombol" onclick="toggleModeFokus()">
        <i data-lucide="maximize-2" style="width:15px;height:15px;" aria-hidden="true"></i>
        <span>Mode Fokus</span>
      </button>
      <a href="{{ route($prefixRute . '.index') }}" class="tombol">&larr; Daftar Materi</a>
      @if($peranKonten === 'pengajar')
        <a href="{{ route('pengajar.konten.materi.edit', $materi) }}" class="tombol">Ubah</a>
      @endif
      @if($materi->tipe === 'pdf' && $materi->path_berkas)
        <a href="{{ route($prefixRute . '.materi.berkas', ['materi' => $materi, 'unduh' => 1]) }}" class="tombol tombol-utama">
          <i data-lucide="download" style="width:15px;height:15px;" aria-hidden="true"></i>
          <span>Unduh PDF</span>
        </a>
      @elseif($materi->tipe === 'teks')
        <button type="button" onclick="window.print()" class="tombol tombol-utama">
          <i data-lucide="printer" style="width:15px;height:15px;" aria-hidden="true"></i>
          <span>Cetak Modul</span>
        </button>
      @elseif($materi->tipe === 'video' && $materi->tautan)
        <a href="{{ $materi->tautan }}" target="_blank" rel="noopener" class="tombol tombol-utama">Tonton Asli</a>
      @endif
    </div>
  </section>

  {{-- Split Course Player (70% Reader + 30% Daftar Bab & Topik) --}}
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <section id="reader-area" class="lg:col-span-8 panel" style="margin-bottom:0;">
      <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; padding-bottom:14px; border-bottom:1px solid var(--garis); margin-bottom:20px;">
        <span class="stitch-pil stitch-pil-gelap">{{ strtoupper($materi->tipe) }}</span>
        <span class="stitch-pil">{{ $namaMapel }}</span>
        <span style="font-size:12.5px; color:var(--muted);">Mode {{ ucfirst($peranKonten) }}</span>
      </div>

      @if($materi->tipe === 'pdf')
        @if($materi->path_berkas)
          <div class="pdf-toolbar no-print">
            <div style="font-size:13.5px; font-weight:600; color:var(--ink);" id="pdfStatusText">
              Memuat dokumen PDF di dalam halaman...
            </div>
            <div style="display:flex; align-items:center; gap:8px;">
              <button type="button" class="tombol tombol-kecil" onclick="ubahZoomPdf(-0.2)">&minus;</button>
              <span class="stitch-pil mono" id="pdfZoomLabel">120%</span>
              <button type="button" class="tombol tombol-kecil" onclick="ubahZoomPdf(0.2)">+</button>
            </div>
          </div>
          <div id="pdfStage" class="pdf-stage"></div>
        @else
          <div style="padding:32px; text-align:center; color:var(--muted);">Berkas PDF belum tersedia pada materi ini.</div>
        @endif

      @elseif($materi->tipe === 'video')
        @if($youtubeEmbedUrl)
          <div class="video-frame-wrap">
            <iframe src="{{ $youtubeEmbedUrl }}" title="{{ $materi->judul }}"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen></iframe>
          </div>
        @elseif($materi->tautan && preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $materi->tautan))
          <video controls style="width:100%; border:1px solid var(--garis); border-radius:10px; background:#000;">
            <source src="{{ $materi->tautan }}">
          </video>
        @else
          <div style="padding:28px; border:1px dashed var(--garis-kuat); border-radius:10px; text-align:center; background:var(--latar);">
            <p style="font-weight:600; margin:0 0 12px;">Materi video ini menggunakan tautan eksternal:</p>
            <a href="{{ $materi->tautan }}" target="_blank" rel="noopener" class="tombol tombol-utama">Tonton Video</a>
          </div>
        @endif

      @else
        <article class="modul-bacaan">{{ $materi->isi_teks ?: 'Belum ada isi teks pada materi ini.' }}</article>
      @endif
    </section>

    <aside id="curriculum-panel" class="lg:col-span-4 panel no-print" style="margin-bottom:0;">
      <h2 style="font-size:15.5px; font-weight:600; padding-bottom:12px; border-bottom:1px solid var(--garis); margin:0 0 14px;">
        Daftar Bab &amp; Topik
      </h2>

      @if($topikSaudara->isNotEmpty())
        <div class="space-y-2">
          @foreach($topikSaudara as $tp)
            @php
              $materiPertama = $tp->materi->first();
              $isAktif = (int) $tp->id_topik === (int) $materi->id_topik;
            @endphp
            @if($materiPertama)
              <a href="{{ route($prefixRute . '.materi.show', $materiPertama) }}" class="kurikulum-item {{ $isAktif ? 'aktif' : '' }}">
                <span style="display:flex; align-items:center; gap:9px; min-width:0;">
                  <i data-lucide="{{ $isAktif ? 'play-circle' : 'circle' }}" style="width:16px;height:16px;flex-shrink:0;" aria-hidden="true"></i>
                  <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $babAktif->urutan }}.{{ $tp->urutan }} {{ $tp->judul }}</span>
                </span>
                <span style="font-size:11.5px; color:var(--muted); flex-shrink:0;">{{ $tp->materi->count() }} item</span>
              </a>
            @else
              <div class="kurikulum-item" style="opacity:.65;">
                <span>{{ $babAktif->urutan }}.{{ $tp->urutan }} {{ $tp->judul }}</span>
                <span style="font-size:11px;">Kosong</span>
              </div>
            @endif
          @endforeach
        </div>
      @else
        <p class="kosong">Belum ada topik lain pada bab ini.</p>
      @endif
    </aside>
  </div>
</div>

<script>
  function toggleModeFokus() {
    const panel = document.getElementById('curriculum-panel');
    const reader = document.getElementById('reader-area');
    if (!panel || !reader) return;
    const hide = panel.style.display !== 'none';
    panel.style.display = hide ? 'none' : '';
    reader.classList.toggle('lg:col-span-12', hide);
    reader.classList.toggle('lg:col-span-8', !hide);
  }
</script>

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
