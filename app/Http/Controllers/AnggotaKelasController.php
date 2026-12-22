<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AnggotaKelasController extends Controller
{
    public function attach(Request $request, int $id): RedirectResponse
    {
        $kelas = $this->kelasYangBisaDikelola($id);
        $data = $request->validate([
            'target' => ['required', 'integer', Rule::exists('siswa', 'id_siswa')],
        ]);

        $hasil = DB::transaction(function () use ($kelas, $data): ?string {
            $kelas = Kelas::query()->lockForUpdate()->findOrFail($kelas->id_kelas);
            if ($kelas->siswa()->where('siswa.id_siswa', $data['target'])->exists()) {
                return 'Siswa sudah menjadi anggota kelas ini.';
            }
            if ($kelas->kuota !== null && $kelas->siswa()->count() >= $kelas->kuota) {
                return 'Kuota kelas sudah penuh.';
            }

            $kelas->siswa()->attach($data['target'], ['bergabung_pada' => now()]);

            return null;
        });
        if ($hasil !== null) {
            return back()->with('gagal', $hasil);
        }

        return back()->with('sukses', 'Siswa berhasil ditambahkan ke kelas.');
    }

    public function detach(Request $request, int $id): RedirectResponse
    {
        $kelas = $this->kelasYangBisaDikelola($id);
        $data = $request->validate([
            'target' => ['required', 'integer', Rule::exists('siswa', 'id_siswa')],
        ]);

        if (! $kelas->siswa()->where('siswa.id_siswa', $data['target'])->exists()) {
            return back()->with('gagal', 'Siswa bukan anggota kelas ini.');
        }

        $kelas->siswa()->detach($data['target']);

        return back()->with('sukses', 'Siswa berhasil dikeluarkan dari kelas.');
    }

    private function kelasYangBisaDikelola(int $id): Kelas
    {
        $kelas = Kelas::query()->findOrFail($id);
        $user = auth()->user();

        abort_unless($user->isAdmin() || ($user->isPengajar() && (int) $kelas->id_pengajar === (int) $user->id), 403);

        return $kelas;
    }
}
