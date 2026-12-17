<?php

namespace App\Http\Controllers;

use App\Models\Pengajar;
use App\Models\PermintaanBimbingan;
use App\Models\Siswa;
use App\Models\SlotBimbingan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BimbinganController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $peran = $user->peran;

        $siswaAktif = $peran === 'siswa'
            ? Siswa::where('id_pengguna', $user->id_pengguna)->first()
            : null;
        $pengajarAktif = $peran === 'pengajar'
            ? Pengajar::where('id_pengguna', $user->id_pengguna)->first()
            : null;

        $cari = trim((string) $request->query('q', ''));
        $filterPengajar = $request->query('pengajar');
        $filterStatus = $request->query('status');

        $daftarPengajar = Pengajar::with('pengguna')
            ->orderBy('id_pengajar')
            ->get();

        // Query slot bimbingan yang tersedia / dikelola
        $slotQuery = SlotBimbingan::with(['pengajar.pengguna'])
            ->withCount([
                'permintaan as terisi_count' => fn ($q) => $q->whereIn('status', ['menunggu', 'disetujui']),
            ])
            ->orderByRaw("CASE status WHEN 'terbuka' THEN 0 WHEN 'penuh' THEN 1 ELSE 2 END")
            ->orderBy('slot_waktu');

        if ($peran === 'pengajar') {
            if ($pengajarAktif) {
                $slotQuery->where('id_pengajar', $pengajarAktif->id_pengajar);
            } else {
                $slotQuery->whereRaw('1 = 0');
            }
        } elseif ($filterPengajar) {
            $slotQuery->where('id_pengajar', (int) $filterPengajar);
        }

        if ($cari !== '') {
            $slotQuery->where(function ($q) use ($cari) {
                $q->where('topik', 'like', "%{$cari}%")
                    ->orWhereHas('pengajar.pengguna', fn ($p) => $p->where('nama', 'like', "%{$cari}%"));
            });
        }

        $slots = $slotQuery->get();

        // Query permintaan bimbingan
        $permintaanQuery = PermintaanBimbingan::with(['siswa.pengguna', 'pengajar.pengguna', 'slot'])
            ->orderByDesc('id_bimbingan');

        if ($peran === 'siswa') {
            if ($siswaAktif) {
                $permintaanQuery->where('id_siswa', $siswaAktif->id_siswa);
                if ($filterPengajar) {
                    $permintaanQuery->where('id_pengajar', (int) $filterPengajar);
                }
            } else {
                $permintaanQuery->whereRaw('1 = 0');
            }
        } elseif ($peran === 'pengajar') {
            if ($pengajarAktif) {
                $permintaanQuery->where('id_pengajar', $pengajarAktif->id_pengajar);
            } else {
                $permintaanQuery->whereRaw('1 = 0');
            }
        } elseif ($filterPengajar) {
            $permintaanQuery->where('id_pengajar', (int) $filterPengajar);
        }

        if ($filterStatus && in_array($filterStatus, ['menunggu', 'disetujui', 'ditolak', 'dibatalkan'], true)) {
            $permintaanQuery->where('status', $filterStatus);
        }

        if ($cari !== '') {
            $permintaanQuery->where(function ($q) use ($cari) {
                $q->where('topik', 'like', "%{$cari}%")
                    ->orWhere('catatan_siswa', 'like', "%{$cari}%")
                    ->orWhereHas('pengajar.pengguna', fn ($p) => $p->where('nama', 'like', "%{$cari}%"))
                    ->orWhereHas('siswa.pengguna', fn ($s) => $s->where('nama', 'like', "%{$cari}%"));
            });
        }

        $permintaan = $permintaanQuery->get();

        // Slot ID yang sudah aktif dipesan siswa saat ini
        $slotDipesanSiswa = $siswaAktif
            ? PermintaanBimbingan::where('id_siswa', $siswaAktif->id_siswa)
                ->whereIn('status', ['menunggu', 'disetujui'])
                ->whereNotNull('id_slot')
                ->pluck('id_slot')
                ->all()
            : [];

        $ringkasan = [
            'slot_terbuka' => $slots->where('status', 'terbuka')->count(),
            'menunggu' => $permintaan->where('status', 'menunggu')->count(),
            'disetujui' => $permintaan->where('status', 'disetujui')->count(),
        ];

        return view('bimbingan.index', compact(
            'user',
            'peran',
            'siswaAktif',
            'pengajarAktif',
            'daftarPengajar',
            'slots',
            'permintaan',
            'slotDipesanSiswa',
            'ringkasan',
            'cari',
            'filterPengajar',
            'filterStatus'
        ));
    }

    public function storeSlot(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! in_array($user->peran, ['pengajar', 'admin'], true)) {
            abort(403, 'Hanya pengajar atau admin yang dapat membuka slot bimbingan.');
        }

        $rules = [
            'slot_waktu' => ['required', 'date', 'after_or_equal:now'],
            'topik' => ['nullable', 'string', 'max:255'],
            'kuota' => ['required', 'integer', 'min:1', 'max:20'],
        ];

        if ($user->peran === 'admin') {
            $rules['id_pengajar'] = ['required', 'integer', 'exists:pengajar,id_pengajar'];
        }

        $validated = $request->validate($rules, ['slot_waktu.after_or_equal' => 'Waktu slot bimbingan tidak boleh di masa lalu.']);

        if ($user->peran === 'pengajar') {
            $pengajar = Pengajar::where('id_pengguna', $user->id_pengguna)->first();
            if (! $pengajar) {
                abort(403, 'Profil pengajar belum terdaftar.');
            }
            $idPengajar = $pengajar->id_pengajar;
        } else {
            $idPengajar = (int) $validated['id_pengajar'];
        }

        $waktu = date('Y-m-d H:i:s', strtotime($validated['slot_waktu']));

        $duplikat = SlotBimbingan::where('id_pengajar', $idPengajar)
            ->where('slot_waktu', $waktu)
            ->exists();

        if ($duplikat) {
            return back()
                ->withInput()
                ->withErrors(['slot_waktu' => 'Slot bimbingan pada jadwal tersebut sudah pernah dibuka untuk pengajar ini.']);
        }

        SlotBimbingan::create([
            'id_pengajar' => $idPengajar,
            'topik' => $validated['topik'] ?? null,
            'slot_waktu' => $waktu,
            'kuota' => (int) $validated['kuota'],
            'status' => 'terbuka',
            'dibuat_pada' => now(),
        ]);

        return redirect()->route('bimbingan.index')->with('ok', 'Slot bimbingan berhasil dibuka.');
    }

    public function toggleSlot(Request $request, SlotBimbingan $slot): RedirectResponse
    {
        $user = $request->user();
        if (! in_array($user->peran, ['pengajar', 'admin'], true)) {
            abort(403);
        }

        if ($user->peran === 'pengajar') {
            $pengajar = Pengajar::where('id_pengguna', $user->id_pengguna)->first();
            if (! $pengajar || (int) $slot->id_pengajar !== (int) $pengajar->id_pengajar) {
                abort(403, 'Anda hanya dapat mengubah slot bimbingan milik sendiri.');
            }
        }

        if ($slot->status === 'tertutup') {
            if ($slot->slot_waktu && now()->gt(\Illuminate\Support\Carbon::parse($slot->slot_waktu))) {
                return back()->withErrors(['slot_waktu' => 'Slot bimbingan yang jadwalnya sudah terlewat tidak dapat dibuka kembali.']);
            }
            $terisi = $slot->permintaan()->whereIn('status', ['menunggu', 'disetujui'])->count();
            $slot->status = $terisi >= (int) $slot->kuota ? 'penuh' : 'terbuka';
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
        $user = $request->user();
        if (! in_array($user->peran, ['pengajar', 'admin'], true)) {
            abort(403);
        }

        if ($user->peran === 'pengajar') {
            $pengajar = Pengajar::where('id_pengguna', $user->id_pengguna)->first();
            if (! $pengajar || (int) $slot->id_pengajar !== (int) $pengajar->id_pengajar) {
                abort(403, 'Anda hanya dapat menghapus slot bimbingan milik sendiri.');
            }
        }

        $adaAktif = $slot->permintaan()->whereIn('status', ['menunggu', 'disetujui'])->exists();
        if ($adaAktif) {
            return back()->withErrors(['slot' => 'Slot tidak dapat dihapus karena masih memiliki permintaan aktif (menunggu/disetujui).']);
        }

        $slot->delete();

        return redirect()->route('bimbingan.index')->with('ok', 'Slot bimbingan berhasil dihapus.');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->peran !== 'siswa') {
            abort(403, 'Hanya siswa yang dapat mengajukan permintaan bimbingan.');
        }

        $siswa = Siswa::where('id_pengguna', $user->id_pengguna)->first();
        if (! $siswa) {
            abort(403, 'Profil siswa belum terdaftar.');
        }

        $validated = $request->validate([
            'id_slot' => ['required', 'integer', 'exists:slot_bimbingan,id_slot'],
            'topik' => ['required', 'string', 'max:255'],
            'catatan_siswa' => ['nullable', 'string', 'max:1000'],
        ]);

        $error = null;
        $createdBimbingan = null;

        DB::transaction(function () use ($validated, $siswa, &$error, &$createdBimbingan) {
            $slot = SlotBimbingan::where('id_slot', $validated['id_slot'])
                ->lockForUpdate()
                ->first();

            if (! $slot || $slot->status !== 'terbuka') {
                $error = 'Slot bimbingan tidak tersedia atau sudah terisi.';
                return;
            }

            if ($slot->slot_waktu && now()->gt(\Illuminate\Support\Carbon::parse($slot->slot_waktu))) {
                $error = 'Jadwal slot bimbingan ini sudah terlewat dan tidak dapat dipesan lagi.';
                return;
            }

            $sudahPesan = PermintaanBimbingan::where('id_slot', $slot->id_slot)
                ->where('id_siswa', $siswa->id_siswa)
                ->whereIn('status', ['menunggu', 'disetujui'])
                ->exists();

            if ($sudahPesan) {
                $error = 'Anda sudah mengajukan bimbingan pada slot waktu ini.';
                return;
            }

            $terisi = PermintaanBimbingan::where('id_slot', $slot->id_slot)
                ->whereIn('status', ['menunggu', 'disetujui'])
                ->count();

            if ($terisi >= (int) $slot->kuota) {
                $slot->status = 'penuh';
                $slot->save();
                $error = 'Slot bimbingan sudah penuh dan tidak dapat dipesan lagi.';
                return;
            }

            // Cegah bentrok jadwal pada pengajar & waktu yang sama (termasuk permintaan tanpa id_slot)
            $bentrok = PermintaanBimbingan::where('id_pengajar', $slot->id_pengajar)
                ->where('slot_waktu', $slot->slot_waktu)
                ->whereIn('status', ['menunggu', 'disetujui'])
                ->count();

            if ($bentrok >= (int) $slot->kuota) {
                $slot->status = 'penuh';
                $slot->save();
                $error = 'Jadwal pengajar pada waktu tersebut sudah terisi.';
                return;
            }

            $createdBimbingan = PermintaanBimbingan::create([
                'id_slot' => $slot->id_slot,
                'id_siswa' => $siswa->id_siswa,
                'id_pengajar' => $slot->id_pengajar,
                'topik' => trim($validated['topik']),
                'slot_waktu' => $slot->slot_waktu,
                'status' => 'menunggu',
                'catatan_siswa' => $validated['catatan_siswa'] ?? null,
                'catatan_pengajar' => null,
            ]);

            if (($terisi + 1) >= (int) $slot->kuota) {
                $slot->status = 'penuh';
                $slot->save();
            }
        });

        if ($error !== null) {
            return back()->withInput()->withErrors(['id_slot' => $error]);
        }

        if ($createdBimbingan) {
            $createdBimbingan->loadMissing('pengajar');
            $namaSiswa = $user->nama ?? 'Siswa';
            $jadwalTeks = \Illuminate\Support\Carbon::parse($createdBimbingan->slot_waktu)->format('d M Y H:i');
            $this->kirimNotifikasiBimbingan(
                $createdBimbingan->pengajar?->id_pengguna,
                "Permintaan bimbingan baru dari {$namaSiswa} untuk jadwal {$jadwalTeks} WIB."
            );
        }

        return redirect()->route('bimbingan.index')->with('ok', 'Permintaan bimbingan berhasil diajukan.');
    }

    public function update(Request $request, PermintaanBimbingan $bimbingan): RedirectResponse
    {
        $user = $request->user();
        if ($user->peran !== 'siswa') {
            abort(403, 'Hanya siswa pemilik yang dapat mengubah permintaan bimbingan.');
        }

        $siswa = Siswa::where('id_pengguna', $user->id_pengguna)->first();
        if (! $siswa || (int) $bimbingan->id_siswa !== (int) $siswa->id_siswa) {
            abort(403, 'Anda tidak berhak mengubah permintaan bimbingan siswa lain.');
        }

        if ($bimbingan->status !== 'menunggu') {
            return back()->withErrors(['bimbingan' => 'Hanya permintaan berstatus menunggu yang dapat diubah.']);
        }

        $validated = $request->validate([
            'topik' => ['required', 'string', 'max:255'],
            'catatan_siswa' => ['nullable', 'string', 'max:1000'],
        ]);

        $catatan = isset($validated['catatan_siswa']) ? trim((string) $validated['catatan_siswa']) : '';
        $bimbingan->topik = trim($validated['topik']);
        $bimbingan->catatan_siswa = $catatan !== '' ? $catatan : null;
        $bimbingan->save();

        return redirect()->route('bimbingan.index')->with('ok', 'Permintaan bimbingan berhasil diperbarui.');
    }

    public function updateStatus(Request $request, PermintaanBimbingan $bimbingan): RedirectResponse
    {
        $user = $request->user();
        $peran = $user->peran;

        if ($peran === 'siswa') {
            $siswa = Siswa::where('id_pengguna', $user->id_pengguna)->first();
            if (! $siswa || (int) $bimbingan->id_siswa !== (int) $siswa->id_siswa) {
                abort(403, 'Anda tidak berhak mengubah permintaan bimbingan siswa lain.');
            }

            $validated = $request->validate([
                'status' => ['required', 'in:dibatalkan'],
            ]);

            $errorBatal = null;

            DB::transaction(function () use ($bimbingan, $validated, &$errorBatal) {
                $locked = PermintaanBimbingan::whereKey($bimbingan->getKey())->lockForUpdate()->first();
                if (! $locked || $locked->status !== 'menunggu') {
                    $errorBatal = 'Hanya permintaan berstatus menunggu yang dapat dibatalkan.';
                    return;
                }
                $locked->status = $validated['status'];
                $locked->save();
                $this->sinkronkanStatusSlot($locked->id_slot);
            });

            if ($errorBatal !== null) {
                return back()->withErrors(['status' => $errorBatal]);
            }

            return redirect()->route('bimbingan.index')->with('ok', 'Permintaan bimbingan berhasil dibatalkan.');
        }

        if (! in_array($peran, ['pengajar', 'admin'], true)) {
            abort(403);
        }

        if ($peran === 'pengajar') {
            $pengajar = Pengajar::where('id_pengguna', $user->id_pengguna)->first();
            if (! $pengajar || (int) $bimbingan->id_pengajar !== (int) $pengajar->id_pengajar) {
                abort(403, 'Anda hanya dapat menindaklanjuti permintaan bimbingan yang ditujukan kepada Anda.');
            }
        }

        $validated = $request->validate([
            'status' => ['required', 'in:disetujui,ditolak'],
            'catatan_pengajar' => ['nullable', 'string', 'max:1000'],
        ]);

        $errorProses = null;

        DB::transaction(function () use ($bimbingan, $validated, &$errorProses) {
            $locked = PermintaanBimbingan::whereKey($bimbingan->getKey())->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'menunggu') {
                $errorProses = 'Permintaan ini sudah diproses sebelumnya.';
                return;
            }
            $locked->status = $validated['status'];
            if (array_key_exists('catatan_pengajar', $validated)) {
                $locked->catatan_pengajar = $validated['catatan_pengajar'];
            }
            $locked->save();
            $this->sinkronkanStatusSlot($locked->id_slot);
        });

        if ($errorProses !== null) {
            return back()->withErrors(['status' => $errorProses]);
        }

        $bimbingan->refresh();

        $label = $validated['status'] === 'disetujui' ? 'disetujui' : 'ditolak';

        $bimbingan->loadMissing(['siswa', 'pengajar.pengguna']);
        $namaPengajar = $bimbingan->pengajar?->pengguna?->nama ?? 'Pengajar';
        $jadwalTeks = \Illuminate\Support\Carbon::parse($bimbingan->slot_waktu)->format('d M Y H:i');
        $this->kirimNotifikasiBimbingan(
            $bimbingan->siswa?->id_pengguna,
            "Permintaan bimbingan Anda bersama {$namaPengajar} ({$jadwalTeks} WIB) telah {$label}."
        );

        return redirect()->route('bimbingan.index')->with('ok', "Permintaan bimbingan berhasil {$label}.");
    }

    public function destroy(Request $request, PermintaanBimbingan $bimbingan): RedirectResponse
    {
        $user = $request->user();

        if ($user->peran === 'siswa') {
            $siswa = Siswa::where('id_pengguna', $user->id_pengguna)->first();
            if (! $siswa || (int) $bimbingan->id_siswa !== (int) $siswa->id_siswa) {
                abort(403);
            }
            if ($bimbingan->status !== 'menunggu') {
                return back()->withErrors(['bimbingan' => 'Hanya permintaan berstatus menunggu yang dapat dibatalkan atau dihapus.']);
            }
        } elseif ($user->peran !== 'admin') {
            abort(403);
        }

        DB::transaction(function () use ($bimbingan) {
            $idSlot = $bimbingan->id_slot;
            $bimbingan->delete();
            $this->sinkronkanStatusSlot($idSlot);
        });

        return redirect()->route('bimbingan.index')->with('ok', 'Data permintaan bimbingan berhasil dihapus.');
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

        $terisi = PermintaanBimbingan::where('id_slot', $slot->id_slot)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->count();

        $slot->status = $terisi >= (int) $slot->kuota ? 'penuh' : 'terbuka';
        $slot->save();
    }

    public function bukaPercakapan(Request $request, PermintaanBimbingan $bimbingan): RedirectResponse
    {
        $user = $request->user();
        $peran = $user->peran;

        if ($peran === 'siswa') {
            $siswa = Siswa::where('id_pengguna', $user->id_pengguna)->first();
            if (! $siswa || (int) $bimbingan->id_siswa !== (int) $siswa->id_siswa) {
                abort(403, 'Anda tidak berhak membuka percakapan untuk permintaan bimbingan ini.');
            }
        } elseif ($peran === 'pengajar') {
            $pengajar = Pengajar::where('id_pengguna', $user->id_pengguna)->first();
            if (! $pengajar || (int) $bimbingan->id_pengajar !== (int) $pengajar->id_pengajar) {
                abort(403, 'Anda tidak berhak membuka percakapan untuk permintaan bimbingan ini.');
            }
        } else {
            abort(403, 'Percakapan pribadi hanya dapat diakses oleh siswa dan pengajar terkait.');
        }

        if (! in_array($bimbingan->status, ['disetujui', 'ditolak'], true)) {
            return back()->withErrors(['bimbingan' => 'Percakapan pribadi hanya tersedia untuk permintaan yang sudah disetujui atau ditolak.']);
        }

        $percakapan = \App\Models\PercakapanPribadi::where('id_siswa', $bimbingan->id_siswa)
            ->where('id_pengajar', $bimbingan->id_pengajar)
            ->orderByDesc('id_percakapan')
            ->first();

        if (! $percakapan) {
            $percakapan = \App\Models\PercakapanPribadi::create([
                'id_siswa' => $bimbingan->id_siswa,
                'id_pengajar' => $bimbingan->id_pengajar,
                'status' => 'terbuka',
                'terbuka_pada' => now(),
                'tertutup_pada' => null,
            ]);
        }

        return redirect()->route('percakapan.show', $percakapan->id_percakapan);
    }

    private function kirimNotifikasiBimbingan(?int $idPenerima, string $isi): void
    {
        if (! $idPenerima) {
            return;
        }

        try {
            \App\Models\Notifikasi::create([
                'id_penerima' => $idPenerima,
                'tipe' => 'bimbingan',
                'isi' => $isi,
                'dikirim_pada' => now(),
                'dibaca_pada' => null,
            ]);
        } catch (\Throwable $e) {
            // Laporkan error notifikasi agar bisa didiagnosis tanpa menghentikan alur utama bimbingan
            report($e);
            \Illuminate\Support\Facades\Log::warning('Gagal menyimpan notifikasi bimbingan.', [
                'id_penerima' => $idPenerima,
                'error' => $e->getMessage(),
            ]);
        }
    }
}