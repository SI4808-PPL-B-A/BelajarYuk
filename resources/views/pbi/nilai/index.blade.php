@extends('layouts.app')

@section('judul', 'PBI-13 · Nilai Siswa')
@section('sub', 'Kelola nilai, rekap hasil belajar, impor CSV, dan riwayat perubahan.')
@section('kelas-body', 'hal-daftar')
@section('aksi')
    <a class="tombol tombol-halus" href="{{ route('grades.export', request()->query()) }}">Ekspor CSV</a>
    <a class="tombol tombol-utama" href="{{ route('grades.template') }}">Unduh Template CSV</a>
@endsection

@section('isi')
    @php($editingGrade = old('grade_id') !== null)

    <section class="panel">
        <h2 class="sub-panel">Filter Nilai</h2>

        <form method="GET" action="{{ route('grades.index') }}">
            <div class="form-grid">
                <label class="medan">Siswa
                    <select name="user_id">
                        <option value="">Semua siswa</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $student->id)>{{ $student->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="medan">Cari siswa atau aktivitas
                    <input type="search" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}">
                </label>
                <label class="medan">Nilai minimum
                    <input type="number" name="score_min" min="0" max="100" value="{{ $filters['score_min'] ?? '' }}">
                </label>
                <label class="medan">Nilai maksimum
                    <input type="number" name="score_max" min="0" max="100" value="{{ $filters['score_max'] ?? '' }}">
                </label>
            </div>
            <div class="baris-tombol" style="margin-top:14px;">
                <button class="tombol tombol-utama" type="submit">Terapkan Filter</button>
                <a class="tombol tombol-halus" href="{{ route('grades.index') }}">Reset</a>
            </div>
        </form>

    </section>

    <section class="panel">
        <h2 class="sub-panel">Impor Nilai Massal</h2>
        <p class="lesak">Gunakan email siswa, aktivitas, nilai 0–100, dan alasan pada setiap baris. Impor dibatasi 500 baris dan dibatalkan seluruhnya jika ada baris tidak valid.</p>
        <form class="form-sebaris" method="POST" action="{{ route('grades.import') }}" enctype="multipart/form-data">
            @csrf
            <label class="medan">
                Pilih file CSV (pemisah titik koma)
                <input type="file" name="file" accept=".csv,text/csv" required>
                @error('file')
                    <small class="salah" role="alert">{{ $message }}</small>
                @enderror
            </label>
            <button class="tombol tombol-utama" type="submit">Impor Nilai</button>
        </form>
    </section>

    <section class="panel">
        <h2 class="sub-panel">Tambah Nilai</h2>
        <p class="lesak">Nilai tugas atau kuis harus berada pada rentang 0 sampai 100. Perubahan wajib disertai alasan.</p>
        <form method="POST" action="{{ route('grades.store') }}">
            @csrf
            <input type="hidden" name="return_to" value="grades">
            @foreach($filters as $filter => $value)
                <input type="hidden" name="return_filters[{{ $filter }}]" value="{{ $value }}">
            @endforeach
            <div class="form-grid">
                <label class="medan">
                    Siswa
                    <select name="user_id" required aria-invalid="{{ !$editingGrade && $errors->has('user_id') ? 'true' : 'false' }}">
                        <option value="">Pilih siswa</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" {{ !$editingGrade && (string) old('user_id') === (string) $student->id ? 'selected' : '' }}>{{ $student->name }}</option>
                        @endforeach
                    </select>
                    @if(!$editingGrade)
                        @error('user_id')
                            <small class="salah" role="alert">{{ $message }}</small>
                        @enderror
                    @endif
                </label>
                <label class="medan">
                    Aktivitas
                    <input name="activity" value="{{ $editingGrade ? '' : old('activity') }}" required aria-invalid="{{ !$editingGrade && $errors->has('activity') ? 'true' : 'false' }}">
                    @if(!$editingGrade)
                        @error('activity')
                            <small class="salah" role="alert">{{ $message }}</small>
                        @enderror
                    @endif
                </label>
                <label class="medan">
                    Nilai
                    <input type="number" name="score" min="0" max="100" value="{{ $editingGrade ? '' : old('score') }}" required aria-invalid="{{ !$editingGrade && $errors->has('score') ? 'true' : 'false' }}">
                    @if(!$editingGrade)
                        @error('score')
                            <small class="salah" role="alert">{{ $message }}</small>
                        @enderror
                    @endif
                </label>
                <label class="medan medan-textarea">
                    Alasan perubahan
                    <textarea name="reason" required aria-invalid="{{ !$editingGrade && $errors->has('reason') ? 'true' : 'false' }}">{{ $editingGrade ? '' : old('reason') }}</textarea>
                    @if(!$editingGrade)
                        @error('reason')
                            <small class="salah" role="alert">{{ $message }}</small>
                        @enderror
                    @endif
                </label>
            </div>
            <div class="form-kaki">
                <button class="tombol tombol-utama" type="submit">Simpan Nilai</button>
            </div>
        </form>
    </section>

    <section class="panel panel-tabel">
        <h2 class="sub-panel" style="padding:18px 18px 0;">Daftar Nilai</h2>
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
                                <summary class="tautan-aksi">Ubah</summary>
                                <form method="POST" action="{{ route('grades.update', $grade) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="grade_id" value="{{ $grade->id }}">
                                    <input type="hidden" name="return_to" value="grades">
                                    @foreach($filters as $filter => $value)
                                        <input type="hidden" name="return_filters[{{ $filter }}]" value="{{ $value }}">
                                    @endforeach
                                    <label class="medan">Siswa
                                        <select name="user_id" required aria-invalid="{{ $editFailed && $errors->has('user_id') ? 'true' : 'false' }}">
                                            @foreach($students as $student)
                                                <option value="{{ $student->id }}" {{ (string) ($editFailed ? old('user_id') : $grade->user_id) === (string) $student->id ? 'selected' : '' }}>{{ $student->name }}</option>
                                            @endforeach
                                        </select>
                                        @if($editFailed)
                                            @error('user_id')
                                                <small class="salah" role="alert">{{ $message }}</small>
                                            @enderror
                                        @endif
                                    </label>
                                    <label class="medan">Aktivitas
                                        <input name="activity" value="{{ $editFailed ? old('activity') : $grade->activity }}" required aria-invalid="{{ $editFailed && $errors->has('activity') ? 'true' : 'false' }}">
                                        @if($editFailed)
                                            @error('activity')
                                                <small class="salah" role="alert">{{ $message }}</small>
                                            @enderror
                                        @endif
                                    </label>
                                    <label class="medan">Nilai
                                        <input type="number" name="score" min="0" max="100" value="{{ $editFailed ? old('score') : $grade->score }}" required aria-invalid="{{ $editFailed && $errors->has('score') ? 'true' : 'false' }}">
                                        @if($editFailed)
                                            @error('score')
                                                <small class="salah" role="alert">{{ $message }}</small>
                                            @enderror
                                        @endif
                                    </label>
                                    <label class="medan">Alasan
                                        <textarea name="reason" required aria-invalid="{{ $editFailed && $errors->has('reason') ? 'true' : 'false' }}">{{ $editFailed ? old('reason') : $grade->reason }}</textarea>
                                        @if($editFailed)
                                            @error('reason')
                                                <small class="salah" role="alert">{{ $message }}</small>
                                            @enderror
                                        @endif
                                    </label>
                                    <button class="tombol tombol-utama" type="submit">Update</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('grades.destroy', $grade) }}" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus nilai ini? Tindakan ini tidak dapat dibatalkan.')">
                                @csrf
                                @method('DELETE')
                                @foreach($filters as $filter => $value)
                                    <input type="hidden" name="return_filters[{{ $filter }}]" value="{{ $value }}">
                                @endforeach
                                <label class="medan">Alasan penghapusan
                                    <input name="reason" maxlength="255" required>
                                </label>
                                <button type="submit" class="tautan-aksi tautan-bahaya">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada nilai.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="paging" style="padding:0 18px;">{{ $grades->links() }}</div>
    </section>

    <section class="panel">
        <h2 class="sub-panel">Rekapitulasi Nilai</h2>
        <p class="lesak">Jumlah nilai dan rata-rata mengikuti filter yang sedang dipakai.</p>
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
        <h2 class="sub-panel">Riwayat Perubahan Nilai</h2>
        <p class="lesak">Perubahan dan penghapusan tersimpan sebagai jejak audit yang tidak ikut terhapus bersama nilai.</p>
        <div class="baris-tombol">
            <a class="tombol tombol-halus" href="{{ route('grades.history.export', request()->query()) }}">Ekspor Riwayat</a>
        </div>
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
        <div class="paging">{{ $history->links() }}</div>
    </section>
@endsection
