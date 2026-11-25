@extends('layouts.app')

@section('title', 'Presensi Kehadiran · BelajarYuk')

@section('content')
<style>
    .att-wrap .panel {
        background: #fff;
        border: 2px solid #111;
        border-radius: 12px;
        padding: 20px 22px;
        margin-bottom: 20px;
        box-shadow: 4px 4px 0 #111;
    }
    .att-wrap .panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 6px;
    }
    .att-wrap .panel-header h2 {
        margin: 0;
        font-size: 17px;
        font-weight: 800;
        color: #111;
    }
    .att-wrap .primary-btn {
        border: 2px solid #111;
        background: #111;
        color: #fff;
        padding: 8px 16px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 13.5px;
        cursor: pointer;
        box-shadow: 2px 2px 0 #111;
        transition: .12s;
    }
    .att-wrap .primary-btn:hover { background: #27272a; transform: translate(-1px, -1px); box-shadow: 3px 3px 0 #111; }
    .att-wrap .muted {
        margin: 0 0 14px;
        color: var(--muted);
        font-size: 13.5px;
    }
    .att-wrap .action {
        color: #111;
        text-decoration: underline;
        font-weight: 700;
        font-size: 13px;
        white-space: nowrap;
        background: none;
        border: none;
        cursor: pointer;
        padding: 0;
    }
    .modal-backdrop {
        position: fixed !important;
        inset: 0 !important;
        background: rgba(17, 17, 17, 0.6) !important;
        display: none;
        align-items: center !important;
        justify-content: center !important;
        z-index: 999999 !important;
        padding: 20px !important;
    }
    .modal {
        background: #ffffff !important;
        border: 2px solid #111 !important;
        border-radius: 12px !important;
        box-shadow: 6px 6px 0 #111 !important;
        padding: 24px 28px !important;
        width: 100% !important;
        max-width: 580px !important;
        max-height: 90vh !important;
        overflow-y: auto !important;
        position: relative !important;
    }
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 2px solid #111;
    }
    .modal-header h3 { margin: 0; font-size: 18px; color: #111; font-weight: 800; }
    .close-btn { border: none; background: transparent; font-size: 24px; cursor: pointer; color: #111; line-height: 1; padding: 0; font-weight: 800; }
    .field-label { display: block; font-size: 13px; font-weight: 700; color: #111; margin-bottom: 6px; }
    .field-box, .textarea-box {
        width: 100%; border: 2px solid #111; border-radius: 8px;
        background: #fff; padding: 9px 12px; font-size: 14px; color: #111; margin-bottom: 14px;
    }
    .textarea-box { min-height: 80px; resize: vertical; }
    .two-col { display: grid; grid-template-columns: 1.5fr 1fr; gap: 14px; align-items: end; }
    .action-row { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
    .secondary-btn, .submit-btn { border: 2px solid #111; border-radius: 8px; padding: 9px 18px; font-weight: 700; font-size: 13.5px; cursor: pointer; box-shadow: 2px 2px 0 #111; }
    .secondary-btn { background: #fff; color: #111; }
    .submit-btn { background: #111; color: #fff; }
    .submit-btn:hover { background: #27272a; }
    @media (max-width: 720px) { .two-col { grid-template-columns: 1fr; } }
</style>
<div class="att-wrap">
    <section class="panel">
        <div class="panel-header">
            <div>
                <span style="display:inline-block; padding:2px 9px; font-size:11px; font-weight:800; text-transform:uppercase; background:#111; color:#fff; border-radius:6px; margin-bottom:6px;">Modul Penilaian dan Pemantauan · Sprint 1 (PBI-14) · PIC: Hans Dhika Slamet</span>
                <h2>{{ $absensi['title'] }}</h2>
            </div>
            <button type="button" onclick="openForm()" class="primary-btn open-form">+ Catat Absensi</button>
        </div>
        <p class="muted">Penanggung Jawab: <b>Hans Dhika Slamet</b> · {{ $absensi['description'] }}</p>
        <div style="margin-bottom:14px; display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between;">
            <input type="search" id="cariAbsensiLive" oninput="saringAbsensiLive()" placeholder="Cari nama siswa, pertemuan, atau status kehadiran…" style="max-width:340px; padding:8px 12px; font-size:13.5px; border:2px solid #111; border-radius:8px;">
            <select id="filterStatusAbsensi" onchange="saringAbsensiLive()" style="max-width:190px; padding:8px 12px; font-size:13.5px; font-weight:700; border:2px solid #111; border-radius:8px;">
                <option value="">Semua Status</option>
                <option value="hadir">Hadir</option>
                <option value="izin">Izin</option>
                <option value="sakit">Sakit</option>
                <option value="alpha">Alpha</option>
            </select>
        </div>
        <div class="panel-tabel">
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
                                <button type="button" class="action open-edit" data-id="{{ $row['id'] ?? '' }}" data-siswa="{{ $row['siswa'] ?? $row[0] }}" data-pertemuan="{{ $row['pertemuan'] ?? $row[1] }}" data-status="{{ $row['status'] ?? $row[2] }}" data-notes="{{ $row['notes'] ?? '' }}" onclick="openForm({ id: '{{ $row['id'] ?? '' }}', siswa: '{{ addslashes($row['siswa'] ?? $row[0]) }}', pertemuan: '{{ addslashes($row['pertemuan'] ?? $row[1]) }}', status: '{{ $row['status'] ?? $row[2] }}', notes: '{{ addslashes($row['notes'] ?? '') }}' })">Ubah</button>
                                <span> | </span>
                                <form method="POST" action="{{ route('attendance.destroy', $row['id'] ?? 0) }}" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action" style="color:#dc2626;">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="modal-backdrop" id="modalBackdrop">
        <form method="POST" action="{{ route('attendance.store') }}" class="modal" id="formModal" aria-label="Form absensi">
            @csrf
            <input type="hidden" name="form_type" value="absensi">
            <input type="hidden" name="attendance_id" id="attendanceId" value="">

            <div class="modal-header">
                <h3 id="modalTitle">Catat Absensi</h3>
                <button class="close-btn" type="button" aria-label="Tutup" data-close-modal>×</button>
            </div>

            <div id="modalBody"></div>

            <div class="action-row">
                <button class="secondary-btn" type="button" data-close-modal>Batal</button>
                <button class="submit-btn" type="submit" id="submitFormBtn">Simpan Absensi</button>
            </div>
        </form>
    </div>

    <script>
        const backdrop = document.getElementById('modalBackdrop');
        const modalTitle = document.getElementById('modalTitle');
        const modalBody = document.getElementById('modalBody');
        const attendanceId = document.getElementById('attendanceId');
        const submitBtn = document.getElementById('submitFormBtn');

        window.openForm = (payload = {}) => {
            attendanceId.value = payload.id || '';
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
            backdrop.style.display = 'flex';
        };

        document.querySelectorAll('[data-close-modal]').forEach(btn => {
            btn.addEventListener('click', () => {
                attendanceId.value = '';
                backdrop.style.display = 'none';
            });
        });

        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) {
                attendanceId.value = '';
                backdrop.style.display = 'none';
            }
        });

        window.saringAbsensiLive = () => {
            const q = (document.getElementById('cariAbsensiLive')?.value || '').trim().toLowerCase();
            const st = (document.getElementById('filterStatusAbsensi')?.value || '').trim().toLowerCase();
            document.querySelectorAll('.att-wrap tbody tr').forEach(tr => {
                const teks = tr.textContent.toLowerCase();
                const kolomStatus = (tr.children[2]?.textContent || '').trim().toLowerCase();
                const cocokQ = !q || teks.includes(q);
                const cocokSt = !st || kolomStatus.includes(st);
                tr.style.display = (cocokQ && cocokSt) ? '' : 'none';
            });
        };
    </script>
</div>
@endsection
