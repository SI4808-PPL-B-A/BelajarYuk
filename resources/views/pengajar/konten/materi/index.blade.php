@extends(view()->exists('layouts.app') ? 'layouts.app' : 'pengajar.konten._dasar')

@section('title', 'Materi Belajar - BelajarYuk')

@section('content')
<div class="space-y-6">
  <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b-2 border-black">
      <div>
        <h1 class="text-2xl font-black tracking-tight">Materi Belajar</h1>
        <p class="text-sm text-gray-600 mt-1">Mata pelajaran #{{ $idMapel }}</p>
      </div>
      <div class="flex gap-2">
        <a href="{{ route('pengajar.konten.materi.create', $idMapel) }}" class="px-4 py-2 bg-black text-white btn-brutal text-sm">Tambah Materi</a>
        <a href="{{ route('pengajar.konten.bab.index', $idMapel) }}" class="px-4 py-2 bg-white btn-brutal text-sm">Bab dan Topik</a>
        <a href="{{ route('pengajar.konten.index') }}" class="px-4 py-2 bg-white btn-brutal text-sm">Kembali</a>
      </div>
    </div>

    <div class="overflow-x-auto mt-6">
      <table class="w-full text-sm text-left">
        <thead>
          <tr class="border-b-2 border-black">
            <th class="py-2 pr-4">Bab</th><th class="py-2 pr-4">Topik</th><th class="py-2 pr-4">Judul</th>
            <th class="py-2 pr-4">Tipe</th><th class="py-2 pr-4">Isi</th><th class="py-2">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($daftarMateri as $m)
            <tr class="border-b border-gray-200 align-top">
              <td class="py-3 pr-4">{{ $m->topik->bab->judul }}</td>
              <td class="py-3 pr-4">{{ $m->topik->judul }}</td>
              <td class="py-3 pr-4 font-bold">{{ $m->judul }}</td>
              <td class="py-3 pr-4">
                <span class="inline-block px-2.5 py-0.5 text-xs font-bold uppercase rounded-md border border-black bg-gray-100">{{ $m->tipe }}</span>
              </td>
              <td class="py-3 pr-4">
                <a href="{{ route('pengajar.konten.materi.show', $m) }}" class="underline font-bold">
                  @if($m->tipe === 'pdf')
                    Baca PDF
                  @elseif($m->tipe === 'video')
                    Putar Video
                  @else
                    Baca Modul ({{ \Illuminate\Support\Str::limit($m->isi_teks, 45) }})
                  @endif
                </a>
              </td>
              <td class="py-3">
                <div class="flex gap-2">
                  <a href="{{ route('pengajar.konten.materi.show', $m) }}" class="px-3 py-1 bg-black text-white btn-brutal text-xs">Baca</a>
                  <a href="{{ route('pengajar.konten.materi.edit', $m) }}" class="px-3 py-1 bg-white btn-brutal text-xs">Ubah</a>
                  <form method="POST" action="{{ route('pengajar.konten.materi.destroy', $m) }}" onsubmit="return confirm('Hapus materi ini?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-3 py-1 bg-white btn-brutal text-xs text-red-600">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="py-12 text-center text-gray-500">Belum ada materi.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
