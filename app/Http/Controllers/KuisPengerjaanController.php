<?php

namespace App\Http\Controllers;

use App\Models\JawabanKuis;
use App\Models\Kuis;
use App\Models\Siswa;
use App\Services\EvaluasiAktivitasService;
use App\Services\KuisAccessGuard;
use App\Services\KuisGradingService;
use App\Support\CsvExporter;
use App\Support\EvaluasiHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mengelola pengerjaan kuis siswa, auto-grading, rekap hasil,
 * penilaian manual uraian, dan ekspor CSV hasil kuis (PBI-12 / BA-19).
 */
class KuisPengerjaanController extends Controller
{
    public function __construct(
        private readonly KuisAccessGuard $guard,
        private readonly KuisGradingService $gradingService,
        private readonly EvaluasiAktivitasService $aktivitas,
    ) {
    }

    public function kerjakan(Kuis $kuis)
    {
        $user = auth()->user();
        $peran = EvaluasiHelper::peran($user);

        if ($peran === 'siswa') {
            $siswa = EvaluasiHelper::resolveSiswa($user);
            $this->guard->pastikanAnggotaKelasKuis($kuis, $siswa);

            if ($this->siswaSudahMengerjakan($kuis, $siswa)) {
                return redirect()->route('kuis.hasil', $kuis)
                    ->with('success', 'Anda sudah mengerjakan kuis ini. Berikut hasil pengerjaan Anda.');
            }
            if (! $kuis->sedangBerlangsung()) {
                return redirect()->route('kuis.index')->with('error', $this->alasanTidakAktif($kuis));
            }
        } else {
            $this->guard->pastikanPemilikKuisAtauAdmin($kuis, $user);
        }

        $kuis->load(['kelas.mataPelajaran', 'soal.kunci']);
        if ($kuis->soal->isEmpty()) {
            return redirect()->route('kuis.index')->with('error', 'Kuis belum memiliki butir soal.');
        }

        return view('kuis.kerjakan', ['kuis' => $kuis, 'peran' => $peran]);
    }

    public function submit(Request $request, Kuis $kuis)
    {
        $user = auth()->user();
        if (EvaluasiHelper::peran($user) !== 'siswa') {
            abort(403, 'Hanya siswa yang dapat mengirimkan jawaban kuis.');
        }

        $siswa = EvaluasiHelper::resolveSiswa($user);
        $this->guard->pastikanAnggotaKelasKuis($kuis, $siswa);
        $kuis->load(['soal.kunci']);

        if (! $kuis->sedangBerlangsung()) {
            return redirect()->route('kuis.index')
                ->with('error', 'Kuis sedang tidak aktif atau di luar jadwal pengerjaan.');
        }
        if ($kuis->soal->isEmpty()) {
            return redirect()->route('kuis.index')->with('error', 'Kuis belum memiliki butir soal.');
        }

        $sudahPernahKirim = $this->simpanJawabanTransaksi($kuis, $siswa, (array) $request->input('jawaban', []));
        if ($sudahPernahKirim) {
            return redirect()->route('kuis.hasil', $kuis)
                ->with('error', 'Anda sudah mengirimkan jawaban untuk kuis ini sebelumnya.');
        }

        $this->aktivitas->catatAudit(EvaluasiHelper::userId($user), 'buat', 'jawaban_kuis', (int) $kuis->id_kuis);

        return redirect()->route('kuis.hasil', $kuis)
            ->with('success', "Jawaban kuis '{$kuis->judul}' berhasil dikirim dan dinilai otomatis untuk soal objektif.");
    }

    public function hasil(Kuis $kuis)
    {
        $user = auth()->user();
        $peran = EvaluasiHelper::peran($user);

        if ($peran === 'siswa') {
            return $this->hasilSiswa($kuis, EvaluasiHelper::resolveSiswa($user));
        }

        $this->guard->pastikanPemilikKuisAtauAdmin($kuis, $user);

        return $this->hasilPengelola($kuis, $peran);
    }

    public function nilaiJawaban(Request $request, Kuis $kuis, JawabanKuis $jawaban)
    {
        $this->guard->pastikanPemilikKuisAtauAdmin($kuis, auth()->user());

        if ((int) $jawaban->id_kuis !== (int) $kuis->id_kuis) {
            abort(404);
        }

        $soalKuis = $kuis->soal()->where('kuis_soal.id_soal', $jawaban->id_soal)->first();
        $bobotMaks = (float) ($soalKuis?->pivot?->bobot ?? 100);

        $validated = $request->validate([
            'skor'      => ['required', 'numeric', 'min:0', "max:{$bobotMaks}"],
            'penilaian' => ['nullable', 'string', 'max:500'],
        ], ['skor.max' => "Skor maksimal untuk butir soal ini adalah {$bobotMaks}."]);

        $jawaban->update([
            'skor'      => (float) $validated['skor'],
            'penilaian' => $validated['penilaian'] ?? 'Dinilai oleh pengajar',
        ]);

        $this->aktivitas->catatAudit(EvaluasiHelper::userId(auth()->user()), 'ubah', 'jawaban_kuis', (int) $jawaban->id_jawaban);
        $this->aktivitas->kirimNotifikasi(
            $jawaban->siswa?->id_pengguna,
            'kuis',
            "Jawaban uraian Anda pada kuis '{$kuis->judul}' telah dinilai ({$jawaban->skor} poin)."
        );

        return redirect()->route('kuis.hasil', $kuis)->with('success', 'Nilai jawaban uraian berhasil disimpan.');
    }

