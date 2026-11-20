@extends('layouts.app')

@php
    $inisial = Str::of($pengguna->nama)->substr(0, 1)->upper();
@endphp

@section('judul', 'Profil Saya')
@section('kelas-body', 'hal-profil')

@section('isi')
<div class="profil-grid">
    <aside class="panel profil-kartu">
        <div class="profil-photo">
            @if($pengguna->foto_profil)
                <img class="avatar avatar-besar" src="{{ asset('uploads/profil/' . $pengguna->foto_profil) }}" alt="Foto {{ $pengguna->nama }}">
            @else
                <span class="avatar avatar-besar avatar-inisial">{{ $inisial }}</span>
            @endif
        </div>
        <h3>{{ $pengguna->nama }}</h3>
        <p class="lesak">{{ $pengguna->email }}</p>
        <span class="peran-chip">{{ ['admin' => 'Admin', 'pengajar' => 'Pengajar', 'siswa' => 'Siswa'][$pengguna->peran] }}</span>

        <ul class="profil-meta">
            @if($siswa)
                <li><span>NIS</span><b>{{ $siswa->nis }}</b></li>
                <li><span>Jenjang</span><b>{{ $siswa->jenjang->nama ?? '—' }}</b></li>
            @elseif($pengajar)
                <li><span>NIDN</span><b>{{ $pengajar->nidn }}</b></li>
                <li><span>Kelas diampu</span><b>{{ $pengajar->kelas()->count() }}</b></li>
            @else
                <li><span>Wewenang</span><b>Data induk</b></li>
            @endif
            <li><span>Bergabung sejak</span><b>{{ $pengguna->dibuat_pada ? \Carbon\Carbon::parse($pengguna->dibuat_pada)->translatedFormat('d M Y') : '—' }}</b></li>
        </ul>

        @if($pengguna->foto_profil)
            <form method="post" action="{{ route('profil.foto.hapus') }}"
                  data-konfirmasi="Hapus foto profil Anda?">
                @csrf @method('DELETE')
                <button class="tombol tombol-halus tombol-lebar" type="submit">Hapus foto</button>
            </form>
        @endif
    </aside>

    <div class="profil-kanan">
        <form class="panel panel-form" method="post" action="{{ route('profil.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-kepala">
                <h3>Data diri</h3>
                <p class="lesak">Nama dan email dipakai pada seluruh modul. Foto profil tampil pada bilah atas
                    layar dan halaman profil ini.</p>
            </div>

            <div class="form-grid">
                <div class="medan">
                    <label for="nama">Nama <b class="wajib">*</b></label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $pengguna->nama) }}">
                    @error('nama')<em class="salah">{{ $message }}</em>@enderror
                </div>
                <div class="medan">
                    <label for="email">Email <b class="wajib">*</b></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $pengguna->email) }}">
                    @error('email')<em class="salah">{{ $message }}</em>@enderror
                </div>
                <div class="medan">
                    <label for="foto">Foto profil</label>
                    <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp,image/gif">
                    <small class="lesak">JPG, PNG, WEBP, atau GIF maksimal 2 MB.</small>
                    @error('foto')<em class="salah">{{ $message }}</em>@enderror
                </div>

                @if($siswa)
                    <div class="medan">
                        <label for="tanggal_lahir">Tanggal lahir</label>
                        <input type="date" id="tanggal_lahir" name="tanggal_lahir"
                               value="{{ old('tanggal_lahir', $siswa->tanggal_lahir) }}">
                    </div>
                    <div class="medan medan-textarea">
                        <label for="alamat">Alamat</label>
                        <textarea id="alamat" name="alamat" rows="3">{{ old('alamat', $siswa->alamat) }}</textarea>
                    </div>
                @elseif($pengajar)
                    <div class="medan">
                        <label for="pendidikan_terakhir">Pendidikan terakhir</label>
                        <input type="text" id="pendidikan_terakhir" name="pendidikan_terakhir"
                               value="{{ old('pendidikan_terakhir', $pengajar->pendidikan_terakhir) }}">
                    </div>
                    <div class="medan medan-textarea">
                        <label for="biografi">Biografi</label>
                        <textarea id="biografi" name="biografi" rows="4">{{ old('biografi', $pengajar->biografi) }}</textarea>
                    </div>
                @endif
            </div>

            <div class="form-kaki">
                <button class="tombol tombol-utama" type="submit">Simpan profil</button>
                <a class="tombol tombol-halus" href="{{ route('beranda') }}">Kembali ke beranda</a>
            </div>
        </form>

        <form class="panel panel-form" method="post" action="{{ route('profil.sandi') }}">
            @csrf
            @method('PUT')

            <div class="form-kepala">
                <h3>Kata sandi</h3>
                <p class="lesak">Gunakan minimal delapan karakter. Sesi Anda tetap aktif setelah sandi diganti.</p>
            </div>

            <div class="form-grid">
                <div class="medan">
                    <label for="sandi_lama">Kata sandi lama <b class="wajib">*</b></label>
                    <input type="password" id="sandi_lama" name="sandi_lama" autocomplete="current-password">
                    @error('sandi_lama')<em class="salah">{{ $message }}</em>@enderror
                </div>
                <div class="medan">
                    <label for="sandi_baru">Kata sandi baru <b class="wajib">*</b></label>
                    <input type="password" id="sandi_baru" name="sandi_baru" autocomplete="new-password">
                    @error('sandi_baru')<em class="salah">{{ $message }}</em>@enderror
                </div>
                <div class="medan">
                    <label for="sandi_baru_confirmation">Konfirmasi kata sandi baru <b class="wajib">*</b></label>
                    <input type="password" id="sandi_baru_confirmation" name="sandi_baru_confirmation"
                           autocomplete="new-password">
                </div>
            </div>

            <div class="form-kaki">
                <button class="tombol tombol-utama" type="submit">Ganti kata sandi</button>
            </div>
        </form>
    </div>
</div>
@endsection
