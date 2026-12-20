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

    <section class="panel">
        <div class="panel-header">
            <div>
                <h1>PBI-13 Nilai Siswa</h1>
                <p class="muted">Nilai tugas atau kuis dalam rentang 0 sampai 100. Perubahan wajib disertai alasan.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('grades.store') }}">
            @csrf
            <div class="form-grid">
                <label class="field">
                    Siswa
                    <select name="user_id" required>
                        <option value="">Pilih siswa</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" {{ (string) old('user_id') === (string) $student->id ? 'selected' : '' }}>{{ $student->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    Aktivitas
                    <input name="activity" value="{{ old('activity') }}" required>
                </label>
                <label class="field">
                    Nilai
                    <input type="number" name="score" min="0" max="100" value="{{ old('score') }}" required>
                </label>
                <label class="field full">
                    Alasan perubahan
                    <textarea name="reason" required>{{ old('reason') }}</textarea>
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
                            <details>
                                <summary class="action">Ubah</summary>
                                <form method="POST" action="{{ route('grades.update', $grade) }}">
                                    @csrf
                                    @method('PUT')
                                    <label class="field">Siswa
                                        <select name="user_id" required>
                                            @foreach($students as $student)
                                                <option value="{{ $student->id }}" {{ (string) $student->id === (string) $grade->user_id ? 'selected' : '' }}>{{ $student->name }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="field">Aktivitas <input name="activity" value="{{ $grade->activity }}" required></label>
                                    <label class="field">Nilai <input type="number" name="score" min="0" max="100" value="{{ $grade->score }}" required></label>
                                    <label class="field">Alasan <textarea name="reason" required>{{ $grade->reason }}</textarea></label>
                                    <button class="btn" type="submit">Update</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('grades.destroy', $grade) }}" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="action">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada nilai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
