<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTugasRequest;
use App\Http\Requests\UpdateTugasRequest;
use App\Models\Pengajar;
use App\Models\Tugas;
use App\Services\EvaluasiAktivitasService;
use App\Support\EvaluasiHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TugasController extends Controller
{
    public function __construct(
        private readonly EvaluasiAktivitasService $aktivitas,
    ) {
    }
    /**
     * Tampilkan daftar tugas untuk pengajar dan siswa.
     */
    public function index()
    {
        $user = auth()->user();
        $role = EvaluasiHelper::peran($user);

        if ($role === 'pengajar' || $role === 'admin') {
            $query = Tugas::withCount('pengumpulan')->orderBy('created_at', 'desc');
            if ($role === 'pengajar') {
                $this->scopeTugasMilikPengajar($query, $user);
            }
            $daftarTugas = $query->get();

            return view('dashboard.pengajar', compact('daftarTugas'));
        }

        // Siswa: melihat tugas yang aktif / untuk kelasnya beserta status pengumpulan pribadi
        $daftarTugas = Tugas::with('pengajar')
            ->orderBy('batas_waktu', 'asc')
            ->get();

        $idSiswa = $user->siswa?->id_siswa;
        $pengumpulanSaya = $idSiswa
            ? \App\Models\PengumpulanTugas::where('id_siswa', $idSiswa)
                ->orderByDesc('versi')
                ->get()
                ->unique('id_tugas')
                ->keyBy('id_tugas')
            : collect();

        return view('dashboard.siswa', compact('daftarTugas', 'pengumpulanSaya'));
    }

    /**
     * Membuat tugas baru.
     * Memicu pesan/notifikasi ke siswa.
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        if (! in_array(EvaluasiHelper::peran($user), ['pengajar', 'admin'], true)) {
            abort(403, 'Hanya pengajar atau admin yang dapat membuat tugas.');
        }

        $uid = EvaluasiHelper::userId($user);
        $pengajar = EvaluasiHelper::resolvePengajar($user);
        $validated = $request->validate(StoreTugasRequest::aturan(), StoreTugasRequest::pesan());

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('lampiran_tugas', 'public');
        }

        $tugas = Tugas::create([
            'id_pengajar'        => $pengajar->id_pengajar,
            'user_id'            => $uid,
            'judul'              => $validated['judul'],
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'lampiran'           => $lampiranPath,
            'kelas'              => $validated['kelas'],
            'batas_waktu'        => Carbon::parse($validated['batas_waktu']),
            'metode_pengumpulan' => $validated['metode_pengumpulan'] ?? 'berkas',
            'status'             => 'aktif',
        ]);

        $this->aktivitas->catatAudit($uid, 'buat', 'tugas', (int) $tugas->id_tugas, $request->ip());
        $this->aktivitas->kirimNotifikasiKeSiswaKelas(
            $tugas->id_kelas,
            'tugas',
            "Tugas baru '{$tugas->judul}' untuk kelas {$tugas->kelas} telah diterbitkan."
        );

        return redirect()->back()->with('success', "Tugas '{$tugas->judul}' berhasil dibuat! Notifikasi otomatis telah dikirim ke siswa kelas {$tugas->kelas}.");
    }

    /**
     * Mengubah informasi tugas (judul, deskripsi, kelas, metode pengumpulan, lampiran).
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
            $this->hapusLampiranJikaTidakDipakai($tugas->lampiran, (int) $tugas->id_tugas);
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

        $validated = $request->validate([
            'batas_waktu' => ['required', 'date'],
        ], [
            'batas_waktu.required' => 'Batas waktu baru wajib diisi.',
        ]);

        $tugas->update([
            'batas_waktu' => Carbon::parse($validated['batas_waktu']),
            'status'      => 'aktif', // jika diperpanjang otomatis diaktifkan kembali
        ]);

        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'ubah', 'tugas', (int) $tugas->id_tugas, $request->ip());
        $this->aktivitas->kirimNotifikasiKeSiswaKelas(
            $tugas->id_kelas,
            'tugas',
            "Batas waktu tugas '{$tugas->judul}' diperpanjang hingga " . Carbon::parse($tugas->batas_waktu)->translatedFormat('d M Y H:i') . '.'
        );

        return redirect()->back()->with('success', "Batas waktu tugas '{$tugas->judul}' berhasil diperpanjang hingga " . Carbon::parse($tugas->batas_waktu)->translatedFormat('d M Y H:i') . ".");
    }

    /**
     * Membuka atau menutup tugas.
     */
    public function toggleStatus(Tugas $tugas)
    {
        $this->authorizeAccess($tugas);

        $statusLama = $tugas->status;
        $statusBaru = $statusLama === 'aktif' ? 'ditutup' : 'aktif';

        $tugas->update(['status' => $statusBaru]);
        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'ubah', 'tugas', (int) $tugas->id_tugas);

        $pesan = $statusBaru === 'ditutup'
            ? "Tugas '{$tugas->judul}' berhasil ditutup."
            : "Tugas '{$tugas->judul}' berhasil dibuka kembali.";

        return redirect()->back()->with('success', $pesan);
    }

    /**
     * Menghapus tugas.
     * Aturan: Kalau sudah ada pengumpulan, tugas hanya ditutup, tidak dihapus.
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
        $this->hapusLampiranJikaTidakDipakai($tugas->lampiran, $idTugas);
        $tugas->delete();
        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'hapus', 'tugas', $idTugas);

        return redirect()->back()->with('success', "Tugas '{$judul}' berhasil dihapus permanen.");
    }

    /**
     * Duplikat tugas ke kelas lain.
     */
    public function duplikat(Request $request, Tugas $tugas)
    {
        $this->authorizeAccess($tugas);

        $validated = $request->validate([
            'kelas'       => ['required', 'string', 'max:50'],
            'batas_waktu' => ['nullable', 'date'],
        ], [
            'kelas.required' => 'Kelas tujuan duplikasi wajib dipilih.',
        ]);

        $user = auth()->user();
        $uid = EvaluasiHelper::userId($user);
        $pengajar = EvaluasiHelper::resolvePengajar($user);
        $kelasTujuan = \App\Models\Kelas::where('nama', 'like', "%{$validated['kelas']}%")->value('id_kelas')
            ?? $tugas->id_kelas;

        $lampiranSalinan = null;
        if ($tugas->lampiran && Storage::disk('public')->exists($tugas->lampiran)) {
            $ext = pathinfo($tugas->lampiran, PATHINFO_EXTENSION);
            $lampiranSalinan = 'lampiran_tugas/' . Str::uuid() . ($ext !== '' ? '.' . $ext : '');
            Storage::disk('public')->copy($tugas->lampiran, $lampiranSalinan);
        }

        $salinan = Tugas::create([
            'id_kelas'           => $kelasTujuan,
            'id_pengajar'        => $pengajar->id_pengajar,
            'user_id'            => $uid,
            'judul'              => $tugas->judul,
            'deskripsi'          => $tugas->deskripsi,
            'lampiran'           => $lampiranSalinan,
            'kelas'              => $validated['kelas'],
            'batas_waktu'        => ! empty($validated['batas_waktu']) ? Carbon::parse($validated['batas_waktu']) : $tugas->batas_waktu,
            'metode_pengumpulan' => $tugas->metode_pengumpulan ?? 'berkas',
            'status'             => 'aktif',
        ]);

        $this->aktivitas->catatAudit($uid, 'buat', 'tugas', (int) $salinan->id_tugas, $request->ip());

        return redirect()->back()->with('success', "Tugas '{$salinan->judul}' berhasil diduplikat ke kelas {$salinan->kelas}.");
    }

    /**
     * Ekspor rekap daftar tugas ke format CSV.
     */
    public function exportCsv()
    {
        $user = auth()->user();
        $role = EvaluasiHelper::peran($user);
        if (! in_array($role, ['pengajar', 'admin'], true)) {
            abort(403, 'Hanya pengajar atau admin yang dapat mengekspor rekap tugas.');
        }

        $query = Tugas::withCount('pengumpulan')->orderByDesc('id_tugas');
        if ($role === 'pengajar') {
            $this->scopeTugasMilikPengajar($query, $user);
        }
        $daftarTugas = $query->get();

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['ID', 'Judul', 'Kelas', 'Metode', 'Batas Waktu', 'Status', 'Jumlah Pengumpulan']);
        foreach ($daftarTugas as $t) {
            fputcsv($handle, [
                $t->id_tugas,
                $t->judul,
                $t->kelas,
                $t->metode_pengumpulan ?? 'berkas',
                $t->batas_waktu ? $t->batas_waktu->format('Y-m-d H:i') : '-',
                $t->status,
                $t->pengumpulan_count ?? 0,
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="rekap-tugas-belajaryuk.csv"',
        ]);
    }

    private function authorizeAccess(Tugas $tugas): void
    {
        $user = auth()->user();
        $role = EvaluasiHelper::peran($user);

        if (! in_array($role, ['pengajar', 'admin'], true) || ($role !== 'admin' && ! $this->adalahPemilikTugas($tugas, $user))) {
            abort(403, 'Anda tidak memiliki hak untuk mengelola tugas ini.');
        }
    }

    private function resolvePengajarId($user): ?int
    {
        $id = Pengajar::where('id_pengguna', EvaluasiHelper::userId($user))->value('id_pengajar');

        return $id !== null ? (int) $id : null;
    }

    private function scopeTugasMilikPengajar($query, $user): void
    {
        $uid = EvaluasiHelper::userId($user);
        $pengajarId = $this->resolvePengajarId($user);

        $query->where(function ($q) use ($uid, $pengajarId) {
            if ($pengajarId !== null) {
                $q->where('id_pengajar', $pengajarId)
                    ->orWhere(function ($sub) use ($uid) {
                        $sub->whereNull('id_pengajar')
                            ->where('user_id', $uid);
                    });
            } else {
                $q->whereNull('id_pengajar')
                    ->where('user_id', $uid);
            }
        });
    }

    private function adalahPemilikTugas(Tugas $tugas, $user): bool
    {
        $uid = EvaluasiHelper::userId($user);
        $pengajarId = $this->resolvePengajarId($user);

        if ($pengajarId !== null && $tugas->id_pengajar !== null) {
            return (int) $tugas->id_pengajar === $pengajarId;
        }

        if ($tugas->user_id !== null && (int) $tugas->user_id === $uid) {
            if ($tugas->id_pengajar === null) {
                return true;
            }

            $pemilikUid = Pengajar::where('id_pengajar', $tugas->id_pengajar)->value('id_pengguna');

            return $pemilikUid === null || (int) $pemilikUid === $uid;
        }

        return false;
    }

    private function hapusLampiranJikaTidakDipakai(?string $path, int $kecualiIdTugas): void
    {
        if (! $path) {
            return;
        }

        $dipakaiTugasLain = Tugas::where('lampiran', $path)
            ->where('id_tugas', '!=', $kecualiIdTugas)
            ->exists();

        if (! $dipakaiTugasLain && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}

