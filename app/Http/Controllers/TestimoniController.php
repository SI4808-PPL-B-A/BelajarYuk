<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveTestimoniRequest;
use App\Models\Testimoni;
use App\Services\TestimoniService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TestimoniController extends Controller
{
    public function __construct(private readonly TestimoniService $testimoniService)
    {
    }

    public function indexAdmin(Request $request): View
    {
        $testimoniList = $this->testimoniService->daftarAdmin($request);
        $statistik = Testimoni::statistikAdmin();

        return view('admin.testimoni.index', compact('testimoniList', 'statistik'));
    }

    public function moderate(Request $request, Testimoni $testimoni): RedirectResponse
    {
        $statusBaru = SaveTestimoniRequest::validasiModerasi($request);
        $this->testimoniService->moderasi($testimoni, $statusBaru);

        return redirect()->route('admin.testimoni.index')
            ->with('success', "Status testimoni berhasil diubah menjadi {$statusBaru}.");
    }

    public function destroyAdmin(Testimoni $testimoni): RedirectResponse
    {
        $testimoni->delete();

        return redirect()->route('admin.testimoni.index')
            ->with('success', 'Testimoni berhasil dihapus.');
    }

    public function indexSiswa(Request $request): View
    {
        $testimoniSaya = $this->testimoniService->riwayatSiswa(Auth::user());

        return $this->renderGaleri($request, 'siswa', $testimoniSaya);
    }

    public function storeSiswa(SaveTestimoniRequest $request): RedirectResponse
    {
        $this->testimoniService->simpanUlasan(Auth::user(), $request->validated());

        return redirect()->route('siswa.testimoni.index')
            ->with('success', 'Testimoni berhasil dikirim dan sedang menunggu moderasi admin.');
    }

    public function updateSiswa(SaveTestimoniRequest $request, Testimoni $testimoni): RedirectResponse
    {
        $this->testimoniService->perbaruiUlasan($testimoni, Auth::user(), $request->validated());

        return redirect()->route('siswa.testimoni.index')
            ->with('success', 'Testimoni berhasil diperbarui dan menunggu moderasi ulang.');
    }

    public function destroySiswa(Testimoni $testimoni): RedirectResponse
    {
        $this->testimoniService->hapusUlasanSiswa($testimoni, Auth::user());

        return redirect()->route('siswa.testimoni.index')
            ->with('success', 'Testimoni Anda berhasil dihapus.');
    }

    public function indexPengajar(Request $request): View
    {
        return $this->renderGaleri($request, 'pengajar', collect());
    }

    private function renderGaleri(Request $request, string $role, $testimoniSaya): View
    {
        return view('testimoni.index', [
            'testimoniSaya'    => $testimoniSaya,
            'testimoniPublik'  => $this->testimoniService->daftarGaleri($request),
            'rataRating'       => Testimoni::rataRatingDisetujui(),
            'totalDisetujui'   => Testimoni::disetujui()->count(),
            'distribusiRating' => Testimoni::distribusiRatingDisetujui(),
            'role'             => $role,
        ]);
    }
}
