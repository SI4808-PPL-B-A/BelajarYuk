<?php

namespace App\Http\Controllers;

use App\Models\ProgramPendidikan;
use Illuminate\Http\Request;

class BeasiswaController extends Controller
{
    /**
     * Menampilkan daftar beasiswa & program untuk Admin (PBI-20 / BA-15).
     */
    public function indexAdmin(Request $request)
    {
        $query = ProgramPendidikan::query()->orderByDesc('id_program');

        if ($request->filled('status') && in_array($request->status, ['dibuka', 'ditutup', 'arsip'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $query->cari(trim((string) $request->q));
        }

        $programList = $query->paginate(10)->withQueryString();

        $statistik = [
            'total'   => ProgramPendidikan::count(),
            'dibuka'  => ProgramPendidikan::where('status', 'dibuka')->count(),
            'ditutup' => ProgramPendidikan::where('status', 'ditutup')->count(),
            'arsip'   => ProgramPendidikan::where('status', 'arsip')->count(),
        ];

        return view('admin.beasiswa.index', compact('programList', 'statistik'));
    }

    /**
     * Menyimpan program beasiswa baru oleh Admin (POST).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_program'       => ['required', 'string', 'max:150'],
            'deskripsi'          => ['nullable', 'string'],
            'persyaratan'        => ['nullable', 'string'],
            'tenggat'            => ['nullable', 'date'],
            'tautan_pendaftaran' => ['nullable', 'url', 'max:255'],
            'status'             => ['required', 'in:dibuka,ditutup,arsip'],
        ], [
            'nama_program.required'  => 'Nama program beasiswa wajib diisi.',
            'nama_program.max'       => 'Nama program maksimal 150 karakter.',
            'tenggat.date'           => 'Format tanggal tenggat tidak valid.',
            'tautan_pendaftaran.url' => 'Tautan pendaftaran harus berupa URL yang valid (diawali http:// atau https://).',
            'status.required'        => 'Status program wajib dipilih.',
            'status.in'              => 'Status program harus dibuka, ditutup, atau arsip.',
        ]);

        ProgramPendidikan::create($validated);

        return redirect()->route('admin.beasiswa.index')
            ->with('success', 'Program beasiswa berhasil ditambahkan.');
    }

    /**
     * Memperbarui data program beasiswa oleh Admin (PUT).
     */
    public function update(Request $request, ProgramPendidikan $program)
    {
        $validated = $request->validate([
            'nama_program'       => ['required', 'string', 'max:150'],
            'deskripsi'          => ['nullable', 'string'],
            'persyaratan'        => ['nullable', 'string'],
            'tenggat'            => ['nullable', 'date'],
            'tautan_pendaftaran' => ['nullable', 'url', 'max:255'],
            'status'             => ['required', 'in:dibuka,ditutup,arsip'],
        ], [
            'nama_program.required'  => 'Nama program beasiswa wajib diisi.',
            'nama_program.max'       => 'Nama program maksimal 150 karakter.',
            'tenggat.date'           => 'Format tanggal tenggat tidak valid.',
            'tautan_pendaftaran.url' => 'Tautan pendaftaran harus berupa URL yang valid (diawali http:// atau https://).',
            'status.required'        => 'Status program wajib dipilih.',
            'status.in'              => 'Status program harus dibuka, ditutup, atau arsip.',
        ]);

        $program->update($validated);

        return redirect()->route('admin.beasiswa.index')
            ->with('success', 'Data program beasiswa berhasil diperbarui.');
    }

    /**
     * Mengubah status program beasiswa secara cepat oleh Admin (PATCH).
     */
    public function updateStatus(Request $request, ProgramPendidikan $program)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:dibuka,ditutup,arsip'],
        ], [
            'status.required' => 'Status tujuan wajib dipilih.',
            'status.in'       => 'Status harus dibuka, ditutup, atau arsip.',
        ]);

        $program->update(['status' => $validated['status']]);

        return redirect()->route('admin.beasiswa.index')
            ->with('success', "Status program berhasil diubah menjadi {$validated['status']}.");
    }

    /**
     * Menghapus data program beasiswa oleh Admin (DELETE).
     */
    public function destroy(ProgramPendidikan $program)
    {
        $program->delete();

        return redirect()->route('admin.beasiswa.index')
            ->with('success', 'Program beasiswa berhasil dihapus.');
    }

    /**
     * Menampilkan daftar beasiswa yang sedang dibuka untuk Siswa & Pengajar (GET).
     */
    public function indexPortal(Request $request)
    {
        $query = ProgramPendidikan::terbuka()
            ->orderByRaw('tenggat IS NULL')
            ->orderBy('tenggat')
            ->orderByDesc('id_program');

        if ($request->filled('q')) {
            $query->cari(trim((string) $request->q));
        }

        $programList = $query->paginate(9)->withQueryString();
        $role = auth()->user()->role ?? 'siswa';

        return view('beasiswa.index', compact('programList', 'role'));
    }

    /**
     * Menampilkan detail program beasiswa yang sedang dibuka untuk Siswa & Pengajar (GET).
     */
    public function showPortal(ProgramPendidikan $program)
    {
        abort_if($program->status !== 'dibuka', 404, 'Program beasiswa tidak tersedia.');

        $role = auth()->user()->role ?? 'siswa';

        return view('beasiswa.show', compact('program', 'role'));
    }
}
