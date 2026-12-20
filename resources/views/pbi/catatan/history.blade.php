@extends('layouts.app')

@section('judul', 'PBI-15 · Riwayat Catatan')
@section('sub', 'Audit perubahan catatan perkembangan dan status tindak lanjut.')
@section('kelas-body', 'hal-daftar')
@section('aksi')
    <a class="tombol tombol-utama" href="{{ route('progress-notes.history.export', request()->query()) }}">Ekspor Riwayat</a>
    <a class="tombol tombol-halus" href="{{ route('progress-notes.index') }}">Kembali ke Catatan</a>
@endsection

@section('isi')
    <section class="panel">
        <h2 class="sub-panel">Filter Riwayat</h2>
        <form method="GET" action="{{ route('progress-notes.history') }}">
            <div class="form-grid">
                <label class="medan">Siswa
                    <select name="student_id">
                        <option value="">Semua siswa</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" @selected((string) ($filters['student_id'] ?? '') === (string) $student->id)>{{ $student->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="medan">Diubah oleh
                    <select name="changed_by">
                        <option value="">Semua pengajar</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) ($filters['changed_by'] ?? '') === (string) $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="medan">Jenis perubahan
                    <select name="action">
                        <option value="">Semua perubahan</option>
                        @foreach([
                            'created' => 'Catatan dibuat',
                            'updated' => 'Catatan diperbarui',
                            'deleted' => 'Catatan dihapus',
                            'follow_up_completed' => 'Tindak lanjut selesai',
                        ] as $action => $label)
                            <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="medan">Dari tanggal
                    <input type="date" name="tanggal_dari" value="{{ $filters['tanggal_dari'] ?? '' }}">
                </label>
                <label class="medan">Sampai tanggal
                    <input type="date" name="tanggal_sampai" value="{{ $filters['tanggal_sampai'] ?? '' }}">
                </label>
            </div>
            <div class="baris-tombol" style="margin-top:14px;">
                <button class="tombol tombol-utama" type="submit">Terapkan Filter</button>
                <a class="tombol tombol-halus" href="{{ route('progress-notes.history') }}">Reset</a>
            </div>
        </form>
    </section>

    <section class="panel panel-tabel">
        <table>
            <thead>
                <tr><th>Waktu</th><th>Siswa</th><th>Perubahan</th><th>Catatan Sebelum → Sesudah</th><th>Tindak Lanjut</th><th>Pengubah</th><th>Alasan</th></tr>
            </thead>
            <tbody>
                @forelse($history as $event)
                    @php
                        $actionLabels = [
                            'created' => 'Catatan dibuat',
                            'updated' => 'Catatan diperbarui',
                            'deleted' => 'Catatan dihapus',
                            'follow_up_completed' => 'Tindak lanjut selesai',
                        ];
                        $before = $event->before ?? [];
                        $after = $event->after ?? [];
                    @endphp
                    <tr>
                        <td>{{ $event->changed_at->format('d M Y H:i') }}</td>
                        <td>{{ $event->student_name }}</td>
                        <td>{{ $actionLabels[$event->action] ?? $event->action }}</td>
                        <td>
                            @if($before['note'] ?? false)
                                <div>{{ $before['note'] }}</div>
                                <small>↓</small>
                            @endif
                            @if($after['note'] ?? false)
                                <div>{{ $after['note'] }}</div>
                            @elseif($event->action === 'deleted')
                                <small>Catatan dihapus</small>
                            @endif
                        </td>
                        <td>
                            {{ $before['follow_up_status'] ?? '—' }} · {{ $before['follow_up_at'] ?? '—' }}
                            @if($after)
                                <br>↓<br>
                                {{ $after['follow_up_status'] ?? '—' }} · {{ $after['follow_up_at'] ?? '—' }}
                            @endif
                        </td>
                        <td>{{ $event->changed_by_name }}</td>
                        <td>{{ $event->reason_change ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada riwayat perubahan yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="paging" style="padding:0 18px;">{{ $history->links() }}</div>
    </section>
@endsection
