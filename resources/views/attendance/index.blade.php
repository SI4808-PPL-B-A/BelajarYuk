<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BelajarYuk - Dashboard</title>
    <style>
        :root {
            --page-bg: #f3f3f3;
            --panel-bg: #f7f7f7;
            --line: #2b2b2b;
            --text: #171717;
            --muted: #4b4b4b;
            --button-bg: #1a1a1a;
            --button-text: #f4f4f4;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            min-height: 100%;
            font-family: Arial, Helvetica, sans-serif;
            background: var(--page-bg);
            color: var(--text);
        }

        body {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 220px;
            background: #f3f3f3;
            border-right: 1px solid rgba(0,0,0,0.7);
            padding: 24px 18px 24px 20px;
        }

        .brand {
            font-weight: 700;
            font-size: 2rem;
            margin: 0 0 28px;
            letter-spacing: -0.04em;
        }

        .nav {
            display: flex;
            flex-direction: column;
            gap: 14px;
            font-size: 1.1rem;
        }

        .nav a {
            color: var(--text);
            text-decoration: none;
            font-weight: 500;
        }

        .nav a.active {
            font-weight: 700;
        }

        .content {
            flex: 1;
            padding: 28px 42px 60px;
        }

        .panel {
            border: 3px solid var(--line);
            border-radius: 14px;
            background: rgba(255,255,255,0.12);
            padding: 14px 18px 10px;
            margin-bottom: 26px;
            box-shadow: 0 0 0 1px rgba(0,0,0,0.04);
        }

        .panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 8px;
        }

        .panel-header h2 {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }

        .primary-btn {
            border: 3px solid var(--line);
            background: var(--button-bg);
            color: var(--button-text);
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            box-shadow: 3px 3px 0 rgba(0,0,0,0.12);
        }

        .muted {
            margin: 0 0 12px;
            color: var(--muted);
            font-size: 0.9rem;
            line-height: 1.6;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 0.95rem;
        }

        thead th {
            text-align: left;
            font-size: 1rem;
            font-weight: 700;
            padding: 10px 12px 8px;
            border-bottom: 2px solid rgba(0,0,0,0.8);
        }

        tbody td {
            padding: 12px 12px 10px;
            border-bottom: 1px dashed rgba(0,0,0,0.8);
            vertical-align: middle;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .action {
            color: #1a1a1a;
            text-decoration: none;
            font-weight: 700;
            white-space: nowrap;
        }

        .modal-backdrop {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            background: rgba(0, 0, 0, 0.65) !important;
            display: none;
            align-items: center !important;
            justify-content: center !important;
            z-index: 999999 !important;
            padding: 20px !important;
        }

        .modal {
            background: #ffffff !important;
            border: 3px solid #171717 !important;
            border-radius: 14px !important;
            box-shadow: 6px 6px 0px #171717 !important;
            padding: 24px 30px !important;
            width: 100% !important;
            max-width: 650px !important;
            max-height: 90vh !important;
            overflow-y: auto !important;
            position: relative !important;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 2.15rem;
            letter-spacing: -0.04em;
        }

        .close-btn {
            border: none;
            background: transparent;
            font-size: 2rem;
            cursor: pointer;
            color: var(--text);
            line-height: 1;
            padding: 0;
        }

        .field-label {
            display: block;
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .field-box {
            width: 100%;
            border: 3px solid var(--line);
            border-radius: 10px;
            background: rgba(255,255,255,0.18);
            padding: 10px 12px;
            font-size: 1.05rem;
            color: var(--text);
            margin-bottom: 18px;
        }

        .two-col {
            display: grid;
            grid-template-columns: 1.7fr 1fr;
            gap: 18px;
            align-items: end;
        }

        .textarea-box {
            width: 100%;
            min-height: 72px;
            border: 3px solid var(--line);
            border-radius: 10px;
            background: rgba(255,255,255,0.18);
            padding: 10px 12px;
            font-size: 1.05rem;
            resize: vertical;
        }

        .action-row {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }

        .secondary-btn, .submit-btn {
            border: 3px solid var(--line);
            border-radius: 8px;
            padding: 10px 18px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
        }

        .secondary-btn {
            background: transparent;
            color: var(--text);
        }

        .submit-btn {
            background: var(--button-bg);
            color: var(--button-text);
        }

        @media (max-width: 900px) {
            body { display: block; }
            .sidebar { width: 100%; border-right: none; border-bottom: 1px solid rgba(0,0,0,0.7); }
            .content { padding: 20px 20px 60px; }
            .two-col { grid-template-columns: 1fr; }
            .modal { width: min(90vw, 700px); }
            .modal-header h3 { font-size: 1.6rem; }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <h1 class="brand"><a href="{{ url('/') }}" style="text-decoration:none; color:inherit;">BelajarYuk</a></h1>
        <nav class="nav">
            <a href="{{ url('/') }}">Dashboard</a>
            <a href="{{ url('/akademik') }}">Akademik</a>
            <a href="{{ url('/admin/pengumuman') }}">Pengumuman</a>
            <a href="{{ url('/attendance') }}" class="active">Presensi</a>
            <a href="{{ url('/forum-diskusi') }}">Forum</a>
        </nav>
    </aside>

    <main class="content">
        <section class="panel">
            <div class="panel-header">
                <h2>{{ $nilai['title'] }}</h2>
                <button type="button" onclick="openForm('nilai')" class="primary-btn open-form" data-form="nilai">+ Input Nilai</button>
            </div>
            <p class="muted">{{ $nilai['description'] }}</p>
            <table>
                <thead>
                    <tr>
                        @foreach($nilai['columns'] as $column)
                            <th>{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($nilai['rows'] as $row)
                        <tr>
                            <td>{{ $row['siswa'] ?? ($row[0] ?? '-') }}</td>
                            <td>{{ $row['aktivitas'] ?? ($row[1] ?? '-') }}</td>
                            <td><strong>{{ $row['nilai'] ?? ($row[2] ?? '-') }}</strong></td>
                            <td>
                                @if(!empty($row['id']))
                                    <form method="POST" action="{{ route('attendance.destroy', $row['id']) }}" style="display:inline;" onsubmit="return confirm('Hapus data nilai ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action" style="color:#dc2626; background:none; border:none; cursor:pointer;">Hapus</button>
                                    </form>
                                @else
                                    <span class="action" style="color:#71717a;">Bawaan</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="panel">
            <div class="panel-header">
                <h2>{{ $absensi['title'] }}</h2>
                <button type="button" onclick="openForm('absensi')" class="primary-btn open-form" data-form="absensi">+ Catat Absensi</button>
            </div>
            <p class="muted">{{ $absensi['description'] }}</p>
            <table>
                <thead>
                    <tr>
                        @foreach($absensi['columns'] as $column)
                            <th>{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($absensi['rows'] as $row)
                        <tr>
                            <td>{{ $row['siswa'] ?? $row[0] }}</td>
                            <td>{{ $row['pertemuan'] ?? $row[1] }}</td>
                            <td>{{ $row['status'] ?? $row[2] }}</td>
                            <td>
                                <button type="button" class="action open-edit" data-id="{{ $row['id'] ?? '' }}" data-siswa="{{ $row['siswa'] ?? $row[0] }}" data-pertemuan="{{ $row['pertemuan'] ?? $row[1] }}" data-status="{{ $row['status'] ?? $row[2] }}" data-notes="{{ $row['notes'] ?? '' }}" onclick="openForm('absensi', { id: '{{ $row['id'] ?? '' }}', siswa: '{{ addslashes($row['siswa'] ?? $row[0]) }}', pertemuan: '{{ addslashes($row['pertemuan'] ?? $row[1]) }}', status: '{{ $row['status'] ?? $row[2] }}', notes: '{{ addslashes($row['notes'] ?? '') }}' })">Ubah</button>
                                <span> | </span>
                                <form method="POST" action="{{ route('attendance.destroy', $row['id'] ?? 0) }}" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="panel">
            <div class="panel-header">
                <h2>{{ $catatan['title'] }}</h2>
                <button type="button" onclick="openForm('catatan')" class="primary-btn open-form" data-form="catatan">+ Tulis Catatan</button>
            </div>
            <p class="muted">{{ $catatan['description'] }}</p>
            <table>
                <thead>
                    <tr>
                        @foreach($catatan['columns'] as $column)
                            <th>{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($catatan['rows'] as $row)
                        <tr>
                            <td>{{ $row['siswa'] ?? ($row[0] ?? '-') }}</td>
                            <td>{{ $row['tanggal'] ?? ($row[1] ?? '-') }}</td>
                            <td>{{ $row['catatan'] ?? ($row[2] ?? '-') }}</td>
                            <td>
                                @if(!empty($row['id']))
                                    <form method="POST" action="{{ route('attendance.destroy', $row['id']) }}" style="display:inline;" onsubmit="return confirm('Hapus catatan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action" style="color:#dc2626; background:none; border:none; cursor:pointer;">Hapus</button>
                                    </form>
                                @else
                                    <span class="action" style="color:#71717a;">Bawaan</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </main>

    <!-- Modal Backdrop Container (Fixed Overlay) -->
    <div class="modal-backdrop" id="modalBackdrop">
        <form method="POST" action="{{ route('attendance.store') }}" class="modal" id="formModal" aria-label="Form input">
            @csrf
            <input type="hidden" name="form_type" id="formType" value="nilai">
            <input type="hidden" name="attendance_id" id="attendanceId" value="">

            <div class="modal-header">
                <h3 id="modalTitle">Input Nilai</h3>
                <button class="close-btn" type="button" aria-label="Tutup" data-close-modal>×</button>
            </div>

            <div id="modalBody">
                <label class="field-label">Siswa</label>
                <input class="field-box" type="text" name="siswa" value="Siswa A" />

                <div class="two-col">
                    <div>
                        <label class="field-label">Aktivitas</label>
                        <input class="field-box" type="text" name="aktivitas" value="Latihan Bab 2" />
                    </div>
                    <div>
                        <label class="field-label">Nilai (0 sampai 100)</label>
                        <input class="field-box" type="number" name="nilai" min="0" max="100" value="85" />
                    </div>
                </div>

                <label class="field-label">Alasan perubahan</label>
                <textarea class="textarea-box" name="alasan">Wajib diisi bila mengubah nilai yang sudah ada.</textarea>
            </div>

            <div class="action-row">
                <button class="secondary-btn" type="button" data-close-modal>Batal</button>
                <button class="submit-btn" type="submit" id="submitFormBtn">Simpan Nilai</button>
            </div>
        </form>
    </div>

    <script>
        const backdrop = document.getElementById('modalBackdrop');
        const modal = document.getElementById('formModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalBody = document.getElementById('modalBody');
        const formType = document.getElementById('formType');
        const attendanceId = document.getElementById('attendanceId');
        const submitBtn = document.getElementById('submitFormBtn');

        const resetModal = () => {
            attendanceId.value = '';
            formType.value = 'nilai';
        };

        window.openForm = (type, payload = {}) => {
            formType.value = type;
            attendanceId.value = payload.id || '';

            if (type === 'absensi') {
                modalTitle.textContent = payload.id ? 'Edit Absensi' : 'Catat Absensi';
                modalBody.innerHTML = `
                    <label class="field-label">Siswa</label>
                    <input class="field-box" type="text" name="siswa" value="${payload.siswa || 'Siswa A'}" />

                    <div class="two-col">
                        <div>
                            <label class="field-label">Pertemuan</label>
                            <input class="field-box" type="text" name="pertemuan" value="${payload.pertemuan || 'Pertemuan 3'}" />
                        </div>
                        <div>
                            <label class="field-label">Status</label>
                            <select class="field-box" name="status">
                                <option value="Hadir" ${(payload.status === 'Hadir' || !payload.status) ? 'selected' : ''}>Hadir</option>
                                <option value="Izin" ${(payload.status === 'Izin') ? 'selected' : ''}>Izin</option>
                                <option value="Sakit" ${(payload.status === 'Sakit') ? 'selected' : ''}>Sakit</option>
                                <option value="Alpha" ${(payload.status === 'Alpha') ? 'selected' : ''}>Alpha</option>
                            </select>
                        </div>
                    </div>

                    <label class="field-label">Catatan</label>
                    <textarea class="textarea-box" name="notes">${payload.notes || 'Masuk tepat waktu.'}</textarea>
                `;
                submitBtn.textContent = payload.id ? 'Update Absensi' : 'Simpan Absensi';
            } else if (type === 'catatan') {
                modalTitle.textContent = payload.id ? 'Edit Catatan' : 'Tulis Catatan Perkembangan';
                modalBody.innerHTML = `
                    <label class="field-label">Siswa</label>
                    <input class="field-box" type="text" name="siswa" value="${payload.siswa || 'Siswa A'}" />

                    <label class="field-label">Catatan Perkembangan</label>
                    <textarea class="textarea-box" name="notes" placeholder="Tuliskan catatan perkembangan belajar siswa...">${payload.notes || ''}</textarea>
                `;
                submitBtn.textContent = 'Simpan Catatan';
            } else {
                modalTitle.textContent = payload.id ? 'Edit Nilai' : 'Input Nilai';
                modalBody.innerHTML = `
                    <label class="field-label">Siswa</label>
                    <input class="field-box" type="text" name="siswa" value="${payload.siswa || 'Siswa A'}" />

                    <div class="two-col">
                        <div>
                            <label class="field-label">Aktivitas</label>
                            <input class="field-box" type="text" name="aktivitas" value="${payload.aktivitas || 'Latihan Bab 2'}" />
                        </div>
                        <div>
                            <label class="field-label">Nilai (0 sampai 100)</label>
                            <input class="field-box" type="number" name="nilai" min="0" max="100" value="${payload.nilai || 85}" />
                        </div>
                    </div>

                    <label class="field-label">Alasan perubahan</label>
                    <textarea class="textarea-box" name="alasan">${payload.alasan || 'Wajib diisi bila mengubah nilai yang sudah ada.'}</textarea>
                `;
                submitBtn.textContent = payload.id ? 'Update Nilai' : 'Simpan Nilai';
            }

            backdrop.style.display = 'flex';
        };

        document.querySelectorAll('.open-form').forEach(button => {
            button.addEventListener('click', () => openForm(button.dataset.form));
        });

        document.querySelectorAll('.open-edit').forEach(button => {
            button.addEventListener('click', () => openForm('absensi', {
                id: button.dataset.id,
                siswa: button.dataset.siswa,
                pertemuan: button.dataset.pertemuan,
                status: button.dataset.status,
                notes: button.dataset.notes
            }));
        });

        document.querySelectorAll('[data-close-modal]').forEach(button => {
            button.addEventListener('click', () => {
                resetModal();
                backdrop.style.display = 'none';
            });
        });

        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) {
                resetModal();
                backdrop.style.display = 'none';
            }
        });
    </script>
</body>
</html>
