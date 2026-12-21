<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveBankSoalRequest;
use App\Http\Requests\SaveSoalManualRequest;
use App\Models\BankSoal;
use App\Models\KunciJawaban;
use App\Models\Soal;
use App\Models\Topik;
use App\Services\BankSoalService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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

    public function __construct(
        private readonly BankSoalService $bankSoalService,
    ) {
    }

    public function index(Request $request)
    {
        $query = BankSoal::query()
            ->withCount(['soalAktif as jumlah_soal'])
            ->orderByDesc('id_bank_soal');

        $this->terapkanFilterBank($query, $request);
        $daftarMapel = $this->bankSoalService->daftarMapel();

        return view('pengajar.konten.soal.index', [
            'daftarBankSoal' => $query->get(),
            'daftarMapel' => $daftarMapel,
            'mapelById' => $daftarMapel->keyBy('id_mapel'),
            'daftarJenjang' => $this->bankSoalService->daftarJenjang(),
            'tingkatKesulitan' => self::TINGKAT_KESULITAN,
        ]);
    }

    public function storeBank(Request $request): RedirectResponse
    {
        $bankSoal = BankSoal::create(SaveBankSoalRequest::validasi($request));
        $pesan = 'Bank soal "' . $bankSoal->nama . '" berhasil dibuat. Klik menu Soal untuk mulai mengisi soal.';

        return redirect()->route('pengajar.soal.index')->with('success', $pesan);
    }

    public function updateBank(Request $request, BankSoal $bankSoal): RedirectResponse
    {
        $data = SaveBankSoalRequest::validasi($request);
        $mapelBerubah = (int) $bankSoal->id_mapel !== (int) $data['id_mapel'];

        if ($mapelBerubah && $this->bankSoalService->mapelBankTerkunci($bankSoal)) {
            return redirect()
                ->route('pengajar.soal.index')
                ->withErrors(['id_mapel' => 'Mata pelajaran bank soal tidak dapat diubah karena sebagian soal di dalamnya sudah digunakan pada kuis.']);
        }

        DB::transaction(function () use ($bankSoal, $data, $mapelBerubah) {
            $bankSoal->update($data);
            if ($mapelBerubah) {
                $this->bankSoalService->sinkronkanMapelSoalAktif($bankSoal, (int) $data['id_mapel']);
            }
        });

        return redirect()->route('pengajar.soal.index')->with('success', 'Informasi bank soal berhasil diperbarui.');
    }

    public function destroyBank(BankSoal $bankSoal): RedirectResponse
    {
        $idSoalList = Soal::where('id_bank_soal', $bankSoal->id_bank_soal)->pluck('id_soal')->all();

        if (! empty($this->bankSoalService->idSoalYangDipakaiKuis($idSoalList))) {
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
        $mapelById = $this->bankSoalService->daftarMapel()->keyBy('id_mapel');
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
            'dipakai' => $this->bankSoalService->idSoalYangDipakaiKuis($daftarSoal->pluck('id_soal')->all()),
            'totalBobotAktif' => (int) $bankSoal->soalAktif()->sum('bobot'),
        ]);
    }

    /**
     * Halaman cetak lembar soal (tanpa kunci jawaban dan pembahasan).
     */
    public function cetakBank(BankSoal $bankSoal)
    {
        $daftarSoal = $bankSoal->soalAktif()->orderBy('id_soal')->get();
        $mapel = $this->bankSoalService->daftarMapel()->firstWhere('id_mapel', $bankSoal->id_mapel);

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
        $data = SaveSoalManualRequest::validasi($request, $bankSoal);
        DB::transaction(fn () => $this->bankSoalService->simpanSoalBaruBesertaKunci($bankSoal, $data, 1));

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

        $data = SaveSoalManualRequest::validasi($request, $bankSoal);
        $sudahDipakaiKuis = $this->bankSoalService->sudahDipakaiKuis($soal->id_soal);

        DB::transaction(fn () => $this->bankSoalService->prosesPerubahanSoal($bankSoal, $soal, $data, $sudahDipakaiKuis));

        $pesan = $sudahDipakaiKuis
            ? 'Soal sudah dipakai kuis: versi baru dibuat dan versi lama diarsipkan.'
            : 'Soal berhasil diperbarui.';

        return redirect()->route('pengajar.soal.bank.show', $bankSoal)->with('success', $pesan);
    }

    public function destroySoal(BankSoal $bankSoal, Soal $soal): RedirectResponse
    {
        abort_unless((int) $soal->id_bank_soal === (int) $bankSoal->id_bank_soal, 404);

        if ($this->bankSoalService->sudahDipakaiKuis($soal->id_soal)) {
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
        $kata = trim((string) $request->input('q', ''));
        if ($kata !== '') {
            $pola = $this->polaPencarianLike($kata);
            $query->where(fn ($q) => $q->where('nama', 'like', $pola)
                ->orWhere('deskripsi', 'like', $pola));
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

        $kata = trim((string) $request->input('q', ''));
        if ($kata !== '') {
            $query->where('pernyataan', 'like', $this->polaPencarianLike($kata));
        }

        return $query->get();
    }

    private function polaPencarianLike(string $kata): string
    {
        return '%' . addcslashes($kata, '\\%_') . '%';
    }
}
