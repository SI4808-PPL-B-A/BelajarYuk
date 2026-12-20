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
                <button class="tombol tombol-utama" type="submit">Tampilkan Sesi</button>
            </div>
        </form>
    </section>

    @if($kelas)
        <section class="panel panel-tabel">
            <div class="panel-header">
                <div>
                    <h2>Sesi pertemuan</h2>
                    <p class="lesak">{{ $kelas->nama }} · {{ \Illuminate\Support\Carbon::parse($tanggal)->format('d M Y') }}</p>
                </div>
            </div>

            @if($sessions->isEmpty())
                <p class="kosong">Belum ada sesi pada tanggal ini. Buat sesi terlebih dahulu.</p>
            @else
                <form method="get" action="{{ route('absensi.bulk.index') }}" class="form-grid">
                    <input type="hidden" name="id_kelas" value="{{ $kelas->id_kelas }}">
                    <input type="hidden" name="tanggal_pertemuan" value="{{ $tanggal }}">
                    <label class="medan">
                        Pilih sesi
                        <select name="id_sesi" required>
                            <option value="">Pilih sesi pertemuan</option>
                            @foreach($sessions as $opsiSesi)
                                <option value="{{ $opsiSesi->id_sesi }}" @selected((string) request('id_sesi') === (string) $opsiSesi->id_sesi)>
                                    {{ $opsiSesi->nama }}
                                    @if($opsiSesi->jam_mulai)
                                        · {{ substr($opsiSesi->jam_mulai, 0, 5) }}{{ $opsiSesi->jam_selesai ? '–'.substr($opsiSesi->jam_selesai, 0, 5) : '' }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <div class="form-kaki">
                        <button class="tombol tombol-utama" type="submit">Muat Lembar Sesi</button>
                    </div>
                </form>
            @endif
            @error('id_sesi')<p class="salah" role="alert">{{ $message }}</p>@enderror
        </section>

        <section class="panel panel-form">
            <h2 class="sub-panel">Buat sesi pertemuan</h2>
            <p class="lesak">Satu kelas dapat memiliki beberapa sesi pada tanggal yang sama. Nama sesi harus berbeda.</p>
            <form method="post" action="{{ route('absensi.sessions.store') }}" class="form-grid">
                @csrf
                <input type="hidden" name="id_kelas" value="{{ $kelas->id_kelas }}">
                <input type="hidden" name="tanggal_pertemuan" value="{{ $tanggal }}">
                <label class="medan">
                    Nama sesi / topik
                    <input name="nama" maxlength="120" value="{{ old('nama') }}" required>
                    @error('nama')<small class="salah">{{ $message }}</small>@enderror
                </label>
                <label class="medan">
                    Jam mulai (opsional)
                    <input type="time" name="jam_mulai" value="{{ old('jam_mulai') }}">
                    @error('jam_mulai')<small class="salah">{{ $message }}</small>@enderror
                </label>
                <label class="medan">
                    Jam selesai (opsional)
                    <input type="time" name="jam_selesai" value="{{ old('jam_selesai') }}">
                    @error('jam_selesai')<small class="salah">{{ $message }}</small>@enderror
                </label>
                <div class="form-kaki">
                    <button class="tombol tombol-utama" type="submit">Buat Sesi</button>
                </div>
            </form>
        </section>
    @endif

    @if($session)
        <section class="panel panel-tabel">
            <div class="panel-header">
                <div>
                    <h2>{{ $kelas->nama }} · {{ $session->nama }}</h2>
                    <p class="lesak">
                        {{ $session->tanggal_pertemuan->format('d M Y') }}
                        @if($session->jam_mulai)
                            · {{ substr($session->jam_mulai, 0, 5) }}{{ $session->jam_selesai ? '–'.substr($session->jam_selesai, 0, 5) : '' }}
                        @endif
                        · {{ $daftarSiswa->count() }} siswa
                    </p>
                </div>
            </div>

            @if($daftarSiswa->isEmpty())
                <p class="kosong">Belum ada siswa yang terdaftar pada kelas ini.</p>
            @else
                <form method="post" action="{{ route('absensi.bulk.store') }}">
                    @csrf
                    <input type="hidden" name="id_kelas" value="{{ $kelas->id_kelas }}">
                    <input type="hidden" name="tanggal_pertemuan" value="{{ $tanggal }}">
                    <input type="hidden" name="id_sesi" value="{{ $session->id_sesi }}">
                    @error('attendances')<p class="salah" role="alert">{{ $message }}</p>@enderror
                    @error('id_sesi')<p class="salah" role="alert">{{ $message }}</p>@enderror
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
