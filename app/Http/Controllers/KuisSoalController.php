<?php

namespace App\Http\Controllers;

use App\Models\Kuis;
use App\Models\KunciJawaban;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Topik;
use App\Services\KuisAccessGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola butir soal yang terlampir pada sebuah kuis/ujian (PBI-12 / BA-19).
 */
class KuisSoalController extends Controller
{
    public function __construct(
        private readonly KuisAccessGuard $guard,
    ) {
    }

    public function index(Request $request, Kuis $kuis)
    {
        $this->guard->pastikanPemilikKuisAtauAdmin($kuis, auth()->user());

        $kuis->load(['kelas.mataPelajaran', 'soal.kunci', 'soal.mataPelajaran', 'soal.topik']);

        $cariSoal = trim((string) $request->query('cari_soal', ''));
        $tipeSoal = trim((string) $request->query('tipe_soal', ''));
        $idTerlampir = $kuis->soal->pluck('id_soal')->all();

        $bankSoalTersedia = Soal::with(['mataPelajaran', 'topik', 'kunci'])
            ->where('status', 'aktif')
            ->when(! empty($idTerlampir), fn ($q) => $q->whereNotIn('id_soal', $idTerlampir))
            ->when(in_array($tipeSoal, ['pilihan_ganda', 'benar_salah', 'isian', 'uraian'], true), fn ($q) => $q->where('tipe', $tipeSoal))
            ->when($cariSoal !== '', fn ($q) => $q->where('pernyataan', 'like', "%{$cariSoal}%"))
            ->orderByDesc('id_soal')
            ->get();

        $namaBankMap = (Schema::hasTable('bank_soal') && Schema::hasColumn('soal', 'id_bank_soal'))
            ? DB::table('bank_soal')->pluck('nama', 'id_bank_soal')->all()
            : [];

        return view('kuis.soal', [
            'kuis'             => $kuis,
            'bankSoalTersedia' => $bankSoalTersedia,
            'namaBankMap'      => $namaBankMap,
            'daftarMapel'      => MataPelajaran::orderBy('nama')->get(),
            'daftarTopik'      => Topik::with('bab')->orderBy('judul')->get(),
            'cariSoal'         => $cariSoal,
            'tipeSoal'         => $tipeSoal,
        ]);
    }

    public function attach(Request $request, Kuis $kuis)
    {
        $this->guard->pastikanPemilikKuisAtauAdmin($kuis, auth()->user());

        $validated = $request->validate([
            'id_soal' => ['required', 'integer', Rule::exists('soal', 'id_soal')->where('status', 'aktif')],
            'bobot'   => ['required', 'integer', 'min:1', 'max:100'],
            'urutan'  => ['nullable', 'integer', 'min:1'],
        ], [
            'id_soal.required' => 'Pilih butir soal dari bank soal.',
            'id_soal.exists'   => 'Butir soal tidak ditemukan atau sudah berstatus arsip.',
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

    public function createAndAttach(Request $request, Kuis $kuis)
    {
        $this->guard->pastikanPemilikKuisAtauAdmin($kuis, auth()->user());

        $validated = $this->validasiSoalBaru($request);
        $this->pastikanTopikSesuaiMapel((int) $validated['id_mapel'], ! empty($validated['id_topik']) ? (int) $validated['id_topik'] : null);
        $hasOpsiColumns = Schema::hasColumn('soal', 'opsi_a');
        $pernyataan = $this->formatPernyataan($validated, $hasOpsiColumns);

        DB::transaction(function () use ($kuis, $validated, $pernyataan, $hasOpsiColumns) {
            $idSoal = DB::table('soal')->insertGetId(
                $this->payloadSoal($validated, $pernyataan, $hasOpsiColumns)
            );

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

    public function updatePivot(Request $request, Kuis $kuis, Soal $soal)
    {
        $this->guard->pastikanPemilikKuisAtauAdmin($kuis, auth()->user());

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

    public function detach(Kuis $kuis, Soal $soal)
    {
        $this->guard->pastikanPemilikKuisAtauAdmin($kuis, auth()->user());

        $kuis->soal()->detach($soal->id_soal);

        return redirect()->route('kuis.soal.index', $kuis)
            ->with('success', 'Butir soal berhasil dilepas dari kuis.');
    }

    private function validasiSoalBaru(Request $request): array
    {
        $rules = [
            'id_mapel'      => ['required', 'integer', 'exists:mata_pelajaran,id_mapel'],
            'id_topik'      => ['nullable', 'integer', 'exists:topik,id_topik'],
            'tipe'          => ['required', 'in:pilihan_ganda,benar_salah,isian,uraian'],
            'pernyataan'    => ['required', 'string'],
            'opsi_a'        => ['nullable', 'string'],
            'opsi_b'        => ['nullable', 'string'],
            'opsi_c'        => ['nullable', 'string'],
            'opsi_d'        => ['nullable', 'string'],
            'jawaban_benar' => $request->input('tipe') === 'uraian' ? ['nullable', 'string'] : ['required', 'string'],
            'pembahasan'    => ['nullable', 'string'],
            'bobot'         => ['required', 'integer', 'min:1', 'max:100'],
        ];

        return $request->validate($rules, [
            'pernyataan.required'    => 'Pernyataan soal wajib diisi.',
            'jawaban_benar.required' => 'Kunci jawaban wajib diisi untuk soal penilaian otomatis.',
        ]);
    }

    private function formatPernyataan(array $validated, bool $hasOpsiColumns): string
    {
        $pernyataan = trim($validated['pernyataan']);
        if ($hasOpsiColumns || $validated['tipe'] !== 'pilihan_ganda') {
            return $pernyataan;
        }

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

        return $pernyataan;
    }

    private function payloadSoal(array $validated, string $pernyataan, bool $hasOpsiColumns): array
    {
        $payload = [
            'id_mapel'   => (int) $validated['id_mapel'],
            'id_topik'   => ! empty($validated['id_topik']) ? (int) $validated['id_topik'] : null,
            'tipe'       => $validated['tipe'],
            'pernyataan' => $pernyataan,
            'versi'      => 1,
            'status'     => 'aktif',
        ];

        if ($hasOpsiColumns) {
            $payload['opsi_a'] = $validated['opsi_a'] ?? null;
            $payload['opsi_b'] = $validated['opsi_b'] ?? null;
            $payload['opsi_c'] = $validated['opsi_c'] ?? null;
            $payload['opsi_d'] = $validated['opsi_d'] ?? null;
            if (Schema::hasColumn('soal', 'bobot')) {
                $payload['bobot'] = (int) $validated['bobot'];
            }
        }

        return $payload;
    }

    private function pastikanTopikSesuaiMapel(int $idMapel, ?int $idTopik): void
    {
        if (! $idTopik) {
            return;
        }

        $topik = Topik::with('bab')->find($idTopik);
        if (! $topik || ! $topik->bab || (int) $topik->bab->id_mapel !== $idMapel) {
            throw ValidationException::withMessages([
                'id_topik' => 'Topik yang dipilih tidak termasuk dalam mata pelajaran soal.',
            ]);
        }
    }
}
