<?php

namespace App\Http\Controllers;

use App\Models\Bab;
use App\Models\BankSoal;
use App\Models\KunciJawaban;
use App\Models\Soal;
use App\Models\Topik;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SoalController extends Controller
{
    public const TINGKAT_KESULITAN = [
        'mudah' => 'Mudah',
        'menengah' => 'Menengah',
        'sulit' => 'Sulit',
    ];

    public const TIPE_SOAL = [
        'pilihan_ganda' => 'Pilihan Ganda',
        'benar_salah' => 'Benar / Salah',
        'isian' => 'Isian Singkat',
        'uraian' => 'Esai',
    ];

    public function index(Request $request)
    {
        $query = BankSoal::query()
            ->withCount(['soalAktif as jumlah_soal'])
            ->orderByDesc('id_bank_soal');

        $this->terapkanFilterBank($query, $request);
        $daftarMapel = $this->daftarMapel();

        return view('pengajar.konten.soal.index', [
            'daftarBankSoal' => $query->get(),
            'daftarMapel' => $daftarMapel,
            'mapelById' => $daftarMapel->keyBy('id_mapel'),
            'daftarJenjang' => $this->daftarJenjang(),
            'tingkatKesulitan' => self::TINGKAT_KESULITAN,
        ]);
    }

    public function storeBank(Request $request): RedirectResponse
    {
        $bankSoal = BankSoal::create($this->validasiBankSoal($request));
        $pesan = 'Bank soal "' . $bankSoal->nama . '" berhasil dibuat. Klik menu Soal untuk mulai mengisi soal.';

        return redirect()->route('pengajar.soal.index')->with('success', $pesan);
    }

    public function updateBank(Request $request, BankSoal $bankSoal): RedirectResponse
    {
        $data = $this->validasiBankSoal($request);
        $mapelBerubah = (int) $bankSoal->id_mapel !== (int) $data['id_mapel'];

        if ($mapelBerubah && $this->mapelBankTerkunci($bankSoal)) {
            return redirect()
                ->route('pengajar.soal.index')
                ->withErrors(['id_mapel' => 'Mata pelajaran bank soal tidak dapat diubah karena sebagian soal di dalamnya sudah digunakan pada kuis.']);
        }

        DB::transaction(function () use ($bankSoal, $data, $mapelBerubah) {
            $bankSoal->update($data);
            if ($mapelBerubah) {
                $this->sinkronkanMapelSoalAktif($bankSoal, (int) $data['id_mapel']);
            }
        });

        return redirect()->route('pengajar.soal.index')->with('success', 'Informasi bank soal berhasil diperbarui.');
    }

    public function destroyBank(BankSoal $bankSoal): RedirectResponse
    {
        $idSoalList = Soal::where('id_bank_soal', $bankSoal->id_bank_soal)->pluck('id_soal')->all();

        if (! empty($this->idSoalYangDipakaiKuis($idSoalList))) {
            return redirect()
                ->route('pengajar.soal.index')
                ->withErrors(['bank_soal' => 'Bank soal tidak dapat dihapus karena sebagian soal di dalamnya sudah digunakan pada kuis.']);
        }

        $bankSoal->delete();

        return redirect()->route('pengajar.soal.index')->with('success', 'Bank soal berhasil dihapus.');
    }

    public function showBank(Request $request, BankSoal $bankSoal)
    {
        $daftarSoal = $this->saringDaftarSoal($request, $bankSoal);
        $mapelById = $this->daftarMapel()->keyBy('id_mapel');
        $daftarTopik = Topik::with('bab')
            ->whereHas('bab', fn ($q) => $q->where('id_mapel', $bankSoal->id_mapel))
            ->orderBy('id_bab')
            ->orderBy('urutan')
            ->get();

        return view('pengajar.konten.soal.show', [
            'bankSoal' => $bankSoal,
            'namaMapel' => $mapelById[$bankSoal->id_mapel]->nama ?? ('Mapel #' . $bankSoal->id_mapel),
            'tingkatKesulitan' => self::TINGKAT_KESULITAN,
            'tipeSoal' => self::TIPE_SOAL,
            'daftarSoal' => $daftarSoal,
            'daftarTopik' => $daftarTopik,
            'dipakai' => $this->idSoalYangDipakaiKuis($daftarSoal->pluck('id_soal')->all()),
            'totalBobotAktif' => (int) $bankSoal->soalAktif()->sum('bobot'),
        ]);
    }

    /**
     * Halaman cetak lembar soal (tanpa kunci jawaban dan pembahasan).
     */
    public function cetakBank(BankSoal $bankSoal)
    {
        $daftarSoal = $bankSoal->soalAktif()->orderBy('id_soal')->get();
        $mapel = $this->daftarMapel()->firstWhere('id_mapel', $bankSoal->id_mapel);

        return view('pengajar.konten.soal.cetak', [
            'bankSoal' => $bankSoal,
            'namaMapel' => $mapel->nama ?? ('Mapel #' . $bankSoal->id_mapel),
            'tingkatKesulitan' => self::TINGKAT_KESULITAN,
            'daftarSoal' => $daftarSoal,
            'totalBobot' => (int) $daftarSoal->sum('bobot'),
        ]);
    }

    public function storeSoal(Request $request, BankSoal $bankSoal): RedirectResponse
    {
        $data = $this->validasiSoalManual($request, $bankSoal);

        DB::transaction(function () use ($bankSoal, $data) {
            $soal = $this->simpanRekamanSoalBaru($bankSoal, $data, 1);
            $this->simpanKunciJawaban($soal, $data);
        });

        return redirect()
            ->route('pengajar.soal.bank.show', $bankSoal)
            ->with('success', 'Soal berhasil ditambahkan ke dalam bank soal.');
    }

    public function updateSoal(Request $request, BankSoal $bankSoal, Soal $soal): RedirectResponse
    {
        abort_unless((int) $soal->id_bank_soal === (int) $bankSoal->id_bank_soal, 404);

        if ($soal->status === 'arsip') {
            return redirect()
                ->route('pengajar.soal.bank.show', $bankSoal)
                ->withErrors(['soal' => 'Soal berstatus arsip tidak dapat diubah.']);
        }

        $data = $this->validasiSoalManual($request, $bankSoal);
        $sudahDipakaiKuis = $this->sudahDipakaiKuis($soal->id_soal);

        DB::transaction(fn () => $this->prosesPerubahanSoal($bankSoal, $soal, $data, $sudahDipakaiKuis));

        $pesan = $sudahDipakaiKuis
            ? 'Soal sudah dipakai kuis: versi baru dibuat dan versi lama diarsipkan.'
            : 'Soal berhasil diperbarui.';

        return redirect()->route('pengajar.soal.bank.show', $bankSoal)->with('success', $pesan);
    }

    public function destroySoal(BankSoal $bankSoal, Soal $soal): RedirectResponse
    {
        abort_unless((int) $soal->id_bank_soal === (int) $bankSoal->id_bank_soal, 404);

        if ($this->sudahDipakaiKuis($soal->id_soal)) {
            $soal->update(['status' => 'arsip']);

            return redirect()
                ->route('pengajar.soal.bank.show', $bankSoal)
                ->with('success', 'Soal sudah tertaut dengan kuis sehingga statusnya diubah menjadi arsip.');
        }

        DB::transaction(function () use ($soal) {
            KunciJawaban::where('id_soal', $soal->id_soal)->delete();
            $soal->delete();
        });

        return redirect()
            ->route('pengajar.soal.bank.show', $bankSoal)
            ->with('success', 'Soal berhasil dihapus dari bank soal.');
    }

    private function terapkanFilterBank(Builder $query, Request $request): void
    {
        if ($request->filled('q')) {
            $kata = trim((string) $request->input('q'));
            $query->where(fn ($q) => $q->where('nama', 'like', '%' . $kata . '%')
                ->orWhere('deskripsi', 'like', '%' . $kata . '%'));
        }
        if ($request->filled('id_mapel')) {
            $query->where('id_mapel', (int) $request->input('id_mapel'));
        }
        if ($request->filled('jenjang')) {
            $query->where('jenjang', (string) $request->input('jenjang'));
        }
        if ($request->filled('tingkat_kesulitan')) {
            $query->where('tingkat_kesulitan', (string) $request->input('tingkat_kesulitan'));
        }
    }

    private function saringDaftarSoal(Request $request, BankSoal $bankSoal): Collection
    {
        $query = Soal::with(['kunci', 'topik.bab'])
            ->where('id_bank_soal', $bankSoal->id_bank_soal)
            ->orderBy('id_soal');

        if ($request->filled('tipe')) {
            $query->where('tipe', (string) $request->input('tipe'));
        }
        $query->where('status', $request->filled('status') ? (string) $request->input('status') : 'aktif');

        if ($request->filled('q')) {
            $query->where('pernyataan', 'like', '%' . trim((string) $request->input('q')) . '%');
        }

        return $query->get();
    }

    private function mapelBankTerkunci(BankSoal $bankSoal): bool
    {
        $adaArsip = Soal::where('id_bank_soal', $bankSoal->id_bank_soal)
            ->where('status', 'arsip')
            ->exists();

        if ($adaArsip) {
            return true;
        }

        $idSoalList = Soal::where('id_bank_soal', $bankSoal->id_bank_soal)->pluck('id_soal')->all();

        return ! empty($this->idSoalYangDipakaiKuis($idSoalList));
    }

    private function sinkronkanMapelSoalAktif(BankSoal $bankSoal, int $idMapelBaru): void
    {
        $idBabBaru = Bab::where('id_mapel', $idMapelBaru)->select('id_bab');
        $idTopikBaru = Topik::whereIn('id_bab', $idBabBaru)->select('id_topik');

        $soalAktif = Soal::where('id_bank_soal', $bankSoal->id_bank_soal)->where('status', 'aktif');
        $soalAktif->update(['id_mapel' => $idMapelBaru]);

        $topikLama = Soal::where('id_bank_soal', $bankSoal->id_bank_soal)->where('status', 'aktif');
        $topikLama->whereNotNull('id_topik');
        $topikLama->whereNotIn('id_topik', $idTopikBaru)->update(['id_topik' => null]);
    }

    private function prosesPerubahanSoal(BankSoal $bankSoal, Soal $soal, array $data, bool $sudahDipakaiKuis): void
    {
        if ($sudahDipakaiKuis) {
            $soal->update(['status' => 'arsip']);
            $versiBaru = $this->simpanRekamanSoalBaru($bankSoal, $data, ((int) $soal->versi) + 1);
            $this->simpanKunciJawaban($versiBaru, $data);

            return;
        }

        $this->isiAtributSoal($soal, $bankSoal, $data);
        $soal->save();

        KunciJawaban::where('id_soal', $soal->id_soal)->delete();
        $this->simpanKunciJawaban($soal, $data);
    }

    private function validasiBankSoal(Request $request): array
    {
        $aturanMapel = ['required', 'integer', 'min:1'];
        if (Schema::hasTable('mata_pelajaran') && DB::table('mata_pelajaran')->exists()) {
            $aturanMapel[] = 'exists:mata_pelajaran,id_mapel';
        }

        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'id_mapel' => $aturanMapel,
            'tingkat_kesulitan' => ['required', Rule::in(array_keys(self::TINGKAT_KESULITAN))],
            'jenjang' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
        ], [
            'nama.required' => 'Nama bank soal wajib diisi.',
            'id_mapel.required' => 'Mata pelajaran wajib dipilih.',
            'tingkat_kesulitan.required' => 'Tingkat kesulitan wajib dipilih.',
            'jenjang.required' => 'Jenjang pendidikan wajib dipilih.',
        ]);
    }

    private function validasiSoalManual(Request $request, BankSoal $bankSoal): array
    {
        if ($request->input('tipe') === 'esai') {
            $request->merge(['tipe' => 'uraian']);
        }

        $data = $this->validasiInputDasarSoal($request, $bankSoal);

        return match ($data['tipe']) {
            'pilihan_ganda' => $this->normalisasiPilihanGanda($data),
            'benar_salah' => $this->normalisasiBenarSalah($data),
            'isian' => $this->normalisasiIsian($data),
            default => $this->normalisasiEsai($data),
        };
    }

    private function validasiInputDasarSoal(Request $request, BankSoal $bankSoal): array
    {
        $existsTopik = Rule::exists('topik', 'id_topik')->where(
            fn ($q) => $q->whereIn('id_bab', Bab::where('id_mapel', $bankSoal->id_mapel)->select('id_bab'))
        );

        return $request->validate([
            'tipe' => ['required', Rule::in(array_keys(self::TIPE_SOAL))],
            'id_topik' => ['nullable', 'integer', $existsTopik],
            'pernyataan' => ['required', 'string'],
            'bobot' => ['required', 'integer', 'min:0', 'max:100'],
            'opsi_a' => ['nullable', 'string'],
            'opsi_b' => ['nullable', 'string'],
            'opsi_c' => ['nullable', 'string'],
            'opsi_d' => ['nullable', 'string'],
            'jawaban_benar' => ['nullable', 'string'],
            'pembahasan' => ['nullable', 'string'],
        ], [
            'tipe.required' => 'Tipe soal wajib dipilih.',
            'id_topik.exists' => 'Topik yang dipilih harus berasal dari mata pelajaran bank soal ini.',
            'pernyataan.required' => 'Teks soal wajib diisi.',
            'bobot.required' => 'Bobot soal wajib diisi.',
            'bobot.min' => 'Bobot soal minimal 0.',
            'bobot.max' => 'Bobot soal maksimal 100 (skala 0–100).',
        ]);
    }

    private function normalisasiPilihanGanda(array $data): array
    {
        $errors = [];
        foreach (['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D'] as $kode => $huruf) {
            $nilai = trim((string) ($data['opsi_' . $kode] ?? ''));
            if ($nilai === '') {
                $errors['opsi_' . $kode] = 'Opsi jawaban ' . $huruf . ' wajib diisi.';
            }
            $data['opsi_' . $kode] = $nilai;
        }

        $kunci = strtoupper(trim((string) ($data['jawaban_benar'] ?? '')));
        if (! in_array($kunci, ['A', 'B', 'C', 'D'], true)) {
            $errors['jawaban_benar'] = 'Pilih kunci jawaban benar (A, B, C, atau D).';
        }
        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        $data['jawaban_benar'] = $kunci;
        $data['pembahasan'] = trim((string) ($data['pembahasan'] ?? '')) ?: null;

        return $data;
    }

    private function normalisasiBenarSalah(array $data): array
    {
        $kunci = ucfirst(strtolower(trim((string) ($data['jawaban_benar'] ?? ''))));
        if (! in_array($kunci, ['Benar', 'Salah'], true)) {
            throw ValidationException::withMessages([
                'jawaban_benar' => 'Pilih kunci jawaban: Benar atau Salah.',
            ]);
        }

        return $this->tanpaOpsiPilihan($data, $kunci);
    }

    private function normalisasiIsian(array $data): array
    {
        $kunci = trim((string) ($data['jawaban_benar'] ?? ''));
        if ($kunci === '') {
            throw ValidationException::withMessages([
                'jawaban_benar' => 'Kunci jawaban isian wajib diisi.',
            ]);
        }

        return $this->tanpaOpsiPilihan($data, $kunci);
    }

    private function normalisasiEsai(array $data): array
    {
        $penjelasan = trim((string) ($data['pembahasan'] ?? ''));
        if ($penjelasan === '') {
            throw ValidationException::withMessages([
                'pembahasan' => 'Penjelasan jawaban wajib diisi untuk soal Esai.',
            ]);
        }

        $data['pembahasan'] = $penjelasan;

        return $this->tanpaOpsiPilihan($data, $penjelasan);
    }

    private function tanpaOpsiPilihan(array $data, string $jawabanBenar): array
    {
        $data['opsi_a'] = null;
        $data['opsi_b'] = null;
        $data['opsi_c'] = null;
        $data['opsi_d'] = null;
        $data['jawaban_benar'] = $jawabanBenar;
        $data['pembahasan'] = trim((string) ($data['pembahasan'] ?? '')) ?: null;

        return $data;
    }

    private function simpanRekamanSoalBaru(BankSoal $bankSoal, array $data, int $versi): Soal
    {
        $soal = new Soal();
        $soal->id_bank_soal = $bankSoal->id_bank_soal;
        $this->isiAtributSoal($soal, $bankSoal, $data);
        $soal->versi = $versi;
        $soal->status = 'aktif';
        $soal->save();

        return $soal;
    }

    private function isiAtributSoal(Soal $soal, BankSoal $bankSoal, array $data): void
    {
        $soal->id_mapel = $bankSoal->id_mapel;
        $soal->id_topik = $data['id_topik'] ?? null;
        $soal->tipe = $data['tipe'];
        $soal->pernyataan = $data['pernyataan'];
        $soal->opsi_a = $data['opsi_a'];
        $soal->opsi_b = $data['opsi_b'];
        $soal->opsi_c = $data['opsi_c'];
        $soal->opsi_d = $data['opsi_d'];
        $soal->bobot = (int) $data['bobot'];
    }

    private function simpanKunciJawaban(Soal $soal, array $data): void
    {
        KunciJawaban::create([
            'id_soal' => $soal->id_soal,
            'jawaban_benar' => $data['jawaban_benar'],
            'pembahasan' => $data['pembahasan'],
        ]);
    }

    private function sudahDipakaiKuis(int $idSoal): bool
    {
        if (! Schema::hasTable('kuis_soal')) {
            return false;
        }

        return DB::table('kuis_soal')->where('id_soal', $idSoal)->exists();
    }

    private function idSoalYangDipakaiKuis(array $idSoalList): array
    {
        if (empty($idSoalList) || ! Schema::hasTable('kuis_soal')) {
            return [];
        }

        $baris = DB::table('kuis_soal')
            ->whereIn('id_soal', $idSoalList)
            ->pluck('id_soal')
            ->all();

        return array_values(array_unique(array_map('intval', $baris)));
    }

    private function daftarMapel(): Collection
    {
        if (Schema::hasTable('mata_pelajaran')) {
            $baris = DB::table('mata_pelajaran')
                ->select('id_mapel', 'nama')
                ->orderBy('nama')
                ->get();

            if ($baris->isNotEmpty()) {
                return $baris;
            }
        }

        return collect([
            (object) ['id_mapel' => 1, 'nama' => 'Mata Pelajaran Umum'],
        ]);
    }

    private function daftarJenjang(): Collection
    {
        $bawaan = ['SD', 'SMP', 'SMA'];

        if (Schema::hasTable('jenjang_pendidikan')) {
            $dariDb = DB::table('jenjang_pendidikan')
                ->orderBy('urutan')
                ->pluck('nama')
                ->all();

            return collect(array_values(array_unique(array_filter(array_merge($dariDb, $bawaan)))));
        }

        return collect($bawaan);
    }
}
