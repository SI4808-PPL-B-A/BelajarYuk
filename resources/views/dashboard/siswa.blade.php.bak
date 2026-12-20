<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tugas Siswa - BelajarYuk</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      color: #111;
      background: #fff;
      display: flex;
      min-height: 100vh;
    }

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

    main {
      flex: 1;
      padding: 36px 40px;
      overflow-y: auto;
      max-width: 1200px;
    }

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

    .action-link {
      color: #111;
      text-decoration: underline;
      font-weight: 600;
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
      <li class="active"><a href="{{ route('dashboard.siswa') }}">Tugas</a></li>
      <li><a href="#">Kuis</a></li>
      <li><a href="#">Penilaian</a></li>
      <li><a href="#">Interaksi</a></li>
      <li><a href="#">Konten</a></li>
    </ul>

    <div class="user-profile">
      <div class="name">{{ auth()->user()->name }}</div>
      <div class="role">Peran: Siswa (Kelas 8A)</div>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="logout-btn">Keluar</button>
      </form>
    </div>
  </aside>

  <!-- MAIN CONTENT -->
  <main>
    <section class="pbi-card">
      <div class="card-header">
        <div>
          <h2 class="card-title">PBI-10 Tugas Siswa</h2>
          <p class="card-subtitle">Daftar tugas yang harus kamu kerjakan. Siswa dapat membaca dan melihat batas waktu pengumpulan.</p>
        </div>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width: 35%;">Judul Tugas</th>
              <th style="width: 15%;">Kelas</th>
              <th style="width: 25%;">Batas Waktu</th>
              <th style="width: 15%;">Status</th>
              <th style="width: 10%;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($daftarTugas as $tugas)
              <tr>
                <td>
                  <strong>{{ $tugas->judul }}</strong>
                  @if($tugas->deskripsi)
                    <div style="font-size: 12px; color: #666; margin-top: 3px;">{{ $tugas->deskripsi }}</div>
                  @endif
                  @if($tugas->lampiran)
                    <div>
                      <a href="{{ asset('storage/' . $tugas->lampiran) }}" target="_blank" style="display:inline-block; margin-top:4px; font-size:12px; color:#111; text-decoration:underline; font-weight:600;">
                        📎 Unduh Berkas Tugas
                      </a>
                    </div>
                  @endif
                </td>
                <td>{{ $tugas->kelas }}</td>
                <td>{{ $tugas->batas_waktu->format('d M H.i') }}</td>
                <td>
                  <span style="font-weight: 600;">
                    {{ $tugas->status === 'aktif' ? 'Aktif' : 'Ditutup' }}
                  </span>
                </td>
                <td>
                  @if($tugas->status === 'aktif')
                    <a href="#pbi-11" class="action-link">Kerjakan</a>
                  @else
                    <span style="color: #888;">Selesai</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" style="text-align: center; color: #888; padding: 24px;">
                  Tidak ada tugas untuk saat ini.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </main>

</body>
</html>
