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

                <!-- PBI-04 Card: Jenjang Pendidikan -->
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

                    <!-- Data Table -->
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
                                    <tr id="row-{{ $item->id_jenjang }}" class="hover:bg-gray-50/75 transition">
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
                                    <tr id="emptyRow">
                                        <td colspan="6" class="py-8 text-center text-gray-400">
                                            Belum ada data jenjang pendidikan. Klik tombol "+ Tambah Jenjang" untuk menambahkan data baru.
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

    <!-- Modal Form: Tambah / Ubah Jenjang (Sesuai Mockup) -->
    <div id="modalBackdrop" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white border-2 border-black rounded-3xl w-full max-w-md p-6 lg:p-8 shadow-2xl relative">
            <!-- Close Button -->
            <button onclick="closeModal()" class="absolute top-6 right-6 text-gray-500 hover:text-black text-xl font-bold">
                &times;
            </button>

            <!-- Modal Title -->
            <h3 id="modalTitle" class="text-xl font-bold text-black mb-6">Tambah Jenjang</h3>

            <!-- Error Banner -->
            <div id="modalError" class="hidden mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl"></div>

            <!-- Form -->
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
                const row = document.getElementById(`row-${id}`);
                if (row) row.remove();

                const tbody = document.getElementById('jenjangTableBody');
                if (tbody.children.length === 0) {
                    tbody.innerHTML = `
                        <tr id="emptyRow">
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
    </script>
</body>
</html>

