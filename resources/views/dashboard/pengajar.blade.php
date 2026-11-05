<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tugas - BelajarYuk</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      color: #111;
      background: #fff;
      display: flex;
      min-height: 100vh;
    }

    /* ===== SIDEBAR ===== */
    aside {
      width: 220px;
      min-height: 100vh;
      border-right: 2px solid #111;
      padding: 32px 24px;
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
    }

    .brand {
      font-size: 26px;
      font-weight: 800;
      letter-spacing: -0.5px;
      margin-bottom: 36px;
    }

    .menu {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 16px;
      flex: 1;
    }

    .menu li a {
      color: #666;
      text-decoration: none;
      font-size: 16px;
      font-weight: 500;
      transition: color 0.15s;
      display: inline-block;
    }

    .menu li a:hover {
      color: #111;
    }

    .menu li.active a {
      color: #111;
      font-weight: 800;
      text-decoration: underline;
      text-underline-offset: 4px;
      text-decoration-thickness: 2px;
    }

    .user-profile {
      padding-top: 20px;
      border-top: 1px dashed #111;
      font-size: 13px;
    }

    .user-profile .name {
      font-weight: 700;
      color: #111;
    }

    .user-profile .role {
      color: #666;
      margin-bottom: 8px;
    }

    .logout-btn {
      background: none;
      border: 1px solid #111;
      border-radius: 6px;
      padding: 4px 10px;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
    }

    .logout-btn:hover {
      background: #111;
      color: #fff;
    }

    /* ===== MAIN CONTENT ===== */
    main {
      flex: 1;
      padding: 36px 40px;
      overflow-y: auto;
      max-width: 1200px;
    }

    /* Alert / Flash Message */
    .alert-box {
      border: 2px solid #111;
      border-radius: 12px;
      padding: 14px 18px;
      margin-bottom: 24px;
      font-size: 14px;
      font-weight: 600;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .alert-success {
      background: #f0fdf4;
      border-color: #166534;
      color: #166534;
    }

    .alert-warning {
      background: #fffbeb;
      border-color: #b45309;
      color: #b45309;
    }

    /* Card Container */
    .pbi-card {
      border: 2px solid #111;
      border-radius: 16px 14px 18px 12px;
      padding: 24px 28px;
      margin-bottom: 32px;
      background: #fff;
    }

    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 8px;
    }

    .card-title {
      font-size: 20px;
      font-weight: 800;
      color: #111;
      margin-bottom: 6px;
    }

    .card-subtitle {
      font-size: 14px;
      color: #555;
      line-height: 1.4;
      margin-bottom: 20px;
    }

    /* Button Style */
    .btn-black {
      background: #111;
      color: #fff;
      border: 2px solid #111;
      border-radius: 10px 6px 9px 7px;
      padding: 8px 18px;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: opacity 0.15s;
    }

    .btn-black:hover {
      opacity: 0.85;
    }

    /* Tables */
    .table-wrap {
      width: 100%;
      overflow-x: auto;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
      font-size: 15px;
    }

    th {
      font-weight: 800;
      padding: 10px 8px 12px;
      border-bottom: 2px solid #111;
      color: #111;
    }

    td {
      padding: 14px 8px;
      border-bottom: 1px dashed #111;
      color: #111;
      vertical-align: middle;
    }

    tbody tr:last-child td {
      border-bottom: none;
    }

    /* Status Badges */
    .status-badge {
      font-weight: 600;
    }

    /* Action Links */
    .actions {
      display: flex;
      gap: 12px;
      align-items: center;
    }

    .action-link {
      color: #111;
      text-decoration: underline;
      font-weight: 600;
      cursor: pointer;
      background: none;
      border: none;
      padding: 0;
      font-size: 15px;
      font-family: inherit;
    }

    .action-link:hover {
      color: #555;
    }

    .action-delete {
      color: #c00;
    }
    .action-delete:hover {
      color: #900;
    }

    /* ===== MODAL DIALOGS ===== */
    .modal-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,0.5);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 999;
      padding: 20px;
    }

    .modal-overlay.active {
      display: flex;
    }

    .modal-box {
      background: #fff;
      border: 2px solid #111;
      border-radius: 16px 10px 14px 8px;
      width: 100%;
      max-width: 500px;
      padding: 32px 28px;
      box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    }

    .modal-title {
      font-size: 20px;
      font-weight: 800;
      margin-bottom: 6px;
    }

    .modal-subtitle {
      font-size: 13px;
      color: #666;
      margin-bottom: 20px;
    }

    .form-group {
      margin-bottom: 16px;
    }

    .form-group label {
      display: block;
      font-size: 13px;
      font-weight: 700;
      margin-bottom: 6px;
    }

    .form-group input,
    .form-group textarea,
    .form-group select {
      width: 100%;
      font: inherit;
      font-size: 15px;
      padding: 10px 12px;
      border: 2px solid #111;
      border-radius: 8px 5px 8px 6px;
      outline: none;
    }

    .form-group input:focus,
    .form-group textarea:focus,
    .form-group select:focus {
      border-color: #4f46e5;
    }

    .modal-actions {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 24px;
    }

    .btn-secondary {
      background: #fff;
      color: #111;
      border: 2px solid #111;
      border-radius: 8px;
      padding: 8px 16px;
      font-weight: 700;
      font-size: 14px;
      cursor: pointer;
    }
  </style>
