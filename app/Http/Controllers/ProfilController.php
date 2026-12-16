<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Profil pengguna terautentikasi: data diri, foto profil, dan kata sandi.
 * Fields pada tabel siswa/pengajar ikut disunting sesuai peran akun.
 */
class ProfilController extends Controller
{
    private const DIREKTORI = 'uploads/profil';

    private function penggunaAktif(Request $request): Pengguna
    {
        $user = $request->user();

        return $user instanceof Pengguna
            ? $user
            : Pengguna::findOrFail($user->id_pengguna);
    }

    public function edit(Request $request)
    {
        $pengguna = $this->penggunaAktif($request);

        return view('profil.index', [
            'judul' => 'Profil Saya',
            'pengguna' => $pengguna,
            'siswa' => $pengguna->siswa,
            'pengajar' => $pengguna->pengajar,
        ]);
    }

    public function update(Request $request)
    {
        $pengguna = $this->penggunaAktif($request);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:pengguna,email,' . $pengguna->id_pengguna . ',id_pengguna'],
            'foto' => ['nullable', 'image', 'max:2048', 'mimes:jpg,jpeg,png,webp,gif'],
        ], [], ['nama' => 'Nama', 'email' => 'Email', 'foto' => 'Foto profil']);

        $pengguna->nama = $data['nama'];
        $pengguna->email = $data['email'];

        if ($request->hasFile('foto')) {
            $this->simpanFoto($request, $pengguna);
        }

        $pengguna->save();

        User::where('id', $pengguna->id_pengguna)->update([
            'name' => $pengguna->nama,
            'email' => $pengguna->email,
        ]);

        $ini = match ($pengguna->peran) {
            'siswa' => $pengguna->siswa,
            'pengajar' => $pengguna->pengajar,
            default => null,
        };

        if ($ini) {
            $ini->fill($this->attributionRole($request, $ini))->save();
        }

        return redirect()->route('profil.edit')->with('sukses', 'Profil berhasil diperbarui.');
    }

    public function gantiSandi(Request $request)
    {
        $pengguna = $this->penggunaAktif($request);

        $data = $request->validate([
            'sandi_lama' => ['required', 'string'],
            'sandi_baru' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], ['sandi_lama' => 'Kata sandi lama', 'sandi_baru' => 'Kata sandi baru']);

        if (! password_verify($data['sandi_lama'], $pengguna->getAuthPassword())) {
            return redirect()->route('profil.edit')->with('gagal', 'Kata sandi lama tidak cocok.');
        }

        $hash = bcrypt($data['sandi_baru']);
        $pengguna->kata_sandi = $hash;
        $pengguna->save();

        User::where('id', $pengguna->id_pengguna)->update(['password' => $hash]);

        return redirect()->route('profil.edit')->with('sukses', 'Kata sandi berhasil diganti.');
    }

    public function hapusFoto(Request $request)
    {
        $pengguna = $this->penggunaAktif($request);

        $this->hapusBerkas($pengguna->foto_profil);
        $pengguna->foto_profil = null;
        $pengguna->save();

        return redirect()->route('profil.edit')->with('sukses', 'Foto profil dihapus.');
    }

    private function attributionRole(Request $request, $model): array
    {
        $kolom = array_keys($model->getAttributes());

        return collect(['tanggal_lahir', 'alamat', 'biografi', 'pendidikan_terakhir'])
            ->intersect($kolom)
            ->mapWithKeys(fn ($k) => [$k => $request->input($k)])
            ->map(fn ($v) => $v === '' ? null : $v)
            ->all();
    }

    private function simpanFoto(Request $request, $pengguna): void
    {
        $lama = $pengguna->foto_profil;

        $berkas = $request->file('foto');
        $nama = Str::slug($pengguna->nama) . '-' . $pengguna->id_pengguna . '.' . $berkas->getClientOriginalExtension();

        $berkas->move(public_path(self::DIREKTORI), $nama);
        $pengguna->foto_profil = $nama;

        if ($lama && $lama !== $nama) {
            $this->hapusBerkas($lama);
        }
    }

    private function hapusBerkas(?string $nama): void
    {
        if (! $nama) {
            return;
        }

        File::delete(public_path(self::DIREKTORI . '/' . $nama));
    }
}
