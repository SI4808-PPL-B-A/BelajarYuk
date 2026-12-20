<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveKuisRequest;
use App\Models\JawabanKuis;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\Siswa;
use App\Services\EvaluasiAktivitasService;
use App\Services\KuisAccessGuard;
use App\Support\EvaluasiHelper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mengelola CRUD, jadwal, status, dan duplikasi Kuis & Ujian (PBI-12 / BA-19).
 * Pengelolaan butir soal berada di KuisSoalController dan pengerjaan/penilaian di KuisPengerjaanController.
 */
class KuisController extends Controller
{
    public function __construct(
        private readonly KuisAccessGuard $guard,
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

        $query = Kuis::with(['kelas.mataPelajaran', 'pengajar.pengguna', 'soal'])
            ->withCount('soal')
            ->orderByDesc('id_kuis');

        $siswaAktif = $this->terapkanCakupanPeran($query, $user, $peran);
        $this->terapkanFilterDaftar($query, $q, $filterKelas, $filterStatus);

        $pesertaPerKuis = JawabanKuis::select('id_kuis', DB::raw('COUNT(DISTINCT id_siswa) as total_peserta'))
            ->groupBy('id_kuis')
            ->pluck('total_peserta', 'id_kuis');

        $daftarKuis = $query->get();
        $statusSaya = $siswaAktif ? $this->statusPengerjaanSiswa($siswaAktif) : collect();

        return view('kuis.index', [
            'peran'                => $peran,
            'daftarKuis'           => $daftarKuis,
            'daftarKelas'          => Kelas::with('mataPelajaran')->orderBy('nama')->get(),
            'pesertaPerKuis'       => $pesertaPerKuis,
            'statusPengerjaanSaya' => $statusSaya,
            'ringkasan'            => $this->ringkasanKuis($daftarKuis, $peran, $pesertaPerKuis, $statusSaya),
            'q'                    => $q,
            'filterKelas'          => $filterKelas,
            'filterStatus'         => $filterStatus,
        ]);
    }

    public function store(SaveKuisRequest $request)
    {
        $validated = $request->validated();
        $pengajar = EvaluasiHelper::resolvePengajar(auth()->user());

        $kuis = Kuis::create([
            'id_kelas'     => (int) $validated['id_kelas'],
            'id_pengajar'  => $pengajar->id_pengajar,
            'judul'        => $validated['judul'],
            'mulai_pada'   => ! empty($validated['mulai_pada']) ? Carbon::parse($validated['mulai_pada']) : null,
            'selesai_pada' => ! empty($validated['selesai_pada']) ? Carbon::parse($validated['selesai_pada']) : null,
            'status'       => $validated['status'],
        ]);

        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'buat', 'kuis', (int) $kuis->id_kuis);
        if ($kuis->status === 'aktif') {
            $this->aktivitas->kirimNotifikasiKeSiswaKelas($kuis->id_kelas, 'kuis', "Kuis baru '{$kuis->judul}' telah diterbitkan.");
        }

