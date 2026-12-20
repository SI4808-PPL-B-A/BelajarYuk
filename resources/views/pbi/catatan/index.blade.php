@extends('layouts.app')

@section('judul', 'PBI-15 · Catatan Perkembangan')
@section('sub', 'Pantau perkembangan siswa dan tindak lanjut berdasarkan tanggal serta status.')
@section('kelas-body', 'hal-daftar')
@section('aksi')
    <a class="tombol tombol-utama" href="{{ route('progress-notes.export', request()->query()) }}">Ekspor Catatan</a>
    <a class="tombol tombol-halus" href="{{ route('progress-notes.history') }}">Riwayat Perubahan</a>
@endsection

@section('isi')
    @php($editingNote = old('progress_note_id') !== null)

    <section class="panel">
        <h2 class="sub-panel">Filter Catatan</h2>

        <form method="GET" action="{{ route('progress-notes.index') }}">
            <div class="form-grid">
                <label class="medan">
                    Siswa
                    <select name="user_id">
                        <option value="">Semua siswa</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" {{ (string) $selectedStudentId === (string) $student->id ? 'selected' : '' }}>{{ $student->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="medan">
                    Cari catatan atau nama siswa
                    <input type="search" name="search" value="{{ $search }}" maxlength="100">
                </label>
                <label class="medan">
                    Pengajar
                    <select name="created_by">
                        <option value="">Semua pengajar</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) ($filters['created_by'] ?? '') === (string) $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="medan">
                    Dari tanggal
                    <input type="date" name="tanggal_dari" value="{{ $filters['tanggal_dari'] ?? '' }}">
                </label>
                <label class="medan">
                    Sampai tanggal
                    <input type="date" name="tanggal_sampai" value="{{ $filters['tanggal_sampai'] ?? '' }}">
                </label>
                <label class="medan">
                    Status tindak lanjut
                    <select name="follow_up_status">
                        <option value="">Semua status</option>
                        @foreach(['menunggu' => 'Menunggu', 'selesai' => 'Selesai', 'tidak_perlu' => 'Tidak diperlukan'] as $status => $label)
                            <option value="{{ $status }}" @selected(($filters['follow_up_status'] ?? '') === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="centang">
                    <span>Pengingat</span>
                    <span><input type="checkbox" name="follow_up_overdue" value="1" @checked(!empty($filters['follow_up_overdue']))> Hanya yang terlambat</span>
                </label>
                <label class="medan">
                    Jatuh tempo
                    <select name="follow_up_due">
                        <option value="">Semua tanggal</option>
                        <option value="soon" @selected(($filters['follow_up_due'] ?? '') === 'soon')>Hari ini hingga 7 hari ke depan</option>
                    </select>
                </label>
            </div>
            <div class="baris-tombol" style="margin-top:14px;">
                <button class="tombol tombol-utama" type="submit">Terapkan Filter</button>
                <a class="tombol tombol-halus" href="{{ route('progress-notes.index') }}">Reset</a>
            </div>
        </form>
    </section>

    <section class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-3" aria-label="Ringkasan tindak lanjut">
        <div class="panel p-3">
            <div class="kecil" style="margin-top:0;">Tindak lanjut menunggu</div>
            <strong>{{ $followUpSummary->menunggu }}</strong>
        </div>
        <div class="panel p-3">
            <div class="kecil" style="margin-top:0;">Terlambat</div>
            <strong>{{ $followUpSummary->terlambat }}</strong>
        </div>
        <div class="panel p-3">
            <div class="kecil" style="margin-top:0;">Jatuh tempo 7 hari ke depan</div>
            <strong>{{ $followUpSummary->segera }}</strong>
        </div>
    </section>

    <section class="panel">
        <h2 class="sub-panel">Tambah Catatan Perkembangan</h2>
        <p class="lesak">Tanggal dicatat otomatis. Hanya pembuat catatan yang dapat mengubah atau menghapusnya.</p>
        <form method="POST" action="{{ route('progress-notes.store') }}">
            @csrf
            <input type="hidden" name="return_to" value="catatan">
            @foreach($filters as $filter => $value)
                <input type="hidden" name="return_filters[{{ $filter }}]" value="{{ $value }}">
            @endforeach
            <label class="medan">
                Siswa
                <select name="user_id" required aria-invalid="{{ !$editingNote && $errors->has('user_id') ? 'true' : 'false' }}">
                    <option value="">Pilih siswa</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" {{ !$editingNote && (string) old('user_id') === (string) $student->id ? 'selected' : '' }}>{{ $student->name }}</option>
                    @endforeach
                </select>
                @if(!$editingNote)
                    @error('user_id')
                        <small class="salah" role="alert">{{ $message }}</small>
                    @enderror
                @endif
            </label>
            <label class="medan medan-textarea">
                Catatan perkembangan
                <textarea name="note" maxlength="1000" required aria-invalid="{{ !$editingNote && $errors->has('note') ? 'true' : 'false' }}">{{ $editingNote ? '' : old('note') }}</textarea>
                @if(!$editingNote)
                    @error('note')
                        <small class="salah" role="alert">{{ $message }}</small>
                    @enderror
                @endif
            </label>
            <div class="form-grid">
                <label class="medan">
                    Tanggal tindak lanjut
                    <input type="date" name="follow_up_at" value="{{ $editingNote ? '' : old('follow_up_at') }}" aria-invalid="{{ !$editingNote && $errors->has('follow_up_at') ? 'true' : 'false' }}">
                    @if(!$editingNote)
                        @error('follow_up_at')<small class="salah" role="alert">{{ $message }}</small>@enderror
                    @endif
                </label>
                <label class="medan">
                    Status tindak lanjut
                    <select name="follow_up_status">
                        @foreach(['tidak_perlu' => 'Tidak diperlukan', 'menunggu' => 'Menunggu', 'selesai' => 'Selesai'] as $status => $label)
                            <option value="{{ $status }}" @selected(($editingNote ? '' : old('follow_up_status', 'tidak_perlu')) === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if(!$editingNote)
                        @error('follow_up_status')<small class="salah" role="alert">{{ $message }}</small>@enderror
                    @endif
                </label>
            </div>
            <div class="form-kaki">
                <button class="tombol tombol-utama" type="submit">Simpan Catatan</button>
            </div>
        </form>
    </section>

    <section class="panel panel-tabel">
        <h2 class="sub-panel" style="padding:18px 18px 0;">Daftar Catatan</h2>
        <table>
            <thead><tr><th>Siswa</th><th>Tanggal</th><th>Catatan</th><th>Tindak lanjut</th><th>Pengajar</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($progressNotes as $progressNote)
                    <tr>
                        <td>{{ $progressNote->user?->name ?? 'Siswa' }}</td>
                        <td>{{ $progressNote->created_at->format('d M Y') }}</td>
                        <td>{{ $progressNote->note }}</td>
                        <td>
                            @if($progressNote->follow_up_status === 'menunggu')
                                Menunggu · {{ $progressNote->follow_up_at?->format('d M Y') }}
                                @if($progressNote->follow_up_at?->lt(today()))
                                    <span class="chip chip-sorot">Terlambat</span>
                                @endif
                            @elseif($progressNote->follow_up_status === 'selesai')
                                Selesai · {{ $progressNote->follow_up_at?->format('d M Y') }}
                            @else
                                Tidak diperlukan
                            @endif
                            @if($progressNote->created_by === $ownerId && $progressNote->follow_up_status === 'menunggu')
                                <form method="POST" action="{{ route('progress-notes.follow-up.complete', $progressNote) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="return_to" value="catatan">
                                    @foreach($filters as $filter => $value)
                                        <input type="hidden" name="return_filters[{{ $filter }}]" value="{{ $value }}">
                                    @endforeach
                                    <button type="submit" class="tautan-aksi">Tandai selesai</button>
                                </form>
                            @endif
                        </td>
                        <td>{{ $progressNote->creator?->name ?? 'Pengajar' }}</td>
                        <td>
                            @if($progressNote->created_by === $ownerId)
                                @php($editFailed = (string) old('progress_note_id') === (string) $progressNote->id)
                                <details{{ $editFailed ? ' open' : '' }}>
                                    <summary class="tautan-aksi">Ubah</summary>
                                    <form method="POST" action="{{ route('progress-notes.update', $progressNote) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="progress_note_id" value="{{ $progressNote->id }}">
                                        <input type="hidden" name="return_to" value="catatan">
                                        @foreach($filters as $filter => $value)
                                            <input type="hidden" name="return_filters[{{ $filter }}]" value="{{ $value }}">
                                        @endforeach
                                        <label class="medan">Siswa
                                            <select name="user_id" required aria-invalid="{{ $editFailed && $errors->has('user_id') ? 'true' : 'false' }}">
                                                @foreach($students as $student)
                                                    <option value="{{ $student->id }}" {{ (string) ($editFailed ? old('user_id') : $progressNote->user_id) === (string) $student->id ? 'selected' : '' }}>{{ $student->name }}</option>
                                                @endforeach
                                            </select>
                                            @if($editFailed)
                                                @error('user_id')
                                                    <small class="salah" role="alert">{{ $message }}</small>
                                                @enderror
                                            @endif
                                        </label>
                                        <label class="medan">Catatan
                                            <textarea name="note" maxlength="1000" required aria-invalid="{{ $editFailed && $errors->has('note') ? 'true' : 'false' }}">{{ $editFailed ? old('note') : $progressNote->note }}</textarea>
                                            @if($editFailed)
                                                @error('note')
                                                    <small class="salah" role="alert">{{ $message }}</small>
                                                @enderror
                                            @endif
                                        </label>
                                        <label class="medan">Tanggal tindak lanjut
                                            <input type="date" name="follow_up_at" value="{{ $editFailed ? old('follow_up_at') : $progressNote->follow_up_at?->format('Y-m-d') }}" aria-invalid="{{ $editFailed && $errors->has('follow_up_at') ? 'true' : 'false' }}">
                                            @if($editFailed)
                                                @error('follow_up_at')<small class="salah" role="alert">{{ $message }}</small>@enderror
                                            @endif
                                        </label>
                                        <label class="medan">Status tindak lanjut
                                            <select name="follow_up_status">
                                                @foreach(['tidak_perlu' => 'Tidak diperlukan', 'menunggu' => 'Menunggu', 'selesai' => 'Selesai'] as $status => $label)
                                                    <option value="{{ $status }}" @selected(($editFailed ? old('follow_up_status') : $progressNote->follow_up_status) === $status)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            @if($editFailed)
                                                @error('follow_up_status')<small class="salah" role="alert">{{ $message }}</small>@enderror
                                            @endif
                                        </label>
                                        <label class="medan">Alasan perubahan (opsional)
                                            <input name="reason_change" maxlength="255" value="{{ $editFailed ? old('reason_change') : '' }}">
                                        </label>
                                        <button class="tombol tombol-utama" type="submit">Update</button>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('progress-notes.destroy', $progressNote) }}" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus catatan perkembangan ini? Tindakan ini tidak dapat dibatalkan.')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="return_to" value="catatan">
                                    @foreach($filters as $filter => $value)
                                        <input type="hidden" name="return_filters[{{ $filter }}]" value="{{ $value }}">
                                    @endforeach
                                    <label class="medan">Alasan penghapusan (opsional)
                                        <input name="reason_change" maxlength="255">
                                    </label>
                                    <button type="submit" class="tautan-aksi tautan-bahaya">Hapus</button>
                                </form>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            @if($search !== '' || $selectedStudentId !== '')
                                Tidak ada catatan yang sesuai filter.
                            @else
                                Belum ada catatan.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="paging" style="padding:0 18px;">{{ $progressNotes->links() }}</div>
    </section>
@endsection
