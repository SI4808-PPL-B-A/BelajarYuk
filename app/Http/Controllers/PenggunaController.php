<?php

namespace App\Http\Controllers;

use App\Models\LogAudit;

use App\Models\JenjangPendidikan;
use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\Siswa;
use App\Models\User;
use App\Services\PengajarProfilService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(): View
    {
        $siswaList = Siswa::with(['pengguna', 'jenjang'])->get();
        $pengajarList = Pengajar::with('pengguna')->get();
        $jenjangList = JenjangPendidikan::orderBy('urutan')->get();

        return view('admin.pengguna.index', compact(
            'siswaList',
            'pengajarList',
            'jenjangList'
        ));
    }

    public function showSiswa($id): View
    {
        $siswa = Siswa::with(['pengguna', 'jenjang'])
            ->findOrFail($id);

        $jenjangList = JenjangPendidikan::orderBy('urutan')->get();

        return view('admin.pengguna.show-siswa', compact(
            'siswa',
            'jenjangList'
        ));
    }

    public function storeSiswa(Request $request)
    {
        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:150',
            ],
            'email' => [
                'required',
                'email',
                'max:150',
                'unique:users,email',
                'unique:pengguna,email',
            ],
            'password' => [
                'required',
                'string',
                'min:6',
            ],
            'nis' => [
                'required',
                'digits:10',
                'unique:siswa,nis',
            ],
            'id_jenjang' => [
                'nullable',
                'exists:jenjang_pendidikan,id_jenjang',
            ],
            'tanggal_lahir' => [
                'nullable',
                'date',
            ],
            'alamat' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name'     => $validated['nama'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role'     => 'siswa',
            ]);

            Siswa::updateOrCreate(
                ['id_pengguna' => $user->id],
                [
                    'nis'           => $validated['nis'],
                    'id_jenjang'    => $validated['id_jenjang'] ?? null,
                    'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                    'alamat'        => $validated['alamat'] ?? null,
                ]
            );
        });

        return redirect()->route('admin.pengguna.index')
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function updateSiswa(Request $request, $id)
    {
        $siswa = Siswa::with('pengguna')->findOrFail($id);
        $pengguna = $siswa->pengguna;

        abort_unless($pengguna, 404);

        $user = User::where('email', $pengguna->email)
            ->where('role', 'siswa')
            ->firstOrFail();

        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:150',
            ],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')
                    ->ignore($user->id),
                Rule::unique('pengguna', 'email')
                    ->ignore($pengguna->id_pengguna, 'id_pengguna'),
            ],
            'nis' => [
                'required',
                'digits:10',
                Rule::unique('siswa', 'nis')
                    ->ignore($siswa->id_siswa, 'id_siswa'),
            ],
            'id_jenjang' => [
                'nullable',
                'exists:jenjang_pendidikan,id_jenjang',
            ],
            'tanggal_lahir' => [
                'nullable',
                'date',
            ],
            'alamat' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        DB::transaction(function () use (
            $validated,
            $siswa,
            $pengguna,
            $user
        ) {
            $user->update([
                'name'  => $validated['nama'],
                'email' => $validated['email'],
            ]);

            $pengguna->update([
                'nama'  => $validated['nama'],
                'email' => $validated['email'],
            ]);

            $siswa->update([
                'nis'           => $validated['nis'],
                'id_jenjang'    => $validated['id_jenjang'] ?? null,
                'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
                'alamat'        => $validated['alamat'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.pengguna.siswa.show', $siswa->id_siswa)
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function patchSiswa(Request $request, $id)
    {
        $siswa = Siswa::with('pengguna')->findOrFail($id);
        $pengguna = $siswa->pengguna;

        abort_unless($pengguna, 404);

        $user = User::where('email', $pengguna->email)
            ->where('role', 'siswa')
            ->firstOrFail();

        $validated = $request->validate([
            'nama' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')
                    ->ignore($user->id),
                Rule::unique('pengguna', 'email')
                    ->ignore($pengguna->id_pengguna, 'id_pengguna'),
            ],
            'nis' => [
                'sometimes',
                'required',
                'digits:10',
                Rule::unique('siswa', 'nis')
                    ->ignore($siswa->id_siswa, 'id_siswa'),
            ],
            'id_jenjang' => [
                'sometimes',
                'nullable',
                'exists:jenjang_pendidikan,id_jenjang',
            ],
            'tanggal_lahir' => [
                'sometimes',
                'nullable',
                'date',
            ],
            'alamat' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        if (empty($validated)) {
            return back()->withErrors([
                'data' => 'Minimal satu kolom harus diperbarui.',
            ]);
        }

        DB::transaction(function () use (
            $validated,
            $siswa,
            $pengguna,
            $user
        ) {
            $userData = [];
            $penggunaData = [];
            $siswaData = [];

            if (array_key_exists('nama', $validated)) {
                $userData['name'] = $validated['nama'];
                $penggunaData['nama'] = $validated['nama'];
            }

            if (array_key_exists('email', $validated)) {
                $userData['email'] = $validated['email'];
                $penggunaData['email'] = $validated['email'];
            }

            foreach ([
                'nis',
                'id_jenjang',
                'tanggal_lahir',
                'alamat',
            ] as $field) {
                if (array_key_exists($field, $validated)) {
                    $siswaData[$field] = $validated[$field];
                }
            }

            if (!empty($userData)) {
                $user->update($userData);
            }

            if (!empty($penggunaData)) {
                $pengguna->update($penggunaData);
            }

            if (!empty($siswaData)) {
                $siswa->update($siswaData);
            }
        });

        return redirect()
            ->route('admin.pengguna.siswa.show', $siswa->id_siswa)
            ->with('success', 'Sebagian data siswa berhasil diperbarui.');
    }

    public function storePengajar(Request $request)
    {
        $validated = $request->validate([
            'nama'                => ['required', 'string', 'max:150'],
            'email'               => ['required', 'email', 'max:150', 'unique:users,email'],
            'password'            => ['required', 'string', 'min:6'],
            'nidn'                => ['required', 'digits:12', 'unique:pengajar,nidn'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:100'],
            'biografi'            => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name'     => $validated['nama'],
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role'     => 'pengajar',
            ]);

            Pengajar::updateOrCreate(
                ['id_pengguna' => $user->id],
                [
                    'nidn'                => $validated['nidn'],
                    'biografi'            => $validated['biografi'] ?? null,
                    'pendidikan_terakhir' => $validated['pendidikan_terakhir'] ?? null,
                ]
            );
        });

        return redirect()->route('admin.pengguna.index')
            ->with('success', 'Profil pengajar berhasil ditambahkan.');
    }

    public function destroySiswa($id)
    {
        $siswa = Siswa::with('pengguna')->findOrFail($id);
        $pengguna = $siswa->pengguna;

        abort_unless($pengguna, 404);
        abort_unless($pengguna->peran === 'siswa', 403);

        DB::transaction(function () use ($siswa, $pengguna) {
            $siswa->delete();

            User::where('email', $pengguna->email)
                ->where('role', 'siswa')
                ->delete();

            $pengguna->delete();
        });

        return redirect()->route('admin.pengguna.index')
            ->with('success', 'Data siswa berhasil dihapus.');
    }

    public function destroyPengajar($id)
    {
        $pengajar = Pengajar::findOrFail($id);

        // BA-11: Mencegah penghapusan pengajar dengan kelas aktif
        $memilikiKelasAktif = DB::table('kelas')
            ->where('id_pengajar', $pengajar->id_pengajar)
            ->where('status_aktif', true)
            ->exists();

        if ($memilikiKelasAktif) {
            return redirect()->route('admin.pengguna.index')
                ->with('error', 'Penghapusan ditolak. Pengajar masih mengelola kelas aktif.');
        }

        // Melindungi riwayat kelas nonaktif
        $memilikiRiwayatKelas = DB::table('kelas')
            ->where('id_pengajar', $pengajar->id_pengajar)
            ->exists();

        if ($memilikiRiwayatKelas) {
            return redirect()->route('admin.pengguna.index')
                ->with('error', 'Penghapusan ditolak. Pengajar masih memiliki riwayat kelas.');
        }

        // Menghapus profil dan akun dalam satu transaksi
        DB::transaction(function () use ($pengajar) {
            $idPengguna = $pengajar->id_pengguna;

            $pengajar->delete();

            if ($idPengguna) {
                $pengguna = Pengguna::find($idPengguna);

                if ($pengguna) {
                    User::where('email', $pengguna->email)->delete();
                    $pengguna->delete();
                }
            }
        });

        return redirect()->route('admin.pengguna.index')
            ->with('success', 'Data pengajar berhasil dihapus.');
    }

    public function simpanProfilPengajarResource(Request $request, array $res, $row = null, bool $sebagian = false)
    {
        [$pengguna, $user] = $this->ambilAkunProfilPengajar($row);

        $data = $request->validate(
            PengajarProfilService::aturanProfil(['row' => $row, 'user' => $user, 'pengguna' => $pengguna], $sebagian)
        );

        // BA-11: PATCH harus mengandung minimal satu field yang valid.
        if ($sebagian && empty($data)) {
            return back()->withErrors([
                'data' => 'Minimal satu kolom profil pengajar harus diperbarui.',
            ]);
        }

        $baru = $row === null;

        $row = DB::transaction(function () use ($data, $row, $user, $pengguna, $res, $sebagian, $baru) {
            if ($baru) {
                $row = $this->buatAkunProfilPengajar($data, $res);
            } else {
                PengajarProfilService::sinkronkanIdentitasProfil($data, $user, $pengguna);
            }

            PengajarProfilService::simpanKolomProfil($row, $data, $sebagian);
            LogAudit::catatResource($row, $baru ? 'buat' : ($sebagian ? 'ubah_sebagian' : 'ubah'));

            return $row;
        });

        return $this->responsSimpanProfilPengajar($res, $row, $baru, $sebagian);
    }

    protected function ambilAkunProfilPengajar($row): array
    {
        [$pengguna, $user] = PengajarProfilService::akunProfil($row);
        if ($row) {
            abort_unless(PengajarProfilService::identitasProfilSinkron($pengguna, $user), 409, 'Akun pengajar tidak sinkron.');
        }

        return [$pengguna, $user];
    }

    protected function responsSimpanProfilPengajar(array $res, $row, bool $baru, bool $sebagian)
    {
        return redirect()->route(($res['route_prefix'] ?? $res['slug']).'.show', $row->getKey())
            ->with('sukses', $baru ? 'Pengajar berhasil dibuat.' : ($sebagian
                ? 'Sebagian data berhasil diperbarui.' : 'Seluruh data berhasil diperbarui.'));
    }

    protected function buatAkunProfilPengajar(array $data, array $res)
    {
        $user = PengajarProfilService::buatAkunProfil($data);

        $pengguna = Pengguna::findOrFail($user->id);

        abort_unless($pengguna->email === $user->email
            && $pengguna->peran === 'pengajar', 409, 'Akun pengajar tidak sinkron.');

        return ($res['model'])::where('id_pengguna', $user->id)->firstOrFail();
    }

    public function hapusProfilPengajarResource(array $res, $row)
    {
        DB::transaction(function () use ($row) {
            $pengguna = $row->pengguna;

            LogAudit::catatResource($row, 'hapus');
            $row->delete();
            PengajarProfilService::hapusAkunProfil($pengguna);
        });

        return redirect()
            ->route(($res['route_prefix'] ?? $res['slug']).'.index')
            ->with('sukses', 'Pengajar berhasil dihapus.');
    }
}