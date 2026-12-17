@extends('layouts.portal')

@section('title', 'Percakapan Pribadi')

@section('content')
<style>
  .pc-wrap { width: 100%; max-width: 100%; margin: 0; }
  .pc-header { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 14px; margin-bottom: 16px; }
  .pc-title { font-size: 24px; font-weight: 800; margin: 0 0 4px; color: #111827; }
  .pc-sub { font-size: 13.5px; color: #4b5563; margin: 0; }
  .pc-toolbar { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
  .pc-input { border: 2px solid #111827; border-radius: 10px; padding: 8px 12px; font-size: 13.5px; background: #fff; color: #111827; min-width: 210px; }
  .pc-select { border: 2px solid #111827; border-radius: 10px; padding: 8px 10px; font-size: 13.5px; background: #fff; color: #111827; font-weight: 600; }
  .pc-btn { display: inline-flex; align-items: center; gap: 6px; border: 2px solid #111827; border-radius: 10px; padding: 8px 14px; font-size: 13.5px; font-weight: 700; text-decoration: none; cursor: pointer; background: #fff; color: #111827; transition: transform .1s ease; }
  .pc-btn:hover { transform: translate(-1px, -1px); box-shadow: 2px 2px 0 #111827; }
  .pc-btn-dark { background: #111827; color: #fff; }
  .pc-btn-green { background: #dcfce7; color: #14532d; }

  .pc-badges { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
  .pc-badge { display: inline-flex; align-items: center; gap: 6px; border: 2px solid #111827; border-radius: 9px; padding: 5px 11px; font-size: 12.5px; font-weight: 700; background: #fff; color: #111827; }
  .pc-badge-yellow { background: #fef08a; }
  .pc-badge-green { background: #dcfce7; color: #14532d; }
  .pc-badge-red { background: #fee2e2; color: #991b1b; }

  .pc-alert { border: 2px solid #111827; border-radius: 12px; padding: 12px 15px; margin-bottom: 16px; font-size: 13.5px; font-weight: 600; box-shadow: 2px 2px 0 #111827; }
  .pc-alert-ok { background: #dcfce7; color: #14532d; }
  .pc-alert-err { background: #fee2e2; color: #7f1d1d; }
  .pc-alert-info { background: #fef9c3; color: #713f12; }

  .pc-card { background: #fff; border: 2px solid #111827; border-radius: 14px; padding: 18px 20px; margin-bottom: 18px; box-shadow: 3px 3px 0 #111827; }
  .pc-card-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1.5px solid #e5e7eb; }
  .pc-card-title { font-size: 16px; font-weight: 800; margin: 0; color: #111827; }
  .pc-card-hint { font-size: 12.5px; color: #6b7280; margin: 2px 0 0; }

  .pc-pengajar-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(225px, 1fr)); gap: 10px; }
  .pc-pengajar-item { display: flex; align-items: center; justify-content: space-between; gap: 10px; border: 1.5px solid #111827; border-radius: 12px; padding: 10px 12px; background: #fafafa; }
  .pc-pengajar-info { display: flex; align-items: center; gap: 10px; min-width: 0; }
  .pc-avatar { width: 38px; height: 38px; border-radius: 999px; background: #111827; color: #fff; font-weight: 800; font-size: 15px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
  .pc-name { font-size: 13.5px; font-weight: 800; color: #111827; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .pc-meta { font-size: 11.5px; color: #6b7280; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

  .pc-list { display: flex; flex-direction: column; gap: 10px; }
  .pc-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; border: 1.5px solid #111827; border-radius: 12px; padding: 13px 15px; background: #fff; transition: background .12s ease; }
  .pc-row:hover { background: #f9fafb; }
  .pc-row-left { display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1; }
  .pc-row-body { min-width: 0; flex: 1; }
  .pc-row-top { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; margin-bottom: 3px; }
  .pc-pill { display: inline-flex; align-items: center; border: 1.5px solid #111827; border-radius: 999px; padding: 1px 8px; font-size: 11px; font-weight: 700; background: #fff; color: #111827; }
  .pc-pill-open { background: #dcfce7; color: #14532d; }
  .pc-pill-closed { background: #e5e7eb; color: #374151; }
  .pc-pill-unread { background: #111827; color: #fff; }
  .pc-preview { font-size: 13px; color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 620px; }
  .pc-row-right { display: flex; flex-direction: column; align-items: flex-end; gap: 6px; flex-shrink: 0; }
  .pc-time { font-size: 11.5px; color: #6b7280; font-weight: 600; }
  .pc-empty { text-align: center; padding: 28px 16px; color: #6b7280; font-size: 14px; }
</style>

<div class="pc-wrap">
  <div class="pc-header">
    <div>
      <h1 class="pc-title">PBI-17 — Percakapan Pribadi</h1>
      <p class="pc-sub">Saluran konsultasi 1-on-1 yang privat antara siswa dan pengajar.</p>
    </div>

    @if($user->peran !== 'admin')
      <form method="GET" action="{{ route('percakapan.index') }}" class="pc-toolbar">
        <input
          type="text"
          name="q"
          value="{{ $kataKunci }}"
          placeholder="Cari nama atau isi pesan..."
          class="pc-input"
        >
        <select name="status" class="pc-select" onchange="this.form.submit()">
          <option value="" {{ $statusFilter === null ? 'selected' : '' }}>Semua Status</option>
          <option value="terbuka" {{ $statusFilter === 'terbuka' ? 'selected' : '' }}>Terbuka</option>
          <option value="tertutup" {{ $statusFilter === 'tertutup' ? 'selected' : '' }}>Tertutup</option>
        </select>
        <button type="submit" class="pc-btn">Cari</button>
        @if($kataKunci !== '' || $statusFilter !== null)
          <a href="{{ route('percakapan.index') }}" class="pc-btn">Reset</a>
        @endif
        @if($user->peran === 'siswa')
          <a href="{{ route('percakapan.create') }}" class="pc-btn pc-btn-dark">+ Percakapan Baru</a>
        @endif
      </form>
    @endif
  </div>

  <div class="pc-badges">
    <span class="pc-badge pc-badge-yellow">Modul: Interaksi &amp; Konsultasi (PBI-17)</span>
    <span class="pc-badge">Menampilkan {{ $daftarPercakapan->count() }} percakapan</span>
    @if($totalBelumDibaca > 0)
      <span class="pc-badge pc-badge-red">{{ $totalBelumDibaca }} pesan belum dibaca</span>
    @elseif($user->peran !== 'admin')
      <span class="pc-badge pc-badge-green">Semua pesan sudah dibaca</span>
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
            <p class="pc-card-hint">Pilih pengajar untuk langsung membuka atau melanjutkan ruang percakapan 1-on-1.</p>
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
                <div style="min-width:0;">
                  <div class="pc-name" title="{{ $namaPengajar }}">{{ $namaPengajar }}</div>
                  <div class="pc-meta" title="{{ $infoPengajar }}">{{ $infoPengajar }}</div>
                </div>
              </div>
              @if($idSudahAda)
                <a href="{{ route('percakapan.show', $idSudahAda) }}" class="pc-btn pc-btn-green" style="padding:5px 10px;font-size:12px;">Lanjutkan</a>
              @else
                <form method="POST" action="{{ route('percakapan.store') }}" style="margin:0;">
                  @csrf
                  <input type="hidden" name="id_pengajar" value="{{ $pengajar->id_pengajar }}">
                  <button type="submit" class="pc-btn pc-btn-dark" style="padding:5px 10px;font-size:12px;">Chat</button>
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
        <span class="pc-pill">{{ $daftarPercakapan->count() }} percakapan</span>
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
            <div class="pc-row">
              <div class="pc-row-left">
                <span class="pc-avatar">{{ $inisialLawan }}</span>
                <div class="pc-row-body">
                  <div class="pc-row-top">
                    <span class="pc-name">{{ $namaLawan }}</span>
                    <span class="pc-pill">{{ $peranLawan }}</span>
                    <span class="pc-pill {{ $item->status === 'terbuka' ? 'pc-pill-open' : 'pc-pill-closed' }}">
                      {{ ucfirst($item->status) }}
                    </span>
                    @if($belumDibaca > 0)
                      <span class="pc-pill pc-pill-unread">{{ $belumDibaca }} baru</span>
                    @endif
                  </div>
                  <div class="pc-preview">{{ $cuplikan }}</div>
                </div>
              </div>
              <div class="pc-row-right">
                <span class="pc-time">{{ $waktuTampil }}</span>
                <a href="{{ route('percakapan.show', $item->id_percakapan) }}" class="pc-btn" style="padding:6px 12px;font-size:12.5px;">
                  Buka Chat &rarr;
                </a>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  @endif
</div>
@endsection