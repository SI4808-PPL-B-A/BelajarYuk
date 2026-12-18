@extends('layouts.portal')

@section('title', 'Percakapan Pribadi Baru')

@section('content')
<style>
  .pc-create-wrap { width: 100%; max-width: 820px; margin: 0; }
  .pc-create-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
  .pc-create-title { font-size: 22px; font-weight: 800; margin: 0 0 4px; color: #111827; }
  .pc-create-sub { font-size: 13px; color: #6b7280; margin: 0; }

  .pc-btn { display: inline-flex; align-items: center; gap: 6px; border: 1.5px solid #111827; border-radius: 9px; padding: 8px 14px; font-size: 13px; font-weight: 700; text-decoration: none; cursor: pointer; background: #fff; color: #111827; transition: transform .1s ease; }
  .pc-btn:hover { transform: translate(-1px, -1px); box-shadow: 2px 2px 0 #111827; }
  .pc-btn-dark { background: #111827; color: #fff; }

  .pc-card { background: #fff; border: 2px solid #111827; border-radius: 14px; padding: 22px 24px; box-shadow: 3px 3px 0 #111827; }
  .pc-field { margin-bottom: 18px; }
  .pc-label { display: block; font-size: 13.5px; font-weight: 800; color: #111827; margin-bottom: 6px; }
  .pc-help { font-size: 12px; color: #6b7280; margin-top: 5px; }
  .pc-select, .pc-textarea { width: 100%; border: 1.5px solid #111827; border-radius: 10px; padding: 10px 12px; font-size: 13.5px; background: #fff; color: #111827; font-family: inherit; }
  .pc-textarea { min-height: 120px; resize: vertical; line-height: 1.5; }
  .pc-error { font-size: 12.5px; color: #b91c1c; font-weight: 600; margin-top: 5px; }

  .pc-privacy-note { background: #fef3c7; border: 1.5px solid #111827; border-radius: 10px; padding: 11px 14px; font-size: 12.5px; color: #713f12; margin-bottom: 18px; line-height: 1.45; }
  .pc-actions { display: flex; justify-content: flex-end; gap: 10px; flex-wrap: wrap; padding-top: 6px; }
</style>

<div class="pc-create-wrap">
  <div class="pc-create-top">
    <div>
      <h1 class="pc-create-title">Mulai Percakapan Pribadi Baru</h1>
      <p class="pc-create-sub">Pilih satu pengajar untuk memulai konsultasi 1-on-1 secara privat.</p>
    </div>
    <a href="{{ route('percakapan.index') }}" class="pc-btn">&larr; Kembali ke Daftar</a>
  </div>

  <div class="pc-card">
    <div class="pc-privacy-note">
      <strong>Privasi Terjamin:</strong> Isi percakapan pribadi hanya dapat dilihat oleh Anda dan pengajar yang dipilih—tidak pernah tampil di forum publik maupun diakses oleh pengguna lain.
    </div>

    <form method="POST" action="{{ route('percakapan.store') }}">
      @csrf

      <div class="pc-field">
        <label for="id_pengajar" class="pc-label">Pilih Pengajar <span style="color:#dc2626;">*</span></label>
        <select id="id_pengajar" name="id_pengajar" class="pc-select" required>
          <option value="">-- Pilih pengajar tujuan --</option>
          @foreach($daftarPengajar as $pengajar)
            @php
              $nama = $pengajar->pengguna?->nama ?? 'Pengajar';
              $info = $pengajar->pendidikan_terakhir ?? ($pengajar->keahlian ?? null);
            @endphp
            <option value="{{ $pengajar->id_pengajar }}" {{ (string) old('id_pengajar') === (string) $pengajar->id_pengajar ? 'selected' : '' }}>
              {{ $nama }}{{ $info ? " — {$info}" : '' }}
            </option>
          @endforeach
        </select>
        @error('id_pengajar')
          <div class="pc-error">{{ $message }}</div>
        @enderror
      </div>

      <div class="pc-field">
        <label for="pesan_pertama" class="pc-label">Pesan Pertama <span style="font-weight:500;color:#6b7280;">(Opsional)</span></label>
        <textarea
          id="pesan_pertama"
          name="pesan_pertama"
          maxlength="2000"
          class="pc-textarea"
          placeholder="Tulis pertanyaan atau topik materi yang ingin kamu konsultasikan..."
        >{{ old('pesan_pertama') }}</textarea>
        <div class="pc-help">Kamu juga bisa mengosongkannya terlebih dahulu dan menulis pesan langsung di dalam ruang chat.</div>
        @error('pesan_pertama')
          <div class="pc-error">{{ $message }}</div>
        @enderror
      </div>

      <div class="pc-actions">
        <a href="{{ route('percakapan.index') }}" class="pc-btn">Batal</a>
        <button type="submit" class="pc-btn pc-btn-dark">Buka Percakapan Pribadi &rarr;</button>
      </div>
    </form>
  </div>
</div>
@endsection