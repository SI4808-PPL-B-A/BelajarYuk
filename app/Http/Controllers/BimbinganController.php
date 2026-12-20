<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\Pengajar;
use App\Models\PercakapanPribadi;
use App\Models\PermintaanBimbingan;
use App\Models\Siswa;
use App\Models\SlotBimbingan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class BimbinganController extends Controller
{
    private const STATUS_AKTIF = ['menunggu', 'disetujui'];
    private const STATUS_VALID = ['menunggu', 'disetujui', 'ditolak', 'dibatalkan'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $peran = $user->peran;
        $siswaAktif = $this->cariProfilSiswa($user);
        $pengajarAktif = $this->cariProfilPengajar($user);
        $cari = trim((string) $request->query('q', ''));
        $filterPengajar = $request->query('pengajar');
        $filterStatus = $request->query('status');

        $daftarPengajar = Pengajar::with('pengguna')->orderBy('id_pengajar')->get();
        $slots = $this->ambilDaftarSlot($request, $pengajarAktif);
        $permintaan = $this->ambilDaftarPermintaan($request, $siswaAktif, $pengajarAktif);
        $slotDipesanSiswa = $this->ambilSlotDipesanSiswa($siswaAktif);
        $ringkasan = [
            'slot_terbuka' => $slots->where('status', 'terbuka')->count(),
            'menunggu' => $permintaan->where('status', 'menunggu')->count(),
            'disetujui' => $permintaan->where('status', 'disetujui')->count(),
        ];

        return view('bimbingan.index', compact(
            'user', 'peran', 'siswaAktif', 'pengajarAktif', 'daftarPengajar',
            'slots', 'permintaan', 'slotDipesanSiswa', 'ringkasan',
            'cari', 'filterPengajar', 'filterStatus'
        ));
    }

    public function storeSlot(Request $request): RedirectResponse
    {
        $user = $this->pastikanPeran($request, ['pengajar', 'admin'], 'Hanya pengajar atau admin yang dapat membuka slot bimbingan.');
        $rules = [
            'slot_waktu' => ['required', 'date', 'after_or_equal:now'],
            'topik' => ['nullable', 'string', 'max:255'],
            'kuota' => ['required', 'integer', 'min:1', 'max:20'],
        ];
        if ($this->adalahPeran($user, 'admin')) {
            $rules['id_pengajar'] = ['required', 'integer', 'exists:pengajar,id_pengajar'];
        }
        $request->validate($rules, ['slot_waktu.after_or_equal' => 'Waktu slot bimbingan tidak boleh di masa lalu.']);

        $idPengajar = $this->tentukanIdPengajar($user, $request->input('id_pengajar'));
        $waktu = date('Y-m-d H:i:s', strtotime((string) $request->input('slot_waktu')));
        if (SlotBimbingan::where('id_pengajar', $idPengajar)->where('slot_waktu', $waktu)->exists()) {
            return back()->withInput()->withErrors(['slot_waktu' => 'Slot bimbingan pada jadwal tersebut sudah pernah dibuka untuk pengajar ini.']);
        }

        SlotBimbingan::create([
            'id_pengajar' => $idPengajar, 'topik' => $request->input('topik'), 'slot_waktu' => $waktu,
            'kuota' => (int) $request->input('kuota'), 'status' => 'terbuka', 'dibuat_pada' => now(),
        ]);
        return redirect()->route('bimbingan.index')->with('ok', 'Slot bimbingan berhasil dibuka.');
    }

    public function toggleSlot(Request $request, SlotBimbingan $slot): RedirectResponse
    {
        $this->pastikanAksesPengajar($request, (int) $slot->id_pengajar, 'Anda hanya dapat mengubah slot bimbingan milik sendiri.');

        if ($slot->status === 'tertutup') {
            if ($this->jadwalTerlewat($slot->slot_waktu)) {
                return back()->withErrors(['slot_waktu' => 'Slot bimbingan yang jadwalnya sudah terlewat tidak dapat dibuka kembali.']);
            }
            $slot->status = $this->hitungStatusSlotAktif($slot);
            $pesan = 'Slot bimbingan dibuka kembali.';
        } else {
            $slot->status = 'tertutup';
            $pesan = 'Slot bimbingan ditutup sementara.';
        }
        $slot->save();
        return redirect()->route('bimbingan.index')->with('ok', $pesan);
    }

    public function destroySlot(Request $request, SlotBimbingan $slot): RedirectResponse
    {
        $this->pastikanAksesPengajar($request, (int) $slot->id_pengajar, 'Anda hanya dapat menghapus slot bimbingan milik sendiri.');
        if ($this->hitungPermintaanAktifSlot($slot->id_slot) > 0) {
            return back()->withErrors(['slot' => 'Slot tidak dapat dihapus karena masih memiliki permintaan aktif (menunggu/disetujui).']);
        }
        $slot->delete();
        return redirect()->route('bimbingan.index')->with('ok', 'Slot bimbingan berhasil dihapus.');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->pastikanPeran($request, ['siswa'], 'Hanya siswa yang dapat mengajukan permintaan bimbingan.');
        $siswa = $this->cariProfilSiswa($user);
        if (! $siswa) {
            abort(403, 'Profil siswa belum terdaftar.');
        }

        $request->validate([
            'id_slot' => ['required', 'integer', 'exists:slot_bimbingan,id_slot'],
            'topik' => ['required', 'string', 'max:255'],
            'catatan_siswa' => ['nullable', 'string', 'max:1000'],
        ]);

        [$error, $created] = $this->buatPermintaanDalamTransaksi($siswa, $request);
        if ($error !== null) {
            return back()->withInput()->withErrors(['id_slot' => $error]);
        }

        $this->notifikasiPermintaanBaru($created, $user->nama ?? 'Siswa');
        return redirect()->route('bimbingan.index')->with('ok', 'Permintaan bimbingan berhasil diajukan.');
    }

    public function update(Request $request, PermintaanBimbingan $bimbingan): RedirectResponse
    {
        $user = $this->pastikanPeran($request, ['siswa'], 'Hanya siswa pemilik yang dapat mengubah permintaan bimbingan.');
        $this->pastikanPemilikSiswa($user, $bimbingan, 'Anda tidak berhak mengubah permintaan bimbingan siswa lain.');
        if ($this->bukanMenunggu($bimbingan)) {
            return back()->withErrors(['bimbingan' => 'Hanya permintaan berstatus menunggu yang dapat diubah.']);
        }

        $request->validate([
            'topik' => ['required', 'string', 'max:255'],
            'catatan_siswa' => ['nullable', 'string', 'max:1000'],
        ]);
        $catatan = trim((string) $request->input('catatan_siswa', ''));
        $bimbingan->topik = trim((string) $request->input('topik'));
        $bimbingan->catatan_siswa = $catatan !== '' ? $catatan : null;
        $bimbingan->save();
        return redirect()->route('bimbingan.index')->with('ok', 'Permintaan bimbingan berhasil diperbarui.');
    }

    public function updateStatus(Request $request, PermintaanBimbingan $bimbingan): RedirectResponse
    {
        $user = $request->user();
        if ($this->adalahPeran($user, 'siswa')) {
            $this->pastikanPemilikSiswa($user, $bimbingan, 'Anda tidak berhak mengubah permintaan bimbingan siswa lain.');
            $request->validate(['status' => ['required', 'in:dibatalkan']]);
            $error = $this->ubahStatusMenunggu($bimbingan, $request, 'Hanya permintaan berstatus menunggu yang dapat dibatalkan.');
            return $error !== null
                ? back()->withErrors(['status' => $error])
                : redirect()->route('bimbingan.index')->with('ok', 'Permintaan bimbingan berhasil dibatalkan.');
        }

        $this->pastikanAksesPengajar($request, (int) $bimbingan->id_pengajar, 'Anda hanya dapat menindaklanjuti permintaan bimbingan yang ditujukan kepada Anda.');
        $request->validate(['status' => ['required', 'in:disetujui,ditolak'], 'catatan_pengajar' => ['nullable', 'string', 'max:1000']]);
        $error = $this->ubahStatusMenunggu($bimbingan, $request, 'Permintaan ini sudah diproses sebelumnya.');
        if ($error !== null) {
            return back()->withErrors(['status' => $error]);
        }

        $statusBaru = (string) $request->input('status');
        $bimbingan->refresh();
        $this->notifikasiHasilKeputusan($bimbingan, $statusBaru);
        return redirect()->route('bimbingan.index')->with('ok', "Permintaan bimbingan berhasil {$statusBaru}.");
    }

    public function destroy(Request $request, PermintaanBimbingan $bimbingan): RedirectResponse
    {
        $user = $this->pastikanPeran($request, ['siswa', 'admin']);
        if ($this->adalahPeran($user, 'siswa')) {
            $this->pastikanPemilikSiswa($user, $bimbingan);
            if ($this->bukanMenunggu($bimbingan)) {
                return back()->withErrors(['bimbingan' => 'Hanya permintaan berstatus menunggu yang dapat dibatalkan atau dihapus.']);
            }
        }

        DB::transaction(function () use ($bimbingan) {
            $idSlot = $bimbingan->id_slot;
            $bimbingan->delete();
            $this->sinkronkanStatusSlot($idSlot);
        });
        return redirect()->route('bimbingan.index')->with('ok', 'Data permintaan bimbingan berhasil dihapus.');
    }

    public function bukaPercakapan(Request $request, PermintaanBimbingan $bimbingan): RedirectResponse
    {
        $user = $request->user();
        $pesanTolak = 'Anda tidak berhak membuka percakapan untuk permintaan bimbingan ini.';
        if ($this->adalahPeran($user, 'siswa')) {
            $this->pastikanPemilikSiswa($user, $bimbingan, $pesanTolak);
        } elseif ($this->adalahPeran($user, 'pengajar')) {
            $this->pastikanAksesPengajar($request, (int) $bimbingan->id_pengajar, $pesanTolak);
        } else {
            abort(403, 'Percakapan pribadi hanya dapat diakses oleh siswa dan pengajar terkait.');
        }

        if (! in_array($bimbingan->status, ['disetujui', 'ditolak'], true)) {
            return back()->withErrors(['bimbingan' => 'Percakapan pribadi hanya tersedia untuk permintaan yang sudah disetujui atau ditolak.']);
        }

        $percakapan = PercakapanPribadi::where('id_siswa', $bimbingan->id_siswa)
            ->where('id_pengajar', $bimbingan->id_pengajar)->orderByDesc('id_percakapan')->first()
            ?? PercakapanPribadi::create([
                'id_siswa' => $bimbingan->id_siswa, 'id_pengajar' => $bimbingan->id_pengajar,
                'status' => 'terbuka', 'terbuka_pada' => now(), 'tertutup_pada' => null,
            ]);
        return redirect()->route('percakapan.show', $percakapan->id_percakapan);
    }

    private function ambilDaftarSlot(Request $request, ?Pengajar $pengajarAktif)
    {
        $query = SlotBimbingan::with(['pengajar.pengguna'])
            ->withCount(['permintaan as terisi_count' => fn ($relasi) => $relasi->whereIn('status', self::STATUS_AKTIF)])
            ->orderByRaw("CASE status WHEN 'terbuka' THEN 0 WHEN 'penuh' THEN 1 ELSE 2 END")
            ->orderBy('slot_waktu');

        $this->terapkanFilterPengajar($query, $request, $pengajarAktif);
        $cari = trim((string) $request->query('q', ''));
        if ($cari !== '') {
            $query->where(fn ($subQuery) => $subQuery->where('topik', 'like', "%{$cari}%")
                ->orWhereHas('pengajar.pengguna', fn ($pengajarQuery) => $pengajarQuery->where('nama', 'like', "%{$cari}%")));
        }
        return $query->get();
    }

    private function ambilDaftarPermintaan(Request $request, ?Siswa $siswaAktif, ?Pengajar $pengajarAktif)
    {
        $query = PermintaanBimbingan::with(['siswa.pengguna', 'pengajar.pengguna', 'slot'])->orderByDesc('id_bimbingan');
        $filterPengajar = $request->query('pengajar');
        if ($this->adalahPeran($request->user(), 'siswa')) {
            $siswaAktif ? $query->where('id_siswa', $siswaAktif->id_siswa) : $query->whereRaw('1 = 0');
            if ($siswaAktif && $filterPengajar) {
                $query->where('id_pengajar', (int) $filterPengajar);
            }
        } else {
            $this->terapkanFilterPengajar($query, $request, $pengajarAktif);
        }

        $status = $request->query('status');
        if ($status && in_array($status, self::STATUS_VALID, true)) {
            $query->where('status', $status);
        }
        $cari = trim((string) $request->query('q', ''));
        if ($cari !== '') {
            $query->where(fn ($subQuery) => $subQuery->where('topik', 'like', "%{$cari}%")
                ->orWhere('catatan_siswa', 'like', "%{$cari}%")
                ->orWhereHas('pengajar.pengguna', fn ($pengajarQuery) => $pengajarQuery->where('nama', 'like', "%{$cari}%"))
                ->orWhereHas('siswa.pengguna', fn ($siswaQuery) => $siswaQuery->where('nama', 'like', "%{$cari}%")));
        }
        return $query->get();
    }

    private function terapkanFilterPengajar($query, Request $request, ?Pengajar $pengajarAktif): void
    {
        if ($this->adalahPeran($request->user(), 'pengajar')) {
            $pengajarAktif ? $query->where('id_pengajar', $pengajarAktif->id_pengajar) : $query->whereRaw('1 = 0');
        } elseif ($request->query('pengajar')) {
            $query->where('id_pengajar', (int) $request->query('pengajar'));
        }
    }

    private function ambilSlotDipesanSiswa(?Siswa $siswaAktif): array
    {
        if (! $siswaAktif) {
            return [];
        }
        $query = PermintaanBimbingan::where('id_siswa', $siswaAktif->id_siswa)
            ->whereIn('status', self::STATUS_AKTIF)
            ->whereNotNull('id_slot');
        return $query->pluck('id_slot')->all();
    }

    private function buatPermintaanDalamTransaksi(Siswa $siswa, Request $request): array
    {
        $error = null;
        $created = null;
        DB::transaction(function () use ($siswa, $request, &$error, &$created) {
            $slot = SlotBimbingan::where('id_slot', (int) $request->input('id_slot'))->lockForUpdate()->first();
            $error = $this->validasiSlotPemesanan($slot, $siswa);
            if ($error !== null) {
                return;
            }
            $terisi = $this->hitungPermintaanAktifSlot($slot->id_slot);
            $created = PermintaanBimbingan::create([
                'id_slot' => $slot->id_slot, 'id_siswa' => $siswa->id_siswa, 'id_pengajar' => $slot->id_pengajar,
                'topik' => trim((string) $request->input('topik')), 'slot_waktu' => $slot->slot_waktu,
                'status' => 'menunggu', 'catatan_siswa' => $request->input('catatan_siswa'), 'catatan_pengajar' => null,
            ]);
            if (($terisi + 1) >= (int) $slot->kuota) {
                $slot->update(['status' => 'penuh']);
            }
        });
        return [$error, $created];
    }

    private function validasiSlotPemesanan(?SlotBimbingan $slot, Siswa $siswa): ?string
    {
        if (! $slot || $slot->status !== 'terbuka') {
            return 'Slot bimbingan tidak tersedia atau sudah terisi.';
        }
        if ($this->jadwalTerlewat($slot->slot_waktu)) {
            return 'Jadwal slot bimbingan ini sudah terlewat dan tidak dapat dipesan lagi.';
        }
        if ($this->siswaSudahPesan($slot->id_slot, $siswa->id_siswa)) {
            return 'Anda sudah mengajukan bimbingan pada slot waktu ini.';
        }
        if ($this->hitungPermintaanAktifSlot($slot->id_slot) >= (int) $slot->kuota) {
            $slot->update(['status' => 'penuh']);
            return 'Slot bimbingan sudah penuh dan tidak dapat dipesan lagi.';
        }
        if ($this->hitungBentrokJadwal($slot) >= (int) $slot->kuota) {
            $slot->update(['status' => 'penuh']);
            return 'Jadwal pengajar pada waktu tersebut sudah terisi.';
        }
        return null;
    }

    private function ubahStatusMenunggu(PermintaanBimbingan $bimbingan, Request $request, string $pesanGagal): ?string
    {
        $error = null;
        $statusBaru = (string) $request->input('status');
        $adaCatatan = $request->exists('catatan_pengajar');
        $catatan = $request->input('catatan_pengajar');

        DB::transaction(function () use ($bimbingan, $statusBaru, $adaCatatan, $catatan, $pesanGagal, &$error) {
            $locked = PermintaanBimbingan::whereKey($bimbingan->getKey())->lockForUpdate()->first();
            if (! $locked || $this->bukanMenunggu($locked)) {
                $error = $pesanGagal;
                return;
            }
            $locked->status = $statusBaru;
            if ($adaCatatan) {
                $locked->catatan_pengajar = $catatan;
            }
            $locked->save();
            $this->sinkronkanStatusSlot($locked->id_slot);
        });
        return $error;
    }

    private function adalahPeran($user, string $peran): bool
    {
        return $user->peran === $peran;
    }

    private function bukanMenunggu(PermintaanBimbingan $bimbingan): bool
    {
        return $bimbingan->status !== 'menunggu';
    }

    private function pastikanPeran(Request $request, array $peranDiizinkan, string $pesan = '')
    {
        $user = $request->user();
        if (! in_array($user->peran, $peranDiizinkan, true)) {
            abort(403, $pesan);
        }
        return $user;
    }

    private function pastikanAksesPengajar(Request $request, int $idPengajarTarget, string $pesan): void
    {
        $user = $this->pastikanPeran($request, ['pengajar', 'admin']);
        if ($this->adalahPeran($user, 'pengajar')) {
            $pengajar = $this->cariProfilPengajar($user);
            if (! $pengajar || $idPengajarTarget !== (int) $pengajar->id_pengajar) {
                abort(403, $pesan);
            }
        }
    }

    private function pastikanPemilikSiswa($user, PermintaanBimbingan $bimbingan, string $pesan = ''): void
    {
        $siswa = $this->cariProfilSiswa($user);
        if (! $siswa || (int) $bimbingan->id_siswa !== (int) $siswa->id_siswa) {
            abort(403, $pesan);
        }
    }

    private function cariProfilSiswa($user): ?Siswa
    {
        return $this->adalahPeran($user, 'siswa') ? Siswa::where('id_pengguna', $user->id_pengguna)->first() : null;
    }

    private function cariProfilPengajar($user): ?Pengajar
    {
        return $this->adalahPeran($user, 'pengajar') ? Pengajar::where('id_pengguna', $user->id_pengguna)->first() : null;
    }

    private function tentukanIdPengajar($user, mixed $inputIdPengajar): int
    {
        if (! $this->adalahPeran($user, 'pengajar')) {
            return (int) $inputIdPengajar;
        }
        $pengajar = $this->cariProfilPengajar($user);
        if (! $pengajar) {
            abort(403, 'Profil pengajar belum terdaftar.');
        }
        return (int) $pengajar->id_pengajar;
    }

    private function jadwalTerlewat(mixed $slotWaktu): bool
    {
        return (bool) ($slotWaktu && now()->gt(Carbon::parse($slotWaktu)));
    }

    private function siswaSudahPesan(int $idSlot, int $idSiswa): bool
    {
        return PermintaanBimbingan::where('id_slot', $idSlot)->where('id_siswa', $idSiswa)->whereIn('status', self::STATUS_AKTIF)->exists();
    }

    private function hitungPermintaanAktifSlot(int $idSlot): int
    {
        return PermintaanBimbingan::where('id_slot', $idSlot)->whereIn('status', self::STATUS_AKTIF)->count();
    }

    private function hitungBentrokJadwal(SlotBimbingan $slot): int
    {
        return PermintaanBimbingan::where('id_pengajar', $slot->id_pengajar)->where('slot_waktu', $slot->slot_waktu)->whereIn('status', self::STATUS_AKTIF)->count();
    }

    private function hitungStatusSlotAktif(SlotBimbingan $slot): string
    {
        return $this->hitungPermintaanAktifSlot($slot->id_slot) >= (int) $slot->kuota ? 'penuh' : 'terbuka';
    }

    private function sinkronkanStatusSlot(?int $idSlot): void
    {
        if (! $idSlot) {
            return;
        }
        $slot = SlotBimbingan::where('id_slot', $idSlot)->lockForUpdate()->first();
        if (! $slot || $slot->status === 'tertutup') {
            return;
        }
        $slot->status = $this->hitungStatusSlotAktif($slot);
        $slot->save();
    }

    private function notifikasiPermintaanBaru(?PermintaanBimbingan $bimbingan, string $namaSiswa): void
    {
        if (! $bimbingan) {
            return;
        }
        $bimbingan->loadMissing('pengajar');
        $jadwal = Carbon::parse($bimbingan->slot_waktu)->format('d M Y H:i');
        $this->kirimNotifikasiBimbingan($bimbingan->pengajar?->id_pengguna, "Permintaan bimbingan baru dari {$namaSiswa} untuk jadwal {$jadwal} WIB.");
    }

    private function notifikasiHasilKeputusan(PermintaanBimbingan $bimbingan, string $label): void
    {
        $bimbingan->loadMissing(['siswa', 'pengajar.pengguna']);
        $pengajar = $bimbingan->pengajar;
        $nama = $pengajar?->pengguna?->nama ?? 'Pengajar';
        $jadwal = Carbon::parse($bimbingan->slot_waktu)->format('d M Y H:i');
        $this->kirimNotifikasiBimbingan($bimbingan->siswa?->id_pengguna, "Permintaan bimbingan Anda bersama {$nama} ({$jadwal} WIB) telah {$label}.");
    }

    private function kirimNotifikasiBimbingan(?int $idPenerima, string $isi): void
    {
        if (! $idPenerima) {
            return;
        }
        try {
            Notifikasi::create(['id_penerima' => $idPenerima, 'tipe' => 'bimbingan', 'isi' => $isi, 'dikirim_pada' => now(), 'dibaca_pada' => null]);
        } catch (\Throwable $error) {
            report($error);
            Log::warning('Gagal menyimpan notifikasi bimbingan.', ['id_penerima' => $idPenerima, 'error' => $error->getMessage()]);
        }
    }
}