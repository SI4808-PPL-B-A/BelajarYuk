@extends('layouts.guest', ['judulHalaman' => 'Masuk'])

@section('isi')
@php $isPortalLogin = request()->is('masuk'); @endphp
<div class="masuk-kemasan">
    <section class="masuk-merek">
        <div class="masuk-merek-dalam">
            <span class="logo-plate">
                <img src="{{ asset('logo-belajaryuk.png') }}" alt="Logo BelajarYuk">
                <span class="logo-plate-teks"><b>Belajar</b><i>Yuk</i></span>
            </span>
            <h1>Platform Pembelajaran Terpadu</h1>
            <p>BelajarYuk menyatukan data induk akademik, materi belajar, bab &amp; topik, penugasan,
                presensi kehadiran, forum diskusi publik, serta pengumuman dalam satu portal terpadu.</p>

            <ul class="masuk-peran">
                <li>
                    <span class="titik"></span>
                    <div><strong>Admin</strong><small>Kelola data siswa, profil pengajar, jenjang, mata pelajaran, kelas, dan pengumuman.</small></div>
                </li>
                <li>
                    <span class="titik"></span>
                    <div><strong>Pengajar</strong><small>Kelola kelas, materi belajar, bab &amp; topik, tugas, presensi kehadiran, dan forum diskusi.</small></div>
                </li>
                <li>
                    <span class="titik"></span>
                    <div><strong>Siswa</strong><small>Akses materi belajar, pantau tugas, cek presensi, ikuti forum diskusi kelas, dan baca pengumuman.</small></div>
                </li>
            </ul>
        </div>
    </section>

    <section class="masuk-form">
        <div class="masuk-kotak">
            <h2>Masuk ke BelajarYuk</h2>
            <p class="lesak">Gunakan akun terdaftar atau masuk langsung dengan Google.</p>

            @if(session('gagal'))
                <div class="pesan pesan-gagal">{{ session('gagal') }}</div>
            @endif
            @if(session('sukses') || session('status'))
                <div class="pesan pesan-ok">{{ session('sukses') ?? session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="pesan pesan-gagal">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ $isPortalLogin ? route('login.proses') : route('login') }}" novalidate>
                @csrf
                <label class="medan">
                    <span>Email</span>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           autocomplete="username" placeholder="nama@email.com">
                    @error('email')<em class="salah">{{ $message }}</em>@enderror
                </label>

                <label class="medan">
                    <span>Kata sandi</span>
                    <input id="password" type="password" name="{{ $isPortalLogin ? 'kata_sandi' : 'password' }}"
                           required autocomplete="current-password" placeholder="Masukkan kata sandi">
                    @error('password')<em class="salah">{{ $message }}</em>@enderror
                    @error('kata_sandi')<em class="salah">{{ $message }}</em>@enderror
                </label>

                <label class="centang">
                    <input type="checkbox" name="{{ $isPortalLogin ? 'ingat' : 'remember' }}" value="1">
                    Ingat saya di perangkat ini
                </label>

                <button class="tombol tombol-utama tombol-lebar" type="submit">Masuk</button>
            </form>

            <div class="auth-divider">atau</div>

            <a href="{{ route('google.redirect') }}" class="google-btn">
                <svg class="google-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.52 12.27c0-.85-.08-1.68-.22-2.47H12v4.67h6.46a5.52 5.52 0 0 1-2.4 3.62v3.01h3.88c2.27-2.09 3.58-5.17 3.58-8.83z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.96-1.07 7.95-2.9l-3.88-3.01c-1.08.72-2.45 1.15-4.07 1.15-3.13 0-5.78-2.11-6.73-4.96H1.27v3.11A12 12 0 0 0 12 24z"/>
                    <path fill="#FBBC05" d="M5.27 14.28A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.37-2.28V6.61H1.27A12 12 0 0 0 0 12c0 1.94.46 3.77 1.27 5.39l4-3.11z"/>
                    <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.59 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.27 6.61l4 3.11C6.22 6.86 8.87 4.75 12 4.75z"/>
                </svg>
                Masuk dengan Google
            </a>

            <p class="kecil" style="text-align:center; margin-top:16px;">
                Belum punya akun?
                <a href="{{ route('register') }}" style="color:var(--navy); font-weight:700; text-decoration:underline;">Daftar Akun Baru</a>
            </p>

            <div class="akun-demo">
                <h3>Akun demo <span>(sandi: password)</span></h3>
                <table>
                    <tbody>
                    @foreach([
                        ['Admin', 'admin@belajaryuk.com'],
                        ['Pengajar', 'pengajar@belajaryuk.com'],
                        ['Siswa', 'siswa@belajaryuk.com'],
                    ] as [$label, $surel])
                        <tr>
                            <td><span class="peran-chip">{{ $label }}</span></td>
                            <td><code>{{ $surel }}</code></td>
                            <td>
                                <form method="post" action="{{ route('login.proses') }}" style="margin:0;">
                                    @csrf
                                    <input type="hidden" name="email" value="{{ $surel }}">
                                    <input type="hidden" name="kata_sandi" value="password">
                                    <button class="tombol tombol-halus tombol-kecil" type="submit">Masuk</button>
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
