@extends('layouts.portal')

@section('title', 'Percakapan Pribadi')

@section('content')
<style>
  .pc-wrap { width: 100%; max-width: 100%; margin: 0; }
  .pc-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 12px; flex-wrap: wrap; }
  .pc-title { font-size: 23px; font-weight: 800; margin: 0 0 4px; color: #111827; }
  .pc-sub { font-size: 12.5px; color: #6b7280; margin: 0; }

  .pc-toolbar { display: flex; align-items: center; gap: 8px; flex-wrap: nowrap; }
  .pc-input { border: 1.5px solid #111827; border-radius: 9px; padding: 7px 12px; font-size: 13px; background: #fff; color: #111827; width: 220px; }
  .pc-btn { display: inline-flex; align-items: center; gap: 6px; border: 1.5px solid #111827; border-radius: 9px; padding: 7px 14px; font-size: 13px; font-weight: 700; text-decoration: none; cursor: pointer; background: #fff; color: #111827; white-space: nowrap; transition: transform .1s ease; }
  .pc-btn:hover { transform: translate(-1px, -1px); box-shadow: 2px 2px 0 #111827; }
  .pc-btn-dark { background: #111827; color: #fff; }
  .pc-btn-green { background: #dcfce7; color: #14532d; }
  .pc-btn-danger { background: #dc2626; color: #fff; }

  .pc-badges { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
  .pc-badge { display: inline-flex; align-items: center; gap: 6px; border: 1.5px solid #111827; border-radius: 8px; padding: 5px 11px; font-size: 12px; font-weight: 700; background: #fff; color: #111827; }
  .pc-badge-yellow { background: #fef3c7; font-weight: 500; }
  .pc-badge-green { background: #ecfdf5; color: #166534; }

  .pc-alert { border: 2px solid #111827; border-radius: 12px; padding: 12px 15px; margin-bottom: 16px; font-size: 13.5px; font-weight: 600; box-shadow: 2px 2px 0 #111827; }
  .pc-alert-ok { background: #dcfce7; color: #14532d; }
  .pc-alert-err { background: #fee2e2; color: #7f1d1d; }
  .pc-alert-info { background: #fef9c3; color: #713f12; }

  .pc-card { background: #fff; border: 2px solid #111827; border-radius: 14px; padding: 20px 22px; margin-bottom: 18px; box-shadow: 3px 3px 0 #111827; }
  .pc-card-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
  .pc-card-title { font-size: 15.5px; font-weight: 800; margin: 0; color: #111827; }
  .pc-card-hint { font-size: 12px; color: #6b7280; margin: 2px 0 0; }

  .pc-pengajar-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px; }
  .pc-pengajar-item { display: flex; align-items: center; justify-content: space-between; gap: 12px; border: 1.5px solid #111827; border-radius: 12px; padding: 16px 15px; min-height: 82px; background: #fff; }
  .pc-pengajar-info { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1; }
  .pc-avatar { width: 36px; height: 36px; border-radius: 999px; background: #111827; color: #fff; font-weight: 800; font-size: 14px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
  .pc-name { font-size: 13px; font-weight: 800; color: #111827; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .pc-meta { font-size: 11.5px; color: #6b7280; line-height: 1.3; margin-top: 2px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

  .pc-filters { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
  .pc-chip { display: inline-flex; align-items: center; border: 1.5px solid #111827; border-radius: 999px; padding: 3px 10px; font-size: 11.5px; font-weight: 700; text-decoration: none; background: #fff; color: #111827; }
  .pc-chip-active { background: #111827; color: #fff; }

  .pc-list { display: flex; flex-direction: column; gap: 12px; }
  .pc-row { position: relative; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; border: 1.5px solid #111827; border-radius: 12px; padding: 17px 18px; min-height: 78px; background: #fff; transition: background .12s ease; }
  .pc-row:hover { background: #f9fafb; }
  .pc-row-unread { background: #fefce8; }
  .pc-row-unread:hover { background: #fef9c3; }
  .pc-row-open { z-index: 30; }
  .pc-row-left { display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1; }
  .pc-row-body { min-width: 0; flex: 1; }
  .pc-row-top { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; margin-bottom: 3px; }
  .pc-pill { display: inline-flex; align-items: center; border: 1.5px solid #111827; border-radius: 999px; padding: 1px 8px; font-size: 11px; font-weight: 700; background: #fff; color: #111827; }
  .pc-pill-open { background: #dcfce7; color: #14532d; }
  .pc-pill-closed { background: #e5e7eb; color: #374151; }
  .pc-pill-unread { background: #111827; color: #fff; }
  .pc-preview { font-size: 13px; color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 620px; }
  .pc-row-right { display: flex; flex-direction: column; align-items: flex-end; gap: 6px; flex-shrink: 0; }
  .pc-row-actions { position: relative; display: flex; align-items: center; gap: 6px; }
  .pc-time { font-size: 11.5px; color: #6b7280; font-weight: 600; }
  .pc-empty { text-align: center; padding: 28px 16px; color: #6b7280; font-size: 14px; }

  .pc-chevron-btn {
    width: 31px;
    height: 31px;
    border-radius: 9px;
    border: 1.5px solid #111827;
    background: #fff;
    color: #111827;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    opacity: 0;
    pointer-events: none;
    transition: opacity .15s ease, background .12s ease;
  }
  .pc-row:hover .pc-chevron-btn,
  .pc-row:focus-within .pc-chevron-btn,
  .pc-row-open .pc-chevron-btn {
    opacity: 1;
    pointer-events: auto;
  }
  .pc-chevron-btn:hover { background: #f3f4f6; }

  .pc-dropdown {
    position: absolute;
    top: calc(100% + 6px);
    right: 0;
    width: 220px;
    background: #fff;
    border: 2px solid #111827;
    border-radius: 11px;
    box-shadow: 4px 4px 0 #111827;
    padding: 5px;
    z-index: 40;
    display: none;
  }
  .pc-dropdown.show { display: block; }
  .pc-menu-item {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 10px;
    border: none;
    border-radius: 7px;
    background: transparent;
    color: #111827;
    font-size: 12.5px;
    font-weight: 600;
    text-align: left;
    cursor: pointer;
  }
  .pc-menu-item:hover { background: #f3f4f6; }
  .pc-menu-sep { height: 1px; background: #e5e7eb; margin: 4px 6px; }
  .pc-menu-danger { color: #b91c1c; }
  .pc-menu-danger:hover { background: #fee2e2; }

  .pc-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(17, 24, 39, 0.48);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
    z-index: 90;
  }
  .pc-modal-backdrop.show { display: flex; }
  .pc-modal {
    width: 100%;
    max-width: 460px;
    background: #fff;
    border: 2px solid #111827;
    border-radius: 14px;
    padding: 20px 22px;
    box-shadow: 5px 5px 0 #111827;
  }
  .pc-modal-title { font-size: 16.5px; font-weight: 800; margin: 0 0 8px; color: #111827; }
  .pc-modal-desc { font-size: 13.5px; color: #4b5563; margin: 0 0 18px; line-height: 1.5; }
  .pc-modal-actions { display: flex; justify-content: flex-end; gap: 8px; }

  @media (max-width: 720px) {
    .pc-chevron-btn { opacity: 1; pointer-events: auto; }
    .pc-toolbar { flex-wrap: wrap; }
    .pc-input { width: 100%; }
  }
</style>

<div class="pc-wrap">
  <div class="pc-header">
    <div>
      <h1 class="pc-title">PBI-17 — Percakapan Pribadi</h1>
      <p class="pc-sub">PBI-17 · Interaksi dan Konsultasi (PBI-17) · Penanggung Jawab: Ahmad Dzakki Nafiis Naaaifah (Sprint 2)</p>
    </div>

    @if($user->peran !== 'admin')
      <form method="GET" action="{{ route('percakapan.index') }}" class="pc-toolbar">
        @if($statusFilter !== null)
          <input type="hidden" name="status" value="{{ $statusFilter }}">
        @endif
        <input
          type="text"
          name="q"
          value="{{ $kataKunci }}"
          placeholder="Cari percakapan pribadi..."
          class="pc-input"
        >
        <button type="submit" class="pc-btn">Cari</button>
        @if($kataKunci !== '')
          <a href="{{ route('percakapan.index', $statusFilter ? ['status' => $statusFilter] : []) }}" class="pc-btn">Reset</a>
        @endif
        @if($user->peran === 'siswa')
          <a href="{{ route('percakapan.create') }}" class="pc-btn pc-btn-dark">+ Percakapan Baru</a>
        @endif
      </form>
    @endif
  </div>

  <div class="pc-badges">
    <span class="pc-badge pc-badge-yellow">Modul: <strong>Interaksi dan Konsultasi (PBI-17)</strong> · PIC: <strong>Ahmad Dzakki Nafiis Naaaifah</strong></span>
    <span class="pc-badge">Menampilkan {{ $daftarPercakapan->count() }} percakapan</span>
    @if($user->peran !== 'admin')
      <span class="pc-badge pc-badge-green">Peran Anda dapat mengubah data</span>
    @endif
  </div>

  @if(session('sukses'))
    <div class="pc-alert pc-alert-ok">{{ session('sukses') }}</div>
  @endif

  @if($errors->any())
    <div class="pc-alert pc-alert-err">{{ $errors->first() }}</div>
  @endif

  @if($user->peran === 'admin')
    <div class="pc-alert pc-alert-info">
      Percakapan pribadi bersifat rahasia dan hanya dapat diakses oleh siswa serta pengajar yang terlibat langsung. Akun admin tidak dapat melihat atau membuka isi percakapan pribadi.
    </div>
  @else
    @if($user->peran === 'siswa' && $daftarPengajar->isNotEmpty())
      <div class="pc-card">
        <div class="pc-card-head">
          <div>
            <h2 class="pc-card-title">Mulai Chat dengan Pengajar</h2>
            <p class="pc-card-hint">Pilih pengajar untuk langsung membuka ruang percakapan pribadi 1-on-1.</p>
          </div>
          <span class="pc-pill">{{ $daftarPengajar->count() }} Pengajar</span>
        </div>

        <div class="pc-pengajar-grid">
          @foreach($daftarPengajar as $pengajar)
            @php
              $namaPengajar = $pengajar->pengguna?->nama ?? 'Pengajar';
              $inisial = strtoupper(mb_substr($namaPengajar, 0, 1));
              $infoPengajar = $pengajar->pendidikan_terakhir ?? ($pengajar->keahlian ?? 'Pengajar BelajarYuk');
              $idSudahAda = $percakapanPerPengajar[$pengajar->id_pengajar] ?? null;
            @endphp
            <div class="pc-pengajar-item">
              <div class="pc-pengajar-info">
                <span class="pc-avatar">{{ $inisial }}</span>
                <div style="min-width:0;flex:1;">
                  <div class="pc-name" title="{{ $namaPengajar }}">{{ $namaPengajar }}</div>
                  <div class="pc-meta" title="{{ $infoPengajar }}">{{ $infoPengajar }}</div>
                </div>
              </div>
              @if($idSudahAda)
                <a href="{{ route('percakapan.show', $idSudahAda) }}" class="pc-btn pc-btn-green" style="padding:5px 11px;font-size:12px;">Lanjutkan</a>
              @else
                <form method="POST" action="{{ route('percakapan.store') }}" style="margin:0;">
                  @csrf
                  <input type="hidden" name="id_pengajar" value="{{ $pengajar->id_pengajar }}">
                  <button type="submit" class="pc-btn pc-btn-dark" style="padding:5px 11px;font-size:12px;">Chat</button>
                </form>
              @endif
            </div>
          @endforeach
        </div>
      </div>
    @endif

    <div class="pc-card">
      <div class="pc-card-head">
        <div>
          <h2 class="pc-card-title">Daftar Percakapan Anda</h2>
          <p class="pc-card-hint">Diurutkan dari aktivitas pesan terbaru. Arahkan kursor ke baris chat untuk memunculkan menu &#8964;.</p>
        </div>
        <div class="pc-filters">
          <a href="{{ route('percakapan.index', $kataKunci !== '' ? ['q' => $kataKunci] : []) }}" class="pc-chip {{ $statusFilter === null ? 'pc-chip-active' : '' }}">Semua</a>
          <a href="{{ route('percakapan.index', array_filter(['q' => $kataKunci, 'status' => 'terbuka'])) }}" class="pc-chip {{ $statusFilter === 'terbuka' ? 'pc-chip-active' : '' }}">Terbuka</a>
          <a href="{{ route('percakapan.index', array_filter(['q' => $kataKunci, 'status' => 'tertutup'])) }}" class="pc-chip {{ $statusFilter === 'tertutup' ? 'pc-chip-active' : '' }}">Tertutup</a>
          @if($totalBelumDibaca > 0)
            <span class="pc-pill pc-pill-unread" style="margin-left:4px;">{{ $totalBelumDibaca }} belum dibaca</span>
          @endif
          <span class="pc-time" style="margin-left:6px;">{{ $daftarPercakapan->count() }} percakapan</span>
        </div>
      </div>

      @if($daftarPercakapan->isEmpty())
        <div class="pc-empty">
          Belum ada percakapan pribadi yang ditemukan.
          @if($user->peran === 'siswa')
            Pilih salah satu pengajar di atas atau klik <strong>+ Percakapan Baru</strong> untuk mulai berkonsultasi.
          @endif
        </div>
      @else
        <div class="pc-list">
          @foreach($daftarPercakapan as $item)
            @php
              $lawan = $user->peran === 'siswa' ? $item->pengajar?->pengguna : $item->siswa?->pengguna;
              $namaLawan = $lawan?->nama ?? 'Peserta';
              $peranLawan = $user->peran === 'siswa' ? 'Pengajar' : 'Siswa';
              $inisialLawan = strtoupper(mb_substr($namaLawan, 0, 1));
              $pesanTerakhir = $item->pesan->first();
              $belumDibaca = $belumDibacaPerPercakapan[$item->id_percakapan] ?? 0;

              $cuplikan = 'Belum ada pesan pada percakapan ini.';
              if ($pesanTerakhir) {
                  $isiBersih = preg_replace('/^> \[Balas: [^\]]+\] [^\r\n]*[\r\n]+/u', '', (string) $pesanTerakhir->isi) ?? (string) $pesanTerakhir->isi;
                  $prefix = (int) $pesanTerakhir->id_pengguna_pengirim === (int) $user->id_pengguna ? 'Anda: ' : '';
                  $cuplikan = $prefix . \Illuminate\Support\Str::limit(trim($isiBersih), 100);
              }

              $waktuMentah = $pesanTerakhir?->waktu_kirim ?? $item->terbuka_pada;
              $waktuTampil = $waktuMentah ? \Illuminate\Support\Carbon::parse($waktuMentah)->format('d M Y H:i') : '-';
            @endphp
            <div class="pc-row {{ $belumDibaca > 0 ? 'pc-row-unread' : '' }}" data-row-id="{{ $item->id_percakapan }}">
              <div class="pc-row-left">
                <span class="pc-avatar">{{ $inisialLawan }}</span>
                <div class="pc-row-body">
                  <div class="pc-row-top">
                    <span class="pc-name">{{ $namaLawan }}</span>
                    <span class="pc-pill">{{ $peranLawan }}</span>
                    <span class="pc-pill {{ $item->status === 'terbuka' ? 'pc-pill-open' : 'pc-pill-closed' }}">
                      {{ ucfirst($item->status) }}
                    </span>
                  </div>
                  <div class="pc-preview">{{ $cuplikan }}</div>
                </div>
              </div>
              <div class="pc-row-right">
                <span class="pc-time">{{ $waktuTampil }}</span>
                <div class="pc-row-actions">
                  @if($belumDibaca > 0)
                    <span class="pc-pill pc-pill-unread">{{ $belumDibaca }} baru</span>
                  @endif
                  <a href="{{ route('percakapan.show', $item->id_percakapan) }}" class="pc-btn" style="padding:5px 12px;font-size:12.5px;">
                    Buka Chat &rarr;
                  </a>
                  <button
                    type="button"
                    class="pc-chevron-btn"
                    title="Opsi percakapan"
                    aria-label="Opsi percakapan"
                    onclick="pcToggleMenu({{ $item->id_percakapan }}, event)"
                  >
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                  </button>

                  <div class="pc-dropdown" id="pc-menu-{{ $item->id_percakapan }}">
                    <form method="POST" action="{{ route('percakapan.status-baca', $item->id_percakapan) }}" style="margin:0;">
                      @csrf
                      @method('PATCH')
                      <input type="hidden" name="aksi" value="{{ $belumDibaca > 0 ? 'dibaca' : 'belum_dibaca' }}">
                      <button type="submit" class="pc-menu-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        {{ $belumDibaca > 0 ? 'Tandai sudah dibaca' : 'Tandai belum dibaca' }}
                      </button>
                    </form>

                    <form method="POST" action="{{ route('percakapan.partial', $item->id_percakapan) }}" style="margin:0;">
                      @csrf
                      @method('PATCH')
                      <input type="hidden" name="status" value="{{ $item->status === 'terbuka' ? 'tertutup' : 'terbuka' }}">
                      <input type="hidden" name="kembali_ke" value="index">
                      <button type="submit" class="pc-menu-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        {{ $item->status === 'terbuka' ? 'Tutup percakapan' : 'Buka kembali percakapan' }}
                      </button>
                    </form>

                    <div class="pc-menu-sep"></div>

                    <button
                      type="button"
                      class="pc-menu-item pc-menu-danger"
                      onclick="pcOpenDeleteModal('{{ route('percakapan.destroy', $item->id_percakapan) }}', @js($namaLawan), event)"
                    >
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>
                      Hapus percakapan
                    </button>
                  </div>
                </div>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  @endif
</div>

<div class="pc-modal-backdrop" id="pcDeleteModal" onclick="if(event.target === this) pcCloseDeleteModal()">
  <div class="pc-modal">
    <h3 class="pc-modal-title">Hapus percakapan secara permanen?</h3>
    <p class="pc-modal-desc" id="pcDeleteModalDesc">Seluruh riwayat pesan pada percakapan ini akan dihapus permanen dan tidak dapat dikembalikan.</p>
    <div class="pc-modal-actions">
      <button type="button" class="pc-btn" onclick="pcCloseDeleteModal()">Batal</button>
      <form method="POST" id="pcDeleteForm" action="" style="margin:0;">
        @csrf
        @method('DELETE')
        <button type="submit" class="pc-btn pc-btn-danger">Ya, Hapus Permanen</button>
      </form>
    </div>
  </div>
</div>

<script>
  function pcCloseAllMenus() {
    document.querySelectorAll('.pc-dropdown.show').forEach(el => el.classList.remove('show'));
    document.querySelectorAll('.pc-row.pc-row-open').forEach(el => el.classList.remove('pc-row-open'));
  }

  function pcToggleMenu(id, event) {
    event.stopPropagation();
    const menu = document.getElementById('pc-menu-' + id);
    const row = document.querySelector('[data-row-id="' + id + '"]');
    const wasOpen = menu && menu.classList.contains('show');
    pcCloseAllMenus();
    if (!wasOpen && menu && row) {
      menu.classList.add('show');
      row.classList.add('pc-row-open');
    }
  }

  function pcOpenDeleteModal(actionUrl, namaLawan, event) {
    event.stopPropagation();
    pcCloseAllMenus();
    document.getElementById('pcDeleteForm').action = actionUrl;
    document.getElementById('pcDeleteModalDesc').textContent =
      'Percakapan pribadi dengan ' + namaLawan + ' beserta seluruh riwayat pesannya akan dihapus permanen dan tidak dapat dikembalikan.';
    document.getElementById('pcDeleteModal').classList.add('show');
  }

  function pcCloseDeleteModal() {
    document.getElementById('pcDeleteModal').classList.remove('show');
  }

  document.addEventListener('click', pcCloseAllMenus);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      pcCloseAllMenus();
      pcCloseDeleteModal();
    }
  });
</script>
@endsection