        return redirect()->route('kuis.soal.index', $kuis)
            ->with('success', "Kuis '{$kuis->judul}' berhasil dibuat. Silakan pilih atau tambahkan butir soal.");
    }

    public function update(SaveKuisRequest $request, Kuis $kuis)
    {
        $this->guard->pastikanPemilikKuisAtauAdmin($kuis, auth()->user());
        $validated = $request->validated();

        $kuis->update([
            'id_kelas'     => (int) $validated['id_kelas'],
            'judul'        => $validated['judul'],
            'mulai_pada'   => ! empty($validated['mulai_pada']) ? Carbon::parse($validated['mulai_pada']) : null,
            'selesai_pada' => ! empty($validated['selesai_pada']) ? Carbon::parse($validated['selesai_pada']) : null,
            'status'       => $validated['status'],
        ]);

        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'ubah', 'kuis', (int) $kuis->id_kuis);

        return redirect()->route('kuis.index')
            ->with('success', "Informasi kuis '{$kuis->judul}' berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Kuis $kuis)
    {
        $this->guard->pastikanPemilikKuisAtauAdmin($kuis, auth()->user());

        $validated = $request->validate(['status' => ['required', 'in:draf,aktif,selesai']]);
        $kuis->update(['status' => $validated['status']]);

        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'ubah', 'kuis', (int) $kuis->id_kuis);
        if ($validated['status'] === 'aktif') {
            $this->aktivitas->kirimNotifikasiKeSiswaKelas($kuis->id_kelas, 'kuis', "Kuis '{$kuis->judul}' kini aktif dan siap dikerjakan.");
        }

        return redirect()->route('kuis.index')
            ->with('success', "Status kuis '{$kuis->judul}' berhasil diubah menjadi " . ucfirst($validated['status']) . '.');
    }

    public function duplikat(Request $request, Kuis $kuis)
    {
        $this->guard->pastikanPemilikKuisAtauAdmin($kuis, auth()->user());

        $validated = $request->validate([
            'id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
            'judul'    => ['nullable', 'string', 'max:255'],
        ], ['id_kelas.required' => 'Kelas tujuan duplikasi wajib dipilih.']);

        $kuis->load('soal');
        $pengajar = EvaluasiHelper::resolvePengajar(auth()->user());

        $salinan = DB::transaction(function () use ($kuis, $validated, $pengajar) {
            $baru = Kuis::create([
                'id_kelas'     => (int) $validated['id_kelas'],
                'id_pengajar'  => $pengajar->id_pengajar,
                'judul'        => ! empty($validated['judul']) ? $validated['judul'] : $kuis->judul . ' (Salinan)',
                'mulai_pada'   => $kuis->mulai_pada,
                'selesai_pada' => $kuis->selesai_pada,
                'status'       => 'draf',
            ]);

            foreach ($kuis->soal as $soal) {
                $baru->soal()->attach($soal->id_soal, [
                    'bobot'  => (int) ($soal->pivot->bobot ?? 10),
                    'urutan' => (int) ($soal->pivot->urutan ?? 1),
                ]);
            }

            return $baru;
        });

        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'buat', 'kuis', (int) $salinan->id_kuis);

        return redirect()->route('kuis.soal.index', $salinan)
            ->with('success', "Kuis '{$salinan->judul}' beserta {$kuis->soal->count()} butir soal berhasil diduplikat sebagai Draf.");
    }

    public function destroy(Kuis $kuis)
    {
        $this->guard->pastikanPemilikKuisAtauAdmin($kuis, auth()->user());
        $uid = EvaluasiHelper::userId(auth()->user());

        $jumlahJawaban = $kuis->jawaban()->count();
        if ($kuis->status === 'aktif' && $jumlahJawaban > 0) {
            $kuis->update(['status' => 'selesai']);
            $this->aktivitas->catatAudit($uid, 'ubah', 'kuis', (int) $kuis->id_kuis);

            return redirect()->route('kuis.index')
                ->with('warning', "Kuis '{$kuis->judul}' sudah memiliki {$jumlahJawaban} jawaban siswa saat aktif, sehingga status diubah menjadi Selesai agar riwayat nilai tetap aman.");
        }

        $idKuis = (int) $kuis->id_kuis;
        $judul = $kuis->judul;
        $kuis->delete();
        $this->aktivitas->catatAudit($uid, 'hapus', 'kuis', $idKuis);

        return redirect()->route('kuis.index')
            ->with('success', "Kuis '{$judul}' berhasil dihapus permanen.");
    }

    private function terapkanCakupanPeran(Builder $query, $user, string $peran): ?Siswa
    {
        if ($peran === 'siswa') {
            $siswa = EvaluasiHelper::resolveSiswa($user);
            $query->whereIn('status', ['aktif', 'selesai'])
                ->whereIn('id_kelas', $this->guard->kelasIdsSiswa($siswa));

            return $siswa;
        }

        if ($peran === 'pengajar') {
            $pengajarId = $this->guard->pengajarIdPengguna($user);
            if ($pengajarId !== null) {
                $query->where('id_pengajar', $pengajarId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return null;
    }

    private function terapkanFilterDaftar(Builder $query, string $q, string $filterKelas, string $filterStatus): void
    {
        if ($filterStatus !== '' && in_array($filterStatus, ['draf', 'aktif', 'selesai'], true)) {
            $query->where('status', $filterStatus);
        }

        if ($filterKelas !== '') {
            $query->whereHas('kelas', fn ($kq) => $kq->where('nama', 'like', "%{$filterKelas}%"));
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('judul', 'like', "%{$q}%")
                    ->orWhereHas('kelas', fn ($kq) => $kq->where('nama', 'like', "%{$q}%"));
            });
        }
    }

    private function statusPengerjaanSiswa(Siswa $siswa): Collection
    {
        return JawabanKuis::where('id_siswa', $siswa->id_siswa)
            ->get()
            ->groupBy('id_kuis')
            ->map(fn (Collection $rows) => [
                'sudah'     => true,
                'totalSkor' => (float) $rows->sum(fn ($r) => (float) ($r->skor ?? 0)),
                'menunggu'  => $rows->contains(fn ($r) => $r->skor === null),
            ]);
    }

    /**
     * @return array<string, int>
     */
    private function ringkasanKuis(Collection $daftarKuis, string $peran, Collection $pesertaPerKuis, Collection $statusSaya): array
    {
        if ($peran === 'siswa') {
            $sudah = $daftarKuis->filter(fn (Kuis $k) => $statusSaya->has($k->id_kuis))->count();

            return [
                'total'            => $daftarKuis->count(),
                'aktif'            => $daftarKuis->where('status', 'aktif')->count(),
                'sudah_dikerjakan' => $sudah,
                'belum_dikerjakan' => max(0, $daftarKuis->count() - $sudah),
            ];
        }

        $kuisIds = $daftarKuis->pluck('id_kuis');

        return [
            'total'         => $daftarKuis->count(),
            'aktif'         => $daftarKuis->where('status', 'aktif')->count(),
            'draf'          => $daftarKuis->where('status', 'draf')->count(),
            'selesai'       => $daftarKuis->where('status', 'selesai')->count(),
            'total_peserta' => (int) $pesertaPerKuis->only($kuisIds->all())->sum(),
        ];
    }
}
