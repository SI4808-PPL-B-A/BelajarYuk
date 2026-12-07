@extends('layouts.app')

@section('title', 'Manajemen Pengguna (PBI-01, PBI-02 & INF-02) - BelajarYuk')

@section('content')
<div class="space-y-8">
  <!-- Header -->
  <div class="bg-white border-thick rounded-brutal p-6 md:p-8 shadow-brutal flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
      <span class="px-2.5 py-1 text-xs font-bold uppercase rounded-md bg-black text-white">Modul Manajemen Pengguna · Sprint 1 (PBI-01, PBI-02 &amp; INF-02)</span>
      <h1 class="text-3xl font-black tracking-tight mt-2">Manajemen Siswa &amp; Pengajar</h1>
      <p class="text-sm text-gray-600 mt-1">
        Cakupan Sprint 1: <b>PBI-01</b> Data Siswa, <b>PBI-02</b> Profil Pengajar, <b>INF-02</b> Tata Kelola Peran &amp; Hak Akses — Penanggung Jawab: <b>Tiara Nurul Islami</b>.
      </p>
    </div>

    <div class="flex flex-wrap gap-2">
      <button onclick="openModal('modalSiswa')" class="px-4 py-2.5 bg-black text-white btn-brutal text-sm font-bold hover:bg-gray-800">
        + Tambah Siswa
      </button>

      <button onclick="openModal('modalPengajar')" class="px-4 py-2.5 bg-black text-white btn-brutal text-sm font-bold hover:bg-gray-800">
        + Tambah Pengajar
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

  <!-- Toolbar Pencarian Pengguna -->
  <div class="bg-white border-thick rounded-brutal p-4 shadow-brutal flex items-center gap-3">
    <input type="search"
           id="cariPenggunaLive"
           oninput="saringTabelPengguna(this.value)"
           placeholder="Cari nama siswa/pengajar, NIS, NIDN, email, jenjang, atau alamat…"
           class="w-full border-2 border-black rounded-lg px-3.5 py-2 text-sm font-semibold focus:outline-none">
  </div>

  <!-- SECTION 1: PBI-01 DATA SISWA -->
  <details class="drill-panel panel-pengguna-drill" open>
    <summary class="drill-kepala">
      <div class="drill-kepala-kiri">
        <span>PBI-01: Data Siswa</span>
        <span class="drill-sublencana">PIC: Tiara Nurul Islami (PBI-01, PBI-02 &amp; INF-02)</span>
      </div>

      <div class="drill-kepala-kanan">
        <span class="drill-panah">▾</span>
      </div>
    </summary>

    <div class="bg-white p-6 space-y-4">
      <div class="flex items-center justify-between border-b-2 border-black pb-3">
        <div>
          <h2 class="text-xl font-black">PBI-01: Data Siswa</h2>
          <p class="text-xs text-gray-600">
            Pendaftaran, data identitas, jenjang pendidikan, dan alamat siswa.
          </p>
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

                <td class="p-3 font-mono font-bold">
                  {{ $s->nis }}
                </td>

                <td class="p-3 font-bold">
                  {{ $s->pengguna?->nama ?? '-' }}
                </td>

                <td class="p-3 text-gray-600">
                  {{ $s->pengguna?->email ?? '-' }}
                </td>

                <td class="p-3">
                  <span class="px-2 py-0.5 text-xs font-bold bg-gray-200 rounded border border-gray-400">
                    {{ $s->jenjang?->nama ?? 'Belum ditentukan' }}
                  </span>
                </td>

                <td class="p-3 text-gray-600">
                  {{ $s->alamat ?? '-' }}
                </td>

                <td class="p-3 text-right">

                  <a href="{{ route('admin.pengguna.siswa.show', $s->id_siswa) }}"
                     class="inline-block px-3 py-1.5 text-xs font-medium text-blue-700 bg-blue-100 rounded-lg hover:bg-blue-200 transition">
                    Detail
                  </a>

                  <form method="POST"
                        action="{{ route('admin.pengguna.siswa.destroy', $s->id_siswa) }}"
                        onsubmit="return confirm('Hapus siswa ini?')"
                        class="inline">

                    @csrf
                    @method('DELETE')

                    <button type="submit" class="text-red-600 font-bold hover:underline">
                      Hapus
                    </button>
                  </form>

                </td>
              </tr>

            @empty
              <tr>
                <td colspan="6" class="p-6 text-center text-gray-500">
                  Belum ada data siswa.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </details>

  <!-- SECTION 2: PBI-02 PROFIL PENGAJAR -->
  <details class="drill-panel panel-pengguna-drill" open>
    <summary class="drill-kepala">
      <div class="drill-kepala-kiri">
        <span>PBI-02: Profil Pengajar</span>
        <span class="drill-sublencana">PIC: Tiara Nurul Islami (PBI-01, PBI-02 &amp; INF-02)</span>
      </div>

      <div class="drill-kepala-kanan">
        <span class="drill-panah">▾</span>
      </div>
    </summary>

    <div class="bg-white p-6 space-y-4">
      <div class="flex items-center justify-between border-b-2 border-black pb-3">
        <div>
          <h2 class="text-xl font-black">PBI-02: Profil Pengajar</h2>
          <p class="text-xs text-gray-600">
            Identitas NIDN, pendidikan terakhir, dan biografi pengajar.
          </p>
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
              <th class="p-3 font-black text-right">Aksi</th>
            </tr>
          </thead>

          <tbody>
            @forelse($pengajarList as $p)
              <tr class="border-b border-gray-300 hover:bg-gray-50">

                <td class="p-3 font-mono font-bold">
                  {{ $p->nidn }}
                </td>

                <td class="p-3 font-bold">
                  {{ $p->pengguna?->nama ?? '-' }}
                </td>

                <td class="p-3 text-gray-600">
                  {{ $p->pengguna?->email ?? '-' }}
                </td>

                <td class="p-3 font-medium">
                  {{ $p->pendidikan_terakhir ?? '-' }}
                </td>

                <td class="p-3 text-right">
                  <form method="POST"
                        action="{{ route('admin.pengguna.pengajar.destroy', $p->id_pengajar) }}"
                        onsubmit="return confirm('Hapus pengajar ini?')"
                        class="inline">

                    @csrf
                    @method('DELETE')

                    <button type="submit" class="text-red-600 font-bold hover:underline">
                      Hapus
                    </button>
                  </form>
                </td>
              </tr>

            @empty
              <tr>
                <td colspan="5" class="p-6 text-center text-gray-500">
                  Belum ada data pengajar.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </details>
