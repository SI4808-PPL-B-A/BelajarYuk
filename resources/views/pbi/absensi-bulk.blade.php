@extends('layouts.app')

@section('judul', 'PBI-14 · Presensi Satu Kelas')
@section('sub', 'Catat atau perbarui kehadiran seluruh anggota kelas untuk satu tanggal pertemuan.')
@section('kelas-body', 'hal-form')

@section('navigasi')
    <a class="kembali" href="{{ route('absensi.index') }}">← Kembali ke rekap presensi</a>
@endsection

@section('isi')
    <section class="panel panel-form">
        <form method="get" action="{{ route('absensi.bulk.index') }}" class="form-grid">
            <label class="medan">
                Kelas
                <select name="id_kelas" required>
                    <option value="">Pilih kelas yang Anda kelola</option>
                    @foreach($kelasOptions as $opsiKelas)
                        <option value="{{ $opsiKelas->id_kelas }}" @selected((string) request('id_kelas') === (string) $opsiKelas->id_kelas)>
                            {{ $opsiKelas->nama }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="medan">
                Tanggal pertemuan
                <input type="date" name="tanggal_pertemuan" value="{{ $tanggal }}" required>
            </label>
            <div class="form-kaki">
                <button class="tombol tombol-utama" type="submit">Muat Daftar Siswa</button>
            </div>
        </form>
    </section>

    @if($kelas)
        <section class="panel panel-tabel">
            <div class="panel-header">
                <div>
                    <h2>{{ $kelas->nama }} · {{ \Illuminate\Support\Carbon::parse($tanggal)->format('d M Y') }}</h2>
                    <p class="lesak">{{ $daftarSiswa->count() }} siswa terdaftar. Baris yang sudah disimpan akan diperbarui, bukan digandakan.</p>
                </div>
            </div>

            @if($daftarSiswa->isEmpty())
                <p class="kosong">Belum ada siswa yang terdaftar pada kelas ini.</p>
            @else
                <form method="post" action="{{ route('absensi.bulk.store') }}">
                    @csrf
                    <input type="hidden" name="id_kelas" value="{{ $kelas->id_kelas }}">
                    <input type="hidden" name="tanggal_pertemuan" value="{{ $tanggal }}">
                    @error('attendances')<p class="salah" role="alert">{{ $message }}</p>@enderror
                    <div class="panel-tabel">
                        <table>
                            <thead>
                                <tr><th>Siswa</th><th>Status Kehadiran</th><th>Keterangan</th></tr>
                            </thead>
                            <tbody>
                                @foreach($daftarSiswa as $indeks => $siswa)
                                    <tr>
                                        <td>
                                            {{ $siswa['nama'] }}
                                            <input type="hidden" name="attendances[{{ $indeks }}][id_siswa]" value="{{ $siswa['id_siswa'] }}">
                                        </td>
                                        <td>
                                            <select name="attendances[{{ $indeks }}][status]" required aria-label="Status {{ $siswa['nama'] }}">
                                                <option value="" @selected(old("attendances.{$indeks}.status", $siswa['status']) === '')>Pilih status</option>
                                                @foreach(['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'] as $status => $label)
                                                    <option value="{{ $status }}" @selected(old("attendances.{$indeks}.status", $siswa['status']) === $status)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            @error("attendances.{$indeks}.status")<small class="salah">{{ $message }}</small>@enderror
                                        </td>
                                        <td>
                                            <input type="text" name="attendances[{{ $indeks }}][keterangan]" value="{{ old("attendances.{$indeks}.keterangan", $siswa['keterangan']) }}" maxlength="255" aria-label="Keterangan {{ $siswa['nama'] }}">
                                            @error("attendances.{$indeks}.keterangan")<small class="salah">{{ $message }}</small>@enderror
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="form-kaki">
                        <button class="tombol tombol-utama" type="submit">Simpan Presensi Kelas</button>
                    </div>
                </form>
            @endif
        </section>
    @endif
@endsection