</head>
<body>

  <!-- SIDEBAR -->
  <aside>
    <div class="brand">BelajarYuk</div>
    <ul class="menu">
      <li><a href="#">Pengguna</a></li>
      <li><a href="#">Akademik</a></li>
      <li><a href="#">Materi</a></li>
      <li class="active"><a href="{{ route('dashboard.pengajar') }}">Tugas</a></li>
      <li><a href="#">Kuis</a></li>
      <li><a href="#">Penilaian</a></li>
      <li><a href="#">Interaksi</a></li>
      <li><a href="#">Konten</a></li>
    </ul>

    <div class="user-profile">
      <div class="name">{{ auth()->user()->name }}</div>
      <div class="role">Peran: Pengajar</div>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="logout-btn">Keluar</button>
      </form>
    </div>
  </aside>

  <!-- MAIN CONTENT -->
  <main>

    @if (session('success'))
      <div class="alert-box alert-success">
        <span>✓ {{ session('success') }}</span>
        <span style="cursor:pointer;" onclick="this.parentElement.remove()">✕</span>
      </div>
    @endif

    @if (session('warning'))
      <div class="alert-box alert-warning">
        <span>⚠️ {{ session('warning') }}</span>
        <span style="cursor:pointer;" onclick="this.parentElement.remove()">✕</span>
      </div>
    @endif

    <!-- ==========================================
         PBI-10 TUGAS
         ========================================== -->
    <section class="pbi-card">
      <div class="card-header">
        <div>
          <h2 class="card-title">PBI-10 Tugas</h2>
          <p class="card-subtitle">Judul, deskripsi, batas waktu, dan kelas penerima. Hapus bila belum ada pengumpulan, selain itu hanya ditutup.</p>
        </div>
        <button type="button" class="btn-black" onclick="openModal('modalCreate')">
          + Buat Tugas
        </button>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width: 30%;">Judul</th>
              <th style="width: 15%;">Kelas</th>
              <th style="width: 25%;">Batas waktu</th>
              <th style="width: 12%;">Status</th>
              <th style="width: 18%;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($daftarTugas as $tugas)
              <tr>
                <td>
                  <strong>{{ $tugas->judul }}</strong>
                  @if($tugas->deskripsi)
                    <div style="font-size: 12px; color: #666; margin-top: 3px;">{{ Str::limit($tugas->deskripsi, 45) }}</div>
                  @endif
                </td>
                <td>{{ $tugas->kelas }}</td>
                <td>{{ $tugas->batas_waktu->format('d M H.i') }}</td>
                <td>
                  <span class="status-badge">{{ ucfirst($tugas->status) }}</span>
                </td>
                <td>
                  <div class="actions">
                    <!-- Ubah -->
                    <button type="button" class="action-link"
                      onclick="openEditModal({{ $tugas->id }}, @js($tugas->judul), @js($tugas->kelas), @js($tugas->deskripsi))">
                      Ubah
                    </button>

                    <!-- Perpanjang -->
                    <button type="button" class="action-link"
                      onclick="openPerpanjangModal({{ $tugas->id }}, @js($tugas->judul), '{{ $tugas->batas_waktu->format('Y-m-d\TH:i') }}')">
                      Perpanjang
                    </button>

                    <!-- Tutup / Buka -->
                    <form method="POST" action="{{ route('tugas.status', $tugas->id) }}" style="display:inline;">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="action-link">
                        {{ $tugas->status === 'aktif' ? 'Tutup' : 'Buka' }}
                      </button>
                    </form>

                    <!-- Hapus -->
                    <form method="POST" action="{{ route('tugas.destroy', $tugas->id) }}" style="display:inline;"
                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus tugas ini? Bila sudah ada pengumpulan dari siswa, tugas hanya akan ditutup.')">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="action-link action-delete">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" style="text-align: center; color: #888; padding: 24px;">
                  Belum ada tugas yang dibuat. Silakan klik tombol <strong>+ Buat Tugas</strong>.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

  </main>

  <!-- ==========================================
       MODAL 1: BUAT TUGAS BARU
       ========================================== -->
  <div id="modalCreate" class="modal-overlay">
    <div class="modal-box">
      <h3 class="modal-title">Buat Tugas Baru</h3>
      <p class="modal-subtitle">Tugas baru akan langsung memicu notifikasi ke semua siswa di kelas penerima.</p>

      <form method="POST" action="{{ route('tugas.store') }}">
        @csrf
        <div class="form-group">
          <label for="create_judul">Judul Tugas *</label>
          <input type="text" id="create_judul" name="judul" placeholder="Contoh: Latihan Bab 2" required>
        </div>

        <div class="form-group">
          <label for="create_kelas">Kelas Penerima *</label>
          <select id="create_kelas" name="kelas" required>
            <option value="8A">8A</option>
            <option value="8B">8B</option>
            <option value="9A">9A</option>
            <option value="9B">9B</option>
          </select>
        </div>

        <div class="form-group">
          <label for="create_batas_waktu">Batas Waktu (Deadline) *</label>
          <input type="datetime-local" id="create_batas_waktu" name="batas_waktu" required>
        </div>

        <div class="form-group">
          <label for="create_deskripsi">Deskripsi / Petunjuk Pengerjaan</label>
          <textarea id="create_deskripsi" name="deskripsi" rows="3" placeholder="Tulis instruksi pengerjaan..."></textarea>
        </div>

        <div class="modal-actions">
          <button type="button" class="btn-secondary" onclick="closeModal('modalCreate')">Batal</button>
          <button type="submit" class="btn-black">Simpan & Terbitkan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==========================================
       MODAL 2: UBAH TUGAS
       ========================================== -->
  <div id="modalEdit" class="modal-overlay">
    <div class="modal-box">
      <h3 class="modal-title">Ubah Informasi Tugas</h3>
      <p class="modal-subtitle">Perbarui informasi judul, kelas, atau deskripsi petunjuk.</p>

      <form id="formEdit" method="POST" action="">
        @csrf
        @method('PUT')
        <div class="form-group">
          <label for="edit_judul">Judul Tugas *</label>
          <input type="text" id="edit_judul" name="judul" required>
        </div>

        <div class="form-group">
          <label for="edit_kelas">Kelas Penerima *</label>
          <select id="edit_kelas" name="kelas" required>
            <option value="8A">8A</option>
            <option value="8B">8B</option>
            <option value="9A">9A</option>
            <option value="9B">9B</option>
          </select>
        </div>

        <div class="form-group">
          <label for="edit_deskripsi">Deskripsi</label>
          <textarea id="edit_deskripsi" name="deskripsi" rows="3"></textarea>
        </div>

        <div class="modal-actions">
          <button type="button" class="btn-secondary" onclick="closeModal('modalEdit')">Batal</button>
          <button type="submit" class="btn-black">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==========================================
       MODAL 3: PERPANJANG BATAS WAKTU
       ========================================== -->
  <div id="modalPerpanjang" class="modal-overlay">
    <div class="modal-box">
      <h3 class="modal-title">Perpanjang Batas Waktu</h3>
      <p class="modal-subtitle" id="perpanjang_tugas_name"></p>

      <form id="formPerpanjang" method="POST" action="">
        @csrf
        @method('PATCH')
        <div class="form-group">
          <label for="perpanjang_batas_waktu">Batas Waktu Baru *</label>
          <input type="datetime-local" id="perpanjang_batas_waktu" name="batas_waktu" required>
        </div>

        <div class="modal-actions">
          <button type="button" class="btn-secondary" onclick="closeModal('modalPerpanjang')">Batal</button>
          <button type="submit" class="btn-black">Perpanjang</button>
        </div>
      </form>
    </div>
  </div>

  <!-- SCRIPT -->
  <script>
    function openModal(id) {
      document.getElementById(id).classList.add('active');
    }

    function closeModal(id) {
      document.getElementById(id).classList.remove('active');
    }

    function openEditModal(id, judul, kelas, deskripsi) {
      document.getElementById('formEdit').action = `/tugas/${id}`;
      document.getElementById('edit_judul').value = judul;
      document.getElementById('edit_kelas').value = kelas;
      document.getElementById('edit_deskripsi').value = deskripsi || '';
      openModal('modalEdit');
    }

    function openPerpanjangModal(id, judul, batasWaktuIso) {
      document.getElementById('formPerpanjang').action = `/tugas/${id}/perpanjang`;
      document.getElementById('perpanjang_tugas_name').textContent = `Tugas: ${judul}`;
      document.getElementById('perpanjang_batas_waktu').value = batasWaktuIso;
      openModal('modalPerpanjang');
    }

    // Close modal on background click
    window.onclick = function(event) {
      if (event.target.classList.contains('modal-overlay')) {
        event.target.classList.remove('active');
      }
    };
  </script>
</body>
</html>
