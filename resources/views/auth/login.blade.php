@extends('layouts.guest')

@section('isi')
<div class="masuk-kemasan">
    <section class="masuk-merek">
        <div class="masuk-merek-dalam">
            <span class="logo-plate"><img src="{{ asset('logo-belajaryuk.png') }}" alt="Logo BelajarYuk"></span>
            <h1>Platform Pembelajaran Terpadu</h1>
            <p>BelajarYuk mengelola data induk akademik, konten pembelajaran, penugasan,
                penilaian, interaksi, dan informasi publik dalam satu aplikasi web
                berbasis Laravel dengan pola monolithic MVC.</p>

            <ul class="masuk-peran">
                <li>
                    <span class="titik peran-admin"></span>
                    <div><strong>Admin</strong><small>Data induk, pengguna, keahlian pengajar, pengumuman, moderasi.</small></div>
                </li>
                <li>
                    <span class="titik peran-pengajar"></span>
                    <div><strong>Pengajar</strong><small>Kelas, materi, bank soal, tugas, kuis, nilai, kehadiran, bimbingan.</small></div>
                </li>
                <li>
                    <span class="titik peran-siswa"></span>
                    <div><strong>Siswa</strong><small>Materi, pengumpulan tugas, kuis, forum, percakapan pribadi, testimoni.</small></div>
                </li>
            </ul>
        </div>
    </section>

    <section class="masuk-form">
        <div class="masuk-kotak">
            <h2>Masuk ke akun Anda</h2>
            <p class="lesak">Setelah masuk, tampilan antarmuka menyesuaikan peran akun sehingga
                menu, data, dan hak CRUD yang tersedia berbeda untuk Admin, Pengajar, dan Siswa.</p>

            @if(session('gagal'))
                <div class="pesan pesan-gagal">{{ session('gagal') }}</div>
            @endif
            @if(session('sukses'))
                <div class="pesan pesan-ok">{{ session('sukses') }}</div>
            @endif

            <form method="post" action="{{ route('login.proses') }}" novalidate>
                @csrf
                <label class="medan">
                    <span>Email</span>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="nama@belajaryuk.test">
                    @error('email')<em class="salah">{{ $message }}</em>@enderror
                </label>

                <label class="medan">
                    <span>Kata sandi</span>
                    <input type="password" name="kata_sandi" required placeholder="••••••••">
                    @error('kata_sandi')<em class="salah">{{ $message }}</em>@enderror
                </label>

                <p class="catatan-sesi">Sesi berlaku selama 120 menit tanpa aktivitas, lalu diakhiri
                    otomatis saat Anda menekan Keluar.</p>

                <button class="tombol tombol-utama tombol-lebar" type="submit">Masuk</button>
            </form>

            <div class="akun-demo">
                <h3>Akun demo <span>(kata sandi: password)</span></h3>
                <table>
                    <tbody>
                    @foreach([
                        ['Admin', 'admin@belajaryuk.test', 'admin'],
                        ['Pengajar', 'sari@belajaryuk.test', 'pengajar'],
                        ['Siswa', 'nadia@belajaryuk.test', 'siswa'],
                    ] as [$label, $surel, $kelas])
                        <tr>
                            <td><span class="peran-chip peran-{{ $kelas }}">{{ $label }}</span></td>
                            <td><code>{{ $surel }}</code></td>
                            <td>
                                <form method="post" action="{{ route('login.proses') }}">
                                    @csrf
                                    <input type="hidden" name="email" value="{{ $surel }}">
                                    <input type="hidden" name="kata_sandi" value="password">
                                    <button class="tombol tombol-halus" type="submit">Masuk</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection
