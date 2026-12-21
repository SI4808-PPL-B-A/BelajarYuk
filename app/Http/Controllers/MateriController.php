<?php

namespace App\Http\Controllers;

use App\Models\Bab;
use App\Models\Materi;
use App\Models\Topik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MateriController extends Controller
{
    public function show(Request $request, Materi $materi)
    {
        $materi->load('topik.bab');
        $idMapel = $materi->idMapel();
        $this->pastikanSiswaBerhakMengaksesMateri($request, $idMapel);

        $namaMapel = $this->namaMataPelajaran($idMapel);
        $peranKonten = $this->tentukanPeranKonten($request);
        $prefixRute = $peranKonten . '.konten';
        $youtubeEmbedUrl = $materi->tipe === 'video'
            ? $this->ekstrakYoutubeEmbed((string) $materi->tautan)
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
        $data = $this->validasi($request, $targetMapel ?: null);
        $payload = $this->isiSesuaiTipe($request, $data);
        $payload['id_pengajar'] = $this->cariIdPengajar($request);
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

        $data = $this->validasi($request, $idMapel, $materi);
        $payload = $this->isiSesuaiTipe($request, $data, $materi);
        $materi->update($payload);

        return $this->alihkanSetelahAksiMateri($request, $idMapel, 'Materi berhasil diubah.');
    }

    public function destroy(Request $request, Materi $materi): RedirectResponse
    {
        $idMapel = (int) $materi->idMapel();
        if ($materi->path_berkas) {
            Storage::disk('public')->delete($materi->path_berkas);
        }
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

    private function namaMataPelajaran(?int $idMapel): string
    {
        if ($idMapel && Schema::hasTable('mata_pelajaran')) {
            $namaDb = DB::table('mata_pelajaran')->where('id_mapel', $idMapel)->value('nama');
            if ($namaDb) {
                return (string) $namaDb;
            }
        }

        return 'Mapel #' . ($idMapel ?? '-');
    }

    private function tentukanPeranKonten(Request $request): string
    {
        if ($request->is('siswa/*')) {
            return 'siswa';
        }

        return $request->is('admin/*') ? 'admin' : 'pengajar';
    }

    private function ekstrakYoutubeEmbed(string $url): ?string
    {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        return null;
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

    private function cariIdPengajar(Request $request)
    {
        $user = $request->user();
        if (! $user || ! Schema::hasTable('pengajar')) {
            return null;
        }

        if (Schema::hasColumn('pengajar', 'user_id')) {
            return DB::table('pengajar')->where('user_id', $user->id)->value('id_pengajar');
        }

        if (Schema::hasColumn('pengajar', 'id_pengguna') && Schema::hasTable('pengguna') && $user->email) {
            $idPengguna = DB::table('pengguna')->where('email', $user->email)->value('id_pengguna');

            return $idPengguna
                ? DB::table('pengajar')->where('id_pengguna', $idPengguna)->value('id_pengajar')
                : null;
        }

        return null;
    }

    private function alihkanSetelahAksiMateri(
        Request $request,
        int $idMapel,
        string $pesan,
        bool $paksaKeIndex = false
    ): RedirectResponse {
        if ($paksaKeIndex || $request->input('_from') === 'index') {
            return redirect()->route('pengajar.konten.index')->with('success', $pesan);
        }

        return redirect()->route('pengajar.konten.materi.index', $idMapel)->with('success', $pesan);
    }

    private function babDenganTopik(int $idMapel)
    {
        return Bab::where('id_mapel', $idMapel)->with('topik')->orderBy('urutan')->get();
    }

    private function validasi(Request $request, ?int $idMapel, ?Materi $materi = null): array
    {
        $tipe = $request->input('tipe');
        $adaBerkasLama = $materi && $materi->tipe === 'pdf' && $materi->path_berkas;

        $existsTopik = Rule::exists('topik', 'id_topik');
        if ($idMapel) {
            $existsTopik = $existsTopik->where(
                fn ($q) => $q->whereIn('id_bab', Bab::where('id_mapel', $idMapel)->select('id_bab'))
            );
        }

        return $request->validate([
            'id_topik' => ['required', $existsTopik],
            'tipe' => ['required', Rule::in(['pdf', 'video', 'teks'])],
            'judul' => ['required', 'string', 'max:255'],
            'berkas' => [
                Rule::requiredIf($tipe === 'pdf' && ! $adaBerkasLama),
                'nullable', 'file', 'mimes:pdf', 'max:10240',
            ],
            'tautan' => [Rule::requiredIf($tipe === 'video'), 'nullable', 'url', 'max:2048'],
            'isi_teks' => [Rule::requiredIf($tipe === 'teks'), 'nullable', 'string'],
        ]);
    }

    private function isiSesuaiTipe(Request $request, array $data, ?Materi $materi = null): array
    {
        $pathLama = $materi?->path_berkas;
        $hasil = [
            'id_topik' => $data['id_topik'],
            'tipe' => $data['tipe'],
            'judul' => $data['judul'],
            'isi_teks' => $data['tipe'] === 'teks' ? $data['isi_teks'] : null,
            'tautan' => $data['tipe'] === 'video' ? $data['tautan'] : null,
            'path_berkas' => null,
        ];

        if ($data['tipe'] !== 'pdf') {
            $pathLama && Storage::disk('public')->delete($pathLama);

            return $hasil;
        }

        if ($request->hasFile('berkas')) {
            $hasil['path_berkas'] = $request->file('berkas')->store('materi', 'public');
            $pathLama && Storage::disk('public')->delete($pathLama);
        } else {
            $hasil['path_berkas'] = $pathLama;
        }

        return $hasil;
    }
}
