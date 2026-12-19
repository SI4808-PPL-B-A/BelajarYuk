<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\PercakapanPribadi;
use App\Models\PesanPribadi;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PercakapanService
{
    public function ambilProfilSiswa(Pengguna|User $user): ?Siswa
    {
        return Siswa::where('id_pengguna', $user->id_pengguna)->first();
    }

    public function ambilProfilPengajar(Pengguna|User $user): ?Pengajar
    {
        return Pengajar::where('id_pengguna', $user->id_pengguna)->first();
    }

    public function apakahPeserta(Pengguna|User $user, PercakapanPribadi $percakapan): bool
    {
        if ($user->peran === 'siswa') {
            $siswa = $this->ambilProfilSiswa($user);

            return $siswa !== null && (int) $percakapan->id_siswa === (int) $siswa->id_siswa;
        }

        if ($user->peran === 'pengajar') {
            $pengajar = $this->ambilProfilPengajar($user);

            return $pengajar !== null && (int) $percakapan->id_pengajar === (int) $pengajar->id_pengajar;
        }

        // Admin dan peran di luar dua peserta selalu ditolak demi privasi percakapan
        return false;
    }

    public function pastikanPeserta(Pengguna|User $user, PercakapanPribadi $percakapan): void
    {
        if (! $this->apakahPeserta($user, $percakapan)) {
            abort(403, 'Anda tidak memiliki akses ke percakapan pribadi ini.');
        }
    }

    public function pastikanPesanMilikPercakapan(PercakapanPribadi $percakapan, PesanPribadi $pesan): void
    {
        if ((int) $pesan->id_percakapan !== (int) $percakapan->id_percakapan) {
            abort(404, 'Pesan tidak ditemukan pada percakapan ini.');
        }
    }

    public function daftarPercakapanUntukPengguna(
        Pengguna|User $user,
        ?string $kataKunci = null,
        ?string $status = null
    ): Collection {
        $query = PercakapanPribadi::with([
            'siswa.pengguna',
            'pengajar.pengguna',
            'pesan' => fn ($q) => $q->orderByDesc('waktu_kirim')->orderByDesc('id_pesan'),
        ]);

        if ($user->peran === 'siswa') {
            $siswa = $this->ambilProfilSiswa($user);
            if (! $siswa) {
                return collect();
            }
            $query->where('id_siswa', $siswa->id_siswa);
        } elseif ($user->peran === 'pengajar') {
            $pengajar = $this->ambilProfilPengajar($user);
            if (! $pengajar) {
                return collect();
            }
            $query->where('id_pengajar', $pengajar->id_pengajar);
        } else {
            return collect();
        }

        if ($status !== null && in_array($status, ['terbuka', 'tertutup'], true)) {
            $query->where('status', $status);
        }

        $kataKunci = trim((string) $kataKunci);
        if ($kataKunci !== '') {
            $query->where(function ($sub) use ($kataKunci) {
                $sub->whereHas('siswa.pengguna', fn ($q) => $q->where('nama', 'like', "%{$kataKunci}%"))
                    ->orWhereHas('pengajar.pengguna', fn ($q) => $q->where('nama', 'like', "%{$kataKunci}%"))
                    ->orWhereHas('pesan', fn ($q) => $q->where('isi', 'like', "%{$kataKunci}%"));
            });
        }

        return $query->get()->sortByDesc(function (PercakapanPribadi $item) {
            $pesanTerakhir = $item->pesan->first();

            return $pesanTerakhir?->waktu_kirim ?? $item->terbuka_pada ?? '1970-01-01 00:00:00';
        })->values();
    }

    public function hitungBelumDibaca(PercakapanPribadi $percakapan, Pengguna|User $user): int
    {
        return $percakapan->pesan
            ->where('id_pengguna_pengirim', '!=', $user->id_pengguna)
            ->whereNull('dibaca_pada')
            ->count();
    }

    public function bukaAtauBuatPercakapan(
        Pengguna|User $user,
        int $idPengajar,
        ?string $pesanPertama = null
    ): PercakapanPribadi {
        if ($user->peran !== 'siswa') {
            abort(403, 'Hanya siswa yang dapat memulai percakapan pribadi baru.');
        }

        $siswa = $this->ambilProfilSiswa($user);
        if (! $siswa) {
            abort(403, 'Profil siswa belum tersedia pada akun Anda.');
        }

        $pengajar = Pengajar::findOrFail($idPengajar);

        return DB::transaction(function () use ($user, $siswa, $pengajar, $pesanPertama) {
            $percakapan = PercakapanPribadi::create([
                'id_siswa' => $siswa->id_siswa,
                'id_pengajar' => $pengajar->id_pengajar,
                'status' => 'terbuka',
                'terbuka_pada' => now(),
                'tertutup_pada' => null,
            ]);

            $teks = trim((string) $pesanPertama);
            if ($teks !== '') {
                $this->simpanPesanBaru($percakapan, $user, $teks);
            }

            return $percakapan;
        });
    }

    public function tandaiDibacaUntukPenerima(PercakapanPribadi $percakapan, Pengguna|User $user): int
    {
        $this->pastikanPeserta($user, $percakapan);

        return PesanPribadi::where('id_percakapan', $percakapan->id_percakapan)
            ->where('id_pengguna_pengirim', '!=', $user->id_pengguna)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);
    }

    public function tandaiBelumDibacaUntukPenerima(PercakapanPribadi $percakapan, Pengguna|User $user): bool
    {
        $this->pastikanPeserta($user, $percakapan);

        $pesanLawanTerakhir = PesanPribadi::where('id_percakapan', $percakapan->id_percakapan)
            ->where('id_pengguna_pengirim', '!=', $user->id_pengguna)
            ->orderByDesc('waktu_kirim')
            ->orderByDesc('id_pesan')
            ->first();

        if (! $pesanLawanTerakhir) {
            return false;
        }

        $pesanLawanTerakhir->update(['dibaca_pada' => null]);

        return true;
    }

    public function ubahStatusPercakapan(
        PercakapanPribadi $percakapan,
        Pengguna|User $user,
        string $status
    ): PercakapanPribadi {
        $this->pastikanPeserta($user, $percakapan);

        if (! in_array($status, ['terbuka', 'tertutup'], true)) {
            abort(422, 'Status percakapan tidak valid.');
        }

        $percakapan->update([
            'status' => $status,
            'tertutup_pada' => $status === 'tertutup' ? now() : null,
        ]);

        $idPenerima = $this->ambilIdPenerimaLawan($percakapan, $user);
        $aksi = $status === 'tertutup' ? 'menutup' : 'membuka kembali';
        $this->kirimNotifikasiPesan(
            $idPenerima,
            "{$user->nama} {$aksi} percakapan pribadi."
        );

        return $percakapan->fresh();
    }

    public function hapusPercakapan(PercakapanPribadi $percakapan, Pengguna|User $user): void
    {
        $this->pastikanPeserta($user, $percakapan);

        DB::transaction(function () use ($percakapan) {
            PesanPribadi::where('id_percakapan', $percakapan->id_percakapan)->delete();
            $percakapan->delete();
        });
    }

    public function kirimPesan(PercakapanPribadi $percakapan, Pengguna|User $user, string $isi): PesanPribadi
    {
        $this->pastikanPeserta($user, $percakapan);

        if ($percakapan->status !== 'terbuka') {
            abort(403, 'Percakapan sudah ditutup. Buka kembali percakapan untuk mengirim pesan.');
        }

        return $this->simpanPesanBaru($percakapan, $user, trim($isi));
    }

    public function ubahPesan(
        PercakapanPribadi $percakapan,
        PesanPribadi $pesan,
        Pengguna|User $user,
        string $isi
    ): PesanPribadi {
        $this->pastikanPeserta($user, $percakapan);
        $this->pastikanPesanMilikPercakapan($percakapan, $pesan);

        if ((int) $pesan->id_pengguna_pengirim !== (int) $user->id_pengguna) {
            abort(403, 'Anda hanya dapat mengubah pesan milik sendiri.');
        }

        // Hanya kolom isi yang boleh berubah agar pengirim & status dibaca tidak bisa dipalsukan
        $pesan->update([
            'isi' => trim($isi),
        ]);

        return $pesan->fresh();
    }

    public function hapusPesan(PercakapanPribadi $percakapan, PesanPribadi $pesan, Pengguna|User $user): void
    {
        $this->pastikanPeserta($user, $percakapan);
        $this->pastikanPesanMilikPercakapan($percakapan, $pesan);

        if ((int) $pesan->id_pengguna_pengirim !== (int) $user->id_pengguna) {
            abort(403, 'Anda hanya dapat menghapus pesan milik sendiri.');
        }

        $pesan->delete();
    }

    public function sanitasiNilaiCsv(?string $nilai): string
    {
        $teks = (string) ($nilai ?? '');

        if ($teks !== '' && preg_match('/^[=+\-@\t\r]/', $teks) === 1) {
            return "'" . $teks;
        }

        return $teks;
    }

    public function bangunBarisCsv(PercakapanPribadi $percakapan): array
    {
        $percakapan->loadMissing([
            'pesan' => fn ($q) => $q->with('pengirim')->orderBy('waktu_kirim')->orderBy('id_pesan'),
        ]);

        $baris = [
            ['No', 'Waktu Kirim', 'Pengirim', 'Peran', 'Isi Pesan', 'Status Dibaca', 'Waktu Dibaca'],
        ];

        foreach ($percakapan->pesan as $indeks => $pesan) {
            $baris[] = [
                (string) ($indeks + 1),
                $this->sanitasiNilaiCsv($pesan->waktu_kirim ? \Illuminate\Support\Carbon::parse($pesan->waktu_kirim)->format('d/m/Y H:i') . ' WIB' : '-'),
                $this->sanitasiNilaiCsv($pesan->pengirim?->nama ?? 'Pengguna'),
                $this->sanitasiNilaiCsv($pesan->pengirim?->peran ?? '-'),
                $this->sanitasiNilaiCsv($pesan->isi),
                $pesan->dibaca_pada ? 'Dibaca' : 'Terkirim',
                $this->sanitasiNilaiCsv($pesan->dibaca_pada ? \Illuminate\Support\Carbon::parse($pesan->dibaca_pada)->format('d/m/Y H:i') . ' WIB' : '-'),
            ];
        }

        return $baris;
    }

    public function ambilIdPenerimaLawan(PercakapanPribadi $percakapan, Pengguna|User $pengirim): ?int
    {
        $percakapan->loadMissing(['siswa', 'pengajar']);

        if ($pengirim->peran === 'siswa') {
            return $percakapan->pengajar?->id_pengguna;
        }

        if ($pengirim->peran === 'pengajar') {
            return $percakapan->siswa?->id_pengguna;
        }

        return null;
    }

    private function simpanPesanBaru(PercakapanPribadi $percakapan, Pengguna|User $user, string $isi): PesanPribadi
    {
        $pesan = PesanPribadi::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengguna_pengirim' => $user->id_pengguna,
            'isi' => $isi,
            'waktu_kirim' => now(),
            'dibaca_pada' => null,
        ]);

        $idPenerima = $this->ambilIdPenerimaLawan($percakapan, $user);
        $cuplikan = Str::limit($isi, 80);
        $this->kirimNotifikasiPesan(
            $idPenerima,
            "Pesan pribadi baru dari {$user->nama}: \"{$cuplikan}\""
        );

        return $pesan;
    }

    private function kirimNotifikasiPesan(?int $idPenerima, string $isi): void
    {
        if (! $idPenerima) {
            return;
        }

        try {
            Notifikasi::create([
                'id_penerima' => $idPenerima,
                'tipe' => 'percakapan',
                'isi' => $isi,
                'dikirim_pada' => now(),
                'dibaca_pada' => null,
            ]);
        } catch (\Throwable $e) {
            report($e);
            Log::warning('Gagal menyimpan notifikasi percakapan pribadi.', [
                'id_penerima' => $idPenerima,
                'error' => $e->getMessage(),
            ]);
        }
    }
}