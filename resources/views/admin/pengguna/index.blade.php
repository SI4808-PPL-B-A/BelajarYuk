@extends('layouts.app')

@section('title', 'Manajemen Pengguna (PBI-01, PBI-02, PBI-03) - BelajarYuk')

@section('content')
<div class="space-y-8">
  <!-- Header -->
  <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
      <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-md bg-black text-white">Modul Manajemen Pengguna</span>
      <h1 class="text-3xl font-black tracking-tight mt-2">Manajemen Siswa, Pengajar & Keahlian</h1>
      <p class="text-sm text-gray-600 mt-1">
        Kelola data pokok siswa (PBI-01), profil pengajar (PBI-02), dan bidang keahlian pengajar (PBI-03) — Tiara Nurul Islami.
      </p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button onclick="openModal('modalSiswa')" class="px-4 py-2.5 bg-black text-white btn-brutal text-sm font-bold hover:bg-gray-800">
        + Tambah Siswa
      </button>
      <button onclick="openModal('modalPengajar')" class="px-4 py-2.5 bg-black text-white btn-brutal text-sm font-bold hover:bg-gray-800">
        + Tambah Pengajar
      </button>
      <button onclick="openModal('modalKeahlian')" class="px-4 py-2.5 bg-white text-black border-2 border-black btn-brutal text-sm font-bold hover:bg-gray-100">
        + Tambah Keahlian
      </button>
    </div>
  </div>

  @if(session('success'))
    <div class="bg-green-100 border-2 border-green-800 text-green-900 px-4 py-3 rounded-brutal font-bold text-sm shadow-[3px_3px_0px_#166534]">
      {{ session('success') }}
    </div>
  @endif

  @if($errors->any())
    <div class="bg-red-100 border-2 border-red-800 text-red-900 px-4 py-3 rounded-brutal font-bold text-sm shadow-[3px_3px_0px_#991b1b]">
      <ul class="list-disc list-inside">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <!-- SECTION 1: PBI-01 DATA SISWA -->
  <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal space-y-4">
    <div class="flex items-center justify-between border-b-2 border-black pb-3">
      <div>
        <h2 class="text-xl font-black">PBI-01: Data Siswa</h2>
        <p class="text-xs text-gray-600">Pendaftaran, data identitas, jenjang pendidikan, dan alamat siswa.</p>
      </div>
      <span class="text-xs font-black bg-blue-100 text-blue-900 px-2 py-1 rounded border border-blue-900">
        Total: {{ $siswaList->count() }} Siswa
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm border-collapse">
        <thead>
          <tr class="border-b-2 border-black">
            <th class="p-3 font-black">NIS</th>
            <th class="p-3 font-black">Nama Siswa</th>
            <th class="p-3 font-black">Email</th>
            <th class="p-3 font-black">Jenjang</th>
            <th class="p-3 font-black">Alamat</th>
            <th class="p-3 font-black text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($siswaList as $s)
            <tr class="border-b border-gray-300 hover:bg-gray-50">
              <td class="p-3 font-mono font-bold">{{ $s->nis }}</td>
              <td class="p-3 font-bold">{{ $s->pengguna?->nama ?? '-' }}</td>
              <td class="p-3 text-gray-600">{{ $s->pengguna?->email ?? '-' }}</td>
              <td class="p-3">
                <span class="px-2 py-0.5 text-xs font-bold bg-gray-200 rounded border border-gray-400">
                  {{ $s->jenjang?->nama ?? 'Belum ditentukan' }}
                </span>
              </td>
              <td class="p-3 text-gray-600">{{ $s->alamat ?? '-' }}</td>
              <td class="p-3 text-right">
                <form method="POST" action="{{ route('admin.pengguna.siswa.destroy', $s->id_siswa) }}" onsubmit="return confirm('Hapus siswa ini?')" class="inline">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="text-red-600 font-bold hover:underline">Hapus</button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="p-6 text-center text-gray-500">Belum ada data siswa.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- SECTION 2: PBI-02 PROFIL PENGAJAR -->
  <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal space-y-4">
    <div class="flex items-center justify-between border-b-2 border-black pb-3">
      <div>
        <h2 class="text-xl font-black">PBI-02: Profil Pengajar</h2>
        <p class="text-xs text-gray-600">Identitas NIDN, pendidikan terakhir, biografi, serta penugasan bidang keahlian.</p>
      </div>
      <span class="text-xs font-black bg-purple-100 text-purple-900 px-2 py-1 rounded border border-purple-900">
        Total: {{ $pengajarList->count() }} Pengajar
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm border-collapse">
        <thead>
          <tr class="border-b-2 border-black">
            <th class="p-3 font-black">NIDN</th>
            <th class="p-3 font-black">Nama Pengajar</th>
            <th class="p-3 font-black">Email</th>
            <th class="p-3 font-black">Pendidikan</th>
            <th class="p-3 font-black">Bidang Keahlian</th>
            <th class="p-3 font-black text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($pengajarList as $p)
            <tr class="border-b border-gray-300 hover:bg-gray-50">
              <td class="p-3 font-mono font-bold">{{ $p->nidn }}</td>
              <td class="p-3 font-bold">{{ $p->pengguna?->nama ?? '-' }}</td>
              <td class="p-3 text-gray-600">{{ $p->pengguna?->email ?? '-' }}</td>
              <td class="p-3 font-medium">{{ $p->pendidikan_terakhir ?? '-' }}</td>
              <td class="p-3">
                <div class="flex flex-wrap gap-1">
                  @forelse($p->keahlian as $khl)
                    <span class="px-2 py-0.5 text-xs font-bold bg-amber-100 text-amber-900 rounded border border-amber-800">
                      {{ $khl->nama_bidang }}
                    </span>
                  @empty
                    <span class="text-xs text-gray-400 italic">Belum diatur</span>
                  @endforelse
                </div>
              </td>
              <td class="p-3 text-right">
                <form method="POST" action="{{ route('admin.pengguna.pengajar.destroy', $p->id_pengajar) }}" onsubmit="return confirm('Hapus pengajar ini?')" class="inline">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="text-red-600 font-bold hover:underline">Hapus</button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="p-6 text-center text-gray-500">Belum ada data pengajar.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- SECTION 3: PBI-03 BIDANG KEAHLIAN PENGAJAR -->
  <div class="bg-white border-thick rounded-brutal p-6 shadow-brutal space-y-4">
    <div class="flex items-center justify-between border-b-2 border-black pb-3">
      <div>
        <h2 class="text-xl font-black">PBI-03: Bidang Keahlian Pengajar</h2>
        <p class="text-xs text-gray-600">Katalog kompetensi pengajar agar siswa dapat memilih tutor sesuai kebutuhan materi.</p>
      </div>
      <span class="text-xs font-black bg-emerald-100 text-emerald-900 px-2 py-1 rounded border border-emerald-900">
        Total: {{ $keahlianList->count() }} Bidang
      </span>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm border-collapse">
        <thead>
          <tr class="border-b-2 border-black">
            <th class="p-3 font-black">Kode</th>
            <th class="p-3 font-black">Nama Bidang</th>
            <th class="p-3 font-black">Deskripsi</th>
            <th class="p-3 font-black">Pengajar Terkait</th>
            <th class="p-3 font-black text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($keahlianList as $k)
            <tr class="border-b border-gray-300 hover:bg-gray-50">
              <td class="p-3 font-mono font-bold">{{ $k->kode }}</td>
              <td class="p-3 font-bold">{{ $k->nama_bidang }}</td>
              <td class="p-3 text-gray-600 text-xs max-w-xs">{{ $k->deskripsi ?? '-' }}</td>
              <td class="p-3">
                <div class="flex flex-wrap gap-1">
                  @forelse($k->pengajar as $pg)
                    <span class="px-2 py-0.5 text-xs font-bold bg-gray-100 text-gray-800 rounded border border-gray-300">
                      {{ $pg->pengguna?->nama ?? 'Pengajar' }}
                    </span>
                  @empty
                    <span class="text-xs text-gray-400 italic">0 Pengajar</span>
                  @endforelse
                </div>
              </td>
              <td class="p-3 text-right">
                <form method="POST" action="{{ route('admin.pengguna.keahlian.destroy', $k->id_keahlian) }}" onsubmit="return confirm('Hapus keahlian ini?')" class="inline">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="text-red-600 font-bold hover:underline">Hapus</button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="p-6 text-center text-gray-500">Belum ada bidang keahlian.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- MODAL TAMBAH SISWA (PBI-01) -->
