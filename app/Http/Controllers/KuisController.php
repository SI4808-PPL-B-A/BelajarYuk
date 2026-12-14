<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveKuisRequest;
use App\Models\JawabanKuis;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\KunciJawaban;
use App\Models\MataPelajaran;
use App\Models\Pengajar;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Topik;
use App\Services\EvaluasiAktivitasService;
use App\Services\KuisGradingService;
use App\Support\EvaluasiHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengelola Kuis & Ujian (PBI-12 / BA-19):
 * CRUD kuis, pengelolaan butir soal, pengerjaan siswa + penilaian otomatis PG/Benar-Salah/Isian,
 * serta penilaian manual soal uraian oleh pengajar.
 */
class KuisController extends Controller
{
    public function __construct(
        private readonly KuisGradingService $gradingService,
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

        $siswaAktif = null;
        if ($peran === 'siswa') {
            $siswaAktif = EvaluasiHelper::resolveSiswa($user);
            $kelasSiswaIds = Schema::hasTable('anggota_kelas')
                ? DB::table('anggota_kelas')->where('id_siswa', $siswaAktif->id_siswa)->pluck('id_kelas')
                : collect();

            $query->whereIn('status', ['aktif', 'selesai'])
                ->whereIn('id_kelas', $kelasSiswaIds);
        } elseif ($peran === 'pengajar') {
            $pengajarId = Pengajar::where('id_pengguna', EvaluasiHelper::userId($user))->value('id_pengajar');
            if ($pengajarId !== null) {
                $query->where('id_pengajar', (int) $pengajarId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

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

        $daftarKuis = $query->get();

        $pesertaPerKuis = JawabanKuis::select('id_kuis', DB::raw('COUNT(DISTINCT id_siswa) as total_peserta'))
            ->groupBy('id_kuis')
            ->pluck('total_peserta', 'id_kuis');

        $statusPengerjaanSaya = collect();
        if ($peran === 'siswa') {
            $siswa = $siswaAktif ?? EvaluasiHelper::resolveSiswa($user);
            $statusPengerjaanSaya = JawabanKuis::where('id_siswa', $siswa->id_siswa)
                ->get()
                ->groupBy('id_kuis')
                ->map(function ($rows) {
                    return [
                        'sudah'     => true,
                        'totalSkor' => (float) $rows->sum(fn ($r) => (float) ($r->skor ?? 0)),
                        'menunggu'  => $rows->contains(fn ($r) => $r->skor === null),
                    ];
                });
        }

        $daftarKelas = Kelas::with('mataPelajaran')->orderBy('nama')->get();

        return view('kuis.index', [
            'peran'                => $peran,
            'daftarKuis'           => $daftarKuis,
            'daftarKelas'          => $daftarKelas,
            'pesertaPerKuis'       => $pesertaPerKuis,
            'statusPengerjaanSaya' => $statusPengerjaanSaya,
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

        $uid = EvaluasiHelper::userId(auth()->user());
        $this->aktivitas->catatAudit($uid, 'buat', 'kuis', (int) $kuis->id_kuis, $request->ip());
        if ($kuis->status === 'aktif') {
            $this->aktivitas->kirimNotifikasiKeSiswaKelas($kuis->id_kelas, 'kuis', "Kuis baru '{$kuis->judul}' telah diterbitkan.");
        }

        return redirect()->route('kuis.soal.index', $kuis)
            ->with('success', "Kuis '{$kuis->judul}' berhasil dibuat. Silakan pilih atau tambahkan butir soal.");
    }

    public function update(SaveKuisRequest $request, Kuis $kuis)
    {
        $this->pastikanPemilikKuisAtauAdmin($kuis);
        $validated = $request->validated();

        $kuis->update([
            'id_kelas'     => (int) $validated['id_kelas'],
            'judul'        => $validated['judul'],
            'mulai_pada'   => ! empty($validated['mulai_pada']) ? Carbon::parse($validated['mulai_pada']) : null,
            'selesai_pada' => ! empty($validated['selesai_pada']) ? Carbon::parse($validated['selesai_pada']) : null,
            'status'       => $validated['status'],
        ]);

        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'ubah', 'kuis', (int) $kuis->id_kuis, $request->ip());

        return redirect()->route('kuis.index')
            ->with('success', "Informasi kuis '{$kuis->judul}' berhasil diperbarui.");
    }

    public function destroy(Kuis $kuis)
    {
        $this->pastikanPemilikKuisAtauAdmin($kuis);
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

    public function soalIndex(Kuis $kuis)
    {
        $this->pastikanPemilikKuisAtauAdmin($kuis);

        $kuis->load(['kelas.mataPelajaran', 'soal.kunci', 'soal.mataPelajaran', 'soal.topik']);

        $idTerlampir = $kuis->soal->pluck('id_soal')->all();
        $bankSoalTersedia = Soal::with(['mataPelajaran', 'topik', 'kunci'])
            ->where('status', 'aktif')
            ->when(! empty($idTerlampir), fn ($q) => $q->whereNotIn('id_soal', $idTerlampir))
            ->orderByDesc('id_soal')
            ->get();

        // Dukungan label bank soal jika skema PBI-09 (Manhal) sudah terpasang
        $namaBankMap = [];
        if (Schema::hasTable('bank_soal') && Schema::hasColumn('soal', 'id_bank_soal')) {
            $namaBankMap = DB::table('bank_soal')->pluck('nama', 'id_bank_soal')->all();
        }

        $daftarMapel = MataPelajaran::orderBy('nama')->get();
        $daftarTopik = Topik::with('bab')->orderBy('judul')->get();

        return view('kuis.soal', [
            'kuis'             => $kuis,
            'bankSoalTersedia' => $bankSoalTersedia,
            'namaBankMap'      => $namaBankMap,
            'daftarMapel'      => $daftarMapel,
            'daftarTopik'      => $daftarTopik,
        ]);
    }

    public function attachSoal(Request $request, Kuis $kuis)
    {
        $this->pastikanPemilikKuisAtauAdmin($kuis);

        $validated = $request->validate([
            'id_soal' => ['required', 'integer', 'exists:soal,id_soal'],
            'bobot'   => ['required', 'integer', 'min:1', 'max:100'],
            'urutan'  => ['nullable', 'integer', 'min:1'],
        ], [
            'id_soal.required' => 'Pilih butir soal dari bank soal.',
            'bobot.required'   => 'Bobot nilai soal wajib diisi.',
        ]);

        $urutan = $validated['urutan'] ?? (((int) $kuis->soal()->max('kuis_soal.urutan')) + 1);

        $kuis->soal()->syncWithoutDetaching([
            (int) $validated['id_soal'] => [
                'bobot'  => (int) $validated['bobot'],
                'urutan' => (int) $urutan,
            ],
        ]);

        return redirect()->route('kuis.soal.index', $kuis)
            ->with('success', 'Butir soal berhasil ditambahkan ke kuis.');
    }

    public function createAndAttachSoal(Request $request, Kuis $kuis)
    {
        $this->pastikanPemilikKuisAtauAdmin($kuis);

        $rules = [
            'id_mapel'      => ['required', 'integer', 'exists:mata_pelajaran,id_mapel'],
            'id_topik'      => ['nullable', 'integer', 'exists:topik,id_topik'],
            'tipe'          => ['required', 'in:pilihan_ganda,benar_salah,isian,uraian'],
            'pernyataan'    => ['required', 'string'],
            'opsi_a'        => ['nullable', 'string'],
            'opsi_b'        => ['nullable', 'string'],
            'opsi_c'        => ['nullable', 'string'],
            'opsi_d'        => ['nullable', 'string'],
            'jawaban_benar' => ['nullable', 'string'],
            'pembahasan'    => ['nullable', 'string'],
            'bobot'         => ['required', 'integer', 'min:1', 'max:100'],
        ];

        if ($request->input('tipe') !== 'uraian') {
            $rules['jawaban_benar'] = ['required', 'string'];
        }

        $validated = $request->validate($rules, [
            'pernyataan.required'    => 'Pernyataan soal wajib diisi.',
            'jawaban_benar.required' => 'Kunci jawaban wajib diisi untuk soal penilaian otomatis.',
        ]);

        $hasOpsiColumns = Schema::hasColumn('soal', 'opsi_a');
        $pernyataan = trim($validated['pernyataan']);

        // Jika kolom opsi_a..d (dari PBI-09) belum ada di tabel soal, sisipkan opsi ke teks pernyataan secara terstruktur.
        if (! $hasOpsiColumns && $validated['tipe'] === 'pilihan_ganda') {
            $barisOpsi = [];
            foreach (['A' => 'opsi_a', 'B' => 'opsi_b', 'C' => 'opsi_c', 'D' => 'opsi_d'] as $huruf => $kunciInput) {
                $val = trim((string) ($validated[$kunciInput] ?? ''));
                if ($val !== '') {
                    $barisOpsi[] = "{$huruf}. {$val}";
                }
            }
            if (! empty($barisOpsi) && ! preg_match('/^\s*A\s*[\.\)]/m', $pernyataan)) {
                $pernyataan .= "\n" . implode("\n", $barisOpsi);
            }
        }

        DB::transaction(function () use ($kuis, $validated, $pernyataan, $hasOpsiColumns) {
            $insertSoal = [
                'id_mapel'   => (int) $validated['id_mapel'],
                'id_topik'   => ! empty($validated['id_topik']) ? (int) $validated['id_topik'] : null,
                'tipe'       => $validated['tipe'],
                'pernyataan' => $pernyataan,
                'versi'      => 1,
                'status'     => 'aktif',
            ];

            if ($hasOpsiColumns) {
                $insertSoal['opsi_a'] = $validated['opsi_a'] ?? null;
                $insertSoal['opsi_b'] = $validated['opsi_b'] ?? null;
                $insertSoal['opsi_c'] = $validated['opsi_c'] ?? null;
                $insertSoal['opsi_d'] = $validated['opsi_d'] ?? null;
                if (Schema::hasColumn('soal', 'bobot')) {
                    $insertSoal['bobot'] = (int) $validated['bobot'];
                }
            }

            $idSoal = DB::table('soal')->insertGetId($insertSoal);

            if (! empty($validated['jawaban_benar']) || ! empty($validated['pembahasan'])) {
                KunciJawaban::create([
                    'id_soal'       => $idSoal,
                    'jawaban_benar' => trim((string) ($validated['jawaban_benar'] ?? '-')),
                    'pembahasan'    => $validated['pembahasan'] ?? null,
                ]);
            }

            $urutanBerikut = ((int) $kuis->soal()->max('kuis_soal.urutan')) + 1;
            $kuis->soal()->attach($idSoal, [
                'bobot'  => (int) $validated['bobot'],
                'urutan' => $urutanBerikut,
            ]);
        });

        return redirect()->route('kuis.soal.index', $kuis)
            ->with('success', 'Butir soal baru berhasil dibuat dan dilampirkan ke kuis.');
    }

    public function detachSoal(Kuis $kuis, Soal $soal)
    {
        $this->pastikanPemilikKuisAtauAdmin($kuis);

        $kuis->soal()->detach($soal->id_soal);

        return redirect()->route('kuis.soal.index', $kuis)
            ->with('success', 'Butir soal berhasil dilepas dari kuis.');
    }

    public function updateSoalPivot(Request $request, Kuis $kuis, Soal $soal)
    {
        $this->pastikanPemilikKuisAtauAdmin($kuis);

        $validated = $request->validate([
            'bobot'  => ['required', 'integer', 'min:1', 'max:100'],
            'urutan' => ['required', 'integer', 'min:1'],
        ]);

        $kuis->soal()->updateExistingPivot($soal->id_soal, [
            'bobot'  => (int) $validated['bobot'],
            'urutan' => (int) $validated['urutan'],
        ]);

        return redirect()->route('kuis.soal.index', $kuis)
            ->with('success', 'Bobot dan urutan butir soal berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, Kuis $kuis)
    {
        $this->pastikanPemilikKuisAtauAdmin($kuis);

        $validated = $request->validate([
            'status' => ['required', 'in:draf,aktif,selesai'],
        ]);

        $kuis->update(['status' => $validated['status']]);
        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'ubah', 'kuis', (int) $kuis->id_kuis, $request->ip());
        if ($validated['status'] === 'aktif') {
            $this->aktivitas->kirimNotifikasiKeSiswaKelas($kuis->id_kelas, 'kuis', "Kuis '{$kuis->judul}' kini aktif dan siap dikerjakan.");
        }

        return redirect()->route('kuis.index')
            ->with('success', "Status kuis '{$kuis->judul}' berhasil diubah menjadi " . ucfirst($validated['status']) . '.');
    }

    public function duplikat(Request $request, Kuis $kuis)
    {
        $this->pastikanPemilikKuisAtauAdmin($kuis);

        $validated = $request->validate([
            'id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
            'judul'    => ['nullable', 'string', 'max:255'],
        ], [
            'id_kelas.required' => 'Kelas tujuan duplikasi wajib dipilih.',
        ]);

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

        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'buat', 'kuis', (int) $salinan->id_kuis, $request->ip());

        return redirect()->route('kuis.soal.index', $salinan)
            ->with('success', "Kuis '{$salinan->judul}' beserta {$kuis->soal->count()} butir soal berhasil diduplikat sebagai Draf.");
    }

    public function kerjakan(Kuis $kuis)
    {
        $user = auth()->user();
        $peran = EvaluasiHelper::peran($user);

        if ($peran === 'siswa') {
            $siswa = EvaluasiHelper::resolveSiswa($user);
            $this->pastikanAnggotaKelasKuis($kuis, $siswa);
        } else {
            $this->pastikanPemilikKuisAtauAdmin($kuis);
        }

        $kuis->load(['kelas.mataPelajaran', 'soal.kunci']);

        if ($peran === 'siswa') {
            $sudahMengerjakan = JawabanKuis::where('id_kuis', $kuis->id_kuis)
                ->where('id_siswa', $siswa->id_siswa)
                ->exists();

            if ($sudahMengerjakan) {
                return redirect()->route('kuis.hasil', $kuis)
                    ->with('success', 'Anda sudah mengerjakan kuis ini. Berikut hasil pengerjaan Anda.');
            }

            if (! $kuis->sedangBerlangsung()) {
                $alasan = match (true) {
                    $kuis->status === 'draf' => 'Kuis ini masih berupa draf dan belum dibuka.',
                    $kuis->status === 'selesai' => 'Kuis ini telah selesai.',
                    $kuis->mulai_pada && now()->lt($kuis->mulai_pada) => 'Kuis baru dibuka pada ' . $kuis->mulai_pada->translatedFormat('d M Y H.i') . '.',
                    $kuis->selesai_pada && now()->gt($kuis->selesai_pada) => 'Waktu pengerjaan kuis telah berakhir.',
                    default => 'Kuis belum dapat dikerjakan saat ini.',
                };

                return redirect()->route('kuis.index')->with('error', $alasan);
            }
        }

        if ($kuis->soal->isEmpty()) {
            return redirect()->route('kuis.index')
                ->with('error', 'Kuis belum memiliki butir soal.');
        }

        return view('kuis.kerjakan', [
            'kuis'  => $kuis,
            'peran' => $peran,
        ]);
    }

    public function submit(Request $request, Kuis $kuis)
    {
        $user = auth()->user();
        if (EvaluasiHelper::peran($user) !== 'siswa') {
            abort(403, 'Hanya siswa yang dapat mengirimkan jawaban kuis.');
        }

        $siswa = EvaluasiHelper::resolveSiswa($user);
        $this->pastikanAnggotaKelasKuis($kuis, $siswa);

        $kuis->load(['soal.kunci']);

        if (! $kuis->sedangBerlangsung()) {
            return redirect()->route('kuis.index')
                ->with('error', 'Kuis sedang tidak aktif atau di luar jadwal pengerjaan.');
        }

        if ($kuis->soal->isEmpty()) {
            return redirect()->route('kuis.index')
                ->with('error', 'Kuis belum memiliki butir soal.');
        }

        $jawabanInput = (array) $request->input('jawaban', []);

        $sudahPernahKirim = DB::transaction(function () use ($kuis, $siswa, $jawabanInput): bool {
            $sudahAda = JawabanKuis::where('id_kuis', $kuis->id_kuis)
                ->where('id_siswa', $siswa->id_siswa)
                ->lockForUpdate()
                ->exists();

            if ($sudahAda) {
                return true;
            }

            foreach ($kuis->soal as $soal) {
                $jawabanSiswa = trim((string) ($jawabanInput[$soal->id_soal] ?? ''));
                $bobot = (float) ($soal->pivot->bobot ?? 1);
                $hasil = $this->gradingService->evaluasiJawaban($soal, $jawabanSiswa, $bobot);

                JawabanKuis::create([
                    'id_kuis'          => $kuis->id_kuis,
                    'id_siswa'         => $siswa->id_siswa,
                    'id_soal'          => $soal->id_soal,
                    'pilihan_terpilih' => $jawabanSiswa,
                    'skor'             => $hasil['skor'],
                    'penilaian'        => $hasil['penilaian'],
                ]);
            }

            return false;
        });

        if ($sudahPernahKirim) {
            return redirect()->route('kuis.hasil', $kuis)
                ->with('error', 'Anda sudah mengirimkan jawaban untuk kuis ini sebelumnya.');
        }

        $this->aktivitas->catatAudit(EvaluasiHelper::userId($user), 'buat', 'jawaban_kuis', (int) $kuis->id_kuis, $request->ip());

        return redirect()->route('kuis.hasil', $kuis)
            ->with('success', "Jawaban kuis '{$kuis->judul}' berhasil dikirim dan dinilai otomatis untuk soal objektif.");
    }

    public function hasil(Kuis $kuis)
    {
        $user = auth()->user();
        $peran = EvaluasiHelper::peran($user);

        if ($peran === 'siswa') {
            $siswa = EvaluasiHelper::resolveSiswa($user);
            $this->pastikanAnggotaKelasKuis($kuis, $siswa);

            $kuis->load(['kelas.mataPelajaran', 'soal.kunci']);
            $jawabanSaya = JawabanKuis::with('soal.kunci')
                ->where('id_kuis', $kuis->id_kuis)
                ->where('id_siswa', $siswa->id_siswa)
                ->get()
                ->keyBy('id_soal');

            if ($jawabanSaya->isEmpty()) {
                return redirect()->route('kuis.index')
                    ->with('error', 'Anda belum mengerjakan kuis ini.');
            }

            $totalSkor = (float) $jawabanSaya->sum(fn ($j) => (float) ($j->skor ?? 0));
            $totalBobot = $kuis->totalBobot();
            $adaMenunggu = $jawabanSaya->contains(fn ($j) => $j->skor === null);

            return view('kuis.hasil', [
                'kuis'        => $kuis,
                'peran'       => $peran,
                'jawabanSaya' => $jawabanSaya,
                'totalSkor'   => $totalSkor,
                'totalBobot'  => $totalBobot,
                'adaMenunggu' => $adaMenunggu,
            ]);
        }

        // Pengajar / Admin
        $this->pastikanPemilikKuisAtauAdmin($kuis);
        $kuis->load(['kelas.mataPelajaran', 'soal.kunci']);

        $semuaJawaban = JawabanKuis::with(['siswa.pengguna', 'soal.kunci'])
            ->where('id_kuis', $kuis->id_kuis)
            ->orderBy('id_siswa')
            ->orderBy('id_jawaban')
            ->get();

        $rekapPerSiswa = $semuaJawaban->groupBy('id_siswa')->map(function ($rows) {
            $siswaModel = $rows->first()->siswa;

            return [
                'siswa'      => $siswaModel,
                'jawaban'    => $rows->keyBy('id_soal'),
                'totalSkor'  => (float) $rows->sum(fn ($r) => (float) ($r->skor ?? 0)),
                'jumlahSoal' => $rows->count(),
                'menunggu'   => $rows->whereNull('skor')->count(),
            ];
        })->values();

        $analitik = $this->gradingService->hitungAnalitikKelas($kuis, $rekapPerSiswa);
        $analisisSoal = $this->gradingService->hitungAnalisisButirSoal($kuis, $semuaJawaban);

        return view('kuis.hasil', [
            'kuis'          => $kuis,
            'peran'         => $peran,
            'rekapPerSiswa' => $rekapPerSiswa,
            'analitik'      => $analitik,
            'analisisSoal'  => $analisisSoal,
            'totalBobot'    => $kuis->totalBobot(),
        ]);
    }

    public function nilaiJawaban(Request $request, Kuis $kuis, JawabanKuis $jawaban)
    {
        $this->pastikanPemilikKuisAtauAdmin($kuis);

        if ((int) $jawaban->id_kuis !== (int) $kuis->id_kuis) {
            abort(404);
        }

        $soalKuis = $kuis->soal()->where('kuis_soal.id_soal', $jawaban->id_soal)->first();
        $bobotMaks = (float) ($soalKuis?->pivot?->bobot ?? 100);

        $validated = $request->validate([
            'skor'      => ['required', 'numeric', 'min:0', "max:{$bobotMaks}"],
            'penilaian' => ['nullable', 'string', 'max:500'],
        ], [
            'skor.max' => "Skor maksimal untuk butir soal ini adalah {$bobotMaks}.",
        ]);

        $jawaban->update([
            'skor'      => (float) $validated['skor'],
            'penilaian' => $validated['penilaian'] ?? 'Dinilai oleh pengajar',
        ]);

        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'ubah', 'jawaban_kuis', (int) $jawaban->id_jawaban, $request->ip());
        $idPenerima = $jawaban->siswa?->id_pengguna;
        $this->aktivitas->kirimNotifikasi($idPenerima, 'kuis', "Jawaban uraian Anda pada kuis '{$kuis->judul}' telah dinilai ({$jawaban->skor} poin).");

        return redirect()->route('kuis.hasil', $kuis)
            ->with('success', 'Nilai jawaban uraian berhasil disimpan.');
    }

    public function exportHasilCsv(Kuis $kuis)
    {
        $this->pastikanPemilikKuisAtauAdmin($kuis);

        $kuis->load('soal');
        $totalBobot = $kuis->totalBobot();

        $semuaJawaban = JawabanKuis::with(['siswa.pengguna'])
            ->where('id_kuis', $kuis->id_kuis)
            ->orderBy('id_siswa')
            ->get();

        $rekap = $semuaJawaban->groupBy('id_siswa')->map(function ($rows) {
            $siswaModel = $rows->first()->siswa;

            return [
                'nis'        => $siswaModel?->nis ?? '-',
                'nama'       => $siswaModel?->pengguna?->nama ?? 'Siswa',
                'dijawab'    => $rows->count(),
                'skor'       => (float) $rows->sum(fn ($r) => (float) ($r->skor ?? 0)),
                'menunggu'   => $rows->whereNull('skor')->count(),
            ];
        });

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['NIS', 'Nama Siswa', 'Jumlah Dijawab', 'Skor Diperoleh', 'Bobot Maksimal', 'Persentase', 'Uraian Menunggu']);
        foreach ($rekap as $row) {
            $persen = $totalBobot > 0 ? round(($row['skor'] / $totalBobot) * 100, 1) : 0;
            fputcsv($handle, [
                $row['nis'],
                $row['nama'],
                $row['dijawab'],
                $row['skor'],
                $totalBobot,
                $persen . '%',
                $row['menunggu'],
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="hasil-kuis-' . $kuis->id_kuis . '.csv"',
        ]);
    }

    private function pastikanPengajarAtauAdmin(): void
    {
        $peran = EvaluasiHelper::peran(auth()->user());
        if (! in_array($peran, ['pengajar', 'admin'], true)) {
            abort(403, 'Hanya pengajar atau admin yang berhak mengelola kuis dan penilaian.');
        }
    }

    private function pastikanPemilikKuisAtauAdmin(Kuis $kuis): void
    {
        $this->pastikanPengajarAtauAdmin();

        $user = auth()->user();
        if (EvaluasiHelper::peran($user) === 'admin') {
            return;
        }

        $pengajarId = Pengajar::where('id_pengguna', EvaluasiHelper::userId($user))->value('id_pengajar');
        if ($pengajarId === null || (int) $kuis->id_pengajar !== (int) $pengajarId) {
            abort(403, 'Anda hanya berhak mengelola kuis milik Anda sendiri.');
        }
    }

    private function pastikanAnggotaKelasKuis(Kuis $kuis, Siswa $siswa): void
    {
        if (! Schema::hasTable('anggota_kelas')) {
            return;
        }

        $terdaftar = DB::table('anggota_kelas')
            ->where('id_kelas', $kuis->id_kelas)
            ->where('id_siswa', $siswa->id_siswa)
            ->exists();

        if (! $terdaftar) {
            abort(403, 'Anda tidak terdaftar sebagai anggota kelas pada kuis ini.');
        }
    }
}
