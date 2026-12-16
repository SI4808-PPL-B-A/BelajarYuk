@extends('layouts.pbi')

@section('title', 'PBI-15 Catatan Perkembangan')

@section('content')
    <section class="panel">
        <div class="panel-header">
            <div>
                <h1>PBI-15 Catatan Perkembangan</h1>
                <p class="muted">Tanggal tercatat otomatis. Hanya pembuat catatan yang bisa mengubah atau menghapus.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('progress-notes.store') }}">
            @csrf
            <label class="field">
                Siswa
                <select name="user_id" required>
                    <option value="">Pilih siswa</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" {{ (string) old('user_id') === (string) $student->id ? 'selected' : '' }}>{{ $student->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field full">
                Catatan perkembangan
                <textarea name="note" required>{{ old('note') }}</textarea>
            </label>
            <button class="btn" type="submit" style="margin-top:14px;">Simpan Catatan</button>
        </form>

        <table>
            <thead><tr><th>Siswa</th><th>Tanggal</th><th>Catatan</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($progressNotes as $progressNote)
                    <tr>
                        <td>{{ $progressNote->user?->name ?? 'Siswa' }}</td>
                        <td>{{ $progressNote->created_at->format('d M Y') }}</td>
                        <td>{{ $progressNote->note }}</td>
                        <td>
                            @if($progressNote->created_by === $ownerId)
                                <details>
                                    <summary class="action">Ubah</summary>
                                    <form method="POST" action="{{ route('progress-notes.update', $progressNote) }}">
                                        @csrf
                                        @method('PUT')
                                        <label class="field">Siswa
                                            <select name="user_id" required>
                                                @foreach($students as $student)
                                                    <option value="{{ $student->id }}" {{ (string) $student->id === (string) $progressNote->user_id ? 'selected' : '' }}>{{ $student->name }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <label class="field">Catatan <textarea name="note" required>{{ $progressNote->note }}</textarea></label>
                                        <button class="btn" type="submit">Update</button>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('progress-notes.destroy', $progressNote) }}" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action">Hapus</button>
                                </form>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Belum ada catatan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
