<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencatatan Kehadiran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <h2 class="mb-4">Modul Pencatatan Kehadiran (PBI-14)</h2>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <h4>Tanggal Hari Ini: {{ date('d M Y') }}</h4>
            
            @php
                $hasClockIn = $todayAttendance && $todayAttendance->clock_in;
                $hasClockOut = $todayAttendance && $todayAttendance->clock_out;
            @endphp

            @if(!$hasClockIn)
                <form action="{{ route('attendance.clock-in') }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-lg">Check-In (Masuk)</button>
                </form>
            @elseif($hasClockIn && !$hasClockOut)
                <p class="mt-3">Check-In tercatat pada: <strong>{{ $todayAttendance->clock_in }}</strong></p>
                <form action="{{ route('attendance.clock-out') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-lg">Check-Out (Keluar)</button>
                </form>
            @else
                <div class="alert alert-success mt-3 mb-0">
                    Absensi hari ini sudah lengkap! Masuk: {{ $todayAttendance->clock_in }} | Keluar: {{ $todayAttendance->clock_out }}
                </div>
            @endif
        </div>
    </div>

    <h3>Riwayat Kehadiran</h3>
    <div class="table-responsive bg-white rounded shadow-sm p-3">
        <table class="table table-bordered">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Jam Masuk</th>
                    <th>Jam Keluar</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($history as $item)
                <tr>
                    <td>{{ $item->date }}</td>
                    <td>{{ $item->clock_in ?? '-' }}</td>
                    <td>{{ $item->clock_out ?? '-' }}</td>
                    <td><span class="badge bg-success">{{ $item->status }}</span></td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center">Belum ada riwayat kehadiran.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">
        {{ $history->links() }}
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>