<div id="modalSiswa" class="fixed inset-0 bg-black/60 z-50 hidden flex items-center justify-center p-4">
  <div class="bg-white border-thick rounded-brutal p-6 w-full max-w-lg shadow-brutal">
    <div class="flex justify-between items-center border-b-2 border-black pb-3 mb-4">
      <h3 class="text-xl font-black">+ Tambah Data Siswa (PBI-01)</h3>
      <button onclick="closeModal('modalSiswa')" class="text-2xl font-black">&times;</button>
    </div>
    <form method="POST" action="{{ route('admin.pengguna.siswa.store') }}" class="space-y-4">
      @csrf
      <div>
        <label class="block text-xs font-bold uppercase mb-1">Nama Siswa</label>
        <input type="text" name="nama" required class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" placeholder="Contoh: Rian Ardianto">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold uppercase mb-1">Email</label>
          <input type="email" name="email" required class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" placeholder="rian@belajaryuk.com">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase mb-1">NIS (10 Digit)</label>
          <input type="text" name="nis" required class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" placeholder="1020220011">
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold uppercase mb-1">Kata Sandi</label>
          <input type="password" name="password" required class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" value="password123">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase mb-1">Jenjang Pendidikan</label>
          <select name="id_jenjang" class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none">
            <option value="">-- Pilih Jenjang --</option>
            @foreach($jenjangList as $j)
              <option value="{{ $j->id_jenjang }}">{{ $j->nama }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold uppercase mb-1">Alamat Domisili</label>
        <textarea name="alamat" rows="2" class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" placeholder="Jl. Telekomunikasi No. 1, Bandung"></textarea>
      </div>
      <div class="flex justify-end gap-3 pt-3 border-t-2 border-black">
        <button type="button" onclick="closeModal('modalSiswa')" class="px-4 py-2 border-2 border-black rounded font-bold text-sm">Batal</button>
        <button type="submit" class="px-5 py-2 bg-black text-white rounded font-bold text-sm">Simpan Siswa</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL TAMBAH PENGAJAR (PBI-02) -->
<div id="modalPengajar" class="fixed inset-0 bg-black/60 z-50 hidden flex items-center justify-center p-4">
  <div class="bg-white border-thick rounded-brutal p-6 w-full max-w-lg shadow-brutal">
    <div class="flex justify-between items-center border-b-2 border-black pb-3 mb-4">
      <h3 class="text-xl font-black">+ Tambah Profil Pengajar (PBI-02)</h3>
      <button onclick="closeModal('modalPengajar')" class="text-2xl font-black">&times;</button>
    </div>
    <form method="POST" action="{{ route('admin.pengguna.pengajar.store') }}" class="space-y-4">
      @csrf
      <div>
        <label class="block text-xs font-bold uppercase mb-1">Nama Lengkap & Gelar</label>
        <input type="text" name="nama" required class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" placeholder="Contoh: Dr. Siti Rahmawati, M.Si.">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold uppercase mb-1">Email Pengajar</label>
          <input type="email" name="email" required class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" placeholder="siti.pengajar@belajaryuk.com">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase mb-1">NIDN (10-12 Digit)</label>
          <input type="text" name="nidn" required class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" placeholder="1020220099">
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold uppercase mb-1">Kata Sandi</label>
          <input type="password" name="password" required class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" value="password123">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase mb-1">Pendidikan Terakhir</label>
          <input type="text" name="pendidikan_terakhir" class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" placeholder="S2 Magister Pendidikan">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold uppercase mb-1">Pilih Bidang Keahlian (PBI-03)</label>
        <div class="flex flex-wrap gap-2 p-2 border-2 border-black rounded bg-gray-50 max-h-28 overflow-y-auto">
          @foreach($keahlianList as $khl)
            <label class="inline-flex items-center gap-1.5 text-xs font-bold bg-white px-2 py-1 rounded border border-black cursor-pointer">
              <input type="checkbox" name="keahlian_ids[]" value="{{ $khl->id_keahlian }}">
              {{ $khl->nama_bidang }}
            </label>
          @endforeach
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold uppercase mb-1">Biografi Singkat</label>
        <textarea name="biografi" rows="2" class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" placeholder="Pengajar berpengalaman di bidang olimpiade sains."></textarea>
      </div>
      <div class="flex justify-end gap-3 pt-3 border-t-2 border-black">
        <button type="button" onclick="closeModal('modalPengajar')" class="px-4 py-2 border-2 border-black rounded font-bold text-sm">Batal</button>
        <button type="submit" class="px-5 py-2 bg-black text-white rounded font-bold text-sm">Simpan Pengajar</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL TAMBAH KEAHLIAN (PBI-03) -->
<div id="modalKeahlian" class="fixed inset-0 bg-black/60 z-50 hidden flex items-center justify-center p-4">
  <div class="bg-white border-thick rounded-brutal p-6 w-full max-w-md shadow-brutal">
    <div class="flex justify-between items-center border-b-2 border-black pb-3 mb-4">
      <h3 class="text-xl font-black">+ Tambah Keahlian (PBI-03)</h3>
      <button onclick="closeModal('modalKeahlian')" class="text-2xl font-black">&times;</button>
    </div>
    <form method="POST" action="{{ route('admin.pengguna.keahlian.store') }}" class="space-y-4">
      @csrf
      <div>
        <label class="block text-xs font-bold uppercase mb-1">Kode Bidang</label>
        <input type="text" name="kode" required class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" placeholder="Contoh: KHL-BIO">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase mb-1">Nama Bidang Keahlian</label>
        <input type="text" name="nama_bidang" required class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" placeholder="Contoh: Biologi Molekuler & Genetika">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase mb-1">Deskripsi Singkat</label>
        <textarea name="deskripsi" rows="3" class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none" placeholder="Cakupan materi dan kompetensi keahlian pengajar."></textarea>
      </div>
      <div class="flex justify-end gap-3 pt-3 border-t-2 border-black">
        <button type="button" onclick="closeModal('modalKeahlian')" class="px-4 py-2 border-2 border-black rounded font-bold text-sm">Batal</button>
        <button type="submit" class="px-5 py-2 bg-black text-white rounded font-bold text-sm">Simpan Keahlian</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openModal(id) {
    document.getElementById(id).classList.remove('hidden');
  }
  function closeModal(id) {
    document.getElementById(id).classList.add('hidden');
  }
</script>
@endsection
