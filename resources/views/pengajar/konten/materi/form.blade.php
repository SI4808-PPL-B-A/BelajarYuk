@extends(view()->exists('layouts.app') ? 'layouts.app' : 'pengajar.konten._dasar')

@section('title', ($materi->exists ? 'Ubah Materi' : 'Tambah Materi') . ' - BelajarYuk')

@section('content')
<div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal max-w-2xl">
  <h1 class="text-2xl font-black tracking-tight mb-6">{{ $materi->exists ? 'Ubah Materi' : 'Tambah Materi' }}</h1>

  <form method="POST" enctype="multipart/form-data" class="space-y-4"
        action="{{ $materi->exists ? route('pengajar.konten.materi.update', $materi) : route('pengajar.konten.materi.store', $idMapel) }}">
    @csrf
    @if($materi->exists) @method('PUT') @endif

    <label class="block text-sm font-bold">Topik
      <select name="id_topik" required class="mt-1 w-full px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50 font-normal">
        <option value="">-- pilih topik --</option>
        @foreach($daftarBab as $bab)
          <optgroup label="{{ $bab->judul }}">
            @foreach($bab->topik as $topik)
              <option value="{{ $topik->id_topik }}" @selected(old('id_topik', $materi->id_topik) == $topik->id_topik)>{{ $topik->judul }}</option>
            @endforeach
          </optgroup>
        @endforeach
      </select>
    </label>

    <label class="block text-sm font-bold">Tipe
      <select name="tipe" required class="mt-1 w-full px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50 font-normal">
        @foreach(['pdf' => 'PDF', 'video' => 'Video (tautan)', 'teks' => 'Teks'] as $nilai => $nama)
          <option value="{{ $nilai }}" @selected(old('tipe', $materi->tipe) === $nilai)>{{ $nama }}</option>
        @endforeach
      </select>
    </label>

    <label class="block text-sm font-bold">Judul
      <input type="text" name="judul" value="{{ old('judul', $materi->judul) }}" required
             class="mt-1 w-full px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50 font-normal">
    </label>

    <label class="block text-sm font-bold">Berkas PDF (untuk tipe PDF, maksimal 10 MB)
      <input type="file" name="berkas" accept="application/pdf" class="mt-1 w-full text-sm font-normal">
      @if($materi->path_berkas)
        <span class="text-xs text-gray-500 font-normal">Berkas saat ini: {{ basename($materi->path_berkas) }}</span>
      @endif
    </label>

    <label class="block text-sm font-bold">Tautan video (untuk tipe Video)
      <input type="url" name="tautan" value="{{ old('tautan', $materi->tautan) }}"
             class="mt-1 w-full px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50 font-normal">
    </label>

    <label class="block text-sm font-bold">Isi teks (untuk tipe Teks)
      <textarea name="isi_teks" rows="8"
                class="mt-1 w-full px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50 font-normal">{{ old('isi_teks', $materi->isi_teks) }}</textarea>
    </label>

    <div class="flex gap-2">
      <button type="submit" class="px-4 py-2 bg-black text-white btn-brutal text-sm">Simpan</button>
      <a href="{{ route('pengajar.konten.materi.index', $idMapel) }}" class="px-4 py-2 bg-white btn-brutal text-sm">Batal</a>
    </div>
  </form>
</div>
@endsection
