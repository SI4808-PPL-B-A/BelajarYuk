<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KeahlianPengajar;
use App\Models\Pengajar;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KeahlianController extends Controller
{
    public function index(Request $request)
    {
        $data = KeahlianPengajar::withCount('pengajar')
            ->orderBy('nama_bidang')
            ->get();

        $pengajar = Pengajar::with('pengguna', 'keahlian')
            ->when($request->filled('keahlian'), function ($query) use ($request) {
                $query->whereHas('keahlian', function ($q) use ($request) {
                    $q->where('keahlian_pengajar.id_keahlian', $request->keahlian);
                });
            })
            ->get();

        return view('admin.keahlian.index', compact('data', 'pengajar'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => 'required|string|max:255|unique:keahlian_pengajar,kode',
            'nama_bidang' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
        ]);

        KeahlianPengajar::create($validated);

        return back()->with('success', 'Keahlian berhasil ditambahkan.');
    }

    public function attach(Request $request, Pengajar $pengajar)
    {
        $validated = $request->validate([
            'id_keahlian' => 'required|array|min:1',
            'id_keahlian.*' => 'required|integer|distinct|exists:keahlian_pengajar,id_keahlian',
        ]);

        $pengajar->keahlian()->syncWithoutDetaching(
            $validated['id_keahlian']
        );

        return back()->with('success', 'Keahlian berhasil ditautkan kepada pengajar.');
    }

    public function update(Request $request, KeahlianPengajar $keahlian)
    {
        $validated = $request->validate([
            'kode' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('keahlian_pengajar', 'kode')
                    ->ignore($keahlian->id_keahlian, 'id_keahlian'),
            ],
            'nama_bidang' => 'sometimes|required|string|max:255',
            'deskripsi' => 'sometimes|nullable|string',
        ]);

        // BA-12: PATCH harus mengandung minimal satu field yang valid.
        if (empty($validated)) {
            return back()->withErrors([
                'data' => 'Minimal satu kolom keahlian harus diperbarui.',
            ]);
        }

        $keahlian->update($validated);

        return back()->with('success', 'Keahlian berhasil diperbarui.');
    }

    public function detach(Pengajar $pengajar, KeahlianPengajar $keahlian)
    {
        if ($pengajar->kelas()->where('status_aktif', true)->exists()) {
            return back()->withErrors([
                'detach' => 'Keahlian tidak dapat dilepas karena pengajar masih memiliki kelas aktif.',
            ]);
        }

        if ($pengajar->bimbingan()
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->exists()) {
            return back()->withErrors([
                'detach' => 'Keahlian tidak dapat dilepas karena pengajar masih memiliki bimbingan berjalan.',
            ]);
        }

        $pengajar->keahlian()->detach($keahlian->id_keahlian);

        return back()->with('success', 'Tautan keahlian berhasil dilepas.');
    }

    public function destroy(KeahlianPengajar $keahlian)
    {
        $hasActiveClass = $keahlian->pengajar()
            ->whereHas('kelas', function ($query) {
                $query->where('status_aktif', true);
            })
            ->exists();

        if ($hasActiveClass) {
            return back()->withErrors([
                'delete' => 'Keahlian tidak dapat dihapus karena pengajar masih memiliki kelas aktif.',
            ]);
        }

        $hasActiveMentoring = $keahlian->pengajar()
            ->whereHas('bimbingan', function ($query) {
                $query->whereIn('status', ['menunggu', 'disetujui']);
            })
            ->exists();

        if ($hasActiveMentoring) {
            return back()->withErrors([
                'delete' => 'Keahlian tidak dapat dihapus karena pengajar masih memiliki bimbingan berjalan.',
            ]);
        }

        $keahlian->delete();

        return back()->with('success', 'Keahlian berhasil dihapus.');
    }
}
