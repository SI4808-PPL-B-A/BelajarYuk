<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>BelajarYuk - Dashboard Akademik</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <aside class="w-64 bg-white border-r border-gray-200 p-8 flex flex-col justify-between shrink-0">
            <div>
                <h1 class="text-2xl font-black tracking-tight mb-8">BelajarYuk</h1>
                <nav class="space-y-4 text-base">
                    <a href="#" class="block text-gray-500 hover:text-black transition">Pengguna</a>
                    <a href="{{ url('/akademik') }}" class="block font-bold text-black underline underline-offset-4">Akademik</a>
                    <a href="#" class="block text-gray-500 hover:text-black transition">Materi</a>
                    <a href="#" class="block text-gray-500 hover:text-black transition">Tugas</a>
                    <a href="#" class="block text-gray-500 hover:text-black transition">Kuis</a>
                    <a href="#" class="block text-gray-500 hover:text-black transition">Penilaian</a>
                    <a href="#" class="block text-gray-500 hover:text-black transition">Interaksi</a>
                    <a href="#" class="block text-gray-500 hover:text-black transition">Konten</a>
                </nav>
            </div>
            <div class="text-xs text-gray-400">
                BelajarYuk &copy; 2026<br>Sprint 1 - Data Induk Akademik
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 p-8 lg:p-12 overflow-y-auto">
            <div class="max-w-5xl mx-auto space-y-8">
                <!-- Header / Alert Notification Area -->
                <div id="alertBox" class="hidden rounded-xl p-4 text-sm font-medium"></div>

                <!-- ========================================== -->
                <!-- PBI-04 Card: Jenjang Pendidikan            -->
                <!-- ========================================== -->
                <section class="bg-white border-2 border-black rounded-3xl p-6 lg:p-8 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-gray-200">
                        <div>
                            <h2 class="text-xl font-bold text-black">PBI-04 Jenjang Pendidikan</h2>
                            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                                Nama dan deskripsi, harus unik. Hapus hanya bila tidak punya data terkait.
                            </p>
                        </div>
                        <button onclick="openCreateModal()" class="inline-flex items-center justify-center bg-black hover:bg-neutral-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition shadow">
                            + Tambah Jenjang
                        </button>
                    </div>

                    <!-- Data Table Jenjang -->
                    <div class="mt-6 overflow-x-auto">
                        <table class="w-full text-left text-sm border-collapse">
                            <thead>
                                <tr class="border-b-2 border-black text-black font-semibold">
                                    <th class="py-3 px-3">Nama</th>
                                    <th class="py-3 px-3">Deskripsi</th>
                                    <th class="py-3 px-3 text-center">Urutan</th>
                                    <th class="py-3 px-3 text-center">Jumlah mapel</th>
                                    <th class="py-3 px-3 text-center">Jumlah siswa</th>
                                    <th class="py-3 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="jenjangTableBody" class="divide-y divide-gray-200">
                                @forelse($jenjangList as $item)
                                    <tr id="row-jenjang-{{ $item->id_jenjang }}" class="hover:bg-gray-50/75 transition">
                                        <td class="py-3.5 px-3 font-semibold text-gray-900">{{ $item->nama }}</td>
                                        <td class="py-3.5 px-3 text-gray-600">{{ $item->deskripsi ?? '-' }}</td>
                                        <td class="py-3.5 px-3 text-center text-gray-700">{{ $item->urutan }}</td>
                                        <td class="py-3.5 px-3 text-center text-gray-700">{{ $item->mata_pelajaran_count ?? 0 }}</td>
                                        <td class="py-3.5 px-3 text-center text-gray-700">-</td>
                                        <td class="py-3.5 px-3 text-right space-x-3">
                                            <button onclick="openEditModal({{ $item->id_jenjang }}, '{{ addslashes($item->nama) }}', '{{ addslashes($item->deskripsi ?? '') }}', {{ $item->urutan }})" class="text-black font-medium hover:underline">
                                                Ubah
                                            </button>
                                            <button onclick="deleteJenjang({{ $item->id_jenjang }}, '{{ addslashes($item->nama) }}')" class="text-red-600 font-medium hover:underline">
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="emptyRowJenjang">
                                        <td colspan="6" class="py-8 text-center text-gray-400">
                                            Belum ada data jenjang pendidikan. Klik tombol "+ Tambah Jenjang" untuk menambahkan data baru.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- PBI-05 Card: Mata Pelajaran               -->
                <!-- ========================================== -->
                <section class="bg-white border-2 border-black rounded-3xl p-6 lg:p-8 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-gray-200">
                        <div>
                            <h2 class="text-xl font-bold text-black">PBI-05 Mata Pelajaran</h2>
                            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                                Nama, kode, dan jenjang. Bisa difilter per jenjang. Hapus bila tidak punya kelas atau soal.
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <!-- Filter Jenjang Dropdown -->
                            <div class="flex items-center gap-2">
                                <label for="filterJenjangSelect" class="text-xs font-semibold text-gray-600 hidden sm:inline">Filter:</label>
                                <select id="filterJenjangSelect" onchange="filterMapelTable(this.value)"
                                    class="border-2 border-black rounded-xl px-3 py-2 text-xs font-medium bg-white focus:outline-none focus:ring-2 focus:ring-black">
                                    <option value="">Semua Jenjang</option>
                                    @foreach($jenjangList as $j)
                                        <option value="{{ $j->id_jenjang }}">{{ $j->nama }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <button onclick="openCreateMapelModal()" class="inline-flex items-center justify-center bg-black hover:bg-neutral-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition shadow">
                                + Tambah Mapel
                            </button>
                        </div>
                    </div>

                    <!-- Data Table Mata Pelajaran -->
                    <div class="mt-6 overflow-x-auto">
                        <table class="w-full text-left text-sm border-collapse">
                            <thead>
                                <tr class="border-b-2 border-black text-black font-semibold">
                                    <th class="py-3 px-3">Nama</th>
                                    <th class="py-3 px-3">Kode</th>
                                    <th class="py-3 px-3">Jenjang</th>
                                    <th class="py-3 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="mapelTableBody" class="divide-y divide-gray-200">
                                @forelse($mapelList as $mapel)
                                    <tr id="row-mapel-{{ $mapel->id_mapel }}" data-jenjang-id="{{ $mapel->id_jenjang }}" class="mapel-row hover:bg-gray-50/75 transition">
                                        <td class="py-3.5 px-3 font-semibold text-gray-900">{{ $mapel->nama }}</td>
                                        <td class="py-3.5 px-3 font-mono text-gray-700">{{ $mapel->kode }}</td>
                                        <td class="py-3.5 px-3 text-gray-700">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 border border-gray-300">
                                                {{ $mapel->jenjang->nama ?? '-' }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-3 text-right space-x-3">
                                            <button onclick="openEditMapelModal({{ $mapel->id_mapel }}, '{{ addslashes($mapel->nama) }}', '{{ addslashes($mapel->kode) }}', {{ $mapel->id_jenjang }})" class="text-black font-medium hover:underline">
                                                Ubah
                                            </button>
                                            <button onclick="deleteMapel({{ $mapel->id_mapel }}, '{{ addslashes($mapel->nama) }}')" class="text-red-600 font-medium hover:underline">
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="emptyRowMapel">
                                        <td colspan="4" class="py-8 text-center text-gray-400">
                                            Belum ada data mata pelajaran. Klik tombol "+ Tambah Mapel" untuk menambahkan data baru.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- PBI-06 Card: Kelas Pembelajaran           -->
                <!-- ========================================== -->
                <section class="bg-white border-2 border-black rounded-3xl p-6 lg:p-8 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-gray-200">
                        <div>
                            <h2 class="text-xl font-bold text-black">PBI-06 Kelas Pembelajaran</h2>
                            <p class="text-xs sm:text-sm text-gray-500 mt-1">
                                Nama rombel, mapel, tahun ajaran, dan anggota siswa. Kelas yang sudah berisi aktivitas hanya dinonaktifkan.
                            </p>
                        </div>
                        <button onclick="openCreateKelasModal()" class="inline-flex items-center justify-center bg-black hover:bg-neutral-800 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition shadow">
                            + Buat Kelas
                        </button>
                    </div>

                    <!-- Data Table Kelas -->
                    <div class="mt-6 overflow-x-auto">
                        <table class="w-full text-left text-sm border-collapse">
                            <thead>
                                <tr class="border-b-2 border-black text-black font-semibold">
                                    <th class="py-3 px-3">Nama kelas</th>
                                    <th class="py-3 px-3">Mapel</th>
                                    <th class="py-3 px-3">Pengajar</th>
                                    <th class="py-3 px-3 text-center">Tahun ajaran</th>
                                    <th class="py-3 px-3 text-center">Kuota</th>
                                    <th class="py-3 px-3 text-center">Status</th>
                                    <th class="py-3 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="kelasTableBody" class="divide-y divide-gray-200">
                                @forelse($kelasList as $kelas)
                                    <tr id="row-kelas-{{ $kelas->id_kelas }}" class="hover:bg-gray-50/75 transition">
                                        <td class="py-3.5 px-3 font-semibold text-gray-900">{{ $kelas->nama }}</td>
                                        <td class="py-3.5 px-3 text-gray-700">
                                            {{ $kelas->mataPelajaran->nama ?? '-' }}
                                            <span class="text-xs text-gray-400">({{ $kelas->mataPelajaran->jenjang->nama ?? '' }})</span>
                                        </td>
                                        <td class="py-3.5 px-3 text-gray-600">{{ $kelas->pengajar->name ?? '-' }}</td>
                                        <td class="py-3.5 px-3 text-center font-mono text-gray-700">{{ $kelas->tahun_ajaran }}</td>
                                        <td class="py-3.5 px-3 text-center text-gray-700">{{ $kelas->kuota ?? '-' }}</td>
                                        <td class="py-3.5 px-3 text-center">
                                            @if($kelas->status_aktif)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800 border border-green-300">
                                                    Aktif
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 border border-gray-300">
                                                    Nonaktif
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-3 text-right space-x-2 whitespace-nowrap">
                                            <button onclick="openEditKelasModal({{ $kelas->id_kelas }}, '{{ addslashes($kelas->nama) }}', {{ $kelas->id_mapel }}, {{ $kelas->id_pengajar }}, '{{ addslashes($kelas->tahun_ajaran) }}', {{ $kelas->kuota ?? 'null' }}, {{ $kelas->status_aktif ? 'true' : 'false' }})" class="text-black font-medium hover:underline">
                                                Ubah
                                            </button>
                                            <button onclick="infoTambahSiswa('{{ addslashes($kelas->nama) }}')" class="text-blue-700 font-medium hover:underline">
                                                Tambah siswa
                                            </button>
                                            <button onclick="toggleKelasStatus({{ $kelas->id_kelas }})" class="font-medium hover:underline {{ $kelas->status_aktif ? 'text-amber-700' : 'text-green-700' }}">
                                                {{ $kelas->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                            @if(!$kelas->status_aktif)
                                                <button onclick="deleteKelasPermanen({{ $kelas->id_kelas }}, '{{ addslashes($kelas->nama) }}')" class="text-red-600 font-medium hover:underline">
                                                    Hapus
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="emptyRowKelas">
                                        <td colspan="7" class="py-8 text-center text-gray-400">
                                            Belum ada kelas pembelajaran. Klik tombol "+ Buat Kelas" untuk membuat kelas baru.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- ========================================== -->
    <!-- Modal: Tambah / Ubah Jenjang (PBI-04)       -->
    <!-- ========================================== -->
    <div id="modalBackdrop" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white border-2 border-black rounded-3xl w-full max-w-md p-6 lg:p-8 shadow-2xl relative">
            <button onclick="closeModal()" class="absolute top-6 right-6 text-gray-500 hover:text-black text-xl font-bold">
                &times;
            </button>
            <h3 id="modalTitle" class="text-xl font-bold text-black mb-6">Tambah Jenjang</h3>
            <div id="modalError" class="hidden mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl"></div>
            <form id="jenjangForm" onsubmit="handleFormSubmit(event)" class="space-y-4">
                <input type="hidden" id="jenjangId">
                <div>
                    <label class="block text-sm font-semibold text-black mb-1.5" for="inputNama">Nama jenjang</label>
                    <input type="text" id="inputNama" required placeholder="Contoh: SD, SMP, SMA"
                        class="w-full border-2 border-black rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-black">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-black mb-1.5" for="inputDeskripsi">Deskripsi</label>
                    <textarea id="inputDeskripsi" rows="2" placeholder="Contoh: Kelas 1 sampai 6"
                        class="w-full border-2 border-black rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-black"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-black mb-1.5" for="inputUrutan">Urutan</label>
                    <input type="number" id="inputUrutan" min="1" required placeholder="1"
                        class="w-full border-2 border-black rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-black">
                </div>
                <div class="flex items-center justify-end gap-3 pt-4">
                    <button type="button" onclick="closeModal()"
                        class="px-5 py-2.5 border border-black rounded-xl text-sm font-semibold text-black hover:bg-gray-100 transition">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmit"
                        class="px-5 py-2.5 bg-black text-white rounded-xl text-sm font-semibold hover:bg-neutral-800 transition">
                        Simpan Jenjang
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- Modal: Tambah / Ubah Mapel (PBI-05)         -->
    <!-- ========================================== -->
    <div id="modalMapelBackdrop" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white border-2 border-black rounded-3xl w-full max-w-md p-6 lg:p-8 shadow-2xl relative">
            <button onclick="closeMapelModal()" class="absolute top-6 right-6 text-gray-500 hover:text-black text-xl font-bold">
                &times;
            </button>
            <h3 id="modalMapelTitle" class="text-xl font-bold text-black mb-6">Tambah Mata Pelajaran</h3>
            <div id="modalMapelError" class="hidden mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl"></div>
            <form id="mapelForm" onsubmit="handleMapelFormSubmit(event)" class="space-y-4">
                <input type="hidden" id="mapelId">
                <div>
                    <label class="block text-sm font-semibold text-black mb-1.5" for="inputMapelNama">Nama mata pelajaran</label>
                    <input type="text" id="inputMapelNama" required placeholder="Contoh: Matematika"
                        class="w-full border-2 border-black rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-black">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-black mb-1.5" for="inputMapelKode">Kode</label>
                    <input type="text" id="inputMapelKode" required placeholder="Contoh: MTK"
                        class="w-full border-2 border-black rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-black">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-black mb-1.5" for="inputMapelJenjang">Jenjang induk</label>
                    <select id="inputMapelJenjang" required
                        class="w-full border-2 border-black rounded-xl px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-black">
                        <option value="">-- Pilih Jenjang --</option>
                        @foreach($jenjangList as $j)
                            <option value="{{ $j->id_jenjang }}">{{ $j->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center justify-end gap-3 pt-4">
                    <button type="button" onclick="closeMapelModal()"
                        class="px-5 py-2.5 border border-black rounded-xl text-sm font-semibold text-black hover:bg-gray-100 transition">
                        Batal
                    </button>
                    <button type="submit" id="btnMapelSubmit"
                        class="px-5 py-2.5 bg-black text-white rounded-xl text-sm font-semibold hover:bg-neutral-800 transition">
                        Simpan Mapel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- Modal: Buat / Ubah Kelas (PBI-06)           -->
    <!-- ========================================== -->
    <div id="modalKelasBackdrop" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white border-2 border-black rounded-3xl w-full max-w-md p-6 lg:p-8 shadow-2xl relative max-h-[90vh] overflow-y-auto">
            <button onclick="closeKelasModal()" class="absolute top-6 right-6 text-gray-500 hover:text-black text-xl font-bold">
                &times;
            </button>
            <h3 id="modalKelasTitle" class="text-xl font-bold text-black mb-6">Buat Kelas Pembelajaran</h3>
            <div id="modalKelasError" class="hidden mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl"></div>
            <form id="kelasForm" onsubmit="handleKelasFormSubmit(event)" class="space-y-4">
                <input type="hidden" id="kelasId">
                <div>
                    <label class="block text-sm font-semibold text-black mb-1.5" for="inputKelasNama">Nama kelas / rombel</label>
                    <input type="text" id="inputKelasNama" required placeholder="Contoh: Matematika SMP 8A"
                        class="w-full border-2 border-black rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-black">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-black mb-1.5" for="inputKelasMapel">Mata pelajaran</label>
                    <select id="inputKelasMapel" required
                        class="w-full border-2 border-black rounded-xl px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-black">
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        @foreach($mapelList as $m)
                            <option value="{{ $m->id_mapel }}">{{ $m->nama }} ({{ $m->jenjang->nama ?? '' }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-black mb-1.5" for="inputKelasPengajar">Pengajar pengampu</label>
                    <select id="inputKelasPengajar" required
                        class="w-full border-2 border-black rounded-xl px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-black">
                        <option value="">-- Pilih Pengajar --</option>
                        @foreach($pengajarList as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-black mb-1.5" for="inputKelasTahun">Tahun ajaran</label>
                        <input type="text" id="inputKelasTahun" required placeholder="Contoh: 2026-2027"
                            class="w-full border-2 border-black rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-black">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-black mb-1.5" for="inputKelasKuota">Kuota siswa</label>
                        <input type="number" id="inputKelasKuota" min="1" placeholder="30"
                            class="w-full border-2 border-black rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-black">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-black mb-1.5" for="inputKelasStatus">Status kelas</label>
                    <select id="inputKelasStatus" required
                        class="w-full border-2 border-black rounded-xl px-4 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-black">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
                <div class="flex items-center justify-end gap-3 pt-4">
                    <button type="button" onclick="closeKelasModal()"
                        class="px-5 py-2.5 border border-black rounded-xl text-sm font-semibold text-black hover:bg-gray-100 transition">
                        Batal
                    </button>
                    <button type="submit" id="btnKelasSubmit"
                        class="px-5 py-2.5 bg-black text-white rounded-xl text-sm font-semibold hover:bg-neutral-800 transition">
                        Simpan Kelas
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Interactivity Script -->
    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        function showAlert(message, isError = false) {
            const box = document.getElementById('alertBox');
            box.className = isError
                ? 'rounded-xl p-4 text-sm font-medium bg-red-100 text-red-800 border border-red-300'
                : 'rounded-xl p-4 text-sm font-medium bg-green-100 text-green-800 border border-green-300';
            box.innerText = message;
            box.classList.remove('hidden');
            setTimeout(() => {
                box.classList.add('hidden');
            }, 4000);
        }

        // ==========================================
        // JS Handlers: Jenjang Pendidikan (PBI-04)
        // ==========================================
        function openCreateModal() {
            document.getElementById('modalTitle').innerText = 'Tambah Jenjang';
            document.getElementById('jenjangId').value = '';
            document.getElementById('inputNama').value = '';
            document.getElementById('inputDeskripsi').value = '';
            document.getElementById('inputUrutan').value = '1';
            document.getElementById('modalError').classList.add('hidden');
            document.getElementById('modalBackdrop').classList.remove('hidden');
        }

        function openEditModal(id, nama, deskripsi, urutan) {
            document.getElementById('modalTitle').innerText = 'Ubah Jenjang';
            document.getElementById('jenjangId').value = id;
            document.getElementById('inputNama').value = nama;
            document.getElementById('inputDeskripsi').value = deskripsi;
            document.getElementById('inputUrutan').value = urutan;
            document.getElementById('modalError').classList.add('hidden');
            document.getElementById('modalBackdrop').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('modalBackdrop').classList.add('hidden');
        }

        async function handleFormSubmit(e) {
            e.preventDefault();
            const id = document.getElementById('jenjangId').value;
            const nama = document.getElementById('inputNama').value.trim();
            const deskripsi = document.getElementById('inputDeskripsi').value.trim();
            const urutan = parseInt(document.getElementById('inputUrutan').value);

            const isEdit = Boolean(id);
            const url = isEdit ? `/jenjang/${id}` : '/jenjang';
            const method = isEdit ? 'PUT' : 'POST';

            const errBox = document.getElementById('modalError');
            errBox.classList.add('hidden');

            try {
                const response = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ nama, deskripsi, urutan })
                });

                const data = await response.json();

                if (!response.ok) {
                    let errMsg = data.message || 'Terjadi kesalahan validasi.';
                    if (data.errors) {
                        errMsg = Object.values(data.errors).flat().join('<br>');
                    }
                    errBox.innerHTML = errMsg;
                    errBox.classList.remove('hidden');
                    return;
                }

                closeModal();
                showAlert(isEdit ? 'Jenjang pendidikan berhasil diperbarui.' : 'Jenjang pendidikan baru berhasil ditambahkan.');
                setTimeout(() => window.location.reload(), 600);
            } catch (err) {
                errBox.innerText = 'Terjadi kesalahan jaringan/server.';
                errBox.classList.remove('hidden');
            }
        }

        async function deleteJenjang(id, nama) {
            if (!confirm(`Apakah Anda yakin ingin menghapus jenjang "${nama}"?`)) {
                return;
            }

            try {
                const response = await fetch(`/jenjang/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                const data = await response.json();

                if (!response.ok) {
                    showAlert(data.message || 'Gagal menghapus data.', true);
                    return;
                }

                showAlert(data.message || 'Jenjang pendidikan berhasil dihapus.');
                const row = document.getElementById(`row-jenjang-${id}`);
                if (row) row.remove();

                const tbody = document.getElementById('jenjangTableBody');
                if (tbody.children.length === 0) {
                    tbody.innerHTML = `
                        <tr id="emptyRowJenjang">
                            <td colspan="6" class="py-8 text-center text-gray-400">
                                Belum ada data jenjang pendidikan. Klik tombol "+ Tambah Jenjang" untuk menambahkan data baru.
                            </td>
                        </tr>
                    `;
                }
            } catch (err) {
                showAlert('Terjadi kesalahan jaringan/server.', true);
            }
        }

        // ==========================================
        // JS Handlers: Mata Pelajaran (PBI-05)
        // ==========================================
        function openCreateMapelModal() {
            document.getElementById('modalMapelTitle').innerText = 'Tambah Mata Pelajaran';
            document.getElementById('mapelId').value = '';
            document.getElementById('inputMapelNama').value = '';
            document.getElementById('inputMapelKode').value = '';
            document.getElementById('inputMapelJenjang').value = '';
            document.getElementById('modalMapelError').classList.add('hidden');
            document.getElementById('modalMapelBackdrop').classList.remove('hidden');
        }

        function openEditMapelModal(id, nama, kode, id_jenjang) {
            document.getElementById('modalMapelTitle').innerText = 'Ubah Mata Pelajaran';
            document.getElementById('mapelId').value = id;
            document.getElementById('inputMapelNama').value = nama;
            document.getElementById('inputMapelKode').value = kode;
            document.getElementById('inputMapelJenjang').value = id_jenjang;
            document.getElementById('modalMapelError').classList.add('hidden');
            document.getElementById('modalMapelBackdrop').classList.remove('hidden');
        }

        function closeMapelModal() {
            document.getElementById('modalMapelBackdrop').classList.add('hidden');
        }

        async function handleMapelFormSubmit(e) {
            e.preventDefault();
            const id = document.getElementById('mapelId').value;
            const nama = document.getElementById('inputMapelNama').value.trim();
            const kode = document.getElementById('inputMapelKode').value.trim();
            const id_jenjang = parseInt(document.getElementById('inputMapelJenjang').value);

            const isEdit = Boolean(id);
            const url = isEdit ? `/mapel/${id}` : '/mapel';
            const method = isEdit ? 'PUT' : 'POST';

            const errBox = document.getElementById('modalMapelError');
            errBox.classList.add('hidden');

            try {
                const response = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ nama, kode, id_jenjang })
                });

                const data = await response.json();

                if (!response.ok) {
                    let errMsg = data.message || 'Terjadi kesalahan validasi.';
                    if (data.errors) {
                        errMsg = Object.values(data.errors).flat().join('<br>');
                    }
                    errBox.innerHTML = errMsg;
                    errBox.classList.remove('hidden');
                    return;
                }

                closeMapelModal();
                showAlert(isEdit ? 'Mata pelajaran berhasil diperbarui.' : 'Mata pelajaran baru berhasil ditambahkan.');
                setTimeout(() => window.location.reload(), 600);
            } catch (err) {
                errBox.innerText = 'Terjadi kesalahan jaringan/server.';
                errBox.classList.remove('hidden');
            }
        }

        async function deleteMapel(id, nama) {
            if (!confirm(`Apakah Anda yakin ingin menghapus mata pelajaran "${nama}"?`)) {
                return;
            }

            try {
                const response = await fetch(`/mapel/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                const data = await response.json();

                if (!response.ok) {
                    showAlert(data.message || 'Gagal menghapus mata pelajaran.', true);
                    return;
                }

                showAlert(data.message || 'Mata pelajaran berhasil dihapus.');
                const row = document.getElementById(`row-mapel-${id}`);
                if (row) row.remove();

                const tbody = document.getElementById('mapelTableBody');
                if (tbody.children.length === 0) {
                    tbody.innerHTML = `
                        <tr id="emptyRowMapel">
                            <td colspan="4" class="py-8 text-center text-gray-400">
                                Belum ada data mata pelajaran. Klik tombol "+ Tambah Mapel" untuk menambahkan data baru.
                            </td>
                        </tr>
                    `;
                }
            } catch (err) {
                showAlert('Terjadi kesalahan jaringan/server.', true);
            }
        }

        function filterMapelTable(selectedJenjangId) {
            const rows = document.querySelectorAll('.mapel-row');
            let visibleCount = 0;

            rows.forEach(row => {
                const jenjangId = row.getAttribute('data-jenjang-id');
                if (!selectedJenjangId || jenjangId === selectedJenjangId) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            const emptyRow = document.getElementById('emptyFilterMapelRow');
            if (visibleCount === 0) {
                if (!emptyRow) {
                    const tr = document.createElement('tr');
                    tr.id = 'emptyFilterMapelRow';
                    tr.innerHTML = `<td colspan="4" class="py-6 text-center text-gray-400">Tidak ada mata pelajaran untuk jenjang yang dipilih.</td>`;
                    document.getElementById('mapelTableBody').appendChild(tr);
                }
            } else if (emptyRow) {
                emptyRow.remove();
            }
        }

        // ==========================================
        // JS Handlers: Kelas Pembelajaran (PBI-06)
        // ==========================================
        function openCreateKelasModal() {
            document.getElementById('modalKelasTitle').innerText = 'Buat Kelas Pembelajaran';
            document.getElementById('kelasId').value = '';
            document.getElementById('inputKelasNama').value = '';
            document.getElementById('inputKelasMapel').value = '';
            document.getElementById('inputKelasPengajar').value = '';
            document.getElementById('inputKelasTahun').value = '2026-2027';
            document.getElementById('inputKelasKuota').value = '30';
            document.getElementById('inputKelasStatus').value = '1';
            document.getElementById('modalKelasError').classList.add('hidden');
            document.getElementById('modalKelasBackdrop').classList.remove('hidden');
        }

        function openEditKelasModal(id, nama, id_mapel, id_pengajar, tahun_ajaran, kuota, status_aktif) {
            document.getElementById('modalKelasTitle').innerText = 'Ubah Kelas Pembelajaran';
            document.getElementById('kelasId').value = id;
            document.getElementById('inputKelasNama').value = nama;
            document.getElementById('inputKelasMapel').value = id_mapel;
            document.getElementById('inputKelasPengajar').value = id_pengajar;
            document.getElementById('inputKelasTahun').value = tahun_ajaran;
            document.getElementById('inputKelasKuota').value = kuota || '';
            document.getElementById('inputKelasStatus').value = status_aktif ? '1' : '0';
            document.getElementById('modalKelasError').classList.add('hidden');
            document.getElementById('modalKelasBackdrop').classList.remove('hidden');
        }

        function closeKelasModal() {
            document.getElementById('modalKelasBackdrop').classList.add('hidden');
        }

        async function handleKelasFormSubmit(e) {
            e.preventDefault();
            const id = document.getElementById('kelasId').value;
            const nama = document.getElementById('inputKelasNama').value.trim();
            const id_mapel = parseInt(document.getElementById('inputKelasMapel').value);
            const id_pengajar = parseInt(document.getElementById('inputKelasPengajar').value);
            const tahun_ajaran = document.getElementById('inputKelasTahun').value.trim();
            const kuotaInput = document.getElementById('inputKelasKuota').value.trim();
            const kuota = kuotaInput ? parseInt(kuotaInput) : null;
            const status_aktif = document.getElementById('inputKelasStatus').value === '1';

            const isEdit = Boolean(id);
            const url = isEdit ? `/kelas/${id}` : '/kelas';
            const method = isEdit ? 'PUT' : 'POST';

            const errBox = document.getElementById('modalKelasError');
            errBox.classList.add('hidden');

            try {
                const response = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ nama, id_mapel, id_pengajar, tahun_ajaran, kuota, status_aktif })
                });

                const data = await response.json();

                if (!response.ok) {
                    let errMsg = data.message || 'Terjadi kesalahan validasi.';
                    if (data.errors) {
                        errMsg = Object.values(data.errors).flat().join('<br>');
                    }
                    errBox.innerHTML = errMsg;
                    errBox.classList.remove('hidden');
                    return;
                }

                closeKelasModal();
                showAlert(isEdit ? 'Kelas pembelajaran berhasil diperbarui.' : 'Kelas pembelajaran baru berhasil dibuat.');
                setTimeout(() => window.location.reload(), 600);
            } catch (err) {
                errBox.innerText = 'Terjadi kesalahan jaringan/server.';
                errBox.classList.remove('hidden');
            }
        }

        async function toggleKelasStatus(id) {
            try {
                const response = await fetch(`/kelas/${id}/status`, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                const data = await response.json();

                if (!response.ok) {
                    showAlert(data.message || 'Gagal mengubah status kelas.', true);
                    return;
                }

                showAlert(data.message);
                setTimeout(() => window.location.reload(), 500);
            } catch (err) {
                showAlert('Terjadi kesalahan jaringan/server.', true);
            }
        }

        async function deleteKelasPermanen(id, nama) {
            if (!confirm(`Apakah Anda yakin ingin menghapus permanen kelas "${nama}"?`)) {
                return;
            }

            try {
                const response = await fetch(`/kelas/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                const data = await response.json();

                if (!response.ok) {
                    showAlert(data.message || 'Gagal menghapus kelas.', true);
                    return;
                }

                showAlert(data.message || 'Kelas berhasil dihapus.');
                const row = document.getElementById(`row-kelas-${id}`);
                if (row) row.remove();
            } catch (err) {
                showAlert('Terjadi kesalahan jaringan/server.', true);
            }
        }

        function infoTambahSiswa(namaKelas) {
            alert(`PBI-08 Keanggotaan Siswa (${namaKelas}):\nFitur alokasi pendaftaran siswa ke rombel kelas dijadwalkan pada modul lanjutan keanggotaan kelas.`);
        }
    </script>
</body>
</html>