    public function exportHasilCsv(Kuis $kuis)
    {
        $this->guard->pastikanPemilikKuisAtauAdmin($kuis, auth()->user());

        $kuis->load('soal');
        $totalBobot = $kuis->totalBobot();

        $rekap = JawabanKuis::with(['siswa.pengguna'])
            ->where('id_kuis', $kuis->id_kuis)
            ->orderBy('id_siswa')
            ->get()
            ->groupBy('id_siswa')
            ->map(function (Collection $rows) use ($totalBobot) {
                $siswaModel = $rows->first()->siswa;
                $skor = (float) $rows->sum(fn ($r) => (float) ($r->skor ?? 0));
                $persen = $totalBobot > 0 ? round(($skor / $totalBobot) * 100, 1) : 0;

                return [
                    $siswaModel?->nis ?? '-',
                    $siswaModel?->pengguna?->nama ?? 'Siswa',
                    $rows->count(),
                    $skor,
                    $totalBobot,
                    $persen . '%',
                    $rows->whereNull('skor')->count(),
                ];
            })
            ->values()
            ->all();

        return CsvExporter::toResponse(
            ['NIS', 'Nama Siswa', 'Jumlah Dijawab', 'Skor Diperoleh', 'Bobot Maksimal', 'Persentase', 'Uraian Menunggu'],
            $rekap,
            'hasil-kuis-' . $kuis->id_kuis . '.csv'
        );
    }

    private function hasilSiswa(Kuis $kuis, Siswa $siswa)
    {
        $this->guard->pastikanAnggotaKelasKuis($kuis, $siswa);
        $kuis->load(['kelas.mataPelajaran', 'soal.kunci']);

        $jawabanSaya = JawabanKuis::with('soal.kunci')
            ->where('id_kuis', $kuis->id_kuis)
            ->where('id_siswa', $siswa->id_siswa)
            ->get()
            ->keyBy('id_soal');

        if ($jawabanSaya->isEmpty()) {
            return redirect()->route('kuis.index')->with('error', 'Anda belum mengerjakan kuis ini.');
        }

        return view('kuis.hasil', [
            'kuis'        => $kuis,
            'peran'       => 'siswa',
            'jawabanSaya' => $jawabanSaya,
            'totalSkor'   => (float) $jawabanSaya->sum(fn ($j) => (float) ($j->skor ?? 0)),
            'totalBobot'  => $kuis->totalBobot(),
            'adaMenunggu' => $jawabanSaya->contains(fn ($j) => $j->skor === null),
        ]);
    }

    private function hasilPengelola(Kuis $kuis, string $peran)
    {
        $kuis->load(['kelas.mataPelajaran', 'soal.kunci']);

        $semuaJawaban = JawabanKuis::with(['siswa.pengguna', 'soal.kunci'])
            ->where('id_kuis', $kuis->id_kuis)
            ->orderBy('id_siswa')
            ->orderBy('id_jawaban')
            ->get();

        $rekapPerSiswa = $semuaJawaban->groupBy('id_siswa')->map(fn (Collection $rows) => [
            'siswa'      => $rows->first()->siswa,
            'jawaban'    => $rows->keyBy('id_soal'),
            'totalSkor'  => (float) $rows->sum(fn ($r) => (float) ($r->skor ?? 0)),
            'jumlahSoal' => $rows->count(),
            'menunggu'   => $rows->whereNull('skor')->count(),
        ])->values();

        return view('kuis.hasil', [
            'kuis'          => $kuis,
            'peran'         => $peran,
            'rekapPerSiswa' => $rekapPerSiswa,
            'analitik'      => $this->gradingService->hitungAnalitikKelas($kuis, $rekapPerSiswa),
            'analisisSoal'  => $this->gradingService->hitungAnalisisButirSoal($kuis, $semuaJawaban),
            'totalBobot'    => $kuis->totalBobot(),
        ]);
    }

    private function simpanJawabanTransaksi(Kuis $kuis, Siswa $siswa, array $jawabanInput): bool
    {
        return DB::transaction(function () use ($kuis, $siswa, $jawabanInput): bool {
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
    }

    private function siswaSudahMengerjakan(Kuis $kuis, Siswa $siswa): bool
    {
        return JawabanKuis::where('id_kuis', $kuis->id_kuis)
            ->where('id_siswa', $siswa->id_siswa)
            ->exists();
    }

    private function alasanTidakAktif(Kuis $kuis): string
    {
        return match (true) {
            $kuis->status === 'draf'                               => 'Kuis ini masih berupa draf dan belum dibuka.',
            $kuis->status === 'selesai'                            => 'Kuis ini telah selesai.',
            $kuis->mulai_pada && now()->lt($kuis->mulai_pada)      => 'Kuis baru dibuka pada ' . $kuis->mulai_pada->translatedFormat('d M Y H.i') . '.',
            $kuis->selesai_pada && now()->gt($kuis->selesai_pada)  => 'Waktu pengerjaan kuis telah berakhir.',
            default                                                => 'Kuis belum dapat dikerjakan saat ini.',
        };
    }
}
