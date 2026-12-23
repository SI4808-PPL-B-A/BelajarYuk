<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveProgramPendidikanRequest;
use App\Models\ProgramPendidikan;
use App\Services\BeasiswaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BeasiswaController extends Controller
{
    public function __construct(private readonly BeasiswaService $beasiswaService)
    {
    }

    public function indexAdmin(Request $request): View
    {
        $programList = $this->beasiswaService->daftarAdmin($request);
        $statistik = $this->beasiswaService->statistikAdmin();

        return view('admin.beasiswa.index', compact('programList', 'statistik'));
    }

    public function store(SaveProgramPendidikanRequest $request): RedirectResponse
    {
        $this->beasiswaService->simpan($request->validated());

        return redirect()->route('admin.beasiswa.index')
            ->with('success', 'Program beasiswa berhasil ditambahkan.');
    }

    public function update(SaveProgramPendidikanRequest $request, ProgramPendidikan $program): RedirectResponse
    {
        $this->beasiswaService->perbarui($program, $request->validated());

        return redirect()->route('admin.beasiswa.index')
            ->with('success', 'Data program beasiswa berhasil diperbarui.');
    }

    public function updateStatus(Request $request, ProgramPendidikan $program): RedirectResponse
    {
        $status = SaveProgramPendidikanRequest::validasiStatus($request);
        $this->beasiswaService->ubahStatus($program, $status);

        return redirect()->route('admin.beasiswa.index')
            ->with('success', "Status program berhasil diubah menjadi {$status}.");
    }

    public function destroy(ProgramPendidikan $program): RedirectResponse
    {
        $program->delete();

        return redirect()->route('admin.beasiswa.index')
            ->with('success', 'Program beasiswa berhasil dihapus.');
    }

    public function indexPortal(Request $request): View
    {
        $programList = $this->beasiswaService->daftarPortal($request);
        $role = auth()->user()->role ?? 'siswa';

        return view('beasiswa.index', compact('programList', 'role'));
    }

    public function showPortal(ProgramPendidikan $program): View
    {
        abort_if($program->status !== 'dibuka', 404, 'Program beasiswa tidak tersedia.');

        $role = auth()->user()->role ?? 'siswa';

        return view('beasiswa.show', compact('program', 'role'));
    }
}