</div>

<!-- MODAL TAMBAH SISWA (PBI-01) -->
<div id="modalSiswa"
     class="fixed inset-0 bg-black/60 z-50 hidden flex items-center justify-center p-4">

  <div class="bg-white border-thick rounded-brutal p-6 w-full max-w-lg shadow-brutal max-h-[90vh] overflow-y-auto">

    <div class="flex justify-between items-center border-b-2 border-black pb-3 mb-4">
      <h3 class="text-xl font-black">
        + Tambah Data Siswa (PBI-01)
      </h3>

      <button type="button"
              onclick="closeModal('modalSiswa')"
              class="text-2xl font-black">
        &times;
      </button>
    </div>

    <form method="POST"
          action="{{ route('admin.pengguna.siswa.store') }}"
          class="space-y-4">

      @csrf

      <div>
        <label for="nama_siswa" class="block text-xs font-bold uppercase mb-1">
          Nama Siswa *
        </label>

        <input type="text"
               id="nama_siswa"
               name="nama"
               required
               maxlength="150"
               class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none"
               placeholder="Contoh: Rian Ardianto">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

        <div>
          <label for="email_siswa" class="block text-xs font-bold uppercase mb-1">
            Email *
          </label>

          <input type="email"
                 id="email_siswa"
                 name="email"
                 required
                 maxlength="150"
                 class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none"
                 placeholder="rian@belajaryuk.com">
        </div>

        <div>
          <label for="nis_siswa" class="block text-xs font-bold uppercase mb-1">
            NIS *
          </label>

          <input type="text"
                 id="nis_siswa"
                 name="nis"
                 required
                 maxlength="20"
                 class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none"
                 placeholder="1020220011">
        </div>

      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

        <div>
          <label for="password_siswa" class="block text-xs font-bold uppercase mb-1">
            Kata Sandi *
          </label>

          <input type="password"
                 id="password_siswa"
                 name="password"
                 required
                 minlength="6"
                 autocomplete="new-password"
                 class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none"
                 placeholder="Minimal 6 karakter">
        </div>

        <div>
          <label for="jenjang_siswa" class="block text-xs font-bold uppercase mb-1">
            Jenjang Pendidikan
          </label>

          <select id="jenjang_siswa"
                  name="id_jenjang"
                  class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none">

            <option value="">-- Pilih Jenjang --</option>

            @foreach($jenjangList as $j)
              <option value="{{ $j->id_jenjang }}">
                {{ $j->nama }}
              </option>
            @endforeach

          </select>
        </div>

      </div>

      <div>
        <label for="tanggal_lahir_siswa" class="block text-xs font-bold uppercase mb-1">
          Tanggal Lahir
        </label>

        <input type="date"
               id="tanggal_lahir_siswa"
               name="tanggal_lahir"
               class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none">
      </div>

      <div>
        <label for="alamat_siswa" class="block text-xs font-bold uppercase mb-1">
          Alamat Domisili
        </label>

        <textarea id="alamat_siswa"
                  name="alamat"
                  rows="2"
                  maxlength="255"
                  class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none"
                  placeholder="Jl. Telekomunikasi No. 1, Bandung"></textarea>
      </div>

      <p class="text-xs text-gray-500">
        Kolom bertanda * wajib diisi.
      </p>

      <div class="flex justify-end gap-3 pt-3 border-t-2 border-black">

        <button type="button"
                onclick="closeModal('modalSiswa')"
                class="px-4 py-2 border-2 border-black rounded font-bold text-sm">
          Batal
        </button>

        <button type="submit"
                class="px-5 py-2 bg-black text-white rounded font-bold text-sm">
          Simpan Siswa
        </button>

      </div>

    </form>
  </div>
