<?php

namespace App\Http\Controllers;

use App\Models\Bab;
use App\Models\Materi;
use App\Models\Topik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MateriController extends Controller
{
    public function index(int $idMapel)
    {
        $daftarMateri = Materi::with('topik.bab')
            ->whereHas('topik.bab', fn ($q) => $q->where('id_mapel', $idMapel))
            ->orderBy('id_topik')
            ->orderBy('id_materi')
            ->get();

        return view('materi.index', compact('idMapel', 'daftarMateri'));
    }

    public function create(int $idMapel)
    {
        return view('materi.form', [
            'idMapel' => $idMapel,
            'materi' => new Materi(),
            'daftarBab' => $this->babDenganTopik($idMapel),
        ]);
    }

    public function store(Request $request, int $idMapel)
    {
        $data = $this->validasi($request, $idMapel);
        $data = $this->isiSesuaiTipe($request, $data);
        $data['id_pengajar'] = $request->user()?->id;

        Materi::create($data);

        return redirect()->route('konten.materi.index', $idMapel)->with('status', 'Materi berhasil ditambahkan.');
    }

    public function edit(Materi $materi)
    {
        $idMapel = $materi->topik->bab->id_mapel;

        return view('materi.form', [
            'idMapel' => $idMapel,
            'materi' => $materi,
            'daftarBab' => $this->babDenganTopik($idMapel),
        ]);
    }

    public function update(Request $request, Materi $materi)
    {
        $idMapel = $materi->topik->bab->id_mapel;
        $data = $this->validasi($request, $idMapel, $materi);
        $data = $this->isiSesuaiTipe($request, $data, $materi);

        $materi->update($data);

        return redirect()->route('konten.materi.index', $idMapel)->with('status', 'Materi berhasil diubah.');
    }

    public function destroy(Materi $materi)
    {
        $idMapel = $materi->topik->bab->id_mapel;

        if ($materi->path_berkas) {
            Storage::disk('public')->delete($materi->path_berkas);
        }
        $materi->delete();

        return redirect()->route('konten.materi.index', $idMapel)->with('status', 'Materi berhasil dihapus.');
    }

    private function babDenganTopik(int $idMapel)
    {
        return Bab::where('id_mapel', $idMapel)->with('topik')->orderBy('urutan')->get();
    }

    private function validasi(Request $request, int $idMapel, ?Materi $materi = null): array
    {
        $tipe = $request->input('tipe');
        $adaBerkasLama = $materi && $materi->tipe === 'pdf' && $materi->path_berkas;

        return $request->validate([
            'id_topik' => [
                'required',
                Rule::exists('topik', 'id_topik')->where(
                    fn ($q) => $q->whereIn('id_bab', Bab::where('id_mapel', $idMapel)->select('id_bab'))
                ),
            ],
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

