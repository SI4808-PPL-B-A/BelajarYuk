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

        .modal {
            position: fixed;
            left: 50%;
            top: 58%;
            transform: translate(-50%, -50%);
            width: min(900px, 72vw);
            background: #f3f3f3;
            border: 3px solid var(--line);
            border-radius: 14px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
            padding: 18px 26px 24px;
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
        <h1 class="brand">BelajarYuk</h1>
        <nav class="nav">
            <a href="#">Pengguna</a>
            <a href="#">Akademik</a>
            <a href="#">Materi</a>
            <a href="#">Tugas</a>
            <a href="#">Kuis</a>
            <a href="#" class="active">Penilaian</a>
            <a href="#">Interaksi</a>
            <a href="#">Konten</a>
        </nav>
    </aside>

    <main class="content">
        @if(session('success'))
            <div class="panel" style="border-width:2px; padding:10px 14px;" role="status">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="panel" style="border-width:2px; padding:10px 14px;" role="alert">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="panel" style="border-width:2px; padding:10px 14px;" role="alert">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="panel">
            <div class="panel-header">
                <h2>{{ $nilai['title'] }}</h2>
                <button class="primary-btn open-form" data-form="nilai">+ Input Nilai</button>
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
                            <td>{{ $row['siswa'] }}</td>
                            <td>{{ $row['aktivitas'] }}</td>
                            <td>{{ $row['nilai'] }}</td>
                            <td>
                                <button type="button" class="action open-edit-grade" data-id="{{ $row['id'] }}" data-user-id="{{ $row['user_id'] }}" data-siswa="{{ $row['siswa'] }}" data-aktivitas="{{ $row['aktivitas'] }}" data-nilai="{{ $row['nilai'] }}" data-alasan="{{ $row['alasan'] }}">Ubah</button>
                                <span> | </span>
                                <form method="POST" action="{{ route('grades.destroy', $row['id']) }}" class="delete-form" data-confirm="Hapus nilai ini?" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="return_to" value="attendance">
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
                <h2>{{ $absensi['title'] }}</h2>
                <button class="primary-btn open-form" data-form="absensi">+ Catat Absensi</button>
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
                                <button type="button" class="action open-edit" data-id="{{ $row['id'] ?? '' }}" data-user-id="{{ $row['user_id'] ?? '' }}" data-siswa="{{ $row['siswa'] ?? $row[0] }}" data-pertemuan="{{ $row['pertemuan'] ?? $row[1] }}" data-status="{{ $row['status'] ?? $row[2] }}" data-notes="{{ $row['notes'] ?? '' }}">Ubah</button>
                                <span> | </span>
                                <form method="POST" action="{{ route('attendance.destroy', $row['id'] ?? 0) }}" class="delete-form" data-confirm="Hapus data absensi ini?" style="display:inline;">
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
                <button class="primary-btn open-form" data-form="catatan">+ Tulis Catatan</button>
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
                            <td>{{ $row['siswa'] }}</td>
                            <td>{{ $row['tanggal'] }}</td>
                            <td>{{ $row['catatan'] }}</td>
                            <td>
                                @if($row['created_by'] === $ownerId)
                                    <button type="button" class="action open-edit-note" data-id="{{ $row['id'] }}" data-user-id="{{ $row['user_id'] }}" data-siswa="{{ $row['siswa'] }}" data-catatan="{{ $row['catatan'] }}">Ubah</button>
                                    <span> | </span>
                                    <form method="POST" action="{{ route('progress-notes.destroy', $row['id']) }}" class="delete-form" data-confirm="Hapus catatan perkembangan ini?" style="display:inline;">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="return_to" value="attendance">
                                        <button type="submit" class="action">Hapus</button>
                                    </form>
                                @else
                                    <span>-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </main>

    <form method="POST" action="{{ route('attendance.store') }}" class="modal" id="formModal" aria-label="Form input" style="display: none;" data-grade-store="{{ route('grades.store') }}" data-grade-update="{{ url('/nilai') }}" data-attendance-store="{{ route('attendance.store') }}" data-attendance-update="{{ url('/attendance') }}" data-note-store="{{ route('progress-notes.store') }}" data-note-update="{{ url('/catatan') }}">
        @csrf
        <input type="hidden" name="form_type" id="formType" value="nilai">
        <input type="hidden" name="attendance_id" id="attendanceId" value="">
        <input type="hidden" name="return_to" value="attendance">
        <input type="hidden" name="_method" id="formMethod" value="POST">

        <div class="modal-header">
            <h3 id="modalTitle">Input Nilai</h3>
            <button class="close-btn" type="button" aria-label="Tutup" data-close-modal>×</button>
        </div>

        <div id="modalBody">
            <label class="field-label">Siswa</label>
            <select class="field-box" name="user_id" required>
                <option value="">Pilih siswa</option>
                @foreach($students as $student)
                    <option value="{{ $student['id'] }}">{{ $student['name'] }}</option>
                @endforeach
            </select>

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

    <script>
        const modal = document.getElementById('formModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalBody = document.getElementById('modalBody');
        const formType = document.getElementById('formType');
        const attendanceId = document.getElementById('attendanceId');
        const submitBtn = document.getElementById('submitFormBtn');
        const students = @json($students);
        const escapeHtml = value => String(value).replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[character]);
        const studentOptions = selectedId => students.map(student =>
            `<option value="${Number(student.id)}" ${String(student.id) === String(selectedId || '') ? 'selected' : ''}>${escapeHtml(student.name)}</option>`
        ).join('');

        const resetModal = () => {
            attendanceId.value = '';
            formType.value = 'nilai';
            document.getElementById('formMethod').value = 'POST';
            modal.method = 'POST';
            modal.action = modal.dataset.attendanceStore;
        };

        const openForm = (type, payload = {}) => {
            formType.value = type;
            attendanceId.value = payload.id || '';
            document.getElementById('formMethod').value = payload.id ? 'PUT' : 'POST';

            if (type === 'absensi') {
                modal.method = 'POST';
                modal.action = payload.id
                    ? `${modal.dataset.attendanceUpdate}/${payload.id}`
                    : modal.dataset.attendanceStore;
                modalTitle.textContent = payload.id ? 'Edit Absensi' : 'Catat Absensi';
                modalBody.innerHTML = `
                    <label class="field-label">Siswa</label>
                    <select class="field-box" name="user_id">
                        <option value="">Pilih siswa</option>
                        ${studentOptions(payload.userId)}
                    </select>

                    <label class="field-label">Atau nama siswa baru</label>
                    <input class="field-box" type="text" name="siswa" value="" placeholder="Contoh: Budi Santoso" />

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
            } else if (type === 'nilai') {
                modal.method = 'POST';
                modal.action = payload.id
                    ? `${modal.dataset.gradeUpdate}/${payload.id}`
                    : modal.dataset.gradeStore;
                modalTitle.textContent = payload.id ? 'Edit Nilai' : 'Input Nilai';
                modalBody.innerHTML = `
                    <label class="field-label">Siswa</label>
                    <select class="field-box" name="user_id" required>
                        <option value="">Pilih siswa</option>
                        ${studentOptions(payload.userId)}
                    </select>

                    <div class="two-col">
                        <div>
                            <label class="field-label">Aktivitas</label>
                            <input class="field-box" type="text" name="activity" value="${escapeHtml(payload.aktivitas ?? 'Latihan Bab 2')}" />
                        </div>
                        <div>
                            <label class="field-label">Nilai (0 sampai 100)</label>
                            <input class="field-box" type="number" name="score" min="0" max="100" value="${escapeHtml(payload.nilai ?? 85)}" />
                        </div>
                    </div>

                    <label class="field-label">Alasan perubahan</label>
                    <textarea class="textarea-box" name="reason" required>${escapeHtml(payload.alasan ?? 'Wajib diisi bila mengubah nilai yang sudah ada.')}</textarea>
                `;
                submitBtn.textContent = payload.id ? 'Update Nilai' : 'Simpan Nilai';
            } else {
                modal.method = 'POST';
                modal.action = payload.id
                    ? `${modal.dataset.noteUpdate}/${payload.id}`
                    : modal.dataset.noteStore;
                modalTitle.textContent = payload.id ? 'Edit Catatan' : 'Tulis Catatan';
                modalBody.innerHTML = `
                    <label class="field-label">Siswa</label>
                    <select class="field-box" name="user_id" required>
                        <option value="">Pilih siswa</option>
                        ${studentOptions(payload.userId)}
                    </select>

                    <label class="field-label">Catatan perkembangan</label>
                    <textarea class="textarea-box" name="note" required>${escapeHtml(payload.catatan ?? '')}</textarea>
                `;
                submitBtn.textContent = payload.id ? 'Update Catatan' : 'Simpan Catatan';
            }

            modal.style.display = 'block';
        };

        document.querySelectorAll('.open-form').forEach(button => {
            button.addEventListener('click', () => openForm(button.dataset.form));
        });

        document.querySelectorAll('.open-edit').forEach(button => {
            button.addEventListener('click', () => openForm('absensi', {
                id: button.dataset.id,
                userId: button.dataset.userId,
                siswa: button.dataset.siswa,
                pertemuan: button.dataset.pertemuan,
                status: button.dataset.status,
                notes: button.dataset.notes
            }));
        });

        document.querySelectorAll('.open-edit-grade').forEach(button => {
            button.addEventListener('click', () => openForm('nilai', {
                id: button.dataset.id,
                userId: button.dataset.userId,
                siswa: button.dataset.siswa,
                aktivitas: button.dataset.aktivitas,
                nilai: button.dataset.nilai,
                alasan: button.dataset.alasan
            }));
        });

        document.querySelectorAll('.open-edit-note').forEach(button => {
            button.addEventListener('click', () => openForm('catatan', {
                id: button.dataset.id,
                userId: button.dataset.userId,
                siswa: button.dataset.siswa,
                catatan: button.dataset.catatan
            }));
        });

        document.querySelectorAll('.delete-form').forEach(form => {
            form.addEventListener('submit', event => {
                if (!window.confirm(form.dataset.confirm)) {
                    event.preventDefault();
                }
            });
        });

        document.querySelectorAll('[data-close-modal]').forEach(button => {
            button.addEventListener('click', () => {
                resetModal();
                modal.style.display = 'none';
            });
        });

        @if($errors->any() && old('form_type') === 'nilai')
            openForm('nilai', {
                id: @json(old('attendance_id')),
                userId: @json(old('user_id')),
                aktivitas: @json(old('activity')),
                nilai: @json(old('score')),
                alasan: @json(old('reason'))
            });
        @endif
        @if($errors->any() && old('form_type') === 'catatan')
            openForm('catatan', {
                id: @json(old('attendance_id')),
                userId: @json(old('user_id')),
                catatan: @json(old('note'))
            });
        @endif
    </script>
</body>
</html>