</div>

<!-- MODAL TAMBAH PENGAJAR (PBI-02) -->
<div id="modalPengajar" class="fixed inset-0 bg-black/60 z-50 hidden flex items-center justify-center p-4">

  <div class="bg-white border-thick rounded-brutal p-6 w-full max-w-lg shadow-brutal">

    <div class="flex justify-between items-center border-b-2 border-black pb-3 mb-4">
      <h3 class="text-xl font-black">+ Tambah Profil Pengajar (PBI-02)</h3>

      <button onclick="closeModal('modalPengajar')" class="text-2xl font-black">
        &times;
      </button>
    </div>

    <form method="POST"
          action="{{ route('admin.pengguna.pengajar.store') }}"
          class="space-y-4">

      @csrf

      <div>
        <label class="block text-xs font-bold uppercase mb-1">
          Nama Lengkap & Gelar
        </label>

        <input type="text"
               name="nama"
               required
               class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none"
               placeholder="Contoh: Dr. Siti Rahmawati, M.Si.">
      </div>

      <div class="grid grid-cols-2 gap-3">

        <div>
          <label class="block text-xs font-bold uppercase mb-1">
            Email Pengajar
          </label>

          <input type="email"
                 name="email"
                 required
                 class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none"
                 placeholder="siti.pengajar@belajaryuk.com">
        </div>

        <div>
          <label class="block text-xs font-bold uppercase mb-1">
            NIDN (10-12 Digit)
          </label>

          <input type="text"
                 name="nidn"
                 required
                 class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none"
                 placeholder="1020220099">
        </div>

      </div>

      <div class="grid grid-cols-2 gap-3">

        <div>
          <label class="block text-xs font-bold uppercase mb-1">
            Kata Sandi
          </label>

          <input type="password"
                 name="password"
                 required
                 class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none"
                 value="password123">
        </div>

        <div>
          <label class="block text-xs font-bold uppercase mb-1">
            Pendidikan Terakhir
          </label>

          <input type="text"
                 name="pendidikan_terakhir"
                 class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none"
                 placeholder="S2 Magister Pendidikan">
        </div>

      </div>

      <div>
        <label class="block text-xs font-bold uppercase mb-1">
          Biografi Singkat
        </label>

        <textarea name="biografi"
                  rows="2"
                  class="w-full border-2 border-black p-2.5 rounded text-sm focus:outline-none"
                  placeholder="Pengajar berpengalaman di bidang olimpiade sains."></textarea>
      </div>

      <div class="flex justify-end gap-3 pt-3 border-t-2 border-black">

        <button type="button"
                onclick="closeModal('modalPengajar')"
                class="px-4 py-2 border-2 border-black rounded font-bold text-sm">
          Batal
        </button>

        <button type="submit"
                class="px-5 py-2 bg-black text-white rounded font-bold text-sm">
          Simpan Pengajar
        </button>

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

  function togglePanelPengguna(buka) {
    document.querySelectorAll('details.panel-pengguna-drill').forEach(d => {
      d.open = buka;
    });
  }

  function saringTabelPengguna(nilai) {
    const q = (nilai || '').trim().toLowerCase();

    document.querySelectorAll('details.panel-pengguna-drill tbody tr').forEach(tr => {
      if (tr.children.length < 2) return;

      tr.style.display = (!q || tr.textContent.toLowerCase().includes(q))
        ? ''
        : 'none';
    });

    if (q) togglePanelPengguna(true);
  }
</script>
@endsection