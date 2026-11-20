<?php

namespace App\Http\Controllers;

use App\Models\JenjangPendidikan;
use App\Models\KeahlianPengajar;
use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(): View
    {
        $siswaList = Siswa::with(['pengguna', 'jenjang'])->get();
        $pengajarList = Pengajar::with(['pengguna', 'keahlian'])->get();
        $keahlianList = KeahlianPengajar::with('pengajar.pengguna')->get();
        $jenjangList = JenjangPendidikan::orderBy('urutan')->get();

        return view('admin.pengguna.index', compact(
            'siswaList',
            'pengajarList',
            'keahlianList',
            'jenjangList'
        ));
    }

    public function storeSiswa(Request $request)
    {
        $validated = $request->validate([
            'nama'          => ['required', 'string', 'max:150'],
            'email'         => ['required', 'email', 'max:150', 'unique:users,email'],
            'password'      => ['required', 'string', 'min:6'],
            'nis'           => ['required', 'string', 'max:20', 'unique:siswa,nis'],
            'id_jenjang'    => ['nullable', 'exists:jenjang_pendidikan,id_jenjang'],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat'        => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated) {
            // Create user
            $user = User::create([
                'name'     => $validated['nama'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role'     => 'siswa',
            ]);

            // Sync with pengguna table
            $pengguna = Pengguna::create([
                'nama'       => $validated['nama'],
                'email'      => $validated['email'],
                'kata_sandi' => Hash::make($validated['password']),
                'peran'      => 'siswa',
            ]);

            // Create Siswa profile
            Siswa::create([
                'id_pengguna'   => $pengguna->id_pengguna,
                'nis'           => $validated['nis'],
                'id_jenjang'    => $validated['id_jenjang'] ?? null,
                'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                'alamat'        => $validated['alamat'] ?? null,
            ]);
        });

        return redirect()->route('admin.pengguna.index')->with('success', 'Data siswa (PBI-01) berhasil ditambahkan.');
    }

    public function storePengajar(Request $request)
    {
        $validated = $request->validate([
            'nama'                => ['required', 'string', 'max:150'],
            'email'               => ['required', 'email', 'max:150', 'unique:users,email'],
            'password'            => ['required', 'string', 'min:6'],
            'nidn'                => ['required', 'string', 'max:20', 'unique:pengajar,nidn'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:100'],
            'biografi'            => ['nullable', 'string', 'max:500'],
            'keahlian_ids'        => ['nullable', 'array'],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name'     => $validated['nama'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role'     => 'pengajar',
            ]);

            $pengguna = Pengguna::create([
                'nama'       => $validated['nama'],
                'email'      => $validated['email'],
                'kata_sandi' => Hash::make($validated['password']),
                'peran'      => 'pengajar',
            ]);

            $pengajar = Pengajar::create([
                'id_pengguna'         => $pengguna->id_pengguna,
                'nidn'                => $validated['nidn'],
                'biografi'            => $validated['biografi'] ?? null,
                'pendidikan_terakhir' => $validated['pendidikan_terakhir'] ?? null,
            ]);

            if (!empty($validated['keahlian_ids'])) {
                $pengajar->keahlian()->sync($validated['keahlian_ids']);
            }
        });

        return redirect()->route('admin.pengguna.index')->with('success', 'Profil pengajar (PBI-02) berhasil ditambahkan.');
    }

    public function storeKeahlian(Request $request)
    {
        $validated = $request->validate([
            'kode'        => ['required', 'string', 'min:3', 'max:20', 'unique:keahlian_pengajar,kode'],
            'nama_bidang' => ['required', 'string', 'max:150'],
            'deskripsi'   => ['nullable', 'string', 'max:500'],
        ]);

        KeahlianPengajar::create($validated);

        return redirect()->route('admin.pengguna.index')->with('success', 'Bidang keahlian pengajar (PBI-03) berhasil ditambahkan.');
    }

    public function destroySiswa($id)
    {
        $siswa = Siswa::findOrFail($id);
        $idPengguna = $siswa->id_pengguna;
        $siswa->delete();

        if ($idPengguna) {
            $pengguna = Pengguna::find($idPengguna);
            if ($pengguna) {
                User::where('email', $pengguna->email)->delete();
                $pengguna->delete();
            }
        }

        return redirect()->route('admin.pengguna.index')->with('success', 'Data siswa berhasil dihapus.');
    }

    public function destroyPengajar($id)
    {
        $pengajar = Pengajar::findOrFail($id);
        $idPengguna = $pengajar->id_pengguna;
        $pengajar->keahlian()->detach();
        $pengajar->delete();

        if ($idPengguna) {
            $pengguna = Pengguna::find($idPengguna);
            if ($pengguna) {
                User::where('email', $pengguna->email)->delete();
                $pengguna->delete();
            }
        }

        return redirect()->route('admin.pengguna.index')->with('success', 'Data pengajar berhasil dihapus.');
    }

    public function destroyKeahlian($id)
    {
        $keahlian = KeahlianPengajar::findOrFail($id);
        $keahlian->pengajar()->detach();
        $keahlian->delete();

        return redirect()->route('admin.pengguna.index')->with('success', 'Bidang keahlian berhasil dihapus.');
    }
}
