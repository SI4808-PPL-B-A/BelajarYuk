@extends('layouts.app')

@section('title', 'PBI-19 Kelola Pengumuman - BelajarYuk')

@section('content')
<div class="space-y-6">

  <!-- Main Card Container -->
  <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal">
    
    <!-- Header Card sesuai Mockup Proposal -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b-2 border-black">
      <div>
        <span class="inline-block px-2.5 py-1 text-xs font-extrabold uppercase rounded-md bg-black text-white mb-1.5">Modul Informasi Publik dan Umpan Balik · Sprint 1 (PBI-19 &amp; INF-01) · PIC: Zacky Dhaffary</span>
        <h1 class="text-2xl font-black tracking-tight">PBI-19 Pengumuman</h1>
        <p class="text-sm text-gray-600 mt-1">
          Penanggung Jawab: <b>Zacky Dhaffary</b> · Judul, isi, tanggal publikasi, dan peran sasaran. Bisa dijadwalkan ulang atau ditarik.
        </p>
      </div>
      <div>
        <button onclick="openCreateModal()" class="px-5 py-2.5 bg-black text-white btn-brutal hover:bg-gray-800 text-sm flex items-center gap-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
          + Buat Pengumuman
        </button>
      </div>
    </div>

    <!-- Filters & Search -->
    <form method="GET" action="{{ route('admin.pengumuman.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 my-6">
      <div>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul pengumuman..." 
               class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50">
      </div>
      <div>
        <select name="sasaran" class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none">
          <option value="">Semua Sasaran</option>
          <option value="semua" {{ request('sasaran') === 'semua' ? 'selected' : '' }}>Semua Pengguna</option>
          <option value="siswa" {{ request('sasaran') === 'siswa' ? 'selected' : '' }}>Siswa</option>
          <option value="pengajar" {{ request('sasaran') === 'pengajar' ? 'selected' : '' }}>Pengajar</option>
        </select>
      </div>
      <div>
        <select name="status" class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none">
          <option value="">Semua Status</option>
          <option value="tayang" {{ request('status') === 'tayang' ? 'selected' : '' }}>Tayang</option>
          <option value="jadwal" {{ request('status') === 'jadwal' ? 'selected' : '' }}>Jadwal</option>
          <option value="draf" {{ request('status') === 'draf' ? 'selected' : '' }}>Draf</option>
          <option value="arsip" {{ request('status') === 'arsip' ? 'selected' : '' }}>Arsip</option>
        </select>
      </div>
      <div class="flex gap-2">
        <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 btn-brutal text-sm flex-1">
          Filter
        </button>
        @if(request()->hasAny(['search', 'sasaran', 'status']))
          <a href="{{ route('admin.pengumuman.index') }}" class="px-3 py-2 border-thick rounded-lg text-sm flex items-center justify-center hover:bg-gray-100">
            Reset
          </a>
        @endif
      </div>
    </form>

    <!-- Table Pengumuman (Sesuai Mockup) -->
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="border-b-2 border-black font-extrabold text-sm text-gray-800">
            <th class="py-3 px-4">Judul</th>
            <th class="py-3 px-4">Sasaran</th>
            <th class="py-3 px-4">Tanggal publikasi</th>
            <th class="py-3 px-4">Status</th>
            <th class="py-3 px-4 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y border-b-2 border-black text-sm">
          @forelse($pengumumanList as $item)
            <tr class="hover:bg-gray-50 transition">
              <td class="py-3.5 px-4 font-bold text-gray-900">
                <div>{{ $item->judul }}</div>
                <div class="text-xs text-gray-500 font-normal line-clamp-1 mt-0.5">{{ Str::limit($item->isi, 80) }}</div>
              </td>
              <td class="py-3.5 px-4">
                <span class="inline-block px-2.5 py-0.5 text-xs font-bold uppercase rounded-md border border-black bg-gray-100">
                  {{ $item->peran_sasaran }}
                </span>
              </td>
              <td class="py-3.5 px-4 text-gray-700 whitespace-nowrap">
                {{ $item->tanggal_tayang ? $item->tanggal_tayang->format('d M Y, H:i') : '-' }}
              </td>
              <td class="py-3.5 px-4 whitespace-nowrap">
                @if($item->status === 'tayang')
                  <span class="px-2 py-0.5 text-xs font-bold rounded-md bg-green-100 text-green-800 border border-green-800">Tayang</span>
                @elseif($item->status === 'jadwal')
                  <span class="px-2 py-0.5 text-xs font-bold rounded-md bg-blue-100 text-blue-800 border border-blue-800">Jadwal</span>
                @elseif($item->status === 'draf')
                  <span class="px-2 py-0.5 text-xs font-bold rounded-md bg-gray-200 text-gray-800 border border-gray-600">Draf</span>
                @else
                  <span class="px-2 py-0.5 text-xs font-bold rounded-md bg-amber-100 text-amber-800 border border-amber-800">Arsip</span>
                @endif
              </td>
              <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                <!-- Ubah -->
                <button type="button"
                        onclick='openEditModal(@json($item))' 
                        class="text-blue-700 hover:underline font-bold">
                  Ubah
                </button>

                <!-- Tarik / Tayangkan -->
                @if($item->status === 'tayang')
                  <form method="POST" action="{{ route('admin.pengumuman.status', $item->id_pengumuman) }}" class="inline">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="draf">
                    <button type="submit" class="text-yellow-700 hover:underline font-bold" onclick="return confirm('Tarik pengumuman ini dari tayangan?')">
                      Tarik
                    </button>
                  </form>
                @else
                  <form method="POST" action="{{ route('admin.pengumuman.status', $item->id_pengumuman) }}" class="inline">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="tayang">
                    <button type="submit" class="text-green-700 hover:underline font-bold">
                      Tayangkan
                    </button>
                  </form>
                @endif

                <!-- Arsipkan -->
                @if($item->status !== 'arsip')
                  <form method="POST" action="{{ route('admin.pengumuman.status', $item->id_pengumuman) }}" class="inline">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="arsip">
                    <button type="submit" class="text-gray-600 hover:underline font-bold" onclick="return confirm('Arsipkan pengumuman ini?')">
                      Arsipkan
                    </button>
                  </form>
                @endif

                <!-- Hapus -->
                <form method="POST" action="{{ route('admin.pengumuman.destroy', $item->id_pengumuman) }}" class="inline">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="text-red-600 hover:underline font-bold" onclick="return confirm('Yakin ingin menghapus permanen pengumuman ini?')">
                    Hapus
                  </button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="py-8 text-center text-gray-500">
                Belum ada pengumuman yang sesuai. Klik <strong>+ Buat Pengumuman</strong> untuk menambahkan.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
      {{ $pengumumanList->links() }}
    </div>

  </div>
