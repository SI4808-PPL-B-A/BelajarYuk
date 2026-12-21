<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveMateriRequest;
use App\Models\Bab;
use App\Models\Materi;
use App\Models\Topik;
use App\Services\MateriBelajarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MateriController extends Controller
{
    public function __construct(
        private readonly MateriBelajarService $materiService,
    ) {
    }

    public function show(Request $request, Materi $materi)
    {
        $materi->load('topik.bab');
        $idMapel = $materi->idMapel();
        $this->pastikanSiswaBerhakMengaksesMateri($request, $idMapel);

        $namaMapel = $this->materiService->namaMataPelajaran($idMapel);
        $peranKonten = $this->tentukanPeranKonten($request);
        $prefixRute = $peranKonten . '.konten';
        $youtubeEmbedUrl = $materi->tipe === 'video'
            ? $this->materiService->ekstrakYoutubeEmbed((string) $materi->tautan)
            : null;

        return view('pengajar.konten.materi.show', compact(
            'materi', 'namaMapel', 'peranKonten', 'prefixRute', 'youtubeEmbedUrl'
        ));
    }

    public function berkas(Request $request, Materi $materi)
    {
        $materi->loadMissing('topik.bab');
        $this->pastikanSiswaBerhakMengaksesMateri($request, $materi->idMapel());

        abort_unless($materi->tipe === 'pdf' && $materi->path_berkas, 404);
        abort_unless(Storage::disk('public')->exists($materi->path_berkas), 404, 'Berkas PDF tidak ditemukan.');

        $namaUnduh = Str::slug($materi->judul ?: 'materi-belajar') . '.pdf';
        $fullPath = Storage::disk('public')->path($materi->path_berkas);

        if ($request->boolean('unduh')) {
            return response()->download($fullPath, $namaUnduh, ['Content-Type' => 'application/pdf']);
        }

        if ($request->query('mode') === 'raw') {
            return response()->file($fullPath, [
                'Content-Type' => 'application/octet-stream',
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $namaUnduh . '"',
        ]);
    }

    public function index(int $idMapel)
    {
        $daftarMateri = Materi::with('topik.bab')
            ->whereHas('topik.bab', fn ($q) => $q->where('id_mapel', $idMapel))
            ->orderBy('id_topik')
            ->orderBy('id_materi')
            ->get();

        return view('pengajar.konten.materi.index', compact('idMapel', 'daftarMateri'));
    }

    public function create(int $idMapel)
    {
        return view('pengajar.konten.materi.form', [
            'idMapel' => $idMapel,
            'materi' => new Materi(),
            'daftarBab' => $this->babDenganTopik($idMapel),
        ]);
    }

    public function store(Request $request, ?int $idMapel = null): RedirectResponse
    {
        $targetMapel = $this->tentukanTargetMapel($request, $idMapel);
        $data = SaveMateriRequest::validasi($request, $targetMapel ?: null);
        $payload = $this->materiService->susunPayloadSesuaiTipe($request, $data);
        $payload['id_pengajar'] = $this->materiService->cariIdPengajar($request);
        $payload['unggah_pada'] = now();

        Materi::create($payload);

        return $this->alihkanSetelahAksiMateri(
            $request,
            $targetMapel,
            'Materi berhasil ditambahkan.',
            $idMapel === null
        );
    }

    public function edit(Materi $materi)
    {
        $idMapel = (int) $materi->idMapel();

        return view('pengajar.konten.materi.form', [
            'idMapel' => $idMapel,
            'materi' => $materi,
            'daftarBab' => $this->babDenganTopik($idMapel),
        ]);
    }

    public function update(Request $request, Materi $materi): RedirectResponse
    {
        $idMapel = $request->filled('id_mapel')
            ? (int) $request->input('id_mapel')
            : (int) $materi->idMapel();

        $data = SaveMateriRequest::validasi($request, $idMapel, $materi);
        $payload = $this->materiService->susunPayloadSesuaiTipe($request, $data, $materi);
        $materi->update($payload);

        return $this->alihkanSetelahAksiMateri($request, $idMapel, 'Materi berhasil diubah.');
    }

    public function destroy(Request $request, Materi $materi): RedirectResponse
    {
        $idMapel = (int) $materi->idMapel();
        $this->materiService->hapusBerkasJikaAda($materi->path_berkas);
        $materi->delete();

        return $this->alihkanSetelahAksiMateri($request, $idMapel, 'Materi berhasil dihapus.');
    }

    private function pastikanSiswaBerhakMengaksesMateri(Request $request, ?int $idMapel): void
    {
        if (! $request->is('siswa/*') || ! KontenController::wajibIsolasiKelasSiswa($request)) {
            return;
        }

        $mapelDiizinkan = KontenController::mapelDiizinkanUntukSiswa($request);
        abort_unless(
            $idMapel !== null && in_array((int) $idMapel, $mapelDiizinkan, true),
            403,
            'Anda tidak terdaftar pada kelas mata pelajaran materi ini.'
        );
    }

    private function tentukanPeranKonten(Request $request): string
    {
        if ($request->is('siswa/*')) {
            return 'siswa';
        }

        return $request->is('admin/*') ? 'admin' : 'pengajar';
    }

    private function tentukanTargetMapel(Request $request, ?int $idMapel): int
    {
        $target = $idMapel ?? (int) $request->input('id_mapel', 0);
        if (! $target && $request->filled('id_topik')) {
            $topik = Topik::with('bab')->find($request->input('id_topik'));
            $target = (int) ($topik?->idMapel() ?? 0);
        }

        return $target;
    }

    private function alihkanSetelahAksiMateri(
        Request $request,
        int $idMapel,
        string $pesan,
        bool $paksaKeIndex = false
    ): RedirectResponse {
        if ($paksaKeIndex || $idMapel <= 0 || $request->input('_from') === 'index') {
            return redirect()->route('pengajar.konten.index')->with('success', $pesan);
        }

        return redirect()->route('pengajar.konten.materi.index', $idMapel)->with('success', $pesan);
    }

    private function babDenganTopik(int $idMapel)
    {
        return Bab::where('id_mapel', $idMapel)->with('topik')->orderBy('urutan')->get();
    }
}
