@extends(view()->exists('layouts.app') ? 'layouts.app' : 'pengajar.konten._dasar')

@section('title', 'Bab dan Topik - BelajarYuk')

@section('content')
<div class="space-y-6">
  <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b-2 border-black">
      <div>
        <h1 class="text-2xl font-black tracking-tight">Bab dan Topik</h1>
        <p class="text-sm text-gray-600 mt-1">Mata pelajaran #{{ $idMapel }}</p>
      </div>
      <div class="flex gap-2">
        <a href="{{ route('pengajar.konten.materi.index', $idMapel) }}" class="px-4 py-2 bg-white btn-brutal text-sm">Materi Belajar</a>
        <a href="{{ route('pengajar.konten.index') }}" class="px-4 py-2 bg-white btn-brutal text-sm">Kembali</a>
      </div>
    </div>

    <form method="POST" action="{{ route('pengajar.konten.bab.store', $idMapel) }}" class="grid grid-cols-1 md:grid-cols-4 gap-2 mt-6">
      @csrf
      <input type="text" name="judul" value="{{ old('judul') }}" placeholder="Judul bab baru" required
             class="md:col-span-2 px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50">
      <input type="number" name="urutan" min="1" value="{{ old('urutan') }}" placeholder="Urutan (opsional)"
             class="px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50">
      <button type="submit" class="px-4 py-2 bg-black text-white btn-brutal text-sm">Tambah Bab</button>
    </form>
  </div>

  @forelse($daftarBab as $bab)
    <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal">
      <div class="flex items-center justify-between gap-2 pb-3 border-b-2 border-black">
        <h2 class="text-lg font-black">{{ $bab->urutan }}. {{ $bab->judul }}</h2>
        <div class="flex gap-2">
          <a href="{{ route('pengajar.konten.bab.edit', $bab) }}" class="px-3 py-1 bg-white btn-brutal text-xs">Ubah</a>
          <form method="POST" action="{{ route('pengajar.konten.bab.destroy', $bab) }}" onsubmit="return confirm('Hapus bab ini?')">
            @csrf @method('DELETE')
            <button type="submit" class="px-3 py-1 bg-white btn-brutal text-xs text-red-600">Hapus</button>
          </form>
        </div>
      </div>

      <ul class="my-4 space-y-2">
        @forelse($bab->topik as $topik)
          <li class="flex items-center justify-between gap-2 p-3 border border-black rounded-lg">
            <span class="text-sm font-bold">{{ $topik->urutan }}. {{ $topik->judul }}</span>
            <div class="flex gap-2">
              <a href="{{ route('pengajar.konten.topik.edit', $topik) }}" class="px-3 py-1 bg-white btn-brutal text-xs">Ubah</a>
              <form method="POST" action="{{ route('pengajar.konten.topik.destroy', $topik) }}" onsubmit="return confirm('Hapus topik ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="px-3 py-1 bg-white btn-brutal text-xs text-red-600">Hapus</button>
              </form>
            </div>
          </li>
        @empty
          <li class="text-sm text-gray-500">Belum ada topik.</li>
        @endforelse
      </ul>

      <form method="POST" action="{{ route('pengajar.konten.topik.store', $bab) }}" class="grid grid-cols-1 md:grid-cols-4 gap-2">
        @csrf
        <input type="text" name="judul" placeholder="Judul topik baru" required
               class="md:col-span-2 px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50">
        <input type="number" name="urutan" min="1" placeholder="Urutan (opsional)"
               class="px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50">
        <button type="submit" class="px-4 py-2 bg-black text-white btn-brutal text-sm">Tambah Topik</button>
      </form>
    </div>
  @empty
    <div class="py-12 text-center text-gray-500 border-2 border-dashed border-gray-300 rounded-brutal">Belum ada bab.</div>
  @endforelse
</div>
@endsection
