<?php

namespace App\Http\Controllers;

use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Services\EvaluasiAktivitasService;
use App\Services\PengumpulanService;
use App\Support\EvaluasiHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola pengumpulan jawaban tugas siswa serta rekap pengajar (PBI-11 / BA-18).
 */
class PengumpulanTugasController extends Controller
{
    public function __construct(
        private readonly PengumpulanService $pengumpulanService,
        private readonly EvaluasiAktivitasService $aktivitas,
    ) {
    }
    public function index(Request $request)
    {
        $user = auth()->user();
        $peran = EvaluasiHelper::peran($user);
        $q = trim((string) $request->query('q', ''));
        $filterKelas = trim((string) $request->query('kelas', ''));
        $filterStatus = trim((string) $request->query('status', ''));

        if ($peran === 'siswa') {
            $siswa = EvaluasiHelper::resolveSiswa($user);

            $tugasQuery = Tugas::with(['kelasRelasi', 'pengajar.pengguna'])
                ->whereIn('status', ['terbit', 'tutup', 'aktif', 'ditutup'])
                ->orderBy('batas_waktu', 'asc');

            if ($q !== '') {
                $tugasQuery->where(function ($sub) use ($q) {
                    $sub->where('judul', 'like', "%{$q}%")
                        ->orWhere('kelas', 'like', "%{$q}%")
                        ->orWhere('deskripsi', 'like', "%{$q}%");
                });
            }
            if ($filterKelas !== '') {
                $tugasQuery->where('kelas', 'like', "%{$filterKelas}%");
            }

            $daftarTugas = $tugasQuery->get();

            $riwayatSaya = PengumpulanTugas::where('id_siswa', $siswa->id_siswa)
                ->orderByDesc('versi')
                ->orderByDesc('id_pengumpulan')
                ->get()
                ->groupBy('id_tugas');

            $pengumpulanAktif = $riwayatSaya->map(fn ($items) => $items->first());

            if ($filterStatus !== '') {
                $daftarTugas = $daftarTugas->filter(function ($tugas) use ($pengumpulanAktif, $filterStatus) {
                    $p = $pengumpulanAktif->get($tugas->id_tugas);
                    if ($filterStatus === 'belum') {
                        return $p === null;
                    }
                    return $p && $p->status === $filterStatus;
                })->values();
            }

            $tugasDipilihId = (int) $request->query('tugas', 0);

            return view('pengumpulan.index', [
                'peran'            => $peran,
                'daftarTugas'      => $daftarTugas,
                'pengumpulanAktif' => $pengumpulanAktif,
                'riwayatSaya'      => $riwayatSaya,
                'tugasDipilihId'   => $tugasDipilihId,
                'q'                => $q,
                'filterKelas'      => $filterKelas,
                'filterStatus'     => $filterStatus,
            ]);
        }

        // Pengajar & Admin: rekap semua pengumpulan tugas
        $filterTugas = (int) $request->query('tugas', 0);

        $pengumpulanQuery = PengumpulanTugas::with(['tugas.kelasRelasi', 'siswa.pengguna'])
            ->orderByDesc('waktu_kirim')
            ->orderByDesc('id_pengumpulan');

        if ($filterTugas > 0) {
            $pengumpulanQuery->where('id_tugas', $filterTugas);
        }
        if ($filterStatus !== '') {
            $pengumpulanQuery->where('status', $filterStatus);
        }
        if ($filterKelas !== '') {
            $pengumpulanQuery->whereHas('tugas', fn ($tq) => $tq->where('kelas', 'like', "%{$filterKelas}%"));
        }
        if ($q !== '') {
            $pengumpulanQuery->where(function ($sub) use ($q) {
                $sub->whereHas('tugas', fn ($tq) => $tq->where('judul', 'like', "%{$q}%")->orWhere('kelas', 'like', "%{$q}%"))
                    ->orWhereHas('siswa.pengguna', fn ($sq) => $sq->where('nama', 'like', "%{$q}%"))
                    ->orWhereHas('siswa', fn ($sq) => $sq->where('nis', 'like', "%{$q}%"));
            });
        }

        $daftarPengumpulan = $pengumpulanQuery->get();
        $daftarTugasOpsi = Tugas::orderBy('judul')->get();

        return view('pengumpulan.index', [
            'peran'             => $peran,
            'daftarPengumpulan' => $daftarPengumpulan,
            'daftarTugasOpsi'   => $daftarTugasOpsi,
            'q'                 => $q,
            'filterKelas'       => $filterKelas,
            'filterStatus'      => $filterStatus,
            'filterTugas'       => $filterTugas,
        ]);
    }

