@extends('layouts.guest', ['judulHalaman' => 'Daftar Akun Baru'])

@section('isi')
<div class="masuk-kemasan">
    <section class="masuk-merek">
        <div class="masuk-merek-dalam">
            <span class="logo-plate">
                <img src="{{ asset('logo-belajaryuk.png') }}" alt="Logo BelajarYuk">
                <span class="logo-plate-teks"><b>Belajar</b><i>Yuk</i></span>
            </span>
            <h1>Mulai Belajar di BelajarYuk</h1>
            <p>Buat akun siswa dalam hitungan detik untuk mengakses materi belajar, memantau tugas,
                mengecek presensi kehadiran, dan berdiskusi bersama pengajar di forum kelas.</p>

            <ul class="masuk-peran">
                <li>
                    <span class="titik"></span>
                    <div><strong>Materi Terstruktur</strong><small>Bab, topik, modul PDF, video, dan ringkasan sesuai kelas Anda.</small></div>
                </li>
                <li>
                    <span class="titik"></span>
                    <div><strong>Tugas &amp; Presensi</strong><small>Pantau jadwal tugas aktif dan rekap kehadiran setiap pertemuan.</small></div>
                </li>
                <li>
                    <span class="titik"></span>
                    <div><strong>Forum Diskusi &amp; Pengumuman</strong><small>Tanya jawab materi di forum publik kelas dan terima info resmi terbaru.</small></div>
                </li>
            </ul>
        </div>
    </section>

    <section class="masuk-form">
        <div class="masuk-kotak">
            <span class="chip chip-sorot" style="margin-bottom:10px;">Peran Akun: Siswa</span>
            <h2>Daftar Akun Baru</h2>
            <p class="lesak">Lengkapi data diri Anda untuk mulai menggunakan BelajarYuk.</p>

            @if($errors->any())
                <div class="pesan pesan-gagal">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('register') }}" novalidate>
                @csrf

                <label class="medan">
                    <span>Nama Lengkap</span>
                    <input id="name" name="name" type="text" value="{{ old('name') }}"
                           placeholder="Contoh: Budi Pratama" required autofocus>
                    @error('name')<em class="salah">{{ $message }}</em>@enderror
                </label>

                <label class="medan">
                    <span>Alamat Email</span>
                    <input id="email" name="email" type="email" value="{{ old('email') }}"
                           placeholder="nama@email.com" required>
                    @error('email')<em class="salah">{{ $message }}</em>@enderror
                </label>

                <label class="medan">
                    <span>Kata Sandi</span>
                    <input id="password" name="password" type="password"
                           placeholder="Minimal 6 karakter" required>
                    @error('password')<em class="salah">{{ $message }}</em>@enderror
                </label>

                <label class="medan">
                    <span>Konfirmasi Kata Sandi</span>
                    <input id="password_confirmation" name="password_confirmation" type="password"
                           placeholder="Ketik ulang kata sandi" required>
                </label>

                <button class="tombol tombol-utama tombol-lebar" type="submit">Daftar Akun Sekarang</button>
            </form>

            <p class="kecil" style="text-align:center; margin-top:16px;">
                Sudah punya akun?
                <a href="{{ route('login') }}" style="color:var(--navy); font-weight:700; text-decoration:underline;">Masuk di sini</a>
            </p>
        </div>
    </section>
</div>
@endsection
