@extends('layouts.portal')

@section('title', 'Ruang Percakapan — ' . ($lawanBicara?->nama ?? 'Percakapan Pribadi'))

@section('content')
<style>
  .ch-wrap { width: 100%; max-width: 100%; margin: 0; }
  .ch-alert { border: 2px solid #111827; border-radius: 11px; padding: 10px 14px; margin-bottom: 12px; font-size: 13px; font-weight: 600; box-shadow: 2px 2px 0 #111827; }
  .ch-alert-ok { background: #dcfce7; color: #14532d; }
  .ch-alert-err { background: #fee2e2; color: #7f1d1d; }

  .ch-shell {
    display: flex;
    gap: 14px;
    align-items: stretch;
    min-height: 74vh;
  }

  .ch-main {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    background: #fff;
    border: 2px solid #111827;
    border-radius: 14px;
    box-shadow: 3px 3px 0 #111827;
    overflow: hidden;
  }

  .ch-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    padding: 13px 16px;
    background: #fff;
    border-bottom: 2px solid #111827;
  }
  .ch-header-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
  .ch-avatar { width: 38px; height: 38px; border-radius: 999px; background: #111827; color: #fff; font-weight: 800; font-size: 15px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
  .ch-peer-name { font-size: 15px; font-weight: 800; color: #111827; margin: 0; }
  .ch-peer-meta { display: flex; align-items: center; gap: 6px; margin-top: 2px; flex-wrap: wrap; }
  .ch-pill { display: inline-flex; align-items: center; border: 1.5px solid #111827; border-radius: 999px; padding: 1px 8px; font-size: 10.5px; font-weight: 700; background: #fff; color: #111827; }
  .ch-pill-open { background: #dcfce7; color: #14532d; }
  .ch-pill-closed { background: #e5e7eb; color: #374151; }

  .ch-header-right { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
  .ch-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    border: 1.5px solid #111827;
    border-radius: 9px;
    padding: 6px 11px;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    background: #fff;
    color: #111827;
    white-space: nowrap;
    transition: transform .1s ease;
  }
  .ch-btn:hover { transform: translate(-1px, -1px); box-shadow: 2px 2px 0 #111827; }
  .ch-btn-icon { padding: 6px 8px; }
  .ch-btn-dark { background: #111827; color: #fff; }
  .ch-btn-warn { background: #fef3c7; color: #713f12; }
  .ch-btn-green { background: #dcfce7; color: #14532d; }
  .ch-btn-danger { background: #fee2e2; color: #991b1b; }
  .ch-btn-danger-solid { background: #dc2626; color: #fff; }

  /* Bar pencarian dalam ruang chat */
  .ch-searchbar {
    display: none;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    background: #fafafa;
    border-bottom: 1.5px solid #111827;
  }
  .ch-searchbar.show { display: flex; }
  .ch-search-input {
    flex: 1;
    border: 1.5px solid #111827;
    border-radius: 8px;
    padding: 6px 11px;
    font-size: 13px;
    background: #fff;
    color: #111827;
  }
  .ch-search-count { font-size: 12px; font-weight: 700; color: #4b5563; white-space: nowrap; }
  .ch-close-x {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: 1.5px solid #111827;
    background: #fff;
    color: #111827;
    font-size: 17px;
    font-weight: 800;
    line-height: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
  }
  .ch-close-x:hover { background: #f3f4f6; }

  /* Area isi pesan */
  .ch-messages {
    flex: 1;
    padding: 18px 18px 22px;
    background: #f8fafc;
    overflow-y: auto;
    max-height: 58vh;
    display: flex;
    flex-direction: column;
    gap: 12px;
  }
  .ch-empty { text-align: center; margin: auto; padding: 36px 16px; color: #6b7280; font-size: 13.5px; }

  .ch-msg-row { display: flex; width: 100%; }
  .ch-msg-row.mine { justify-content: flex-end; }
  .ch-msg-row.theirs { justify-content: flex-start; }
  .ch-msg-row.hidden-search { display: none; }

  .ch-bubble {
    position: relative;
    max-width: 72%;
    min-width: 145px;
    border: 1.5px solid #111827;
    border-radius: 13px;
    padding: 10px 34px 8px 13px;
    font-size: 13.5px;
    line-height: 1.5;
    color: #111827;
    box-shadow: 2px 2px 0 #111827;
    word-wrap: break-word;
  }
  .ch-msg-row.mine .ch-bubble { background: #dcfce7; border-bottom-right-radius: 4px; }
  .ch-msg-row.theirs .ch-bubble { background: #fff; border-bottom-left-radius: 4px; }
  .ch-bubble.search-hit { outline: 2.5px solid #f59e0b; outline-offset: 1px; }
  .ch-bubble.menu-active { z-index: 30; }

  .ch-sender-label { font-size: 11px; font-weight: 800; color: #374151; margin-bottom: 3px; }
  .ch-quote-box {
    border-left: 3.5px solid #15803d;
    background: rgba(255, 255, 255, 0.72);
    border-radius: 6px;
    padding: 5px 9px;
    margin-bottom: 6px;
    font-size: 12px;
  }
  .ch-msg-row.theirs .ch-quote-box { background: #f3f4f6; border-left-color: #111827; }
  .ch-quote-name { font-weight: 800; color: #14532d; margin-bottom: 1px; font-size: 11.5px; }
  .ch-msg-row.theirs .ch-quote-name { color: #111827; }
  .ch-quote-text { color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 340px; }

  .ch-msg-meta {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 4px;
    margin-top: 4px;
    font-size: 10.5px;
    color: #4b5563;
    font-weight: 600;
  }
  .ch-tick-read { color: #0284c7; font-weight: 800; }
  .ch-tick-sent { color: #6b7280; font-weight: 700; }

  /* Chevron di sudut kanan atas bubble */
  .ch-chev-btn {
    position: absolute;
    top: 6px;
    right: 6px;
    width: 24px;
    height: 24px;
    border-radius: 7px;
    border: 1px solid #111827;
    background: rgba(255, 255, 255, 0.92);
    color: #111827;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    opacity: 0;
    pointer-events: none;
    transition: opacity .14s ease, background .12s ease;
  }
  .ch-bubble:hover .ch-chev-btn,
  .ch-bubble:focus-within .ch-chev-btn,
  .ch-bubble.menu-active .ch-chev-btn {
    opacity: 1;
    pointer-events: auto;
  }
  .ch-chev-btn:hover { background: #fff; }

  .ch-dropdown {
    position: absolute;
    top: 32px;
    right: 6px;
    width: 175px;
    background: #fff;
    border: 2px solid #111827;
    border-radius: 10px;
    box-shadow: 4px 4px 0 #111827;
    padding: 4px;
    z-index: 45;
    display: none;
  }
  .ch-msg-row.theirs .ch-dropdown { right: auto; left: 6px; }
  .ch-dropdown.show { display: block; }
  .ch-menu-item {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 7px 9px;
    border: none;
    border-radius: 7px;
    background: transparent;
    color: #111827;
    font-size: 12.5px;
    font-weight: 600;
    text-align: left;
    cursor: pointer;
  }
  .ch-menu-item:hover { background: #f3f4f6; }
  .ch-menu-sep { height: 1px; background: #e5e7eb; margin: 3px 5px; }
  .ch-menu-danger { color: #b91c1c; }
  .ch-menu-danger:hover { background: #fee2e2; }

  /* Composer bawah */
  .ch-composer {
    border-top: 2px solid #111827;
    background: #fff;
    padding: 12px 16px;
  }
  .ch-reply-bar {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    background: #f0fdf4;
    border: 1.5px solid #111827;
    border-left: 4px solid #15803d;
    border-radius: 9px;
    padding: 7px 11px;
    margin-bottom: 9px;
  }
  .ch-reply-bar.show { display: flex; }
  .ch-reply-info { min-width: 0; flex: 1; }
  .ch-reply-who { font-size: 12px; font-weight: 800; color: #14532d; }
  .ch-reply-snippet { font-size: 12px; color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

  .ch-form-row { display: flex; align-items: flex-end; gap: 9px; }
  .ch-textarea {
    flex: 1;
    border: 1.5px solid #111827;
    border-radius: 10px;
    padding: 9px 12px;
    font-size: 13.5px;
    font-family: inherit;
    resize: none;
    min-height: 44px;
    max-height: 130px;
    line-height: 1.45;
  }
  .ch-closed-banner {
    background: #f3f4f6;
    border: 1.5px dashed #111827;
    border-radius: 10px;
    padding: 11px 14px;
    font-size: 13px;
    color: #374151;
    text-align: center;
    font-weight: 600;
  }

  /* Panel Samping Info Pesan (ala WA Web) */
  .ch-info-panel {
    width: 325px;
    flex-shrink: 0;
    background: #fff;
    border: 2px solid #111827;
    border-radius: 14px;
    box-shadow: 3px 3px 0 #111827;
    display: none;
    flex-direction: column;
    overflow: hidden;
  }
  .ch-info-panel.show { display: flex; }
  .ch-info-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 13px 16px;
    border-bottom: 2px solid #111827;
    background: #fafafa;
  }
  .ch-info-title { font-size: 15px; font-weight: 800; margin: 0; color: #111827; }
  .ch-info-body { padding: 16px; display: flex; flex-direction: column; gap: 14px; overflow-y: auto; }
  .ch-info-preview {
    background: #dcfce7;
    border: 1.5px solid #111827;
    border-radius: 12px;
    padding: 11px 13px;
    font-size: 13px;
    line-height: 1.5;
    box-shadow: 2px 2px 0 #111827;
    white-space: pre-wrap;
    word-break: break-word;
  }
  .ch-info-card {
    border: 1.5px solid #111827;
    border-radius: 11px;
    padding: 12px 14px;
    background: #fafafa;
    display: flex;
    flex-direction: column;
    gap: 11px;
  }
  .ch-info-item { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; font-size: 13px; }
  .ch-info-label { font-weight: 800; color: #111827; display: flex; align-items: center; gap: 6px; }
  .ch-info-val { color: #4b5563; font-weight: 600; text-align: right; font-size: 12.5px; }

  /* Modal Kustom */
  .ch-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(17, 24, 39, 0.48);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
    z-index: 90;
  }
  .ch-modal-backdrop.show { display: flex; }
  .ch-modal {
    width: 100%;
    max-width: 470px;
    background: #fff;
    border: 2px solid #111827;
    border-radius: 14px;
    padding: 20px 22px;
    box-shadow: 5px 5px 0 #111827;
  }
  .ch-modal-title { font-size: 16.5px; font-weight: 800; margin: 0 0 8px; color: #111827; }
  .ch-modal-desc { font-size: 13.5px; color: #4b5563; margin: 0 0 16px; line-height: 1.5; }
  .ch-modal-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }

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
    font-weight: 600;
    box-shadow: 3px 3px 0 #9ca3af;
    opacity: 0;
    transform: translateY(8px);
    pointer-events: none;
    transition: opacity .18s ease, transform .18s ease;
    z-index: 95;
  }
  .ch-toast.show { opacity: 1; transform: translateY(0); }

  @media (max-width: 960px) {
    .ch-info-panel {
      position: fixed;
      top: 16px;
      right: 16px;
      bottom: 16px;
      width: min(340px, calc(100vw - 32px));
      z-index: 85;
    }
    .ch-bubble { max-width: 88%; }
    .ch-chev-btn { opacity: 1; pointer-events: auto; }
  }
</style>

@php
  $namaLawan = $lawanBicara?->nama ?? 'Peserta';
  $inisialLawan = strtoupper(mb_substr($namaLawan, 0, 1));
@endphp

<div class="ch-wrap">
  @if(session('sukses'))
    <div class="ch-alert ch-alert-ok">{{ session('sukses') }}</div>
  @endif

  @if($errors->any())
    <div class="ch-alert ch-alert-err">{{ $errors->first() }}</div>
  @endif

  <div class="ch-shell">
    <div class="ch-main">
      <div class="ch-header">
        <div class="ch-header-left">
          <a href="{{ route('percakapan.index') }}" class="ch-btn">&larr; Kembali</a>
          <span class="ch-avatar">{{ $inisialLawan }}</span>
          <div>
            <h1 class="ch-peer-name">{{ $namaLawan }}</h1>
            <div class="ch-peer-meta">
              <span class="ch-pill">{{ $labelLawan }}</span>
              <span class="ch-pill {{ $percakapan->status === 'terbuka' ? 'ch-pill-open' : 'ch-pill-closed' }}">
                {{ ucfirst($percakapan->status) }}
              </span>
              <span style="font-size:11.5px;color:#6b7280;font-weight:600;">{{ $daftarPesan->count() }} pesan</span>
            </div>
          </div>
        </div>

        <div class="ch-header-right">
          <button type="button" class="ch-btn ch-btn-icon" title="Cari pesan dalam percakapan" aria-label="Cari pesan" onclick="chToggleSearch()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
          </button>

          <a href="{{ route('percakapan.export', $percakapan->id_percakapan) }}" class="ch-btn" title="Unduh transkrip percakapan (.csv)">
            Unduh CSV
          </a>

          <form method="POST" action="{{ route('percakapan.partial', $percakapan->id_percakapan) }}" style="margin:0;">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ $percakapan->status === 'terbuka' ? 'tertutup' : 'terbuka' }}">
            <button type="submit" class="ch-btn {{ $percakapan->status === 'terbuka' ? 'ch-btn-warn' : 'ch-btn-green' }}">
              {{ $percakapan->status === 'terbuka' ? 'Tutup Percakapan' : 'Buka Kembali' }}
            </button>
          </form>

          <button type="button" class="ch-btn ch-btn-danger" onclick="chOpenDeleteChatModal()">
            Hapus
          </button>
        </div>
      </div>

      <div class="ch-searchbar" id="chSearchBar">
        <input
          type="text"
          id="chSearchInput"
          class="ch-search-input"
          placeholder="Cari pesan dalam percakapan..."
          oninput="chFilterMessages()"
        >
        <span class="ch-search-count" id="chSearchCount"></span>
        <button type="button" class="ch-close-x" title="Tutup pencarian" aria-label="Tutup pencarian" onclick="chCloseSearch()">&times;</button>
      </div>

      <div class="ch-messages" id="chMessagesArea">
        @if($daftarPesan->isEmpty())
          <div class="ch-empty">
            Belum ada pesan di ruang percakapan ini. Mulai tulis pertanyaanmu di bawah.
          </div>
        @else
          @foreach($daftarPesan as $pesan)
            @php
              $milikSendiri = (int) $pesan->id_pengguna_pengirim === (int) $user->id_pengguna;
              $namaPengirim = $milikSendiri ? $user->nama : ($pesan->pengirim?->nama ?? $namaLawan);
              $isiMentah = (string) $pesan->isi;

              $quotedNama = null;
              $quotedTeks = null;
              $isiUtama = $isiMentah;
              if (preg_match('/^> \[Balas: ([^\]]+)\] ([^\r\n]*)[\r\n]+(.*)$/su', $isiMentah, $m)) {
                  $quotedNama = trim($m[1]);
                  $quotedTeks = trim($m[2]);
                  $isiUtama = trim($m[3]);
              }

              $waktuKirimJam = $pesan->waktu_kirim ? \Illuminate\Support\Carbon::parse($pesan->waktu_kirim)->format('H:i') : '-';
              $waktuKirimLengkap = $pesan->waktu_kirim ? \Illuminate\Support\Carbon::parse($pesan->waktu_kirim)->format('d M Y, H:i') : '-';
              $waktuDibacaLengkap = $pesan->dibaca_pada ? \Illuminate\Support\Carbon::parse($pesan->dibaca_pada)->format('d M Y, H:i') : null;
              $cuplikanBalas = \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $isiUtama) ?? $isiUtama, 120);
            @endphp

            <div class="ch-msg-row {{ $milikSendiri ? 'mine' : 'theirs' }}" data-search-text="{{ mb_strtolower($isiUtama . ' ' . $namaPengirim) }}">
              <div class="ch-bubble" id="ch-bubble-{{ $pesan->id_pesan }}">
                <button
                  type="button"
                  class="ch-chev-btn"
                  title="Opsi pesan"
                  aria-label="Opsi pesan"
                  onclick="chToggleMsgMenu({{ $pesan->id_pesan }}, event)"
                >
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </button>

                <div class="ch-dropdown" id="ch-menu-{{ $pesan->id_pesan }}">
                  @if($milikSendiri)
                    <button
                      type="button"
                      class="ch-menu-item"
                      onclick="chOpenInfoPanel(@js($isiUtama), @js($waktuKirimLengkap), @js($waktuDibacaLengkap), event)"
                    >
                      Info Pesan
                    </button>
                  @endif

                  @if($percakapan->status === 'terbuka')
                    <button
                      type="button"
                      class="ch-menu-item"
                      onclick="chStartReply(@js($namaPengirim), @js($cuplikanBalas), event)"
                    >
                      Balas
                    </button>
                  @endif

                  <button
                    type="button"
                    class="ch-menu-item"
                    onclick="chCopyText(@js($isiUtama), event)"
                  >
                    Salin
                  </button>

                  @if($milikSendiri)
                    <button
                      type="button"
                      class="ch-menu-item"
                      onclick="chOpenEditModal('{{ route('percakapan.anak.ubah', [$percakapan->id_percakapan, $pesan->id_pesan]) }}', @js($isiMentah), event)"
                    >
                      Ubah
                    </button>
                    <div class="ch-menu-sep"></div>
                    <button
                      type="button"
                      class="ch-menu-item ch-menu-danger"
                      onclick="chOpenDeleteMsgModal('{{ route('percakapan.anak.hapus', [$percakapan->id_percakapan, $pesan->id_pesan]) }}', @js($cuplikanBalas), event)"
                    >
                      Hapus
                    </button>
                  @endif
                </div>

                @if(! $milikSendiri)
                  <div class="ch-sender-label">{{ $namaPengirim }}</div>
                @endif

                @if($quotedNama !== null)
                  <div class="ch-quote-box">
                    <div class="ch-quote-name">{{ $quotedNama }}</div>
                    <div class="ch-quote-text">{{ $quotedTeks }}</div>
                  </div>
                @endif

                <div>{!! nl2br(e($isiUtama)) !!}</div>

                <div class="ch-msg-meta">
                  <span>{{ $waktuKirimJam }}</span>
                  @if($milikSendiri)
                    @if($pesan->dibaca_pada)
                      <span class="ch-tick-read" title="Dibaca pada {{ $waktuDibacaLengkap }}">&#10003;&#10003;</span>
                    @else
                      <span class="ch-tick-sent" title="Terkirim">&#10003;</span>
                    @endif
                  @endif
                </div>
              </div>
            </div>
          @endforeach
        @endif
      </div>

      <div class="ch-composer">
        @if($percakapan->status === 'terbuka')
          <div class="ch-reply-bar" id="chReplyBar">
            <div class="ch-reply-info">
              <div class="ch-reply-who" id="chReplyWho"></div>
              <div class="ch-reply-snippet" id="chReplySnippet"></div>
            </div>
            <button type="button" class="ch-close-x" title="Batalkan balasan" onclick="chCancelReply()">&times;</button>
          </div>

          <form method="POST" action="{{ route('percakapan.anak.store', $percakapan->id_percakapan) }}" id="chSendForm" style="margin:0;">
            @csrf
            <input type="hidden" name="balas_ke_nama" id="chReplyNamaInput" value="">
            <input type="hidden" name="balas_ke_cuplikan" id="chReplyCuplikanInput" value="">

            <div class="ch-form-row">
              <textarea
                name="isi"
                id="chMessageInput"
                class="ch-textarea"
                rows="1"
                maxlength="2000"
                placeholder="Tulis pesan pribadi untuk {{ $namaLawan }}... (Enter untuk kirim, Shift+Enter baris baru)"
                required
              >{{ old('isi') }}</textarea>
              <button type="submit" class="ch-btn ch-btn-dark" style="padding:10px 18px;">Kirim</button>
            </div>
          </form>
        @else
          <div class="ch-closed-banner">
            Percakapan ini berstatus <strong>Tertutup</strong>. Klik <strong>Buka Kembali</strong> di kanan atas untuk mengirim pesan lagi.
          </div>
        @endif
      </div>
    </div>

    <!-- Panel Samping Info Pesan (ala WA Web) -->
    <aside class="ch-info-panel" id="chInfoPanel" aria-label="Info Pesan">
      <div class="ch-info-head">
        <h2 class="ch-info-title">Info Pesan</h2>
        <button type="button" class="ch-close-x" title="Tutup Info Pesan" onclick="chCloseInfoPanel()">&times;</button>
      </div>
      <div class="ch-info-body">
        <div class="ch-info-preview" id="chInfoPreview"></div>
        <div class="ch-info-card">
          <div class="ch-info-item">
            <span class="ch-info-label"><span class="ch-tick-read">&#10003;&#10003;</span> Dibaca</span>
            <span class="ch-info-val" id="chInfoDibaca">-</span>
          </div>
          <div style="height:1px;background:#e5e7eb;"></div>
          <div class="ch-info-item">
            <span class="ch-info-label"><span class="ch-tick-sent">&#10003;</span> Terkirim</span>
            <span class="ch-info-val" id="chInfoTerkirim">-</span>
          </div>
        </div>
      </div>
    </aside>
  </div>
</div>

<!-- Modal Ubah Pesan -->
<div class="ch-modal-backdrop" id="chEditModal" onclick="if(event.target === this) chCloseModals()">
  <div class="ch-modal">
    <h3 class="ch-modal-title">Ubah Pesan</h3>
    <form method="POST" id="chEditForm" action="" style="margin:0;">
      @csrf
      @method('PATCH')
      <textarea
        name="isi"
        id="chEditTextarea"
        class="ch-textarea"
        style="width:100%;min-height:105px;max-height:240px;resize:vertical;"
        maxlength="2000"
        required
      ></textarea>
      <div class="ch-modal-actions">
        <button type="button" class="ch-btn" onclick="chCloseModals()">Batal</button>
        <button type="submit" class="ch-btn ch-btn-dark">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Konfirmasi Hapus Pesan -->
<div class="ch-modal-backdrop" id="chDeleteMsgModal" onclick="if(event.target === this) chCloseModals()">
  <div class="ch-modal">
    <h3 class="ch-modal-title">Hapus pesan ini?</h3>
    <p class="ch-modal-desc" id="chDeleteMsgDesc">Pesan yang dihapus akan hilang permanen dari ruang percakapan.</p>
    <div class="ch-modal-actions">
      <button type="button" class="ch-btn" onclick="chCloseModals()">Batal</button>
      <form method="POST" id="chDeleteMsgForm" action="" style="margin:0;">
        @csrf
        @method('DELETE')
        <button type="submit" class="ch-btn ch-btn-danger-solid">Ya, Hapus Pesan</button>
      </form>
    </div>
  </div>
</div>

<!-- Modal Konfirmasi Hapus Percakapan -->
<div class="ch-modal-backdrop" id="chDeleteChatModal" onclick="if(event.target === this) chCloseModals()">
  <div class="ch-modal">
    <h3 class="ch-modal-title">Hapus percakapan secara permanen?</h3>
    <p class="ch-modal-desc">Seluruh riwayat pesan bersama <strong>{{ $namaLawan }}</strong> akan terhapus permanen dan tidak dapat dikembalikan.</p>
    <div class="ch-modal-actions">
      <button type="button" class="ch-btn" onclick="chCloseModals()">Batal</button>
      <form method="POST" action="{{ route('percakapan.destroy', $percakapan->id_percakapan) }}" style="margin:0;">
        @csrf
        @method('DELETE')
        <button type="submit" class="ch-btn ch-btn-danger-solid">Ya, Hapus Percakapan</button>
      </form>
    </div>
  </div>
</div>

<div class="ch-toast" id="chToast"></div>

<script>
  let chToastTimer = null;

  function chShowToast(msg) {
    const el = document.getElementById('chToast');
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(chToastTimer);
    chToastTimer = setTimeout(() => el.classList.remove('show'), 2200);
  }

  function chCloseAllMenus() {
    document.querySelectorAll('.ch-dropdown.show').forEach(el => el.classList.remove('show'));
    document.querySelectorAll('.ch-bubble.menu-active').forEach(el => el.classList.remove('menu-active'));
  }

  function chToggleMsgMenu(id, event) {
    event.stopPropagation();
    const menu = document.getElementById('ch-menu-' + id);
    const bubble = document.getElementById('ch-bubble-' + id);
    const wasOpen = menu && menu.classList.contains('show');
    chCloseAllMenus();
    if (!wasOpen && menu && bubble) {
      menu.classList.add('show');
      bubble.classList.add('menu-active');
    }
  }

  function chOpenInfoPanel(isi, terkirim, dibaca, event) {
    event.stopPropagation();
    chCloseAllMenus();
    document.getElementById('chInfoPreview').textContent = isi;
    document.getElementById('chInfoTerkirim').textContent = terkirim || '-';
    document.getElementById('chInfoDibaca').textContent = dibaca ? dibaca : 'Belum dibaca';
    document.getElementById('chInfoPanel').classList.add('show');
  }

  function chCloseInfoPanel() {
    document.getElementById('chInfoPanel').classList.remove('show');
  }

  function chStartReply(namaPengirim, cuplikan, event) {
    event.stopPropagation();
    chCloseAllMenus();
    document.getElementById('chReplyWho').textContent = namaPengirim;
    document.getElementById('chReplySnippet').textContent = cuplikan;
    document.getElementById('chReplyNamaInput').value = namaPengirim;
    document.getElementById('chReplyCuplikanInput').value = cuplikan;
    document.getElementById('chReplyBar').classList.add('show');
    const input = document.getElementById('chMessageInput');
    if (input) input.focus();
  }

  function chCancelReply() {
    document.getElementById('chReplyNamaInput').value = '';
    document.getElementById('chReplyCuplikanInput').value = '';
    document.getElementById('chReplyBar').classList.remove('show');
  }

  function chCopyText(teks, event) {
    event.stopPropagation();
    chCloseAllMenus();
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(teks).then(() => chShowToast('Pesan disalin ke clipboard.'));
    } else {
      const ta = document.createElement('textarea');
      ta.value = teks;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      document.body.removeChild(ta);
      chShowToast('Pesan disalin ke clipboard.');
    }
  }

  function chOpenEditModal(actionUrl, isi, event) {
    event.stopPropagation();
    chCloseAllMenus();
    document.getElementById('chEditForm').action = actionUrl;
    const ta = document.getElementById('chEditTextarea');
    ta.value = isi;
    document.getElementById('chEditModal').classList.add('show');
    ta.focus();
  }

  function chOpenDeleteMsgModal(actionUrl, cuplikan, event) {
    event.stopPropagation();
    chCloseAllMenus();
    document.getElementById('chDeleteMsgForm').action = actionUrl;
    document.getElementById('chDeleteMsgDesc').textContent = 'Pesan "' + cuplikan + '" akan dihapus permanen dari ruang percakapan.';
    document.getElementById('chDeleteMsgModal').classList.add('show');
  }

  function chOpenDeleteChatModal() {
    chCloseAllMenus();
    document.getElementById('chDeleteChatModal').classList.add('show');
  }

  function chCloseModals() {
    document.querySelectorAll('.ch-modal-backdrop.show').forEach(el => el.classList.remove('show'));
  }

  function chToggleSearch() {
    const bar = document.getElementById('chSearchBar');
    if (bar.classList.contains('show')) {
      chCloseSearch();
    } else {
      bar.classList.add('show');
      document.getElementById('chSearchInput').focus();
    }
  }

  function chCloseSearch() {
    document.getElementById('chSearchBar').classList.remove('show');
    document.getElementById('chSearchInput').value = '';
    chFilterMessages();
  }

  function chFilterMessages() {
    const q = document.getElementById('chSearchInput').value.trim().toLowerCase();
    const rows = document.querySelectorAll('.ch-msg-row');
    let matchCount = 0;

    rows.forEach(row => {
      const bubble = row.querySelector('.ch-bubble');
      const text = row.dataset.searchText || '';
      if (!q) {
        row.classList.remove('hidden-search');
        if (bubble) bubble.classList.remove('search-hit');
      } else if (text.includes(q)) {
        row.classList.remove('hidden-search');
        if (bubble) bubble.classList.add('search-hit');
        matchCount++;
      } else {
        row.classList.add('hidden-search');
        if (bubble) bubble.classList.remove('search-hit');
      }
    });

    const countEl = document.getElementById('chSearchCount');
    countEl.textContent = q ? (matchCount + ' ditemukan') : '';
  }

  document.addEventListener('click', chCloseAllMenus);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      chCloseAllMenus();
      chCloseModals();
      chCloseInfoPanel();
    }
  });

  // Kirim cepat dengan Enter (Shift+Enter untuk baris baru)
  const msgInput = document.getElementById('chMessageInput');
  if (msgInput) {
    msgInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        if (msgInput.value.trim() !== '') {
          document.getElementById('chSendForm').submit();
        }
      }
    });
  }

  // Auto-scroll ke pesan terbaru
  const area = document.getElementById('chMessagesArea');
  if (area) {
    area.scrollTop = area.scrollHeight;
  }
</script>
@endsection