@extends('layouts.pbi')

@section('title', 'PBI-15 Catatan Perkembangan')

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

    @php($editingNote = old('progress_note_id') !== null)

    <section class="panel">
        <div class="panel-header">
            <div>
                <h1>PBI-15 Catatan Perkembangan</h1>
                <p class="muted">Tanggal tercatat otomatis. Hanya pembuat catatan yang bisa mengubah atau menghapus.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('progress-notes.index') }}">
            <div class="form-grid">
                <label class="field">
                    Siswa
                    <select name="user_id">
                        <option value="">Semua siswa</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" {{ (string) $selectedStudentId === (string) $student->id ? 'selected' : '' }}>{{ $student->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    Cari catatan atau nama siswa
                    <input type="search" name="search" value="{{ $search }}" maxlength="100">
                </label>
            </div>
            <div style="display:flex; gap:12px; margin-top:14px;">
                <button class="btn" type="submit">Cari Catatan</button>
                <a class="action" href="{{ route('progress-notes.index') }}">Reset Filter</a>
            </div>
        </form>

        <form method="POST" action="{{ route('progress-notes.store') }}" style="margin-top:24px;">
            @csrf
            <input type="hidden" name="return_to" value="catatan">
            <label class="field">
                Siswa
                <select name="user_id" required aria-invalid="{{ !$editingNote && $errors->has('user_id') ? 'true' : 'false' }}">
                    <option value="">Pilih siswa</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" {{ !$editingNote && (string) old('user_id') === (string) $student->id ? 'selected' : '' }}>{{ $student->name }}</option>
                    @endforeach
                </select>
                @if(!$editingNote)
                    @error('user_id')
                        <small class="muted" role="alert">{{ $message }}</small>
                    @enderror
                @endif
            </label>
            <label class="field full">
                Catatan perkembangan
                <textarea name="note" maxlength="1000" required aria-invalid="{{ !$editingNote && $errors->has('note') ? 'true' : 'false' }}">{{ $editingNote ? '' : old('note') }}</textarea>
                @if(!$editingNote)
                    @error('note')
                        <small class="muted" role="alert">{{ $message }}</small>
                    @enderror
                @endif
            </label>
            <button class="btn" type="submit" style="margin-top:14px;">Simpan Catatan</button>
        </form>

        <table>
            <thead><tr><th>Siswa</th><th>Tanggal</th><th>Catatan</th><th>Pengajar</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($progressNotes as $progressNote)
                    <tr>
                        <td>{{ $progressNote->user?->name ?? 'Siswa' }}</td>
                        <td>{{ $progressNote->created_at->format('d M Y') }}</td>
                        <td>{{ $progressNote->note }}</td>
                        <td>{{ $progressNote->creator?->name ?? 'Pengajar' }}</td>
                        <td>
                            @if($progressNote->created_by === $ownerId)
                                @php($editFailed = (string) old('progress_note_id') === (string) $progressNote->id)
                                <details{{ $editFailed ? ' open' : '' }}>
                                    <summary class="action">Ubah</summary>
                                    <form method="POST" action="{{ route('progress-notes.update', $progressNote) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="progress_note_id" value="{{ $progressNote->id }}">
                                        <input type="hidden" name="return_to" value="catatan">
                                        <label class="field">Siswa
                                            <select name="user_id" required aria-invalid="{{ $editFailed && $errors->has('user_id') ? 'true' : 'false' }}">
                                                @foreach($students as $student)
                                                    <option value="{{ $student->id }}" {{ (string) ($editFailed ? old('user_id') : $progressNote->user_id) === (string) $student->id ? 'selected' : '' }}>{{ $student->name }}</option>
                                                @endforeach
                                            </select>
                                            @if($editFailed)
                                                @error('user_id')
                                                    <small class="muted" role="alert">{{ $message }}</small>
                                                @enderror
                                            @endif
                                        </label>
                                        <label class="field">Catatan
                                            <textarea name="note" maxlength="1000" required aria-invalid="{{ $editFailed && $errors->has('note') ? 'true' : 'false' }}">{{ $editFailed ? old('note') : $progressNote->note }}</textarea>
                                            @if($editFailed)
                                                @error('note')
                                                    <small class="muted" role="alert">{{ $message }}</small>
                                                @enderror
                                            @endif
                                        </label>
                                        <button class="btn" type="submit">Update</button>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('progress-notes.destroy', $progressNote) }}" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus catatan perkembangan ini? Tindakan ini tidak dapat dibatalkan.')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="return_to" value="catatan">
                                    <button type="submit" class="action">Hapus</button>
                                </form>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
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
    </section>
@endsection