    public function byTugas(Request $request, Tugas $tugas)
    {
        $user = auth()->user();
        $peran = EvaluasiHelper::peran($user);

        if ($peran === 'siswa') {
            return redirect()->route('pengumpulan.index', ['tugas' => $tugas->id_tugas]);
        }

        if (! in_array($peran, ['pengajar', 'admin'], true)) {
            abort(403, 'Akses ditolak.');
        }

        $q = trim((string) $request->query('q', ''));
        $filterStatus = trim((string) $request->query('status', ''));

        $query = PengumpulanTugas::with(['siswa.pengguna'])
            ->where('id_tugas', $tugas->id_tugas)
            ->orderByDesc('waktu_kirim')
            ->orderByDesc('versi');

        if ($filterStatus !== '') {
            $query->where('status', $filterStatus);
        }
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->whereHas('siswa.pengguna', fn ($sq) => $sq->where('nama', 'like', "%{$q}%"))
                    ->orWhereHas('siswa', fn ($sq) => $sq->where('nis', 'like', "%{$q}%"));
            });
        }

        $daftarPengumpulan = $query->get();

        $semuaTugasIni = PengumpulanTugas::where('id_tugas', $tugas->id_tugas)->get();
        $statistik = $this->pengumpulanService->hitungStatistik($semuaTugasIni);
        $belumMengumpulkan = $this->pengumpulanService->siswaBelumMengumpulkan($tugas);

        return view('pengumpulan.rekap', [
            'tugas'             => $tugas,
            'daftarPengumpulan' => $daftarPengumpulan,
            'belumMengumpulkan' => $belumMengumpulkan,
            'statistik'         => $statistik,
            'q'                 => $q,
            'filterStatus'      => $filterStatus,
        ]);
    }

    public function store(Request $request, Tugas $tugas)
    {
        $user = auth()->user();
        if (EvaluasiHelper::peran($user) !== 'siswa') {
            abort(403, 'Hanya siswa yang dapat mengumpulkan jawaban tugas.');
        }

        if ($tugas->status !== 'aktif') {
            return redirect()->back()->with('error', "Tugas '{$tugas->judul}' sedang ditutup atau masih berstatus draf sehingga tidak menerima pengumpulan baru.");
        }

        $siswa = EvaluasiHelper::resolveSiswa($user);
        $uid = EvaluasiHelper::userId($user);
        $aksi = $request->input('aksi', 'kirim');
        if (! in_array($aksi, ['kirim', 'draf'], true)) {
            $aksi = 'kirim';
        }

        $metode = $tugas->metode_pengumpulan ?: 'berkas';
        $validated = $this->validateSubmission($request, $metode, $aksi === 'kirim', false);

        // Jika siswa sudah punya draf pada tugas ini, perbarui draf tersebut (versi tetap atau baru)
        $drafLama = PengumpulanTugas::where('id_tugas', $tugas->id_tugas)
            ->where('id_siswa', $siswa->id_siswa)
            ->where('status', 'draf')
            ->latest('id_pengumpulan')
            ->first();

        $pathBerkas = $drafLama?->resolvedFilePath();
        if ($request->hasFile('berkas')) {
            if ($pathBerkas && Storage::disk('public')->exists($pathBerkas)) {
                Storage::disk('public')->delete($pathBerkas);
            }
            $pathBerkas = $request->file('berkas')->store('pengumpulan_tugas', 'public');
        }

        $status = $aksi === 'draf'
            ? 'draf'
            : $this->pengumpulanService->tentukanStatusKetepatan($tugas);
        $waktuKirim = $aksi === 'draf' ? null : now();

        if ($drafLama) {
            $drafLama->update([
                'isi_teks'    => $validated['isi_teks'] ?? $drafLama->isi_teks,
                'tautan'      => $validated['tautan'] ?? $drafLama->tautan,
                'path_berkas' => $pathBerkas,
                'berkas'      => $pathBerkas,
                'catatan'     => $validated['catatan'] ?? $drafLama->catatan,
                'waktu_kirim' => $waktuKirim,
                'status'      => $status,
            ]);
            $pengumpulan = $drafLama->refresh();
        } else {
            $pengumpulan = PengumpulanTugas::create([
                'id_tugas'    => $tugas->id_tugas,
                'tugas_id'    => $tugas->id_tugas,
                'id_siswa'    => $siswa->id_siswa,
                'user_id'     => $uid,
                'isi_teks'    => $validated['isi_teks'] ?? null,
                'tautan'      => $validated['tautan'] ?? null,
                'path_berkas' => $pathBerkas,
                'berkas'      => $pathBerkas,
                'catatan'     => $validated['catatan'] ?? null,
                'versi'       => $this->pengumpulanService->versiBerikutnya((int) $tugas->id_tugas, (int) $siswa->id_siswa),
                'waktu_kirim' => $waktuKirim,
                'status'      => $status,
            ]);
        }

        $this->aktivitas->catatAudit($uid, 'buat', 'pengumpulan_tugas', (int) $pengumpulan->id_pengumpulan, $request->ip());
        if ($aksi === 'kirim') {
            $idPengajarPengguna = $tugas->pengajar?->id_pengguna ?? $tugas->user_id;
            $namaSiswa = $user->nama ?? $user->name ?? 'Siswa';
            $this->aktivitas->kirimNotifikasi($idPengajarPengguna, 'tugas', "{$namaSiswa} mengumpulkan jawaban untuk tugas '{$tugas->judul}' (Versi {$pengumpulan->versi}).");
        }

        $labelStatus = EvaluasiHelper::labelStatusPengumpulan($pengumpulan->status);
        $pesan = $aksi === 'draf'
            ? "Draf jawaban untuk '{$tugas->judul}' berhasil disimpan (Versi {$pengumpulan->versi})."
            : "Jawaban untuk '{$tugas->judul}' berhasil dikirim (Versi {$pengumpulan->versi} · Status: {$labelStatus}).";

        return redirect()->route('pengumpulan.index')->with('success', $pesan);
    }

    public function update(Request $request, PengumpulanTugas $pengumpulan)
    {
        $user = auth()->user();
        if (EvaluasiHelper::peran($user) !== 'siswa') {
            abort(403, 'Hanya siswa pemilik yang dapat mengubah pengumpulan jawaban.');
        }

        $siswa = EvaluasiHelper::resolveSiswa($user);
        if ((int) $pengumpulan->id_siswa !== (int) $siswa->id_siswa) {
            abort(403, 'Anda tidak berhak mengubah pengumpulan milik siswa lain.');
        }

        $tugas = $pengumpulan->tugas;
        if (! $tugas || $tugas->status !== 'aktif') {
            return redirect()->back()->with('error', 'Tugas sudah ditutup sehingga jawaban tidak dapat diubah lagi.');
        }

        if ($pengumpulan->nilai !== null) {
            return redirect()->back()->with('error', 'Pengumpulan sudah dinilai oleh pengajar dan terkunci.');
        }

        $aksi = $request->input('aksi', 'kirim');
        if (! in_array($aksi, ['kirim', 'draf'], true)) {
            $aksi = 'kirim';
        }

        $metode = $tugas->metode_pengumpulan ?: 'berkas';
        $sudahAdaBerkas = ! empty($pengumpulan->resolvedFilePath());
        $validated = $this->validateSubmission($request, $metode, $aksi === 'kirim', $sudahAdaBerkas);

        $pathBerkas = $pengumpulan->resolvedFilePath();
        if ($request->hasFile('berkas')) {
            if ($pathBerkas && Storage::disk('public')->exists($pathBerkas)) {
                Storage::disk('public')->delete($pathBerkas);
            }
            $pathBerkas = $request->file('berkas')->store('pengumpulan_tugas', 'public');
        }

        $statusBaru = $aksi === 'draf'
            ? 'draf'
            : $this->pengumpulanService->tentukanStatusKetepatan($tugas);
        $naikVersi = $pengumpulan->isFinal();
        $versiBaru = $naikVersi ? ($pengumpulan->versi + 1) : $pengumpulan->versi;

        $pengumpulan->update([
            'isi_teks'    => $validated['isi_teks'] ?? $pengumpulan->isi_teks,
            'tautan'      => $validated['tautan'] ?? $pengumpulan->tautan,
            'path_berkas' => $pathBerkas,
            'berkas'      => $pathBerkas,
            'catatan'     => $validated['catatan'] ?? $pengumpulan->catatan,
            'versi'       => $versiBaru,
            'waktu_kirim' => $aksi === 'draf' ? null : now(),
            'status'      => $statusBaru,
        ]);

        $this->aktivitas->catatAudit(EvaluasiHelper::userId($user), 'ubah', 'pengumpulan_tugas', (int) $pengumpulan->id_pengumpulan, $request->ip());
        if ($aksi === 'kirim') {
            $idPengajarPengguna = $tugas->pengajar?->id_pengguna ?? $tugas->user_id;
            $namaSiswa = $user->nama ?? $user->name ?? 'Siswa';
            $this->aktivitas->kirimNotifikasi($idPengajarPengguna, 'tugas', "{$namaSiswa} memperbarui jawaban tugas '{$tugas->judul}' ke Versi {$versiBaru}.");
        }

        $labelStatus = EvaluasiHelper::labelStatusPengumpulan($statusBaru);

        return redirect()->route('pengumpulan.index')
            ->with('success', "Jawaban berhasil diperbarui ke Versi {$versiBaru} (Status: {$labelStatus}).");
    }

    public function destroy(PengumpulanTugas $pengumpulan)
    {
        $user = auth()->user();
        if (EvaluasiHelper::peran($user) !== 'siswa') {
            abort(403, 'Hanya siswa pemilik yang dapat menarik draf pengumpulan.');
        }

        $siswa = EvaluasiHelper::resolveSiswa($user);
        if ((int) $pengumpulan->id_siswa !== (int) $siswa->id_siswa) {
            abort(403, 'Anda tidak berhak menghapus pengumpulan milik siswa lain.');
        }

        if (! $pengumpulan->isDraf() || $pengumpulan->nilai !== null) {
            return redirect()->back()->with('error', 'Pengumpulan yang sudah dikirim atau dinilai tidak dapat ditarik.');
        }

        $path = $pengumpulan->resolvedFilePath();
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        $idPengumpulan = (int) $pengumpulan->id_pengumpulan;
        $pengumpulan->delete();
        $this->aktivitas->catatAudit(EvaluasiHelper::userId($user), 'hapus', 'pengumpulan_tugas', $idPengumpulan);

        return redirect()->route('pengumpulan.index')->with('success', 'Draf pengumpulan berhasil ditarik.');
    }

    public function download(PengumpulanTugas $pengumpulan)
    {
        $user = auth()->user();
        $peran = EvaluasiHelper::peran($user);

        if ($peran === 'siswa') {
            $siswa = EvaluasiHelper::resolveSiswa($user);
            if ((int) $pengumpulan->id_siswa !== (int) $siswa->id_siswa) {
                abort(403, 'Anda tidak berhak mengunduh berkas milik siswa lain.');
            }
        } elseif (! in_array($peran, ['pengajar', 'admin'], true)) {
            abort(403, 'Akses ditolak.');
        }

        $path = $pengumpulan->resolvedFilePath();
        if (! $path || ! Storage::disk('public')->exists($path)) {
            abort(404, 'Berkas pengumpulan tidak ditemukan.');
        }

        return Storage::disk('public')->download($path);
    }

    public function nilai(Request $request, PengumpulanTugas $pengumpulan)
    {
        $user = auth()->user();
        if (! in_array(EvaluasiHelper::peran($user), ['pengajar', 'admin'], true)) {
            abort(403, 'Hanya pengajar atau admin yang berhak memberi nilai pengumpulan.');
        }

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

        $this->aktivitas->catatAudit(EvaluasiHelper::userId($user), 'ubah', 'pengumpulan_tugas', (int) $pengumpulan->id_pengumpulan, $request->ip());
        $idPenerima = $pengumpulan->siswa?->id_pengguna ?? $pengumpulan->user_id;
        $judulTugas = $pengumpulan->tugas?->judul ?? 'Tugas';
        $this->aktivitas->kirimNotifikasi($idPenerima, 'tugas', "Pengumpulan pada tugas '{$judulTugas}' telah diberi nilai: {$pengumpulan->nilai}/100.");

        return redirect()->back()->with('success', "Nilai {$pengumpulan->nilai}/100 berhasil disimpan.");
    }

    public function exportCsv(Tugas $tugas)
    {
        if (! in_array(EvaluasiHelper::peran(auth()->user()), ['pengajar', 'admin'], true)) {
            abort(403, 'Hanya pengajar atau admin yang dapat mengekspor rekap pengumpulan.');
        }

        $items = PengumpulanTugas::with(['siswa.pengguna'])
            ->where('id_tugas', $tugas->id_tugas)
            ->orderByDesc('waktu_kirim')
            ->get();

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['NIS', 'Nama Siswa', 'Versi', 'Status', 'Waktu Kirim', 'Nilai', 'Catatan']);
        foreach ($items as $item) {
            fputcsv($handle, [
                $item->siswa?->nis ?? '-',
                $item->siswa?->pengguna?->nama ?? 'Siswa',
                $item->versi,
                $item->labelStatus(),
                $item->waktu_kirim ? $item->waktu_kirim->format('Y-m-d H:i') : '-',
                $item->nilai ?? '-',
                $item->catatan ?? '',
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="rekap-pengumpulan-tugas-' . $tugas->id_tugas . '.csv"',
        ]);
    }

    /**
     * Validasi adaptif berdasarkan metode pengumpulan tugas (berkas, tautan, atau ketikan).
     */
    private function validateSubmission(Request $request, string $metode, bool $wajibFinal, bool $sudahAdaBerkas): array
    {
        $rules = [
            'catatan'  => ['nullable', 'string', 'max:1000'],
            'berkas'   => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,png,jpg,jpeg,zip'],
            'tautan'   => ['nullable', 'url', 'max:500'],
            'isi_teks' => ['nullable', 'string'],
        ];

        if ($wajibFinal) {
            if ($metode === 'berkas' && ! $sudahAdaBerkas) {
                $rules['berkas'] = ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,png,jpg,jpeg,zip'];
            } elseif ($metode === 'tautan') {
                $rules['tautan'] = ['required', 'url', 'max:500'];
            } elseif ($metode === 'ketikan') {
                $rules['isi_teks'] = ['required', 'string'];
            }
        }

        $messages = [
            'berkas.required'   => 'Berkas jawaban wajib diunggah sebelum dikirim.',
            'berkas.mimes'      => 'Format berkas harus PDF, Word, Excel, PPT, Gambar, atau ZIP.',
            'berkas.max'        => 'Ukuran berkas maksimal 10MB.',
            'tautan.required'   => 'Tautan jawaban wajib diisi sebelum dikirim.',
            'tautan.url'        => 'Format tautan harus berupa URL yang valid (contoh: https://...).',
            'isi_teks.required' => 'Teks jawaban wajib diisi sebelum dikirim.',
        ];

        $validated = $request->validate($rules, $messages);

        // Bila draf sama sekali kosong pada semua field, tolak agar tidak menyimpan draf hampa.
        $punyaBerkas = $request->hasFile('berkas') || $sudahAdaBerkas;
        $punyaTautan = ! empty($validated['tautan']);
        $punyaTeks = ! empty($validated['isi_teks']);
        $punyaCatatan = ! empty($validated['catatan']);

        if (! $wajibFinal && ! $punyaBerkas && ! $punyaTautan && ! $punyaTeks && ! $punyaCatatan) {
            throw ValidationException::withMessages([
                'catatan' => 'Isi berkas, tautan, ketikan, atau catatan sebelum menyimpan draf.',
            ]);
        }

        return $validated;
    }
}
