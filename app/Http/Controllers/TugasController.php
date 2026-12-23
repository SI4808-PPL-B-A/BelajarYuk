<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTugasRequest;
use App\Http\Requests\UpdateTugasRequest;
use App\Models\Tugas;
use App\Services\EvaluasiAktivitasService;
use App\Services\TugasService;
use App\Support\CsvExporter;
use App\Support\EvaluasiHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TugasController extends Controller
{
    public function __construct(
        private readonly EvaluasiAktivitasService $aktivitas,
        private readonly TugasService $tugasService,
    ) {
    }

    /**
     * Tampilkan daftar tugas untuk pengajar dan siswa.
     */
    public function index()
    {
        $user = auth()->user();
        $role = EvaluasiHelper::peran($user);

        if (in_array($role, ['pengajar', 'admin'], true)) {
            $daftarTugas = $this->tugasService->daftarTugasUntukPengelola($user);

            return view('dashboard.pengajar', compact('daftarTugas'));
        }

        $daftarTugas = Tugas::with('pengajar')->orderBy('batas_waktu', 'asc')->get();
        $pengumpulanSaya = $this->tugasService->pengumpulanAktifSiswa($user);

        return view('dashboard.siswa', compact('daftarTugas', 'pengumpulanSaya'));
    }

    /**
     * Membuat tugas baru dan memicu notifikasi ke siswa.
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        if (! in_array(EvaluasiHelper::peran($user), ['pengajar', 'admin'], true)) {
            abort(403, 'Hanya pengajar atau admin yang dapat membuat tugas.');
        }

        $validated = $request->validate(StoreTugasRequest::aturan(), StoreTugasRequest::pesan());
        $uid = EvaluasiHelper::userId($user);
        $pengajar = EvaluasiHelper::resolvePengajar($user);

        $tugas = Tugas::create([
            'id_pengajar'        => $pengajar->id_pengajar,
            'user_id'            => $uid,
            'judul'              => $validated['judul'],
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'lampiran'           => $request->hasFile('lampiran')
                ? $request->file('lampiran')->store('lampiran_tugas', 'public')
                : null,
            'kelas'              => $validated['kelas'],
            'batas_waktu'        => Carbon::parse($validated['batas_waktu']),
            'metode_pengumpulan' => $validated['metode_pengumpulan'] ?? 'berkas',
            'status'             => 'aktif',
        ]);

        $this->aktivitas->catatAudit($uid, 'buat', 'tugas', (int) $tugas->id_tugas);
        $this->aktivitas->kirimNotifikasiKeSiswaKelas(
            $tugas->id_kelas,
            'tugas',
            "Tugas baru '{$tugas->judul}' untuk kelas {$tugas->kelas} telah diterbitkan."
        );

        return redirect()->back()->with('success', "Tugas '{$tugas->judul}' berhasil dibuat! Notifikasi otomatis telah dikirim ke siswa kelas {$tugas->kelas}.");
    }

    /**
     * Mengubah informasi tugas.
     */
    public function update(Request $request, Tugas $tugas)
    {
        $this->authorizeAccess($tugas);

        $validated = $request->validate(UpdateTugasRequest::aturan(), UpdateTugasRequest::pesan());
        $data = [
            'judul'     => $validated['judul'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'kelas'     => $validated['kelas'],
        ];

        if (! empty($validated['metode_pengumpulan'])) {
            $data['metode_pengumpulan'] = $validated['metode_pengumpulan'];
        }

        if ($request->hasFile('lampiran')) {
            $this->tugasService->hapusLampiranJikaTidakDipakai($tugas->lampiran, (int) $tugas->id_tugas);
            $data['lampiran'] = $request->file('lampiran')->store('lampiran_tugas', 'public');
        }

        $tugas->update($data);

        return redirect()->back()->with('success', "Informasi tugas '{$tugas->judul}' berhasil diperbarui.");
    }

    /**
     * Memperpanjang batas waktu tugas.
     */
    public function perpanjang(Request $request, Tugas $tugas)
    {
        $this->authorizeAccess($tugas);

        $validated = $request->validate(
            ['batas_waktu' => ['required', 'date']],
            ['batas_waktu.required' => 'Batas waktu baru wajib diisi.']
        );

        $tugas->update([
            'batas_waktu' => Carbon::parse($validated['batas_waktu']),
            'status'      => 'aktif',
        ]);

        $tenggatTeks = Carbon::parse($tugas->batas_waktu)->translatedFormat('d M Y H:i');
        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'ubah', 'tugas', (int) $tugas->id_tugas);
        $this->aktivitas->kirimNotifikasiKeSiswaKelas(
            $tugas->id_kelas,
            'tugas',
            "Batas waktu tugas '{$tugas->judul}' diperpanjang hingga {$tenggatTeks}."
        );

        return redirect()->back()->with('success', "Batas waktu tugas '{$tugas->judul}' berhasil diperpanjang hingga {$tenggatTeks}.");
    }

    /**
     * Membuka atau menutup tugas.
     */
    public function toggleStatus(Tugas $tugas)
    {
        $this->authorizeAccess($tugas);

        $statusBaru = $tugas->status === 'aktif' ? 'ditutup' : 'aktif';
        $tugas->update(['status' => $statusBaru]);
        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'ubah', 'tugas', (int) $tugas->id_tugas);

        $pesan = $statusBaru === 'ditutup'
            ? "Tugas '{$tugas->judul}' berhasil ditutup."
            : "Tugas '{$tugas->judul}' berhasil dibuka kembali.";

        return redirect()->back()->with('success', $pesan);
    }

    /**
     * Menghapus tugas (otomatis ditutup bila sudah ada pengumpulan siswa).
     */
    public function destroy(Tugas $tugas)
    {
        $this->authorizeAccess($tugas);

        $jumlahPengumpulan = $tugas->pengumpulan()->count();
        if ($jumlahPengumpulan > 0) {
            $tugas->update(['status' => 'ditutup']);
            $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'ubah', 'tugas', (int) $tugas->id_tugas);

            return redirect()->back()->with('warning', "Tugas '{$tugas->judul}' tidak dapat dihapus karena sudah ada {$jumlahPengumpulan} pengumpulan siswa. Status tugas otomatis diubah menjadi 'Ditutup'.");
        }

        $idTugas = (int) $tugas->id_tugas;
        $judul = $tugas->judul;
        $this->tugasService->hapusLampiranJikaTidakDipakai($tugas->lampiran, $idTugas);
        $tugas->delete();
        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'hapus', 'tugas', $idTugas);

        return redirect()->back()->with('success', "Tugas '{$judul}' berhasil dihapus permanen.");
    }

    /**
     * Duplikat tugas ke kelas lain beserta salinan fisik lampiran.
     */
    public function duplikat(Request $request, Tugas $tugas)
    {
        $this->authorizeAccess($tugas);

        $validated = $request->validate([
            'kelas'       => ['required', 'string', 'max:50'],
            'batas_waktu' => ['nullable', 'date'],
        ], ['kelas.required' => 'Kelas tujuan duplikasi wajib dipilih.']);

        $user = auth()->user();
        $salinan = $this->tugasService->duplikatTugas(
            $tugas,
            $user,
            $validated['kelas'],
            $validated['batas_waktu'] ?? null
        );
        $this->aktivitas->catatAudit(EvaluasiHelper::userId($user), 'buat', 'tugas', (int) $salinan->id_tugas);

        return redirect()->back()->with('success', "Tugas '{$salinan->judul}' berhasil diduplikat ke kelas {$salinan->kelas}.");
    }

    /**
     * Ekspor rekap daftar tugas ke format CSV.
     */
    public function exportCsv()
    {
        $user = auth()->user();
        if (! in_array(EvaluasiHelper::peran($user), ['pengajar', 'admin'], true)) {
            abort(403, 'Hanya pengajar atau admin yang dapat mengekspor rekap tugas.');
        }

        $daftarTugas = $this->tugasService->daftarTugasUntukPengelola($user, 'id_tugas');

        return CsvExporter::toResponse(
            ['ID', 'Judul', 'Kelas', 'Metode', 'Batas Waktu', 'Status', 'Jumlah Pengumpulan'],
            $this->tugasService->barisCsvRekap($daftarTugas),
            'rekap-tugas-belajaryuk.csv'
        );
    }

    private function authorizeAccess(Tugas $tugas): void
    {
        $user = auth()->user();
        $role = EvaluasiHelper::peran($user);

        if (! in_array($role, ['pengajar', 'admin'], true)
            || ($role !== 'admin' && ! $this->tugasService->adalahPemilikTugas($tugas, $user))) {
            abort(403, 'Anda tidak memiliki hak untuk mengelola tugas ini.');
        }
    }
}
