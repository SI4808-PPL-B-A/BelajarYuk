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

  .pc-badges { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
  .pc-badge { display: inline-flex; align-items: center; gap: 6px; border: 1.5px solid #111827; border-radius: 8px; padding: 5px 11px; font-size: 12px; font-weight: 700; background: #fff; color: #111827; }
  .pc-badge-yellow { background: #fef3c7; font-weight: 500; }
  .pc-badge-green { background: #ecfdf5; color: #166534; }
  .pc-badge-red { background: #fee2e2; color: #991b1b; }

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
  .pc-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; border: 1.5px solid #111827; border-radius: 12px; padding: 17px 18px; min-height: 78px; background: #fff; transition: background .12s ease; }
  .pc-row:hover { background: #f9fafb; }
  .pc-row-unread { background: #fefce8; }
  .pc-row-unread:hover { background: #fef9c3; }
  .pc-row-left { display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1; }
  .pc-row-body { min-width: 0; flex: 1; }
  .pc-row-top { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; margin-bottom: 3px; }
  .pc-pill { display: inline-flex; align-items: center; border: 1.5px solid #111827; border-radius: 999px; padding: 1px 8px; font-size: 11px; font-weight: 700; background: #fff; color: #111827; }
  .pc-pill-open { background: #dcfce7; color: #14532d; }
  .pc-pill-closed { background: #e5e7eb; color: #374151; }
  .pc-pill-unread { background: #111827; color: #fff; }
  .pc-preview { font-size: 13px; color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 640px; }
  .pc-row-right { display: flex; flex-direction: column; align-items: flex-end; gap: 6px; flex-shrink: 0; }
  .pc-row-actions { display: flex; align-items: center; gap: 6px; }
  .pc-time { font-size: 11.5px; color: #6b7280; font-weight: 600; }
  .pc-empty { text-align: center; padding: 28px 16px; color: #6b7280; font-size: 14px; }

  @media (max-width: 720px) {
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
          <p class="pc-card-hint">Diurutkan dari aktivitas pesan terbaru.</p>
        </div>
        <div class="pc-filters">
          <a href="{{ route('percakapan.index', $kataKunci !== '' ? ['q' => $kataKunci] : []) }}" class="pc-chip {{ $statusFilter === null ? 'pc-chip-active' : '' }}">Semua</a>
          <a href="{{ route('percakapan.index', array_filter(['q' => $kataKunci, 'status' => 'terbuka'])) }}" class="pc-chip {{ $statusFilter === 'terbuka' ? 'pc-chip-active' : '' }}">Terbuka</a>
          <a href="{{ route('percakapan.index', array_filter(['q' => $kataKunci, 'status' => 'tertutup'])) }}" class="pc-chip {{ $statusFilter === 'tertutup' ? 'pc-chip-active' : '' }}">Tertutup</a>
          @if($totalBelumDibaca > 0)<span class="pc-pill pc-pill-unread" style="margin-left:4px;">{{ $totalBelumDibaca }} belum dibaca</span>@endif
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
            <div class="pc-row {{ $belumDibaca > 0 ? 'pc-row-unread' : '' }}">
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
                </div>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  @endif
</div>
@endsection