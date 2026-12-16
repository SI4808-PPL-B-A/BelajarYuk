@extends(view()->exists('layouts.app') ? 'layouts.app' : 'pengajar.konten._dasar')

@section('title', 'Ubah Topik - BelajarYuk')

@section('content')
<div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal max-w-xl">
  <h1 class="text-2xl font-black tracking-tight mb-6">Ubah Topik</h1>
  <form method="POST" action="{{ route('pengajar.konten.topik.update', $topik) }}" class="space-y-4">
    @csrf @method('PUT')
    <label class="block text-sm font-bold">Judul
      <input type="text" name="judul" value="{{ old('judul', $topik->judul) }}" required
             class="mt-1 w-full px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50 font-normal">
    </label>
    <label class="block text-sm font-bold">Urutan
      <input type="number" name="urutan" min="1" value="{{ old('urutan', $topik->urutan) }}" required
             class="mt-1 w-full px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50 font-normal">
    </label>
    <div class="flex gap-2">
      <button type="submit" class="px-4 py-2 bg-black text-white btn-brutal text-sm">Simpan</button>
      <a href="{{ route('pengajar.konten.bab.index', $topik->bab->id_mapel) }}" class="px-4 py-2 bg-white btn-brutal text-sm">Batal</a>
    </div>
  </form>
</div>
@endsection