</div>

<!-- ========================================== -->
<!-- MODAL TAMBAH PENGUMUMAN (Sesuai Mockup) -->
<!-- ========================================== -->
<div id="createModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
  <div class="bg-white border-thick rounded-brutal w-full max-w-lg p-6 shadow-brutal relative">
    <div class="flex justify-between items-center pb-4 border-b-2 border-black mb-4">
      <h3 class="text-lg font-black">Buat Pengumuman Baru</h3>
      <button onclick="closeCreateModal()" class="text-2xl font-bold leading-none hover:text-gray-600">&times;</button>
    </div>

    <form method="POST" action="{{ route('admin.pengumuman.store') }}" class="space-y-4">
      @csrf

      <div>
        <label class="block text-xs font-bold uppercase tracking-wider mb-1">Judul Pengumuman</label>
        <input type="text" name="judul" required maxlength="150" placeholder="Misal: Libur Akhir Pekan"
               class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50">
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider mb-1">Peran Sasaran</label>
          <select name="peran_sasaran" required class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none">
            <option value="semua">Semua Pengguna</option>
            <option value="siswa">Khusus Siswa</option>
            <option value="pengajar">Khusus Pengajar</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider mb-1">Status Publikasi</label>
          <select name="status" required class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none">
            <option value="tayang">Langsung Tayang</option>
            <option value="jadwal">Jadwalkan</option>
            <option value="draf">Simpan Sebagai Draf</option>
          </select>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold uppercase tracking-wider mb-1">Tanggal & Waktu Publikasi</label>
        <input type="datetime-local" name="tanggal_tayang" required value="{{ now()->format('Y-m-d\TH:i') }}"
               class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none">
      </div>

      <div>
        <label class="block text-xs font-bold uppercase tracking-wider mb-1">Isi Pengumuman</label>
        <textarea name="isi" rows="4" required placeholder="Tuliskan isi pengumuman lengkap..."
                  class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50"></textarea>
      </div>

      <div class="flex justify-end gap-3 pt-3 border-t-2 border-black">
        <button type="button" onclick="closeCreateModal()" class="px-4 py-2 border-thick rounded-lg text-sm font-bold hover:bg-gray-100">
          Batal
        </button>
        <button type="submit" class="px-5 py-2 bg-black text-white btn-brutal hover:bg-gray-800 text-sm">
          Simpan Pengumuman
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ========================================== -->
<!-- MODAL UBAH PENGUMUMAN -->
<!-- ========================================== -->
<div id="editModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
  <div class="bg-white border-thick rounded-brutal w-full max-w-lg p-6 shadow-brutal relative">
    <div class="flex justify-between items-center pb-4 border-b-2 border-black mb-4">
      <h3 class="text-lg font-black">Ubah Pengumuman</h3>
      <button onclick="closeEditModal()" class="text-2xl font-bold leading-none hover:text-gray-600">&times;</button>
    </div>

    <form id="editForm" method="POST" action="" class="space-y-4">
      @csrf
      @method('PUT')

      <div>
        <label class="block text-xs font-bold uppercase tracking-wider mb-1">Judul Pengumuman</label>
        <input type="text" id="edit_judul" name="judul" required maxlength="150"
               class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50">
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider mb-1">Peran Sasaran</label>
          <select id="edit_peran_sasaran" name="peran_sasaran" required class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none">
            <option value="semua">Semua Pengguna</option>
            <option value="siswa">Khusus Siswa</option>
            <option value="pengajar">Khusus Pengajar</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider mb-1">Status</label>
          <select id="edit_status" name="status" required class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none">
            <option value="tayang">Tayang</option>
            <option value="jadwal">Jadwal</option>
            <option value="draf">Draf</option>
            <option value="arsip">Arsip</option>
          </select>
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold uppercase tracking-wider mb-1">Tanggal & Waktu Publikasi</label>
        <input type="datetime-local" id="edit_tanggal_tayang" name="tanggal_tayang" required
               class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none">
      </div>

      <div>
        <label class="block text-xs font-bold uppercase tracking-wider mb-1">Isi Pengumuman</label>
        <textarea id="edit_isi" name="isi" rows="4" required
                  class="w-full px-3 py-2 text-sm border-thick rounded-lg outline-none focus:bg-yellow-50"></textarea>
      </div>

      <div class="flex justify-end gap-3 pt-3 border-t-2 border-black">
        <button type="button" onclick="closeEditModal()" class="px-4 py-2 border-thick rounded-lg text-sm font-bold hover:bg-gray-100">
          Batal
        </button>
        <button type="submit" class="px-5 py-2 bg-black text-white btn-brutal hover:bg-gray-800 text-sm">
          Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script>
  function openCreateModal() {
    document.getElementById('createModal').classList.remove('hidden');
  }
  function closeCreateModal() {
    document.getElementById('createModal').classList.add('hidden');
  }

  function openEditModal(item) {
    const form = document.getElementById('editForm');
    form.action = `/admin/pengumuman/${item.id_pengumuman}`;

    document.getElementById('edit_judul').value = item.judul || '';
    document.getElementById('edit_peran_sasaran').value = item.peran_sasaran || 'semua';
    document.getElementById('edit_status').value = item.status || 'tayang';
    document.getElementById('edit_isi').value = item.isi || '';

    if (item.tanggal_tayang) {
      const dt = new Date(item.tanggal_tayang);
      const formatted = dt.toISOString().slice(0, 16);
      document.getElementById('edit_tanggal_tayang').value = formatted;
    }

    document.getElementById('editModal').classList.remove('hidden');
  }

  function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
  }
</script>
@endsection
