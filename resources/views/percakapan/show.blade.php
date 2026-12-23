@extends('layouts.portal')

@section('title', 'Ruang Percakapan — ' . ($lawanBicara?->nama ?? 'Percakapan Pribadi'))

@section('content')
@php
  $userAktif = $pengguna ?? auth()->user();
  $daftarPesan = $pesanList ?? $percakapan->pesan ?? collect();
  $terbuka = ($percakapan->status ?? 'terbuka') === 'terbuka';
  $labelPeranLawan = $peranLawan ?? (($lawanBicara?->peran ?? '') === 'pengajar' ? 'Pengajar' : 'Siswa');
  $namaLawan = $lawanBicara?->nama ?? 'Lawan Bicara';
  $inisialLawan = strtoupper(mb_substr(trim($namaLawan), 0, 1));
  $terbukaPadaText = $percakapan->terbuka_pada
      ? \Illuminate\Support\Carbon::parse($percakapan->terbuka_pada)->format('d M Y H:i')
      : '-';
@endphp

<style>
  .ch-wrap {
    width: 100%;
    max-width: 100%;
    margin: 0;
    height: calc(100vh - 122px);
    min-height: 460px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
  }

  .ch-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    color: #111827;
    text-decoration: none;
    margin-bottom: 8px;
    flex-shrink: 0;
  }
  .ch-back:hover { text-decoration: underline; }

  .ch-card {
    background: #fff;
    border: 2px solid #111827;
    border-radius: 14px;
    box-shadow: 3px 3px 0 #111827;
  }

  .ch-header-card {
    padding: 12px 16px;
    margin-bottom: 12px;
    flex-shrink: 0;
  }
  .ch-header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
  }
  .ch-header-left {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
  }
  .ch-avatar {
    width: 40px;
    height: 40px;
    border-radius: 999px;
    background: #111827;
    color: #fff;
    font-weight: 800;
    font-size: 15px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .ch-name-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .ch-name {
    font-size: 15.5px;
    font-weight: 800;
    color: #111827;
    margin: 0;
  }
  .ch-sub {
    font-size: 12px;
    color: #6b7280;
    margin-top: 2px;
  }
  .ch-pill {
    display: inline-flex;
    align-items: center;
    border: 1.5px solid #111827;
    border-radius: 999px;
    padding: 2px 9px;
    font-size: 11px;
    font-weight: 700;
    background: #fff;
    color: #111827;
  }
  .ch-pill-open { background: #ecfdf5; border-color: #15803d; color: #166534; }
  .ch-pill-closed { background: #fee2e2; border-color: #b91c1c; color: #991b1b; }

  .ch-header-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .ch-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    border: 1.5px solid #111827;
    border-radius: 9px;
    padding: 7px 12px;
    font-size: 12.5px;
    font-weight: 700;
    background: #fff;
    color: #111827;
    text-decoration: none;
    cursor: pointer;
    font-family: inherit;
    transition: transform .1s ease;
  }
  .ch-btn:hover { transform: translate(-1px, -1px); box-shadow: 2px 2px 0 #111827; }
  .ch-btn-icon { width: 34px; height: 34px; padding: 0; }
  .ch-btn-icon.is-active { background: #111827; color: #fff; }
  .ch-btn-dark { background: #111827; color: #fff; }
  .ch-btn-danger { border-color: #dc2626; color: #dc2626; background: #fff; }
  .ch-btn-danger-solid { background: #dc2626; border-color: #111827; color: #fff; }

  .ch-close-x {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    border: 1.5px solid #111827;
    background: #fff;
    color: #111827;
    font-size: 16px;
    font-weight: 800;
    line-height: 1;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .ch-close-x:hover { background: #f3f4f6; }

  .ch-shell {
    flex: 1;
    min-height: 0;
    display: flex;
    gap: 12px;
    align-items: stretch;
    margin-bottom: 12px;
  }

  .ch-messages-card {
    flex: 1;
    min-width: 0;
    min-height: 0;
    padding: 16px 18px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 14px;
  }

  .ch-empty {
    margin: auto;
    text-align: center;
    color: #6b7280;
    font-size: 13.5px;
    padding: 36px 12px;
  }

  .ch-msg-group {
    display: flex;
    flex-direction: column;
    max-width: 74%;
  }
  .ch-msg-group.is-me { align-self: flex-end; align-items: flex-end; }
  .ch-msg-group.is-other { align-self: flex-start; align-items: flex-start; }

  .ch-sender-label {
    font-size: 12px;
    font-weight: 700;
    color: #374151;
    margin-bottom: 4px;
    padding: 0 2px;
  }

  .ch-bubble {
    position: relative;
    border: 2px solid #111827;
    border-radius: 14px;
    padding: 10px 38px 9px 14px;
    min-width: 200px;
    word-break: break-word;
    transition: outline-color .15s ease;
  }
  .ch-msg-group.is-me .ch-bubble {
    background: #111827;
    color: #ffffff;
  }
  .ch-msg-group.is-other .ch-bubble {
    background: #ffffff;
    color: #111827;
  }
  .ch-msg-group.is-focused .ch-bubble {
    outline: 3px solid #f59e0b;
    outline-offset: 2px;
  }

  .ch-quote {
    border-left: 3px solid #111827;
    background: #f3f4f6;
    border-radius: 7px;
    padding: 6px 9px;
    margin-bottom: 8px;
    font-size: 12px;
  }
  .ch-quote-name { font-weight: 800; color: #111827; margin-bottom: 2px; }
  .ch-quote-text { color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 420px; }

  .ch-msg-group.is-me .ch-quote {
    border-left-color: #4ade80;
    background: rgba(255, 255, 255, 0.12);
  }
  .ch-msg-group.is-me .ch-quote-name { color: #86efac; }
  .ch-msg-group.is-me .ch-quote-text { color: #e5e7eb; }

  .ch-body {
    font-size: 13.5px;
    line-height: 1.5;
    white-space: pre-wrap;
  }

  .ch-hl {
    background: #fde047;
    color: #111827;
    border-radius: 4px;
    padding: 0 3px;
    font-weight: 800;
  }

  .ch-meta {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 8px;
    margin-top: 7px;
    font-size: 11.5px;
    color: #6b7280;
  }
  .ch-msg-group.is-me .ch-meta { color: #9ca3af; }
  .ch-read-ok { color: #4ade80; font-weight: 700; }
  .ch-read-wait { color: #9ca3af; font-weight: 600; }

  .ch-menu-trigger {
    position: absolute;
    top: 8px;
    right: 8px;
    width: 24px;
    height: 24px;
    padding: 0;
    border-radius: 7px;
    border: 1.5px solid #d1d5db;
    background: #fff;
    color: #111827;
    cursor: pointer;
    opacity: 0;
    transition: opacity .12s ease, background .12s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }
  .ch-msg-group.is-me .ch-menu-trigger {
    background: #1f2937;
    border-color: rgba(255, 255, 255, 0.35);
    color: #ffffff;
  }
  .ch-bubble:hover .ch-menu-trigger,
  .ch-bubble:focus-within .ch-menu-trigger,
  .ch-bubble.menu-open .ch-menu-trigger {
    opacity: 1;
  }

  .ch-dropdown {
    position: absolute;
    top: 36px;
    right: 8px;
    min-width: 155px;
    background: #fff;
    color: #111827;
    border: 2px solid #111827;
    border-radius: 10px;
    box-shadow: 3px 3px 0 #111827;
    padding: 4px;
    z-index: 30;
    display: none;
  }
  .ch-bubble.menu-open .ch-dropdown { display: block; }
  .ch-bubble.open-up .ch-dropdown {
    top: auto;
    bottom: 36px;
  }
  .ch-dropdown-item {
    width: 100%;
    text-align: left;
    border: 0;
    background: transparent;
    color: #111827;
    font-size: 12.5px;
    font-weight: 700;
    padding: 7px 10px;
    border-radius: 7px;
    cursor: pointer;
    display: block;
    font-family: inherit;
  }
  .ch-dropdown-item:hover { background: #f3f4f6; }
  .ch-dropdown-item.is-danger { color: #dc2626; }
  .ch-dropdown-item.is-danger:hover { background: #fee2e2; }

  /* Side Panel (dipakai bergantian untuk Cari Pesan & Info Pesan) */
  .ch-side-panel {
    width: 320px;
    flex-shrink: 0;
    min-height: 0;
    display: none;
    flex-direction: column;
    overflow: hidden;
  }
  .ch-side-panel.is-open { display: flex; }
  .ch-side-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 14px;
    border-bottom: 2px solid #111827;
    background: #f9fafb;
    flex-shrink: 0;
  }
  .ch-side-title { font-size: 14px; font-weight: 800; color: #111827; margin: 0; }
  .ch-side-body {
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    overflow-y: auto;
    flex: 1;
    min-height: 0;
  }

  .ch-search-input {
    width: 100%;
    border: 1.5px solid #111827;
    border-radius: 9px;
    padding: 8px 11px;
    font-size: 13px;
    font-family: inherit;
    color: #111827;
    box-sizing: border-box;
  }
  .ch-search-count { font-size: 12px; color: #6b7280; font-weight: 600; }
  .ch-search-list { display: flex; flex-direction: column; gap: 8px; }
  .ch-search-item {
    width: 100%;
    text-align: left;
    background: #f9fafb;
    border: 1.5px solid #d1d5db;
    border-radius: 10px;
    padding: 9px 11px;
    cursor: pointer;
    font-family: inherit;
    transition: border-color .12s ease, background .12s ease;
  }
  .ch-search-item:hover { border-color: #111827; background: #fff; }
  .ch-search-item.is-active { border-color: #111827; background: #fef3c7; box-shadow: 2px 2px 0 #111827; }
  .ch-search-item-meta { font-size: 11.5px; color: #6b7280; font-weight: 700; margin-bottom: 3px; }
  .ch-search-item-text { font-size: 12.5px; color: #111827; line-height: 1.4; word-break: break-word; }

  .ch-info-preview {
    background: #111827;
    color: #fff;
    border: 2px solid #111827;
    border-radius: 12px;
    padding: 11px 13px;
    font-size: 13px;
    line-height: 1.45;
    white-space: pre-wrap;
    word-break: break-word;
  }
  .ch-info-row {
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    padding: 10px 12px;
    background: #fafafa;
  }
  .ch-info-label { font-size: 11.5px; font-weight: 700; color: #6b7280; margin-bottom: 3px; }
  .ch-info-val { font-size: 13px; font-weight: 700; color: #111827; }

  /* Composer Card terkunci di bawah */
  .ch-composer-card {
    padding: 13px 16px;
    flex-shrink: 0;
  }
  .ch-composer-title {
    font-size: 14px;
    font-weight: 800;
    color: #111827;
    margin: 0 0 8px;
  }
  .ch-reply-bar {
    display: none;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    background: #f9fafb;
    border: 1.5px solid #111827;
    border-left: 4px solid #111827;
    border-radius: 9px;
    padding: 7px 11px;
    margin-bottom: 8px;
  }
  .ch-reply-bar.is-open { display: flex; }
  .ch-reply-info { min-width: 0; }
  .ch-reply-who { font-size: 12px; font-weight: 800; color: #111827; }
  .ch-reply-snippet { font-size: 12px; color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 680px; }

  .ch-textarea {
    width: 100%;
    min-height: 52px;
    max-height: 130px;
    border: 1.5px solid #111827;
    border-radius: 10px;
    padding: 10px 12px;
    font-size: 13.5px;
    font-family: inherit;
    color: #111827;
    resize: vertical;
    line-height: 1.45;
    box-sizing: border-box;
  }
  .ch-composer-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 8px;
  }
  .ch-privacy-note { font-size: 12px; color: #6b7280; }
  .ch-closed-banner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    background: #fef3c7;
    border: 1.5px solid #111827;
    border-radius: 10px;
    padding: 10px 14px;
    font-size: 13px;
    font-weight: 600;
    color: #111827;
  }

  .ch-toast {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: #111827;
    color: #fff;
    border: 2px solid #111827;
    border-radius: 10px;
    padding: 9px 14px;
    font-size: 12.5px;
    font-weight: 700;
    box-shadow: 3px 3px 0 rgba(0, 0, 0, .2);
    z-index: 60;
    display: none;
  }

  .ch-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(17, 24, 39, .45);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
    z-index: 50;
  }
  .ch-modal-backdrop.is-open { display: flex; }
  .ch-modal {
    width: 100%;
    max-width: 440px;
    background: #fff;
    border: 2px solid #111827;
    border-radius: 14px;
    box-shadow: 4px 4px 0 #111827;
    padding: 18px 20px;
  }
  .ch-modal-title { font-size: 16px; font-weight: 800; color: #111827; margin: 0 0 8px; }
  .ch-modal-desc { font-size: 13px; color: #4b5563; margin: 0 0 14px; line-height: 1.5; }
  .ch-modal-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }

  @media (max-width: 960px) {
    .ch-wrap { height: auto; min-height: 0; }
    .ch-messages-card { min-height: 360px; max-height: 58vh; }
    .ch-msg-group { max-width: 90%; }
    .ch-side-panel {
      position: fixed;
      top: 0;
      right: 0;
      bottom: 0;
      width: min(340px, 92vw);
      border-radius: 0;
      z-index: 55;
    }
  }
</style>

<div class="ch-wrap">
  <a href="{{ route('percakapan.index') }}" class="ch-back">← Kembali ke Daftar Percakapan</a>

  {{-- Header Card --}}
  <div class="ch-card ch-header-card">
    <div class="ch-header-row">
      <div class="ch-header-left">
        <div class="ch-avatar">{{ $inisialLawan }}</div>
        <div>
          <div class="ch-name-row">
            <h1 class="ch-name">{{ $namaLawan }}</h1>
            <span class="ch-pill">{{ $labelPeranLawan }}</span>
            <span class="ch-pill {{ $terbuka ? 'ch-pill-open' : 'ch-pill-closed' }}">
              {{ $terbuka ? 'Terbuka' : 'Tertutup' }}
            </span>
          </div>
          <div class="ch-sub">
            Percakapan Pribadi 1-on-1 · Dibuka {{ $terbukaPadaText }} · {{ $daftarPesan->count() }} pesan
          </div>
        </div>
      </div>

      <div class="ch-header-actions">
        <button type="button" class="ch-btn ch-btn-icon" id="btnToggleSearch" title="Cari pesan dalam percakapan" aria-label="Cari pesan">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="7"></circle>
            <line x1="20" y1="20" x2="16.65" y2="16.65"></line>
          </svg>
        </button>
        <a href="{{ route('percakapan.export', $percakapan) }}" class="ch-btn">Unduh CSV</a>

        <form method="POST" action="{{ route('percakapan.partial', $percakapan) }}" style="margin:0;">
          @csrf
          @method('PATCH')
          <input type="hidden" name="status" value="{{ $terbuka ? 'tertutup' : 'terbuka' }}">
          <button type="submit" class="ch-btn">
            {{ $terbuka ? 'Tutup Percakapan' : 'Buka Kembali' }}
          </button>
        </form>

        <button type="button" class="ch-btn ch-btn-danger" id="btnOpenDeleteChat">Hapus Percakapan</button>
      </div>
    </div>
  </div>

  {{-- Area Chat + Panel Kanan (Cari Pesan / Info Pesan bergantian) --}}
  <div class="ch-shell">
    <div class="ch-card ch-messages-card" id="chatScrollArea">
      @forelse ($daftarPesan as $pesan)
        @php
          $milikSendiri = (int) $pesan->id_pengguna_pengirim === (int) ($userAktif?->id_pengguna ?? 0);
          $namaPengirim = $milikSendiri ? 'Anda' : ($pesan->pengirim?->nama ?? $namaLawan);
          $isiMentah = (string) $pesan->isi;
          $quoteNama = null;
          $quoteIsi = null;
          $isiTampil = $isiMentah;

          if (preg_match('/^>\s*\[Balas:\s*([^\]]+)\]\s*(.+?)\R\R(.*)$/s', $isiMentah, $m)) {
              $quoteNama = trim($m[1]);
              $quoteIsi = trim($m[2]);
              $isiTampil = $m[3];
          }

          $waktuKirim = $pesan->waktu_kirim
              ? \Illuminate\Support\Carbon::parse($pesan->waktu_kirim)->format('d M Y H:i')
              : '-';
          $waktuDibaca = $pesan->dibaca_pada
              ? \Illuminate\Support\Carbon::parse($pesan->dibaca_pada)->format('d M Y H:i')
              : null;
          $jamDibaca = $pesan->dibaca_pada
              ? \Illuminate\Support\Carbon::parse($pesan->dibaca_pada)->format('H:i')
              : null;
        @endphp

        <div class="ch-msg-group {{ $milikSendiri ? 'is-me' : 'is-other' }}"
             id="msg-{{ $pesan->id_pesan }}"
             data-msg-id="{{ $pesan->id_pesan }}"
             data-msg-sender="{{ $namaPengirim }}"
             data-msg-time="{{ $waktuKirim }}"
             data-msg-body="{{ $isiTampil }}">
          <div class="ch-sender-label">{{ $namaPengirim }}</div>

          <div class="ch-bubble" data-bubble>
            <button type="button" class="ch-menu-trigger" data-menu-btn aria-label="Menu pesan">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 9l6 6 6-6"></path>
              </svg>
            </button>

            <div class="ch-dropdown" data-menu-list>
              @if ($milikSendiri)
                <button type="button"
                        class="ch-dropdown-item"
                        data-action="info"
                        data-body="{{ $isiTampil }}"
                        data-sent="{{ $waktuKirim }}"
                        data-read="{{ $waktuDibaca ?? 'Belum dibaca' }}"
                        data-status="{{ $waktuDibaca ? 'Sudah dibaca' : 'Terkirim' }}">
                  Info Pesan
                </button>
              @endif

              @if ($terbuka)
                <button type="button"
                        class="ch-dropdown-item"
                        data-action="reply"
                        data-sender="{{ $milikSendiri ? ($userAktif?->nama ?? 'Anda') : $namaPengirim }}"
                        data-snippet="{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', trim($isiTampil)), 90) }}">
                  Balas
                </button>
              @endif

              <button type="button"
                      class="ch-dropdown-item"
                      data-action="copy"
                      data-copy="{{ $isiTampil }}">
                Salin
              </button>

              @if ($milikSendiri && $terbuka)
                <button type="button"
                        class="ch-dropdown-item"
                        data-action="edit"
                        data-edit-url="{{ route('percakapan.anak.ubah', [$percakapan, $pesan]) }}"
                        data-body="{{ $isiMentah }}">
                  Ubah
                </button>
              @endif

              @if ($milikSendiri)
                <button type="button"
                        class="ch-dropdown-item is-danger"
                        data-action="delete"
                        data-delete-url="{{ route('percakapan.anak.hapus', [$percakapan, $pesan]) }}">
                  Hapus
                </button>
              @endif
            </div>

            @if ($quoteNama && $quoteIsi)
              <div class="ch-quote">
                <div class="ch-quote-name">{{ $quoteNama }}</div>
                <div class="ch-quote-text">{{ $quoteIsi }}</div>
              </div>
            @endif

            <div class="ch-body" data-body-el>{{ $isiTampil }}</div>

            <div class="ch-meta">
              <span>{{ $waktuKirim }}</span>
              @if ($milikSendiri)
                @if ($jamDibaca)
                  <span class="ch-read-ok">✓✓ Dibaca {{ $jamDibaca }}</span>
                @else
                  <span class="ch-read-wait">✓ Terkirim</span>
                @endif
              @endif
            </div>
          </div>
        </div>
      @empty
        <div class="ch-empty">
          Belum ada pesan dalam percakapan ini. Mulai konsultasi dengan mengirim pesan di bawah.
        </div>
      @endforelse
    </div>

    {{-- Panel Kanan: Cari Pesan --}}
    <aside class="ch-card ch-side-panel" id="searchPanel" aria-label="Cari Pesan">
      <div class="ch-side-head">
        <h2 class="ch-side-title">Cari Pesan</h2>
        <button type="button" class="ch-close-x" id="btnCloseSearch" aria-label="Tutup pencarian">×</button>
      </div>
      <div class="ch-side-body">
        <input type="text" class="ch-search-input" id="chatSearchInput" placeholder="Cari kata dalam percakapan...">
        <div class="ch-search-count" id="chatSearchCount">Ketik kata untuk mencari pesan</div>
        <div class="ch-search-list" id="chatSearchResults"></div>
      </div>
    </aside>

    {{-- Panel Kanan: Info Pesan --}}
    <aside class="ch-card ch-side-panel" id="infoPanel" aria-label="Info Pesan">
      <div class="ch-side-head">
        <h2 class="ch-side-title">Info Pesan</h2>
        <button type="button" class="ch-close-x" id="btnCloseInfo" aria-label="Tutup panel info">×</button>
      </div>
      <div class="ch-side-body">
        <div class="ch-info-preview" id="infoPreview">-</div>
        <div class="ch-info-row">
          <div class="ch-info-label">Status</div>
          <div class="ch-info-val" id="infoStatus">-</div>
        </div>
        <div class="ch-info-row">
          <div class="ch-info-label">Waktu Terkirim</div>
          <div class="ch-info-val" id="infoSent">-</div>
        </div>
        <div class="ch-info-row">
          <div class="ch-info-label">Waktu Dibaca</div>
          <div class="ch-info-val" id="infoRead">-</div>
        </div>
      </div>
    </aside>
  </div>

  {{-- Composer Card (Terkunci di Bawah) --}}
  <div class="ch-card ch-composer-card">
    <h2 class="ch-composer-title">Kirim Pesan Pribadi</h2>

    @if ($terbuka)
      <form method="POST" action="{{ route('percakapan.anak.store', $percakapan) }}" id="formSendMsg">
        @csrf
        <input type="hidden" name="balas_ke_nama" id="replyNamaInput" value="">
        <input type="hidden" name="balas_ke_cuplikan" id="replySnippetInput" value="">

        <div class="ch-reply-bar" id="replyPreviewBar">
          <div class="ch-reply-info">
            <div class="ch-reply-who" id="replyPreviewWho">Membalas</div>
            <div class="ch-reply-snippet" id="replyPreviewSnippet"></div>
          </div>
          <button type="button" class="ch-close-x" id="btnCancelReply" title="Batal balas" aria-label="Batal balas">×</button>
        </div>

        <textarea name="isi"
                  id="msgInput"
                  class="ch-textarea"
                  placeholder="Tulis pesan untuk {{ $namaLawan }}..."
                  required>{{ old('isi') }}</textarea>
        @error('isi')
          <div style="color:#dc2626; font-size:12.5px; font-weight:700; margin-top:5px;">{{ $message }}</div>
        @enderror

        <div class="ch-composer-foot">
          <span class="ch-privacy-note">Pesan bersifat privat dan hanya dapat dibaca oleh Anda dan {{ $namaLawan }}.</span>
          <button type="submit" class="ch-btn ch-btn-dark">Kirim Pesan →</button>
        </div>
      </form>
    @else
      <div class="ch-closed-banner">
        <span>Percakapan ini sedang ditutup. Buka kembali jika ingin melanjutkan konsultasi.</span>
        <form method="POST" action="{{ route('percakapan.partial', $percakapan) }}" style="margin:0;">
          @csrf
          @method('PATCH')
          <input type="hidden" name="status" value="terbuka">
          <button type="submit" class="ch-btn ch-btn-dark">Buka Kembali Percakapan</button>
        </form>
      </div>
    @endif
  </div>
</div>

{{-- Modal Ubah Pesan --}}
<div class="ch-modal-backdrop" id="modalEditMsg">
  <div class="ch-modal">
    <h3 class="ch-modal-title">Ubah Pesan</h3>
    <form method="POST" id="formEditMsg">
      @csrf
      @method('PATCH')
      <div id="editQuotePreview" style="display:none;border-left:3px solid #16a34a;background:#f0fdf4;border-radius:8px;padding:8px 12px;margin-bottom:10px;font-size:12.5px;color:#166534;user-select:none;">
        <div style="font-size:11px;font-weight:700;margin-bottom:2px;display:flex;justify-content:space-between;gap:8px;">
          <span id="editQuoteName"></span>
          <span style="background:#dcfce7;padding:1px 7px;border-radius:999px;font-size:10px;">Tidak dapat diubah</span>
        </div>
        <div id="editQuoteText" style="color:#14532d;white-space:pre-wrap;word-break:break-word;"></div>
      </div>
      <textarea name="isi" id="editMsgTextarea" class="ch-textarea" required></textarea>
      <div class="ch-modal-actions">
        <button type="button" class="ch-btn" data-close-modal="modalEditMsg">Batal</button>
        <button type="submit" class="ch-btn ch-btn-dark">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

{{-- Modal Hapus Pesan --}}
<div class="ch-modal-backdrop" id="modalDeleteMsg">
  <div class="ch-modal">
    <h3 class="ch-modal-title">Hapus pesan ini?</h3>
    <p class="ch-modal-desc">Pesan yang dihapus akan hilang secara permanen dari ruang percakapan ini.</p>
    <form method="POST" id="formDeleteMsg">
      @csrf
      @method('DELETE')
      <div class="ch-modal-actions">
        <button type="button" class="ch-btn" data-close-modal="modalDeleteMsg">Batal</button>
        <button type="submit" class="ch-btn ch-btn-danger-solid">Ya, Hapus Pesan</button>
      </div>
    </form>
  </div>
</div>

{{-- Modal Hapus Percakapan --}}
<div class="ch-modal-backdrop" id="modalDeleteChat">
  <div class="ch-modal">
    <h3 class="ch-modal-title">Hapus percakapan secara permanen?</h3>
    <p class="ch-modal-desc">Percakapan pribadi dengan <strong>{{ $namaLawan }}</strong> beserta seluruh riwayat pesannya akan dihapus permanen dan tidak dapat dikembalikan.</p>
    <form method="POST" action="{{ route('percakapan.destroy', $percakapan) }}">
      @csrf
      @method('DELETE')
      <div class="ch-modal-actions">
        <button type="button" class="ch-btn" data-close-modal="modalDeleteChat">Batal</button>
        <button type="submit" class="ch-btn ch-btn-danger-solid">Ya, Hapus Permanen</button>
      </div>
    </form>
  </div>
</div>

<div class="ch-toast" id="chatToast">Pesan disalin</div>

<script>
  (function () {
    const scrollArea = document.getElementById('chatScrollArea');
    if (scrollArea) scrollArea.scrollTop = scrollArea.scrollHeight;

    const searchPanel = document.getElementById('searchPanel');
    const infoPanel = document.getElementById('infoPanel');
    const btnToggleSearch = document.getElementById('btnToggleSearch');
    const searchInput = document.getElementById('chatSearchInput');
    const searchCount = document.getElementById('chatSearchCount');
    const searchResults = document.getElementById('chatSearchResults');
    const msgGroups = Array.from(document.querySelectorAll('.ch-msg-group'));

    const closeAllMenus = () => {
      document.querySelectorAll('[data-bubble].menu-open').forEach((el) => {
        el.classList.remove('menu-open', 'open-up');
      });
    };

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-menu-btn]');
      if (btn) {
        e.stopPropagation();
        const bubble = btn.closest('[data-bubble]');
        const isOpen = bubble.classList.contains('menu-open');
        closeAllMenus();
        if (!isOpen) {
          bubble.classList.add('menu-open');
          if (scrollArea) {
            const areaRect = scrollArea.getBoundingClientRect();
            const bRect = bubble.getBoundingClientRect();
            const spaceBelow = areaRect.bottom - bRect.top;
            if (spaceBelow < 210) bubble.classList.add('open-up');
          }
        }
        return;
      }
      if (!e.target.closest('[data-menu-list]')) closeAllMenus();
    });

    const showToast = (msg) => {
      const t = document.getElementById('chatToast');
      if (!t) return;
      t.textContent = msg;
      t.style.display = 'block';
      clearTimeout(t._timer);
      t._timer = setTimeout(() => { t.style.display = 'none'; }, 1800);
    };

    const appendHighlighted = (container, text, query) => {
      container.textContent = '';
      const q = (query || '').trim();
      if (!q) {
        container.textContent = text;
        return;
      }
      const lower = text.toLowerCase();
      const qLower = q.toLowerCase();
      let idx = 0;
      let pos = lower.indexOf(qLower, idx);
      while (pos !== -1) {
        if (pos > idx) container.appendChild(document.createTextNode(text.slice(idx, pos)));
        const mark = document.createElement('span');
        mark.className = 'ch-hl';
        mark.textContent = text.slice(pos, pos + q.length);
        container.appendChild(mark);
        idx = pos + q.length;
        pos = lower.indexOf(qLower, idx);
      }
      if (idx < text.length) container.appendChild(document.createTextNode(text.slice(idx)));
    };

    const clearHighlights = () => {
      msgGroups.forEach((g) => {
        g.classList.remove('is-focused');
        const bodyEl = g.querySelector('[data-body-el]');
        if (bodyEl) bodyEl.textContent = g.dataset.msgBody || '';
      });
    };

    const renderSearch = () => {
      const q = (searchInput?.value || '').trim();
      searchResults.textContent = '';
      clearHighlights();

      if (!q) {
        searchCount.textContent = 'Ketik kata untuk mencari pesan';
        return;
      }

      const qLower = q.toLowerCase();
      const matched = [];
      msgGroups.forEach((g) => {
        const rawBody = g.dataset.msgBody || '';
        const bodyEl = g.querySelector('[data-body-el]');
        if (rawBody.toLowerCase().includes(qLower)) {
          matched.push(g);
          if (bodyEl) appendHighlighted(bodyEl, rawBody, q);
        }
      });

      searchCount.textContent = matched.length + ' pesan ditemukan';
      matched.forEach((g) => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'ch-search-item';

        const meta = document.createElement('div');
        meta.className = 'ch-search-item-meta';
        meta.textContent = (g.dataset.msgSender || '') + ' · ' + (g.dataset.msgTime || '');

        const txt = document.createElement('div');
        txt.className = 'ch-search-item-text';
        appendHighlighted(txt, g.dataset.msgBody || '', q);

        item.appendChild(meta);
        item.appendChild(txt);
        item.addEventListener('click', () => {
          searchResults.querySelectorAll('.ch-search-item.is-active').forEach((el) => el.classList.remove('is-active'));
          item.classList.add('is-active');
          msgGroups.forEach((x) => x.classList.remove('is-focused'));
          g.classList.add('is-focused');
          g.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
        searchResults.appendChild(item);
      });
    };

    const openSearchPanel = () => {
      infoPanel?.classList.remove('is-open');
      searchPanel?.classList.add('is-open');
      btnToggleSearch?.classList.add('is-active');
      searchInput?.focus();
      renderSearch();
    };

    const closeSearchPanel = () => {
      searchPanel?.classList.remove('is-open');
      btnToggleSearch?.classList.remove('is-active');
      if (searchInput) searchInput.value = '';
      if (searchResults) searchResults.textContent = '';
      if (searchCount) searchCount.textContent = 'Ketik kata untuk mencari pesan';
      clearHighlights();
    };

    btnToggleSearch?.addEventListener('click', () => {
      if (searchPanel?.classList.contains('is-open')) {
        closeSearchPanel();
      } else {
        openSearchPanel();
      }
    });

    document.getElementById('btnCloseSearch')?.addEventListener('click', closeSearchPanel);
    searchInput?.addEventListener('input', renderSearch);

    const replyBar = document.getElementById('replyPreviewBar');
    const replyWho = document.getElementById('replyPreviewWho');
    const replySnippet = document.getElementById('replyPreviewSnippet');
    const replyNamaInput = document.getElementById('replyNamaInput');
    const replySnippetInput = document.getElementById('replySnippetInput');
    const msgInput = document.getElementById('msgInput');

    document.querySelectorAll('[data-action]').forEach((item) => {
      item.addEventListener('click', () => {
        const action = item.dataset.action;
        closeAllMenus();

        if (action === 'info' && infoPanel) {
          closeSearchPanel();
          document.getElementById('infoPreview').textContent = item.dataset.body || '-';
          document.getElementById('infoStatus').textContent = item.dataset.status || '-';
          document.getElementById('infoSent').textContent = item.dataset.sent || '-';
          document.getElementById('infoRead').textContent = item.dataset.read || '-';
          infoPanel.classList.add('is-open');
        }

        if (action === 'reply' && replyBar) {
          replyNamaInput.value = item.dataset.sender || '';
          replySnippetInput.value = item.dataset.snippet || '';
          replyWho.textContent = 'Membalas ' + (item.dataset.sender || '');
          replySnippet.textContent = item.dataset.snippet || '';
          replyBar.classList.add('is-open');
          if (msgInput) msgInput.focus();
        }

        if (action === 'copy') {
          const text = item.dataset.copy || '';
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => showToast('Pesan disalin'));
          } else {
            showToast('Salin tidak didukung browser ini');
          }
        }

        if (action === 'edit') {
          const formEdit = document.getElementById('formEditMsg');
          const txtEdit = document.getElementById('editMsgTextarea');
          const qBox = document.getElementById('editQuotePreview');
          const qName = document.getElementById('editQuoteName');
          const qText = document.getElementById('editQuoteText');
          formEdit.action = item.dataset.editUrl;

          const rawBody = item.dataset.body || '';
          const matchQuote = rawBody.match(/^(>\s*\[Balas:\s*([^\]]+)\]\s*(.+?)\r?\n\r?\n)([\s\S]*)$/);
          if (matchQuote) {
            formEdit.dataset.quotePrefix = matchQuote[1];
            qName.textContent = 'Membalas · ' + matchQuote[2].trim();
            qText.textContent = matchQuote[3].trim();
            qBox.style.display = 'block';
            txtEdit.value = matchQuote[4];
          } else {
            formEdit.dataset.quotePrefix = '';
            qBox.style.display = 'none';
            txtEdit.value = rawBody;
          }

          if (!formEdit.dataset.quoteBound) {
            formEdit.dataset.quoteBound = '1';
            formEdit.addEventListener('submit', function () {
              if (formEdit.dataset.quotePrefix) {
                txtEdit.value = formEdit.dataset.quotePrefix + txtEdit.value.trim();
              }
            });
          }

          document.getElementById('modalEditMsg').classList.add('is-open');
        }

        if (action === 'delete') {
          document.getElementById('formDeleteMsg').action = item.dataset.deleteUrl;
          document.getElementById('modalDeleteMsg').classList.add('is-open');
        }
      });
    });

    document.getElementById('btnCloseInfo')?.addEventListener('click', () => {
      infoPanel?.classList.remove('is-open');
    });

    document.getElementById('btnCancelReply')?.addEventListener('click', () => {
      replyNamaInput.value = '';
      replySnippetInput.value = '';
      replyBar?.classList.remove('is-open');
    });

    document.getElementById('btnOpenDeleteChat')?.addEventListener('click', () => {
      document.getElementById('modalDeleteChat')?.classList.add('is-open');
    });

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.getElementById(btn.dataset.closeModal)?.classList.remove('is-open');
      });
    });

    document.querySelectorAll('.ch-modal-backdrop').forEach((bg) => {
      bg.addEventListener('click', (e) => {
        if (e.target === bg) bg.classList.remove('is-open');
      });
    });
  })();
</script>
@endsection