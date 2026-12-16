<?php

namespace App\Http\Controllers;

use App\Models\Bab;
use App\Models\Materi;
use App\Models\Topik;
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
        $idMapel = $materi->topik?->bab?->id_mapel;
        $this->pastikanSiswaBerhakMengaksesMateri($request, $idMapel);

        $namaMapel = 'Mapel #' . ($idMapel ?? '-');

        if ($idMapel && Schema::hasTable('mata_pelajaran')) {
            $namaDb = DB::table('mata_pelajaran')->where('id_mapel', $idMapel)->value('nama');
            if ($namaDb) {
                $namaMapel = $namaDb;
            }
        }

        $peranKonten = $request->is('siswa/*')
            ? 'siswa'
            : ($request->is('admin/*') ? 'admin' : 'pengajar');
        $prefixRute = $peranKonten . '.konten';

        $youtubeEmbedUrl = $materi->tipe === 'video'
            ? $this->ekstrakYoutubeEmbed((string) $materi->tautan)
            : null;

        return view('pengajar.konten.materi.show', compact(
            'materi',
            'namaMapel',
            'peranKonten',
            'prefixRute',
            'youtubeEmbedUrl'
        ));
    }

    public function berkas(Request $request, Materi $materi)
    {
        $materi->loadMissing('topik.bab');
        $this->pastikanSiswaBerhakMengaksesMateri($request, $materi->topik?->bab?->id_mapel);

        abort_unless($materi->tipe === 'pdf' && $materi->path_berkas, 404);
        abort_unless(Storage::disk('public')->exists($materi->path_berkas), 404, 'Berkas PDF tidak ditemukan.');

        $namaUnduh = Str::slug($materi->judul ?: 'materi-belajar') . '.pdf';
        $fullPath = Storage::disk('public')->path($materi->path_berkas);

        if ($request->boolean('unduh')) {
            return response()->download($fullPath, $namaUnduh, [
                'Content-Type' => 'application/pdf',
            ]);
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

    private function ekstrakYoutubeEmbed(string $url): ?string
    {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        return null;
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

    public function store(Request $request, ?int $idMapel = null)
    {
        $targetMapel = $idMapel ?? (int) $request->input('id_mapel', 0);
        if (! $targetMapel && $request->filled('id_topik')) {
            $topik = Topik::with('bab')->find($request->input('id_topik'));
            $targetMapel = (int) ($topik?->bab?->id_mapel ?? 0);
        }

        $data = $this->validasi($request, $targetMapel ?: null);
        $data = $this->isiSesuaiTipe($request, $data);
        $idPengajar = null;
        if (Schema::hasTable('pengajar')) {
            if (Schema::hasColumn('pengajar', 'user_id')) {
                $idPengajar = DB::table('pengajar')->where('user_id', $request->user()?->id)->value('id_pengajar');
            } elseif (Schema::hasColumn('pengajar', 'id_pengguna') && Schema::hasTable('pengguna') && $request->user()?->email) {
                $idPengguna = DB::table('pengguna')->where('email', $request->user()->email)->value('id_pengguna');
                if ($idPengguna) {
                    $idPengajar = DB::table('pengajar')->where('id_pengguna', $idPengguna)->value('id_pengajar');
                }
            }
        }
        $data['id_pengajar'] = $idPengajar;
        $data['unggah_pada'] = now();

        Materi::create($data);

        if ($request->input('_from') === 'index' || $idMapel === null) {
            return redirect()->route('pengajar.konten.index')->with('success', 'Materi berhasil ditambahkan.');
        }

        return redirect()->route('pengajar.konten.materi.index', $targetMapel)->with('success', 'Materi berhasil ditambahkan.');
    }

    public function edit(Materi $materi)
    {
        $idMapel = $materi->topik->bab->id_mapel;

        return view('pengajar.konten.materi.form', [
            'idMapel' => $idMapel,
            'materi' => $materi,
            'daftarBab' => $this->babDenganTopik($idMapel),
        ]);
    }

    public function update(Request $request, Materi $materi)
    {
        $idMapel = $request->filled('id_mapel')
            ? (int) $request->input('id_mapel')
            : $materi->topik->bab->id_mapel;

        $data = $this->validasi($request, $idMapel, $materi);
        $data = $this->isiSesuaiTipe($request, $data, $materi);

        $materi->update($data);

        if ($request->input('_from') === 'index') {
            return redirect()->route('pengajar.konten.index')->with('success', 'Materi berhasil diubah.');
        }

        return redirect()->route('pengajar.konten.materi.index', $idMapel)->with('success', 'Materi berhasil diubah.');
    }

    public function destroy(Request $request, Materi $materi)
    {
        $idMapel = $materi->topik->bab->id_mapel;

        if ($materi->path_berkas) {
            Storage::disk('public')->delete($materi->path_berkas);
        }
        $materi->delete();

        if ($request->input('_from') === 'index') {
            return redirect()->route('pengajar.konten.index')->with('success', 'Materi berhasil dihapus.');
        }

        return redirect()->route('pengajar.konten.materi.index', $idMapel)->with('success', 'Materi berhasil dihapus.');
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
        unset($data['berkas']);
        $pathLama = $materi?->path_berkas;

        $hasil = [
            'id_topik' => $data['id_topik'],
            'tipe' => $data['tipe'],
            'judul' => $data['judul'],
            'isi_teks' => null,
            'tautan' => null,
            'path_berkas' => null,
        ];

        if ($data['tipe'] === 'pdf') {
            if ($request->hasFile('berkas')) {
                $hasil['path_berkas'] = $request->file('berkas')->store('materi', 'public');
                $pathLama && Storage::disk('public')->delete($pathLama);
            } else {
                $hasil['path_berkas'] = $pathLama;
            }
        } else {
            $pathLama && Storage::disk('public')->delete($pathLama);
            $hasil[$data['tipe'] === 'video' ? 'tautan' : 'isi_teks'] =
                $data['tipe'] === 'video' ? $data['tautan'] : $data['isi_teks'];
        }

        return $hasil;
    }
}
