@extends('layouts.pbi')

@section('title', 'PBI-13 Nilai Siswa')

@section('content')
    @if($errors->any())
        <div class="alert" role="alert">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php($editingGrade = old('grade_id') !== null)

    <section class="panel">
        <div class="panel-header">
            <div>
                <h1>PBI-13 Nilai Siswa</h1>
                <p class="muted">Nilai tugas atau kuis dalam rentang 0 sampai 100. Perubahan wajib disertai alasan.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('grades.index') }}">
            <div class="form-grid">
                <label class="field">Siswa
                    <select name="user_id">
                        <option value="">Semua siswa</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $student->id)>{{ $student->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">Cari siswa atau aktivitas
                    <input type="search" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}">
                </label>
                <label class="field">Nilai minimum
                    <input type="number" name="score_min" min="0" max="100" value="{{ $filters['score_min'] ?? '' }}">
                </label>
                <label class="field">Nilai maksimum
                    <input type="number" name="score_max" min="0" max="100" value="{{ $filters['score_max'] ?? '' }}">
                </label>
            </div>
            <div style="display:flex; gap:12px; margin:14px 0;">
                <button class="btn" type="submit">Filter Nilai</button>
                <a class="action" href="{{ route('grades.index') }}">Reset Filter</a>
                <a class="action" href="{{ route('grades.export', request()->query()) }}">Ekspor CSV</a>
            </div>
        </form>

        <form method="POST" action="{{ route('grades.store') }}">
            @csrf
            <input type="hidden" name="return_to" value="grades">
            @foreach($filters as $filter => $value)
                <input type="hidden" name="return_filters[{{ $filter }}]" value="{{ $value }}">
            @endforeach
            <div class="form-grid">
                <label class="field">
                    Siswa
                    <select name="user_id" required aria-invalid="{{ !$editingGrade && $errors->has('user_id') ? 'true' : 'false' }}">
                        <option value="">Pilih siswa</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" {{ !$editingGrade && (string) old('user_id') === (string) $student->id ? 'selected' : '' }}>{{ $student->name }}</option>
                        @endforeach
                    </select>
                    @if(!$editingGrade)
                        @error('user_id')
                            <small class="muted" role="alert">{{ $message }}</small>
                        @enderror
                    @endif
                </label>
                <label class="field">
                    Aktivitas
                    <input name="activity" value="{{ $editingGrade ? '' : old('activity') }}" required aria-invalid="{{ !$editingGrade && $errors->has('activity') ? 'true' : 'false' }}">
                    @if(!$editingGrade)
                        @error('activity')
                            <small class="muted" role="alert">{{ $message }}</small>
                        @enderror
                    @endif
                </label>
                <label class="field">
                    Nilai
                    <input type="number" name="score" min="0" max="100" value="{{ $editingGrade ? '' : old('score') }}" required aria-invalid="{{ !$editingGrade && $errors->has('score') ? 'true' : 'false' }}">
                    @if(!$editingGrade)
                        @error('score')
                            <small class="muted" role="alert">{{ $message }}</small>
                        @enderror
                    @endif
                </label>
                <label class="field full">
                    Alasan perubahan
                    <textarea name="reason" required aria-invalid="{{ !$editingGrade && $errors->has('reason') ? 'true' : 'false' }}">{{ $editingGrade ? '' : old('reason') }}</textarea>
                    @if(!$editingGrade)
                        @error('reason')
                            <small class="muted" role="alert">{{ $message }}</small>
                        @enderror
                    @endif
                </label>
            </div>
            <button class="btn" type="submit" style="margin-top:14px;">Simpan Nilai</button>
        </form>

        <table>
            <thead><tr><th>Siswa</th><th>Aktivitas</th><th>Nilai</th><th>Alasan</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($grades as $grade)
                    <tr>
                        <td>{{ $grade->user?->name ?? 'Siswa' }}</td>
                        <td>{{ $grade->activity }}</td>
                        <td>{{ $grade->score }}</td>
                        <td>{{ $grade->reason }}</td>
                        <td>
                            @php($editFailed = (string) old('grade_id') === (string) $grade->id)
                            <details{{ $editFailed ? ' open' : '' }}>
                                <summary class="action">Ubah</summary>
                                <form method="POST" action="{{ route('grades.update', $grade) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="grade_id" value="{{ $grade->id }}">
                                    <input type="hidden" name="return_to" value="grades">
                                    @foreach($filters as $filter => $value)
                                        <input type="hidden" name="return_filters[{{ $filter }}]" value="{{ $value }}">
                                    @endforeach
                                    <label class="field">Siswa
                                        <select name="user_id" required aria-invalid="{{ $editFailed && $errors->has('user_id') ? 'true' : 'false' }}">
                                            @foreach($students as $student)
                                                <option value="{{ $student->id }}" {{ (string) ($editFailed ? old('user_id') : $grade->user_id) === (string) $student->id ? 'selected' : '' }}>{{ $student->name }}</option>
                                            @endforeach
                                        </select>
                                        @if($editFailed)
                                            @error('user_id')
                                                <small class="muted" role="alert">{{ $message }}</small>
                                            @enderror
                                        @endif
                                    </label>
                                    <label class="field">Aktivitas
                                        <input name="activity" value="{{ $editFailed ? old('activity') : $grade->activity }}" required aria-invalid="{{ $editFailed && $errors->has('activity') ? 'true' : 'false' }}">
                                        @if($editFailed)
                                            @error('activity')
                                                <small class="muted" role="alert">{{ $message }}</small>
                                            @enderror
                                        @endif
                                    </label>
                                    <label class="field">Nilai
                                        <input type="number" name="score" min="0" max="100" value="{{ $editFailed ? old('score') : $grade->score }}" required aria-invalid="{{ $editFailed && $errors->has('score') ? 'true' : 'false' }}">
                                        @if($editFailed)
                                            @error('score')
                                                <small class="muted" role="alert">{{ $message }}</small>
                                            @enderror
                                        @endif
                                    </label>
                                    <label class="field">Alasan
                                        <textarea name="reason" required aria-invalid="{{ $editFailed && $errors->has('reason') ? 'true' : 'false' }}">{{ $editFailed ? old('reason') : $grade->reason }}</textarea>
                                        @if($editFailed)
                                            @error('reason')
                                                <small class="muted" role="alert">{{ $message }}</small>
                                            @enderror
                                        @endif
                                    </label>
                                    <button class="btn" type="submit">Update</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('grades.destroy', $grade) }}" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus nilai ini? Tindakan ini tidak dapat dibatalkan.')">
                                @csrf
                                @method('DELETE')
                                @foreach($filters as $filter => $value)
                                    <input type="hidden" name="return_filters[{{ $filter }}]" value="{{ $value }}">
                                @endforeach
                                <label class="field">Alasan penghapusan
                                    <input name="reason" maxlength="255" required>
                                </label>
                                <button type="submit" class="action">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada nilai.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div>{{ $grades->links() }}</div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Rekapitulasi Nilai</h2>
        </div>
        <p class="muted">Jumlah nilai dan rata-rata mengikuti filter yang sedang dipakai.</p>
        <table>
            <thead>
                <tr><th>Siswa</th><th>Jumlah Nilai</th><th>Rata-rata</th></tr>
            </thead>
            <tbody>
                @forelse($recapitulasi as $ringkasan)
                    <tr>
                        <td>{{ $ringkasan->name }}</td>
                        <td>{{ $ringkasan->total_nilai }}</td>
                        <td>{{ $ringkasan->rata_rata === null ? '-' : number_format((float) $ringkasan->rata_rata, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">Belum ada siswa untuk direkap.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Riwayat Perubahan Nilai</h2>
        </div>
        <p class="muted">Perubahan dan penghapusan tersimpan sebagai jejak audit yang tidak ikut terhapus bersama nilai.</p>
        <table>
            <thead>
                <tr><th>Waktu</th><th>Siswa</th><th>Perubahan</th><th>Nilai</th><th>Alasan</th><th>Pengajar</th></tr>
            </thead>
            <tbody>
                @forelse($history as $event)
                    <tr>
                        <td>{{ $event->changed_at->format('d M Y H:i') }}</td>
                        <td>{{ $event->student_after_name ?? $event->student_before_name ?? 'Siswa' }}</td>
                        <td>
                            {{ ucfirst($event->action) }}:
                            {{ $event->activity_before ?? '—' }} → {{ $event->activity_after ?? '—' }}
                        </td>
                        <td>{{ $event->score_before ?? '—' }} → {{ $event->score_after ?? '—' }}</td>
                        <td>{{ $event->reason_change }}</td>
                        <td>{{ $event->editor?->name ?? 'Pengajar tidak tersedia' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada riwayat perubahan nilai.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div>{{ $history->links() }}</div>
    </section>
@endsection
