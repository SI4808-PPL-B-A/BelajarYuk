<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePengumumanRequest;
use App\Models\Pengumuman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PengumumanController extends Controller
{
    public function indexAdmin(Request $request): View
    {
        $query = Pengumuman::with('pembuat');
        $query->orderByDesc('id_pengumuman');

        if ($request->filled('status')) {
            $status = $request->string('status')->toString();
            $query->where('status', $status === 'jadwal' ? 'terjadwal' : $status);
        }

        if ($request->filled('sasaran')) {
            $query->where('peran_sasaran', $request->string('sasaran')->toString());
        }

        $query->cari($request->input('search'));

        $pengumumanList = $query->paginate(10);
        $pengumumanList->withQueryString();
        $statistik = Pengumuman::statistikAdmin();

        return view('admin.pengumuman.index', compact('pengumumanList', 'statistik'));
    }

    public function store(SavePengumumanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $status = $validated['status'] ?? null;

        if (! $status) {
            $status = strtotime($validated['tanggal_tayang']) > time() ? 'terjadwal' : 'tayang';
        }

        Pengumuman::create([
            'id_pembuat'     => Auth::id() ?? 1,
            'judul'          => $validated['judul'],
            'isi'            => $validated['isi'],
            'tanggal_tayang' => $validated['tanggal_tayang'],
            'peran_sasaran'  => $validated['peran_sasaran'],
            'status'         => $status,
        ]);

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman baru berhasil dipublikasikan!');
    }

    public function update(SavePengumumanRequest $request, $id): RedirectResponse
    {
        $pengumuman = Pengumuman::findOrFail($id);
        $pengumuman->update($request->validated());

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function updateStatus(Request $request, $id): RedirectResponse
    {
        $pengumuman = Pengumuman::findOrFail($id);
        $status = SavePengumumanRequest::validasiStatus($request);
        $pengumuman->update(['status' => $status]);

        return redirect()->route('admin.pengumuman.index')
            ->with('success', "Status pengumuman diubah menjadi: {$status}.");
    }

    public function destroy($id): RedirectResponse
    {
        $pengumuman = Pengumuman::findOrFail($id);
        $pengumuman->delete();

        return redirect()->route('admin.pengumuman.index')
            ->with('success', 'Pengumuman berhasil dihapus.');
    }

    public function indexSiswa(Request $request): View
    {
        return $this->renderUntukPeran($request, 'siswa', 'siswa.pengumuman.index');
    }

    public function indexPengajar(Request $request): View
    {
        return $this->renderUntukPeran($request, 'pengajar', 'pengajar.pengumuman.index');
    }

    private function renderUntukPeran(Request $request, string $peran, string $view): View
    {
        $query = Pengumuman::with('pembuat');
        $query->tayang();
        $query->untukPeran($peran);
        $query->orderByDesc('tanggal_tayang');
        $query->cari($request->input('search'));

        $pengumumanList = $query->paginate(6);
        $pengumumanList->withQueryString();

        return view($view, compact('pengumumanList'));
    }
}
