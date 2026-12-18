<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePercakapanRequest;
use App\Http\Requests\StorePesanRequest;
use App\Models\Pengajar;
use App\Models\PercakapanPribadi;
use App\Models\PesanPribadi;
use App\Services\PercakapanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PercakapanController extends Controller
{
    public function __construct(private readonly PercakapanService $service)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $kataKunci = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $statusFilter = in_array($status, ['terbuka', 'tertutup'], true) ? $status : null;

        $daftarPercakapan = $this->service->daftarPercakapanUntukPengguna($user, $kataKunci, $statusFilter);

        $belumDibacaPerPercakapan = [];
        $totalBelumDibaca = 0;
        foreach ($daftarPercakapan as $item) {
            $jumlah = $this->service->hitungBelumDibaca($item, $user);
            $belumDibacaPerPercakapan[$item->id_percakapan] = $jumlah;
            $totalBelumDibaca += $jumlah;
        }

        $daftarPengajar = collect();
        $percakapanPerPengajar = [];
        if ($user->peran === 'siswa') {
            $daftarPengajar = Pengajar::with('pengguna')
                ->get()
                ->sortBy(fn (Pengajar $p) => strtolower((string) ($p->pengguna?->nama ?? '')))
                ->values();

            $semuaMilikSiswa = $this->service->daftarPercakapanUntukPengguna($user);
            foreach ($semuaMilikSiswa as $item) {
                if (! isset($percakapanPerPengajar[$item->id_pengajar])) {
                    $percakapanPerPengajar[$item->id_pengajar] = $item->id_percakapan;
                }
            }
        }

        return view('percakapan.index', [
            'user' => $user,
            'daftarPercakapan' => $daftarPercakapan,
            'belumDibacaPerPercakapan' => $belumDibacaPerPercakapan,
            'totalBelumDibaca' => $totalBelumDibaca,
            'daftarPengajar' => $daftarPengajar,
            'percakapanPerPengajar' => $percakapanPerPengajar,
            'kataKunci' => $kataKunci,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        if ($user->peran !== 'siswa') {
            abort(403, 'Hanya siswa yang dapat memulai percakapan pribadi baru.');
        }

        if (! $this->service->ambilProfilSiswa($user)) {
            abort(403, 'Profil siswa belum tersedia pada akun Anda.');
        }

        $daftarPengajar = Pengajar::with('pengguna')
            ->get()
            ->sortBy(fn (Pengajar $p) => strtolower((string) ($p->pengguna?->nama ?? '')))
            ->values();

        return view('percakapan.create', [
            'user' => $user,
            'daftarPengajar' => $daftarPengajar,
        ]);
    }

    public function store(StorePercakapanRequest $request): RedirectResponse
    {
        $percakapan = $this->service->bukaAtauBuatPercakapan(
            $request->user(),
            (int) $request->validated('id_pengajar'),
            $request->validated('pesan_pertama')
        );

        return redirect()
            ->route('percakapan.show', $percakapan->id_percakapan)
            ->with('sukses', 'Percakapan pribadi berhasil dibuka.');
    }

    public function show(Request $request, int $id): View
    {
        $user = $request->user();
        $percakapan = PercakapanPribadi::with(['siswa.pengguna', 'pengajar.pengguna'])->findOrFail($id);

        $this->service->pastikanPeserta($user, $percakapan);
        $this->service->tandaiDibacaUntukPenerima($percakapan, $user);

        $daftarPesan = $percakapan->pesan()
            ->with('pengirim')
            ->orderBy('waktu_kirim')
            ->orderBy('id_pesan')
            ->get();

        $lawanBicara = $user->peran === 'siswa'
            ? $percakapan->pengajar?->pengguna
            : $percakapan->siswa?->pengguna;
        $labelLawan = $user->peran === 'siswa' ? 'Pengajar' : 'Siswa';

        return view('percakapan.show', [
            'user' => $user,
            'percakapan' => $percakapan,
            'daftarPesan' => $daftarPesan,
            'lawanBicara' => $lawanBicara,
            'labelLawan' => $labelLawan,
        ]);
    }

    public function edit(Request $request, int $id): RedirectResponse
    {
        $percakapan = PercakapanPribadi::findOrFail($id);
        $this->service->pastikanPeserta($request->user(), $percakapan);

        return redirect()->route('percakapan.show', $percakapan->id_percakapan);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        return $this->ubahStatus($request, $id);
    }

    public function partialUpdate(Request $request, int $id): RedirectResponse
    {
        return $this->ubahStatus($request, $id);
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $percakapan = PercakapanPribadi::findOrFail($id);
        $this->service->hapusPercakapan($percakapan, $request->user());

        return redirect()
            ->route('percakapan.index')
            ->with('sukses', 'Percakapan pribadi beserta seluruh pesannya berhasil dihapus permanen.');
    }

    public function storeChild(StorePesanRequest $request, int $id): RedirectResponse
    {
        $percakapan = PercakapanPribadi::findOrFail($id);
        $validated = $request->validated();

        $isiFinal = $validated['isi'];
        $balasNama = trim((string) ($validated['balas_ke_nama'] ?? ''));
        $balasCuplikan = trim((string) ($validated['balas_ke_cuplikan'] ?? ''));

        if ($balasNama !== '' && $balasCuplikan !== '') {
            $namaBersih = preg_replace('/[\r\n\[\]]+/', ' ', $balasNama) ?? $balasNama;
            $cuplikanBersih = preg_replace('/[\r\n]+/', ' ', $balasCuplikan) ?? $balasCuplikan;
            $isiFinal = "> [Balas: {$namaBersih}] {$cuplikanBersih}\n\n{$isiFinal}";
        }

        $this->service->kirimPesan($percakapan, $request->user(), $isiFinal);

        return redirect()
            ->route('percakapan.show', $percakapan->id_percakapan)
            ->with('sukses', 'Pesan berhasil dikirim.');
    }

    public function updateChild(StorePesanRequest $request, int $id, int $anak): RedirectResponse
    {
        $percakapan = PercakapanPribadi::findOrFail($id);
        $pesan = PesanPribadi::findOrFail($anak);

        $this->service->ubahPesan($percakapan, $pesan, $request->user(), $request->validated('isi'));

        return redirect()
            ->route('percakapan.show', $percakapan->id_percakapan)
            ->with('sukses', 'Pesan berhasil diperbarui.');
    }

    public function destroyChild(Request $request, int $id, int $anak): RedirectResponse
    {
        $percakapan = PercakapanPribadi::findOrFail($id);
        $pesan = PesanPribadi::findOrFail($anak);

        $this->service->hapusPesan($percakapan, $pesan, $request->user());

        return redirect()
            ->route('percakapan.show', $percakapan->id_percakapan)
            ->with('sukses', 'Pesan berhasil dihapus.');
    }

    public function exportCsv(Request $request, int $id): StreamedResponse
    {
        $percakapan = PercakapanPribadi::with(['siswa.pengguna', 'pengajar.pengguna'])->findOrFail($id);
        $this->service->pastikanPeserta($request->user(), $percakapan);

        $baris = $this->service->bangunBarisCsv($percakapan);
        $namaFile = "percakapan-pribadi-{$percakapan->id_percakapan}.csv";

        return response()->streamDownload(function () use ($baris) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            // UTF-8 BOM agar karakter terbaca rapi saat dibuka di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");
            foreach ($baris as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function ubahStatusBaca(Request $request, int $id): RedirectResponse
    {
        $percakapan = PercakapanPribadi::findOrFail($id);
        $this->service->pastikanPeserta($request->user(), $percakapan);

        $validated = $request->validate([
            'aksi' => ['required', 'in:dibaca,belum_dibaca'],
        ]);

        if ($validated['aksi'] === 'dibaca') {
            $this->service->tandaiDibacaUntukPenerima($percakapan, $request->user());

            return redirect()
                ->route('percakapan.index')
                ->with('sukses', 'Percakapan ditandai sudah dibaca.');
        }

        $berhasil = $this->service->tandaiBelumDibacaUntukPenerima($percakapan, $request->user());
        $pesan = $berhasil
            ? 'Percakapan ditandai belum dibaca.'
            : 'Belum ada pesan dari lawan bicara untuk ditandai belum dibaca.';

        return redirect()
            ->route('percakapan.index')
            ->with('sukses', $pesan);
    }

    private function ubahStatus(Request $request, int $id): RedirectResponse
    {
        $percakapan = PercakapanPribadi::findOrFail($id);
        $this->service->pastikanPeserta($request->user(), $percakapan);

        $validated = $request->validate([
            'status' => ['required', 'in:terbuka,tertutup'],
        ], [
            'status.required' => 'Status percakapan wajib dipilih.',
            'status.in' => 'Status percakapan hanya boleh terbuka atau tertutup.',
        ]);

        $this->service->ubahStatusPercakapan($percakapan, $request->user(), $validated['status']);

        $pesanStatus = $validated['status'] === 'tertutup'
            ? 'Percakapan berhasil ditutup.'
            : 'Percakapan berhasil dibuka kembali.';

        if ($request->input('kembali_ke') === 'index') {
            return redirect()
                ->route('percakapan.index')
                ->with('sukses', $pesanStatus);
        }

        return redirect()
            ->route('percakapan.show', $percakapan->id_percakapan)
            ->with('sukses', $pesanStatus);
    }
}