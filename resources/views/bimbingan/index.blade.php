@extends('layouts.portal')

@section('title', 'Penjadwalan Bimbingan & Konsultasi')

@section('content')
<style>
  .b-wrap { width: 100%; max-width: 100%; margin: 0; }
  .b-header { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; margin-bottom: 18px; }
  .b-title { font-size: 24px; font-weight: 800; margin: 0 0 4px; color: #111827; }
  .b-sub { font-size: 13.5px; color: #4b5563; margin: 0; }
  .b-stats { display: flex; gap: 10px; flex-wrap: wrap; }
  .b-stat { background: #fff; border: 2px solid #111827; border-radius: 10px; padding: 8px 14px; min-width: 102px; box-shadow: 2px 2px 0 #111827; }
  .b-stat-lbl { font-size: 10.5px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #4b5563; }
  .b-stat-val { font-size: 18px; font-weight: 800; color: #111827; margin-top: 2px; }

  .b-alert { border: 2px solid #111827; border-radius: 10px; padding: 11px 14px; margin-bottom: 16px; font-size: 13.5px; font-weight: 500; }
  .b-alert-ok { background: #dcfce7; color: #14532d; }
  .b-alert-err { background: #fee2e2; color: #7f1d1d; }

  .b-card { background: #fff; border: 2px solid #111827; border-radius: 14px; padding: 18px 20px; margin-bottom: 18px; box-shadow: 3px 3px 0 #111827; }
  .b-card-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1.5px solid #e5e7eb; }
  .b-card-title { font-size: 16px; font-weight: 800; margin: 0; color: #111827; }
  .b-card-hint { font-size: 12px; color: #6b7280; }

  .b-form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; align-items: end; }
  .b-label { display: block; font-size: 12.5px; font-weight: 700; color: #111827; margin-bottom: 5px; }
  .b-input, .b-select { width: 100%; padding: 8px 11px; border: 1.5px solid #111827; border-radius: 8px; font-size: 13px; background: #fff; color: #111827; }
  .b-input:focus, .b-select:focus { outline: 2px solid #111827; outline-offset: 1px; }

  .b-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 14px; border: 1.5px solid #111827; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; background: #fff; color: #111827; }
  .b-btn:hover { background: #f3f4f6; }
  .b-btn-dark { background: #111827; color: #fff; }
  .b-btn-dark:hover { background: #1f2937; }
  .b-btn-ok { background: #dcfce7; color: #14532d; }
  .b-btn-ok:hover { background: #bbf7d0; }
  .b-btn-danger { background: #fee2e2; color: #991b1b; }
  .b-btn-danger:hover { background: #fecaca; }
  .b-btn-sm { padding: 5px 10px; font-size: 12px; border-radius: 7px; }

  .b-slot-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 14px; }
  @media (max-width: 768px) { .b-slot-grid { grid-template-columns: 1fr; } }

  .b-slot { background: #fafafa; border: 1.5px solid #111827; border-radius: 12px; padding: 14px 16px; display: flex; flex-direction: column; gap: 10px; }
  .b-slot-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
  .b-slot-name { font-size: 14.5px; font-weight: 800; color: #111827; }
  .b-slot-time { font-size: 12.5px; color: #4b5563; margin-top: 2px; }
  .b-slot-meta { font-size: 13px; color: #374151; line-height: 1.5; }
  .b-slot-drawer { background: #fff; border: 1.5px solid #111827; border-radius: 10px; padding: 12px 14px; display: flex; flex-direction: column; gap: 10px; }
  .b-slot-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
  .b-booked-note { font-size: 12.5px; font-weight: 700; color: #15803d; }

  .b-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; border: 1.5px solid #111827; white-space: nowrap; }
  .b-badge-terbuka, .b-badge-disetujui { background: #dcfce7; color: #14532d; }
  .b-badge-menunggu { background: #fef9c3; color: #713f12; }
  .b-badge-penuh, .b-badge-ditolak { background: #fee2e2; color: #991b1b; }
  .b-badge-tertutup, .b-badge-dibatalkan { background: #e5e7eb; color: #374151; }

  .b-table-wrap { width: 100%; overflow-x: auto; border: 1.5px solid #111827; border-radius: 10px; }
  .b-table { width: 100%; min-width: 720px; border-collapse: collapse; table-layout: fixed; font-size: 13px; }
  .b-table th, .b-table td { border: 1px solid #d1d5db; padding: 11px 12px; vertical-align: top; text-align: left; word-wrap: break-word; }
  .b-table thead th { background: #f3f4f6; font-size: 11px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: #111827; border-bottom: 1.5px solid #111827; }
  .b-table tbody tr.b-row-main:hover { background: #fafafa; }
  .b-table tbody tr.b-row-main.is-open { background: #f3f4f6; }

  .col-jadwal { width: 14%; }
  .col-pihak { width: 16%; }
  .col-topik { width: 27%; }
  .col-balasan { width: 18%; }
  .col-status { width: 13%; text-align: center !important; }
  .col-status .b-badge { white-space: normal; line-height: 1.25; text-align: center; border-radius: 12px; padding: 4px 10px; max-width: 100%; }
  .b-table tbody tr:last-child td { border-bottom: none; }
  .col-aksi { width: 12%; text-align: center !important; }

  .b-name { font-weight: 700; color: #111827; line-height: 1.35; }
  .b-topic { font-weight: 400; color: #111827; line-height: 1.45; }
  .b-note { font-size: 12px; color: #52525b; margin-top: 4px; line-height: 1.4; }
  .b-reply-preview { font-size: 12.5px; color: #1f2937; line-height: 1.4; }
  .b-dash { color: #9ca3af; }

  .b-aksi-stack { display: flex; flex-direction: column; gap: 6px; align-items: stretch; }
  .b-expand-cell { padding: 0 !important; background: #f8fafc; }
  .b-expand-box { padding: 14px 16px; border-left: 4px solid #111827; background: #f8fafc; }
  .b-expand-box.accent-ok { border-left-color: #16a34a; background: #f0fdf4; }
  .b-expand-box.accent-no { border-left-color: #dc2626; background: #fef2f2; }
  .b-expand-box.accent-edit { border-left-color: #111827; background: #f8fafc; }

  .b-expand-head { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px; }
  .b-expand-title { font-size: 13.5px; font-weight: 800; color: #111827; margin: 0; }
  .b-detail-grid { display: grid; grid-template-columns: 135px 1fr; gap: 6px 12px; font-size: 13px; line-height: 1.45; }
  .b-detail-lbl { color: #4b5563; font-weight: 700; }
  .b-detail-val { color: #111827; }
  .b-edit-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  @media (max-width: 640px) { .b-edit-grid { grid-template-columns: 1fr; } }

  .b-empty { border: 1.5px dashed #9ca3af; border-radius: 10px; padding: 22px; text-align: center; color: #6b7280; font-size: 13.5px; }
  .is-hidden { display: none !important; }
  .b-chips { display: flex; flex-wrap: wrap; gap: 8px; margin: -6px 0 16px; }
  .b-chip { display: inline-flex; align-items: center; gap: 4px; border: 1.5px solid #111827; border-radius: 8px; padding: 6px 12px; font-size: 12.5px; line-height: 1.3; color: #111827; }
  .b-chip-yellow { background: #fef3c7; }
  .b-chip-white { background: #ffffff; }
  .b-chip-green { background: #dcfce7; color: #166534; font-weight: 700; }
</style>

<div class="b-wrap">
  <div class="b-header">
    <div>
      <h1 class="b-title">Penjadwalan Bimbingan &amp; Konsultasi</h1>
      <p class="b-sub">Interaksi dan Konsultasi</p>
    </div>
    <div class="b-stats">
      <div class="b-stat">
        <div class="b-stat-lbl">Slot Terbuka</div>
        <div class="b-stat-val">{{ $ringkasan['slot_terbuka'] }}</div>
      </div>
      <div class="b-stat">
        <div class="b-stat-lbl">Menunggu</div>
        <div class="b-stat-val">{{ $ringkasan['menunggu'] }}</div>
      </div>
      <div class="b-stat">
        <div class="b-stat-lbl">Disetujui</div>
        <div class="b-stat-val">{{ $ringkasan['disetujui'] }}</div>
      </div>
    </div>
  </div>

    <div class="b-chips">
    <span class="b-chip b-chip-yellow">Bimbingan &amp; Konsultasi Akademik</span>
    <span class="b-chip b-chip-white">Menampilkan <strong>{{ $slots->count() }}</strong> slot &middot; <strong>{{ $permintaan->count() }}</strong> permintaan</span>
    <span class="b-chip b-chip-green">Peran Anda dapat mengubah data</span>
  </div>
@if (session('ok'))
    <div class="b-alert b-alert-ok">{{ session('ok') }}</div>
  @endif

  @if ($errors->any())
    <div class="b-alert b-alert-err">
      @foreach ($errors->all() as $err)
        <div>{{ $err }}</div>
      @endforeach
    </div>
  @endif

  @if (in_array($peran, ['pengajar', 'admin'], true))
    <div class="b-card">
      <div class="b-card-head">
        <h2 class="b-card-title">Buka Slot Bimbingan Baru</h2>
        <span class="b-card-hint">Jadwal hanya dapat dipilih mulai dari waktu sekarang</span>
      </div>
      <form method="POST" action="{{ route('bimbingan.slot.store') }}">
        @csrf
        <div class="b-form-row">
          @if ($peran === 'admin')
            <div>
              <label class="b-label" for="id_pengajar">Pengajar</label>
              <select id="id_pengajar" name="id_pengajar" class="b-select" required>
                <option value="">-- Pilih Pengajar --</option>
                @foreach ($daftarPengajar as $pg)
                  <option value="{{ $pg->id_pengajar }}" @selected((string) old('id_pengajar') === (string) $pg->id_pengajar)>
                    {{ $pg->pengguna->nama ?? 'Pengajar #' . $pg->id_pengajar }}
                  </option>
                @endforeach
              </select>
            </div>
          @endif
          <div>
            <label class="b-label" for="slot_waktu">Jadwal Slot</label>
            <input id="slot_waktu" type="datetime-local" name="slot_waktu" class="b-input" min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('slot_waktu') }}" required>
          </div>
          <div>
            <label class="b-label" for="slot_topik">Fokus / Topik Slot (opsional)</label>
            <input id="slot_topik" type="text" name="topik" class="b-input" value="{{ old('topik') }}" placeholder="Contoh: Konsultasi Kalkulus">
          </div>
          <div>
            <label class="b-label" for="slot_kuota">Kuota Siswa</label>
            <input id="slot_kuota" type="number" name="kuota" class="b-input" min="1" max="20" value="{{ old('kuota', 1) }}" required>
          </div>
          <div>
            <button type="submit" class="b-btn b-btn-dark" style="width: 100%;">Buka Slot</button>
          </div>
        </div>
      </form>
    </div>
  @endif

  <div class="b-card">
    <form method="GET" action="{{ route('bimbingan.index') }}">
      <div class="b-form-row">
        <div>
          <label class="b-label" for="filter-q">Cari Topik / Nama</label>
          <input id="filter-q" type="text" name="q" class="b-input" value="{{ $cari }}" placeholder="Cari topik, pengajar, atau siswa...">
        </div>
        @if ($peran !== 'pengajar')
          <div>
            <label class="b-label" for="filter-pengajar">Filter Pengajar</label>
            <select id="filter-pengajar" name="pengajar" class="b-select">
              <option value="">Semua Pengajar</option>
              @foreach ($daftarPengajar as $pg)
                <option value="{{ $pg->id_pengajar }}" @selected((string) $filterPengajar === (string) $pg->id_pengajar)>
                  {{ $pg->pengguna->nama ?? 'Pengajar #' . $pg->id_pengajar }}
                </option>
              @endforeach
            </select>
          </div>
        @endif
        <div>
          <label class="b-label" for="filter-status">Status Permintaan</label>
          <select id="filter-status" name="status" class="b-select">
            <option value="">Semua Status</option>
            <option value="menunggu" @selected($filterStatus === 'menunggu')>Menunggu</option>
            <option value="disetujui" @selected($filterStatus === 'disetujui')>Disetujui</option>
            <option value="ditolak" @selected($filterStatus === 'ditolak')>Ditolak</option>
            <option value="dibatalkan" @selected($filterStatus === 'dibatalkan')>Dibatalkan</option>
          </select>
        </div>
        <div style="display: flex; gap: 8px;">
          <button type="submit" class="b-btn b-btn-dark">Terapkan</button>
          <a href="{{ route('bimbingan.index') }}" class="b-btn">Reset</a>
        </div>
      </div>
    </form>
  </div>

  <div class="b-card">
    <div class="b-card-head">
      <h2 class="b-card-title">Daftar Slot Bimbingan</h2>
      <span class="b-card-hint">{{ $slots->count() }} slot terdaftar</span>
    </div>

    @if ($slots->isEmpty())
      <div class="b-empty">Belum ada slot bimbingan yang tersedia saat ini.</div>
    @else
      @php
        $sekarang = now();
        $slotsUrut = collect($slots)->sort(function ($a, $b) use ($sekarang) {
            $wa = \Illuminate\Support\Carbon::parse($a->slot_waktu ?? $a->waktu_mulai ?? $sekarang);
            $wb = \Illuminate\Support\Carbon::parse($b->slot_waktu ?? $b->waktu_mulai ?? $sekarang);
            $pastA = $wa->lt($sekarang);
            $pastB = $wb->lt($sekarang);
            $tierA = (!$pastA && $a->status === 'terbuka') ? 0 : ((!$pastA && $a->status === 'penuh') ? 1 : 2);
            $tierB = (!$pastB && $b->status === 'terbuka') ? 0 : ((!$pastB && $b->status === 'penuh') ? 1 : 2);
            if ($tierA !== $tierB) {
                return $tierA <=> $tierB;
            }
            return $tierA < 2 ? ($wa->timestamp <=> $wb->timestamp) : ($wb->timestamp <=> $wa->timestamp);
        })->values();
      @endphp
      <div class="b-slot-grid">
        @foreach ($slotsUrut as $slot)
          @php
            $terisi = (int) ($slot->terisi_count ?? 0);
            $sisa = max(0, (int) $slot->kuota - $terisi);
            $sudahPesan = in_array($slot->id_slot, $slotDipesanSiswa, true);
            $bukaOtomatis = (string) old('id_slot') === (string) $slot->id_slot;
            $sudahLewat = $slot->slot_waktu && now()->gt(\Illuminate\Support\Carbon::parse($slot->slot_waktu));
          @endphp
          <div class="b-slot">
            <div class="b-slot-top">
              <div>
                <div class="b-slot-name">{{ $slot->pengajar->pengguna->nama ?? 'Pengajar' }}</div>
                <div class="b-slot-time">{{ \Carbon\Carbon::parse($slot->slot_waktu)->translatedFormat('d M Y, H:i') }} WIB</div>
              </div>
              <span class="b-badge b-badge-{{ $slot->status }}">{{ ucfirst($slot->status) }}</span>
            </div>

            <div class="b-slot-meta">
              <div><strong>Fokus:</strong> {{ $slot->topik ?: 'Konsultasi Umum' }}</div>
              <div><strong>Kuota:</strong> {{ $terisi }} / {{ $slot->kuota }} terisi (sisa {{ $sisa }})</div>
            </div>

            @if ($peran === 'siswa')
              @if ($sudahPesan && $sudahLewat)
                <span class="b-btn b-btn-ok" style="cursor:default;">Bimbingan Selesai</span>
              @elseif ($sudahLewat)
                <span class="b-btn b-btn-muted" style="cursor:default; opacity:.7;">Jadwal Terlewat</span>
              @elseif ($sudahPesan)
                <div class="b-booked-note">Anda sudah memesan slot ini.</div>
              @elseif ($slot->status === 'terbuka' && $sisa > 0)
                <div class="b-slot-actions">
                  <button type="button" class="b-btn b-btn-dark b-btn-sm" data-slot-toggle="{{ $slot->id_slot }}">
                    {{ $bukaOtomatis ? 'Tutup Form' : 'Ajukan Bimbingan' }}
                  </button>
                </div>

                <form method="POST" action="{{ route('bimbingan.store') }}" id="slot-form-{{ $slot->id_slot }}" class="b-slot-drawer {{ $bukaOtomatis ? '' : 'is-hidden' }}">
                  @csrf
                  <input type="hidden" name="id_slot" value="{{ $slot->id_slot }}">
                  <div>
                    <label class="b-label" for="topik-{{ $slot->id_slot }}">Topik yang Ingin Dibahas</label>
                    <input id="topik-{{ $slot->id_slot }}" type="text" name="topik" class="b-input" value="{{ $bukaOtomatis ? old('topik') : '' }}" placeholder="Contoh: Pembahasan soal latihan bab 3" required>
                  </div>
                  <div>
                    <label class="b-label" for="catatan-{{ $slot->id_slot }}">Catatan Tambahan (opsional)</label>
                    <input id="catatan-{{ $slot->id_slot }}" type="text" name="catatan_siswa" class="b-input" value="{{ $bukaOtomatis ? old('catatan_siswa') : '' }}" placeholder="Poin yang ingin disiapkan pengajar">
                  </div>
                  <div class="b-slot-actions">
                    <button type="submit" class="b-btn b-btn-dark b-btn-sm">Kirim Permintaan</button>
                    <button type="button" class="b-btn b-btn-sm" data-slot-toggle="{{ $slot->id_slot }}">Batal</button>
                  </div>
                </form>
              @else
                <div class="b-card-hint">Slot ini tidak dapat dipesan saat ini.</div>
              @endif
            @else
              <div class="b-slot-actions">
                <form method="POST" action="{{ route('bimbingan.slot.toggle', $slot) }}">
                  @csrf
                  @method('PATCH')
                  <button type="submit" class="b-btn b-btn-sm">{{ $slot->status === 'tertutup' ? 'Buka Kembali' : 'Tutup Slot' }}</button>
                </form>
                <form method="POST" action="{{ route('bimbingan.slot.destroy', $slot) }}" data-confirm-title="Hapus Slot Bimbingan?" data-confirm-message="Apakah Anda yakin ingin menghapus slot jadwal {{ \Carbon\Carbon::parse($slot->slot_waktu)->translatedFormat('d M Y, H:i') }} WIB secara permanen? Tindakan ini tidak dapat dibatalkan." data-confirm-ok="Ya, Hapus Slot">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="b-btn b-btn-danger b-btn-sm">Hapus</button>
                </form>
              </div>
            @endif
          </div>
        @endforeach
      </div>
    @endif
  </div>

  <div class="b-card">
    <div class="b-card-head">
      <h2 class="b-card-title">{{ $peran === 'siswa' ? 'Status Permintaan Bimbingan Saya' : 'Daftar Permintaan Bimbingan Masuk' }}</h2>
      <span class="b-card-hint">{{ $permintaan->count() }} permintaan</span>
    </div>

    @if ($permintaan->isEmpty())
      <div class="b-empty">Belum ada permintaan bimbingan.</div>
    @else
      <div class="b-table-wrap">
        <table class="b-table">
          <thead>
            <tr>
              <th class="col-jadwal">Jadwal</th>
              <th class="col-pihak">
                @if ($peran === 'siswa') Pengajar @elseif ($peran === 'pengajar') Siswa @else Siswa &amp; Pengajar @endif
              </th>
              <th class="col-topik">Topik &amp; Catatan</th>
              <th class="col-balasan">Balasan Pengajar</th>
              <th class="col-status">Status</th>
              <th class="col-aksi">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($permintaan as $item)
              @php
                $namaPengajar = $item->pengajar->pengguna->nama ?? 'Pengajar';
                $namaSiswa = $item->siswa->pengguna->nama ?? 'Siswa';
                $jadwalTeks = \Carbon\Carbon::parse($item->slot_waktu)->translatedFormat('d M Y, H:i');
                $accentClass = match ($item->status) {
                  'disetujui' => 'accent-ok',
                  'ditolak' => 'accent-no',
                  default => 'accent-edit',
                };
              @endphp
              <tr class="b-row-main" id="row-{{ $item->id_bimbingan }}">
                <td>
                  {{ \Carbon\Carbon::parse($item->slot_waktu)->translatedFormat('d M Y') }}<br>
                  <span class="b-card-hint">{{ \Carbon\Carbon::parse($item->slot_waktu)->format('H:i') }} WIB</span>
                </td>
                <td>
                  @if ($peran === 'siswa')
                    <div class="b-name">{{ $namaPengajar }}</div>
                  @elseif ($peran === 'pengajar')
                    <div class="b-name">{{ $namaSiswa }}</div>
                  @else
                    <div class="b-name">{{ $namaSiswa }}</div>
                    <div class="b-card-hint">ke {{ $namaPengajar }}</div>
                  @endif
                </td>
                <td>
                  <div class="b-topic">{{ $item->topik }}</div>
                  @if ($item->catatan_siswa)
                    <div class="b-note">Catatan: {{ $item->catatan_siswa }}</div>
                  @endif
                </td>
                <td>
                  @if ($item->catatan_pengajar)
                    <div class="b-reply-preview">{{ \Illuminate\Support\Str::limit($item->catatan_pengajar, 65) }}</div>
                  @else
                    <span class="b-dash">—</span>
                  @endif
                </td>
                <td class="col-status">
                  @if ($item->status === 'disetujui' && $item->slot_waktu && now()->gt(\Illuminate\Support\Carbon::parse($item->slot_waktu)))
                    <span class="b-badge b-badge-disetujui">Bimbingan Selesai</span>
                  @else
                    <span class="b-badge b-badge-{{ $item->status }}">{{ ucfirst($item->status) }}</span>
                  @endif
                </td>
                <td class="col-aksi">
                  <div class="b-aksi-stack">
                    @if ($peran === 'siswa')
                      @if ($item->status === 'menunggu')
                        <button type="button" class="b-btn b-btn-dark b-btn-sm" data-exp-toggle="{{ $item->id_bimbingan }}" data-open-label="Tutup Ubah" data-closed-label="Ubah">Ubah</button>
                        <form method="POST" action="{{ route('bimbingan.destroy', $item) }}" data-confirm-title="Batalkan Permintaan Bimbingan?" data-confirm-message="Apakah Anda yakin ingin membatalkan permintaan bimbingan pada jadwal {{ \Carbon\Carbon::parse($item->slot_waktu)->translatedFormat('d M Y, H:i') }} WIB? Kuota slot pengajar akan otomatis dibuka kembali." data-confirm-ok="Ya, Batalkan">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="b-btn b-btn-danger b-btn-sm" style="width: 100%;">Batalkan</button>
                        </form>
                      @else
                        <button type="button" class="b-btn b-btn-sm" data-exp-toggle="{{ $item->id_bimbingan }}" data-open-label="Tutup Balasan" data-closed-label="Lihat Balasan">Lihat Balasan</button>
                      @endif
                    @else
                      @if ($item->status === 'menunggu')
                        <button type="button" class="b-btn b-btn-dark b-btn-sm" data-exp-toggle="{{ $item->id_bimbingan }}" data-open-label="Tutup" data-closed-label="Tindak Lanjut">Tindak Lanjut</button>
                      @else
                        <button type="button" class="b-btn b-btn-sm" data-exp-toggle="{{ $item->id_bimbingan }}" data-open-label="Tutup Detail" data-closed-label="Lihat Detail">Lihat Detail</button>
                      @endif
                    @endif
                  </div>
                </td>
              </tr>

              <tr class="is-hidden" id="exp-{{ $item->id_bimbingan }}">
                <td colspan="6" class="b-expand-cell">
                  <div class="b-expand-box {{ $accentClass }}">
                    @if ($peran === 'siswa' && $item->status === 'menunggu')
                      <div class="b-expand-head">
                        <h3 class="b-expand-title">Ubah Permintaan — {{ $namaPengajar }}</h3>
                        <button type="button" class="b-btn b-btn-sm" data-exp-close="{{ $item->id_bimbingan }}">Tutup</button>
                      </div>
                      <form method="POST" action="{{ route('bimbingan.update', $item) }}">
                        @csrf
                        @method('PUT')
                        <div class="b-edit-grid">
                          <div>
                            <label class="b-label" for="edit-topik-{{ $item->id_bimbingan }}">Topik Bimbingan</label>
                            <input id="edit-topik-{{ $item->id_bimbingan }}" type="text" name="topik" class="b-input" value="{{ $item->topik }}" required>
                          </div>
                          <div>
                            <label class="b-label" for="edit-catatan-{{ $item->id_bimbingan }}">Catatan Tambahan (opsional)</label>
                            <input id="edit-catatan-{{ $item->id_bimbingan }}" type="text" name="catatan_siswa" class="b-input" value="{{ $item->catatan_siswa }}" placeholder="Tambahkan catatan untuk pengajar">
                          </div>
                        </div>
                        <div class="b-slot-actions" style="justify-content: flex-end; margin-top: 12px;">
                          <button type="button" class="b-btn b-btn-sm" data-exp-close="{{ $item->id_bimbingan }}">Batal</button>
                          <button type="submit" class="b-btn b-btn-dark b-btn-sm">Simpan Perubahan</button>
                        </div>
                      </form>
                    @elseif (in_array($peran, ['pengajar', 'admin'], true) && $item->status === 'menunggu')
                      <div class="b-expand-head">
                        <h3 class="b-expand-title">Tindak Lanjut Permintaan — {{ $namaSiswa }}</h3>
                        <button type="button" class="b-btn b-btn-sm" data-exp-close="{{ $item->id_bimbingan }}">Tutup</button>
                      </div>
                      <form method="POST" action="{{ route('bimbingan.status', $item) }}">
                        @csrf
                        @method('PATCH')
                        <div style="margin-bottom: 10px;">
                          <label class="b-label" for="balasan-{{ $item->id_bimbingan }}">Balasan / Catatan Pengajar (opsional)</label>
                          <input id="balasan-{{ $item->id_bimbingan }}" type="text" name="catatan_pengajar" class="b-input" placeholder="Contoh: Siapkan buku catatan bab 3, atau alasan bila menolak">
                        </div>
                        <div class="b-slot-actions">
                          <button type="submit" name="status" value="disetujui" class="b-btn b-btn-ok b-btn-sm">Setujui Permintaan</button>
                          <button type="submit" name="status" value="ditolak" class="b-btn b-btn-danger b-btn-sm">Tolak Permintaan</button>
                        </div>
                      </form>
                    @else
                      <div class="b-expand-head">
                        <h3 class="b-expand-title">Detail &amp; Balasan Pengajar — {{ $peran === 'siswa' ? $namaPengajar : $namaSiswa }} ({{ ucfirst($item->status) }})</h3>
                        <button type="button" class="b-btn b-btn-sm" data-exp-close="{{ $item->id_bimbingan }}">Tutup</button>
                      </div>
                      <div class="b-detail-grid">
                        <div class="b-detail-lbl">Jadwal</div>
                        <div class="b-detail-val">{{ $jadwalTeks }} WIB</div>
                        <div class="b-detail-lbl">Pengajar</div>
                        <div class="b-detail-val">{{ $namaPengajar }}</div>
                        @if ($peran !== 'siswa')
                          <div class="b-detail-lbl">Siswa</div>
                          <div class="b-detail-val">{{ $namaSiswa }}</div>
                        @endif
                        <div class="b-detail-lbl">Topik</div>
                        <div class="b-detail-val">{{ $item->topik }}</div>
                        <div class="b-detail-lbl">Catatan</div>
                        <div class="b-detail-val">{{ $item->catatan_siswa ?: '—' }}</div>
                        <div class="b-detail-lbl">Balasan Pengajar</div>
                        <div class="b-detail-val">{{ $item->catatan_pengajar ?: 'Belum ada catatan balasan dari pengajar.' }}</div>
                      </div>
                      @if (in_array($item->status, ['disetujui', 'ditolak'], true) && in_array($peran, ['siswa', 'pengajar'], true))
                        <div style="margin-top: 12px; display: flex; justify-content: flex-end;">
                          <a href="{{ route('bimbingan.percakapan', $item) }}" class="b-btn b-btn-sm b-btn-primary" style="text-decoration: none;">
                            {{ $peran === 'siswa' ? 'Hubungi Pengajar via Percakapan' : 'Hubungi Siswa via Percakapan' }} &rarr;
                          </a>
                        </div>
                      @endif
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
</div>

<div id="b-confirm-modal" class="is-hidden" role="dialog" aria-modal="true" aria-labelledby="b-confirm-title" style="position:fixed; inset:0; z-index:9999; background:rgba(24,24,27,0.58); display:none; align-items:center; justify-content:center; padding:16px;">
  <div class="modal-box" style="width:100%; max-width:500px; background:var(--putih); border:1px solid var(--garis-kuat); border-radius:14px; padding:26px 28px;">
    <div class="b-badge-ditolak" style="display:inline-block; padding:2px 8px; font-size:11px; font-weight:800; text-transform:uppercase; border:1px solid var(--garis-kuat); border-radius:6px; margin-bottom:10px;">Konfirmasi Tindakan</div>
    <h3 id="b-confirm-title" style="margin:0 0 10px; font-size:19px; font-weight:800; color:var(--ink);">Konfirmasi Hapus</h3>
    <p id="b-confirm-msg" style="margin:0 0 22px; font-size:14.5px; line-height:1.6; color:var(--muted);"></p>
    <div style="display:flex; justify-content:flex-end; gap:8px; flex-wrap:wrap;">
      <button type="button" id="b-confirm-cancel" class="b-btn">Batal</button>
      <button type="button" id="b-confirm-ok" class="b-btn b-btn-danger">Ya, Lanjutkan</button>
    </div>
  </div>
</div>
<script>
  document.querySelectorAll('[data-slot-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-slot-toggle');
      var form = document.getElementById('slot-form-' + id);
      if (!form) return;
      var willOpen = form.classList.contains('is-hidden');
      form.classList.toggle('is-hidden', !willOpen);
      var mainBtn = document.querySelector('button.b-btn-dark[data-slot-toggle="' + id + '"]');
      if (mainBtn) mainBtn.textContent = willOpen ? 'Tutup Form' : 'Ajukan Bimbingan';
    });
  });

  function closeAllExpands() {
    document.querySelectorAll('[id^="exp-"]').forEach(function (el) { el.classList.add('is-hidden'); });
    document.querySelectorAll('tr.b-row-main').forEach(function (el) { el.classList.remove('is-open'); });
    document.querySelectorAll('[data-exp-toggle]').forEach(function (b) {
      b.textContent = b.getAttribute('data-closed-label') || b.textContent;
    });
  }

  document.querySelectorAll('[data-exp-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-exp-toggle');
      var expRow = document.getElementById('exp-' + id);
      var mainRow = document.getElementById('row-' + id);
      if (!expRow) return;
      var willOpen = expRow.classList.contains('is-hidden');
      closeAllExpands();
      if (willOpen) {
        expRow.classList.remove('is-hidden');
        if (mainRow) mainRow.classList.add('is-open');
        btn.textContent = btn.getAttribute('data-open-label') || 'Tutup';
      }
    });
  });

  document.querySelectorAll('[data-exp-close]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      closeAllExpands();
    });
  });

  (function () {
    var modal = document.getElementById('b-confirm-modal');
    var titleEl = document.getElementById('b-confirm-title');
    var msgEl = document.getElementById('b-confirm-msg');
    var okBtn = document.getElementById('b-confirm-ok');
    var cancelBtn = document.getElementById('b-confirm-cancel');
    var pendingForm = null;

    if (!modal) return;

    function closeModal() {
      modal.style.display = 'none'; modal.classList.add('is-hidden');
      pendingForm = null;
    }

    document.querySelectorAll('form[data-confirm-message]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (form.dataset.confirmed === '1') return;
        e.preventDefault();
        pendingForm = form;
        titleEl.textContent = form.getAttribute('data-confirm-title') || 'Konfirmasi Aksi';
        msgEl.textContent = form.getAttribute('data-confirm-message') || 'Apakah Anda yakin ingin melanjutkan?';
        okBtn.textContent = form.getAttribute('data-confirm-ok') || 'Ya, Lanjutkan';
        modal.classList.remove('is-hidden'); modal.style.display = 'flex';
        okBtn.focus();
      });
    });

    okBtn.addEventListener('click', function () {
      if (!pendingForm) return;
      var target = pendingForm;
      target.dataset.confirmed = '1';
      closeModal();
      target.submit();
    });

    cancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
      if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
    });
  })();
</script>


@endsection