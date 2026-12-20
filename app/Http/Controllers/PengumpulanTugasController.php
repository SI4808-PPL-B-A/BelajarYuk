<?php

namespace App\Http\Controllers;

use App\Models\PengumpulanTugas;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Services\EvaluasiAktivitasService;
use App\Services\PengumpulanQueryService;
use App\Services\PengumpulanService;
use App\Services\TugasService;
use App\Support\CsvExporter;
use App\Support\EvaluasiHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Mengelola pengumpulan jawaban tugas siswa serta rekap pengajar (PBI-11 / BA-18).
 */
class PengumpulanTugasController extends Controller
{
    public function __construct(
        private readonly PengumpulanService $pengumpulanService,
        private readonly PengumpulanQueryService $queryService,
        private readonly EvaluasiAktivitasService $aktivitas,
        private readonly TugasService $tugasService,
    ) {
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $peran = EvaluasiHelper::peran($user);
        $filter = [
            'q'      => trim((string) $request->query('q', '')),
            'kelas'  => trim((string) $request->query('kelas', '')),
            'status' => trim((string) $request->query('status', '')),
            'tugas'  => (int) $request->query('tugas', 0),
        ];

        $dataPeran = $peran === 'siswa'
            ? $this->queryService->dataIndexSiswa(EvaluasiHelper::resolveSiswa($user), $filter)
            : $this->queryService->dataIndexPengelola($filter, $user);

        return view('pengumpulan.index', array_merge($dataPeran, [
            'peran'        => $peran,
            'q'            => $filter['q'],
            'filterKelas'  => $filter['kelas'],
            'filterStatus' => $filter['status'],
        ]));
    }

    public function byTugas(Request $request, Tugas $tugas)
    {
        $peran = EvaluasiHelper::peran(auth()->user());
        if ($peran === 'siswa') {
            return redirect()->route('pengumpulan.index', ['tugas' => $tugas->id_tugas]);
        }
        $this->pastikanPengelolaPemilikTugas($tugas);

        $q = trim((string) $request->query('q', ''));
        $filterStatus = trim((string) $request->query('status', ''));

        $semuaTugasIni = PengumpulanTugas::where('id_tugas', $tugas->id_tugas)->get();

        return view('pengumpulan.rekap', [
            'tugas'             => $tugas,
            'daftarPengumpulan' => $this->queryService->daftarRekapTugas($tugas, $q, $filterStatus),
            'belumMengumpulkan' => $this->pengumpulanService->siswaBelumMengumpulkan($tugas),
            'statistik'         => $this->pengumpulanService->hitungStatistik($semuaTugasIni),
            'q'                 => $q,
            'filterStatus'      => $filterStatus,
        ]);
    }

    public function store(Request $request, Tugas $tugas)
    {
        $siswa = $this->pastikanSiswa('Hanya siswa yang dapat mengumpulkan jawaban tugas.');
        if ($tugas->status !== 'aktif') {
            return redirect()->back()->with('error', "Tugas '{$tugas->judul}' sedang ditutup atau masih berstatus draf sehingga tidak menerima pengumpulan baru.");
        }

        $user = auth()->user();
        $aksi = $this->pengumpulanService->normalisasiAksi($request->input('aksi', 'kirim'));
        $pengumpulan = $this->pengumpulanService->simpanPengumpulan($request, $tugas, $siswa, $aksi);

        $this->aktivitas->catatAudit(EvaluasiHelper::userId($user), 'buat', 'pengumpulan_tugas', (int) $pengumpulan->id_pengumpulan);
        if ($aksi === 'kirim') {
            $this->notifikasiPengajar($tugas, $user, "mengumpulkan jawaban untuk tugas '{$tugas->judul}' (Versi {$pengumpulan->versi}).");
        }

        $labelStatus = EvaluasiHelper::labelStatusPengumpulan($pengumpulan->status);
        $pesan = $aksi === 'draf'
            ? "Draf jawaban untuk '{$tugas->judul}' berhasil disimpan (Versi {$pengumpulan->versi})."
            : "Jawaban untuk '{$tugas->judul}' berhasil dikirim (Versi {$pengumpulan->versi} · Status: {$labelStatus}).";

        return redirect()->route('pengumpulan.index')->with('success', $pesan);
    }

    public function update(Request $request, PengumpulanTugas $pengumpulan)
    {
        $this->pastikanPemilikSiswa($pengumpulan, 'mengubah');

        $tugas = $pengumpulan->tugas;
        if (! $tugas || $tugas->status !== 'aktif') {
            return redirect()->back()->with('error', 'Tugas sudah ditutup sehingga jawaban tidak dapat diubah lagi.');
        }
        if ($pengumpulan->nilai !== null) {
            return redirect()->back()->with('error', 'Pengumpulan sudah dinilai oleh pengajar dan terkunci.');
        }

        $user = auth()->user();
        $aksi = $this->pengumpulanService->normalisasiAksi($request->input('aksi', 'kirim'));
        $pengumpulan = $this->pengumpulanService->perbaruiPengumpulan($request, $pengumpulan, $aksi);

        $this->aktivitas->catatAudit(EvaluasiHelper::userId($user), 'ubah', 'pengumpulan_tugas', (int) $pengumpulan->id_pengumpulan);
        if ($aksi === 'kirim') {
            $this->notifikasiPengajar($tugas, $user, "memperbarui jawaban tugas '{$tugas->judul}' ke Versi {$pengumpulan->versi}.");
        }

        $labelStatus = EvaluasiHelper::labelStatusPengumpulan($pengumpulan->status);

        return redirect()->route('pengumpulan.index')
            ->with('success', "Jawaban berhasil diperbarui ke Versi {$pengumpulan->versi} (Status: {$labelStatus}).");
    }

