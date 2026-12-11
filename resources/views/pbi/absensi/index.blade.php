@extends('layouts.pbi')

@section('title', 'PBI-14 Absensi Kelas')

@section('content')
    <section class="panel">
        <div class="panel-header">
            <div>
                <h1>PBI-14 Absensi Kelas</h1>
                <p class="muted">Satu kelas, satu pertemuan, satu pengiriman. Data ganda ditolak.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('attendance.store') }}">
            @csrf
            <div class="form-grid">
                <label class="field">
                    Pertemuan
                    <input name="pertemuan" value="{{ old('pertemuan', 'Pertemuan 3') }}" required>
                </label>
                <label class="field">
                    Status
                    <select name="status" required>
                        @foreach(['Hadir', 'Izin', 'Sakit', 'Alpha'] as $status)
                            <option value="{{ $status }}" @selected(old('status', 'Hadir') === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field full">
                    Catatan
                    <textarea name="notes">{{ old('notes') }}</textarea>
                </label>
            </div>
            @error('status')<p>{{ $message }}</p>@enderror
            <button class="btn" type="submit" style="margin-top:14px;">Simpan Absensi</button>
        </form>

        <table>
            <thead><tr><th>Siswa</th><th>Pertemuan</th><th>Status</th><th>Catatan</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($attendances as $attendance)
                    <tr>
                        <td>{{ $attendance->user?->name ?? 'Siswa' }}</td>
                        <td>{{ $attendance->notes ?: 'Pertemuan' }}</td>
                        <td>{{ $attendance->status }}</td>
                        <td>{{ $attendance->notes }}</td>
                        <td>
                            <details>
                                <summary class="action">Ubah</summary>
                                <form method="POST" action="{{ route('attendance.update', $attendance) }}">
                                    @csrf
                                    @method('PUT')
                                    <label class="field">Pertemuan <input name="pertemuan" value="{{ $attendance->notes }}" required></label>
                                    <label class="field">Status
                                        <select name="status" required>
                                            @foreach(['Hadir', 'Izin', 'Sakit', 'Alpha'] as $status)
                                                <option value="{{ $status }}" @selected($attendance->status === $status)>{{ $status }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="field">Catatan <textarea name="notes">{{ $attendance->notes }}</textarea></label>
                                    <button class="btn" type="submit">Update</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('attendance.destroy', $attendance) }}" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="action">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada absensi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