    public function destroy(PengumpulanTugas $pengumpulan)
    {
        $this->pastikanPemilikSiswa($pengumpulan, 'menarik draf');

        if (! $pengumpulan->isDraf() || $pengumpulan->nilai !== null) {
            return redirect()->back()->with('error', 'Pengumpulan yang sudah dikirim atau dinilai tidak dapat ditarik.');
        }

        $this->pengumpulanService->hapusBerkasJikaAda($pengumpulan->resolvedFilePath());
        $idPengumpulan = (int) $pengumpulan->id_pengumpulan;
        $pengumpulan->delete();
        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'hapus', 'pengumpulan_tugas', $idPengumpulan);

        return redirect()->route('pengumpulan.index')->with('success', 'Draf pengumpulan berhasil ditarik.');
    }

    public function download(PengumpulanTugas $pengumpulan)
    {
        $user = auth()->user();
        $peran = EvaluasiHelper::peran($user);

        if ($peran === 'siswa') {
            $this->pastikanPemilikSiswa($pengumpulan, 'mengunduh berkas');
        } else {
            $this->pastikanPengelolaPemilikTugas($pengumpulan->tugas, 'Akses ditolak.');
        }

        $path = $pengumpulan->resolvedFilePath();
        if (! $path || ! Storage::disk('public')->exists($path)) {
            abort(404, 'Berkas pengumpulan tidak ditemukan.');
        }

        return Storage::disk('public')->download($path);
    }

    public function nilai(Request $request, PengumpulanTugas $pengumpulan)
    {
        $this->pastikanPengelolaPemilikTugas($pengumpulan->tugas, 'Hanya pengajar atau admin yang berhak memberi nilai pengumpulan.');

        $validated = $request->validate([
            'nilai'   => ['required', 'integer', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'nilai.required' => 'Nilai wajib diisi.',
            'nilai.min'      => 'Nilai minimal adalah 0.',
            'nilai.max'      => 'Nilai maksimal adalah 100.',
        ]);

        $data = ['nilai' => (int) $validated['nilai']];
        if (array_key_exists('catatan', $validated) && $validated['catatan'] !== null) {
            $data['catatan'] = $validated['catatan'];
        }
        $pengumpulan->update($data);

        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'ubah', 'pengumpulan_tugas', (int) $pengumpulan->id_pengumpulan);
        $idPenerima = $pengumpulan->siswa?->id_pengguna ?? $pengumpulan->user_id;
        $judulTugas = $pengumpulan->tugas?->judul ?? 'Tugas';
        $this->aktivitas->kirimNotifikasi($idPenerima, 'tugas', "Pengumpulan pada tugas '{$judulTugas}' telah diberi nilai: {$pengumpulan->nilai}/100.");

        return redirect()->back()->with('success', "Nilai {$pengumpulan->nilai}/100 berhasil disimpan.");
    }

    public function exportCsv(Tugas $tugas)
    {
        $this->pastikanPengelolaPemilikTugas($tugas, 'Hanya pengajar atau admin yang dapat mengekspor rekap pengumpulan.');

        return CsvExporter::toResponse(
            ['NIS', 'Nama Siswa', 'Versi', 'Status', 'Waktu Kirim', 'Nilai', 'Catatan'],
            $this->queryService->barisCsvRekap($tugas),
            'rekap-pengumpulan-tugas-' . $tugas->id_tugas . '.csv'
        );
    }

    private function pastikanSiswa(string $pesan): Siswa
    {
        $user = auth()->user();
        if (EvaluasiHelper::peran($user) !== 'siswa') {
            abort(403, $pesan);
        }

        return EvaluasiHelper::resolveSiswa($user);
    }

    private function pastikanPemilikSiswa(PengumpulanTugas $pengumpulan, string $aksi): void
    {
        $siswa = $this->pastikanSiswa("Hanya siswa pemilik yang dapat {$aksi} pengumpulan.");
        if ((int) $pengumpulan->id_siswa !== (int) $siswa->id_siswa) {
            abort(403, "Anda tidak berhak {$aksi} pengumpulan milik siswa lain.");
        }
    }

    private function pastikanPengelolaPemilikTugas(?Tugas $tugas, string $pesan = 'Akses ditolak.'): void
    {
        $user = auth()->user();
        $peran = EvaluasiHelper::peran($user);
        if (! in_array($peran, ['pengajar', 'admin'], true)) {
            abort(403, $pesan);
        }

        if ($peran === 'pengajar' && (! $tugas || ! $this->tugasService->adalahPemilikTugas($tugas, $user))) {
            abort(403, 'Anda tidak berhak mengakses pengumpulan tugas milik pengajar lain.');
        }
    }

    private function notifikasiPengajar(Tugas $tugas, $user, string $aksiTeks): void
    {
        $idPengajarPengguna = $tugas->pengajar?->id_pengguna ?? $tugas->user_id;
        $namaSiswa = $user->nama ?? $user->name ?? 'Siswa';
        $this->aktivitas->kirimNotifikasi($idPengajarPengguna, 'tugas', "{$namaSiswa} {$aksiTeks}");
    }
}
