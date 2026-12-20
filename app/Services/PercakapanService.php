<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\PercakapanPribadi;
use App\Models\PesanPribadi;
use App\Models\Siswa;
use App\Models\User;
use App\Support\Csv;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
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
        $pasangan = match ($user->peran) {
            'siswa' => [$this->ambilProfilSiswa($user)?->id_siswa, $percakapan->id_siswa],
            'pengajar' => [$this->ambilProfilPengajar($user)?->id_pengajar, $percakapan->id_pengajar],
            default => [null, null],
        };

        return $pasangan[0] !== null && (int) $pasangan[0] === (int) $pasangan[1];
    }

    public function pastikanPeserta(Pengguna|User $user, PercakapanPribadi $percakapan): void
    {
        abort_unless($this->apakahPeserta($user, $percakapan), 403, 'Anda tidak memiliki akses ke percakapan pribadi ini.');
    }

    public function pastikanPesanMilikPercakapan(PercakapanPribadi $percakapan, PesanPribadi $pesan): void
    {
        abort_if((int) $pesan->id_percakapan !== (int) $percakapan->id_percakapan, 404, 'Pesan tidak ditemukan pada percakapan ini.');
    }

    public function daftarPercakapanUntukPengguna(
        Pengguna|User $user,
        ?string $kataKunci = null,
        ?string $status = null
    ): Collection {
        $kolomId = match ($user->peran) {
            'siswa' => ['id_siswa', $this->ambilProfilSiswa($user)?->id_siswa],
            'pengajar' => ['id_pengajar', $this->ambilProfilPengajar($user)?->id_pengajar],
            default => [null, null],
        };

        if (! $kolomId[0] || ! $kolomId[1]) {
            return collect();
        }

        $query = PercakapanPribadi::with([
            'siswa.pengguna',
            'pengajar.pengguna',
            'pesan' => fn ($relasi) => $relasi->orderByDesc('waktu_kirim')->orderByDesc('id_pesan'),
        ])->where($kolomId[0], $kolomId[1]);

        if (in_array($status, ['terbuka', 'tertutup'], true)) {
            $query->where('status', $status);
        }

        $kataKunci = trim((string) $kataKunci);
        if ($kataKunci !== '') {
            $query->where(function ($subQuery) use ($kataKunci) {
                $subQuery->whereHas('siswa.pengguna', fn ($relasi) => $relasi->where('nama', 'like', "%{$kataKunci}%"))
                    ->orWhereHas('pengajar.pengguna', fn ($relasi) => $relasi->where('nama', 'like', "%{$kataKunci}%"))
                    ->orWhereHas('pesan', fn ($relasi) => $relasi->where('isi', 'like', "%{$kataKunci}%"));
            });
        }

        return $query->get()->sortByDesc(
            fn (PercakapanPribadi $item) => $item->pesan->first()?->waktu_kirim ?? $item->terbuka_pada ?? '1970-01-01 00:00:00'
        )->values();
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
        abort_if($user->peran !== 'siswa', 403, 'Hanya siswa yang dapat memulai percakapan pribadi baru.');

        $siswa = $this->ambilProfilSiswa($user);
        abort_unless($siswa, 403, 'Profil siswa belum tersedia pada akun Anda.');

        $pengajar = Pengajar::findOrFail($idPengajar);

        return DB::transaction(function () use ($user, $siswa, $pengajar, $pesanPertama) {
            $percakapan = PercakapanPribadi::where('id_siswa', $siswa->id_siswa)
                ->where('id_pengajar', $pengajar->id_pengajar)
                ->where('status', 'terbuka')
                ->latest('id_percakapan')
                ->first();

            if (! $percakapan) {
                $percakapan = PercakapanPribadi::create([
                    'id_siswa' => $siswa->id_siswa,
                    'id_pengajar' => $pengajar->id_pengajar,
                    'status' => 'terbuka',
                    'terbuka_pada' => now(),
                    'tertutup_pada' => null,
                ]);
            }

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
        abort_unless(in_array($status, ['terbuka', 'tertutup'], true), 422, 'Status percakapan tidak valid.');

        $tertutup = $status === 'tertutup';
        $percakapan->update([
            'status' => $status,
            'tertutup_pada' => $tertutup ? now() : null,
        ]);

        $aksi = $tertutup ? 'menutup' : 'membuka kembali';
        $this->kirimNotifikasiPesan(
            $this->ambilIdPenerimaLawan($percakapan, $user),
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
        abort_if($percakapan->status !== 'terbuka', 403, 'Percakapan sudah ditutup. Buka kembali percakapan untuk mengirim pesan.');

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
        abort_if((int) $pesan->id_pengguna_pengirim !== (int) $user->id_pengguna, 403, 'Anda hanya dapat mengubah pesan milik sendiri.');

        $pesan->update(['isi' => trim($isi)]);

        return $pesan->fresh();
    }

    public function hapusPesan(PercakapanPribadi $percakapan, PesanPribadi $pesan, Pengguna|User $user): void
    {
        $this->pastikanPeserta($user, $percakapan);
        $this->pastikanPesanMilikPercakapan($percakapan, $pesan);
        abort_if((int) $pesan->id_pengguna_pengirim !== (int) $user->id_pengguna, 403, 'Anda hanya dapat menghapus pesan milik sendiri.');

        $pesan->delete();
    }

    public function sanitasiNilaiCsv(?string $nilai): string
    {
        return Csv::safeCell($nilai);
    }

    public function bangunBarisCsv(PercakapanPribadi $percakapan): array
    {
        $percakapan->loadMissing([
            'pesan' => fn ($relasi) => $relasi->with('pengirim')->orderBy('waktu_kirim')->orderBy('id_pesan'),
        ]);

        $baris = [['No', 'Waktu Kirim', 'Pengirim', 'Peran', 'Isi Pesan', 'Status Dibaca', 'Waktu Dibaca']];
        foreach ($percakapan->pesan as $indeks => $pesan) {
            $baris[] = $this->formatBarisPesanCsv($indeks + 1, $pesan);
        }

        return $baris;
    }

    public function ambilIdPenerimaLawan(PercakapanPribadi $percakapan, Pengguna|User $pengirim): ?int
    {
        $percakapan->loadMissing(['siswa', 'pengajar']);

        return match ($pengirim->peran) {
            'siswa' => $percakapan->pengajar?->id_pengguna,
            'pengajar' => $percakapan->siswa?->id_pengguna,
            default => null,
        };
    }

    private function formatBarisPesanCsv(int $nomor, PesanPribadi $pesan): array
    {
        $atribut = $pesan->toArray();
        $dibaca = Arr::get($atribut, 'dibaca_pada');

        return [
            (string) $nomor,
            $this->formatWaktuCsv(Arr::get($atribut, 'waktu_kirim')),
            $this->sanitasiNilaiCsv((string) Arr::get($atribut, 'pengirim.nama', 'Pengguna')),
            $this->sanitasiNilaiCsv((string) Arr::get($atribut, 'pengirim.peran', '-')),
            $this->sanitasiNilaiCsv((string) Arr::get($atribut, 'isi', '')),
            $dibaca ? 'Dibaca' : 'Terkirim',
            $this->formatWaktuCsv($dibaca),
        ];
    }

    private function formatWaktuCsv(mixed $waktu): string
    {
        return $this->sanitasiNilaiCsv($waktu ? Carbon::parse($waktu)->format('d/m/Y H:i') . ' WIB' : '-');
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

        $cuplikan = Str::limit($isi, 80);
        $this->kirimNotifikasiPesan(
            $this->ambilIdPenerimaLawan($percakapan, $user),
            "Pesan pribadi baru dari {$user->nama}: \"{$cuplikan}\""
        );

        return $pesan;
    }

    private function kirimNotifikasiPesan(?int $idPenerima, string $isi): void
    {
        if (! $idPenerima) {
            return;
        }

        $payload = [
            'id_penerima' => $idPenerima,
            'tipe' => 'percakapan',
            'isi' => $isi,
            'dikirim_pada' => now(),
            'dibaca_pada' => null,
        ];

        try {
            Notifikasi::query()->create($payload);
        } catch (\Throwable $error) {
            report($error);
            Log::warning('Gagal menyimpan notifikasi percakapan pribadi.', [
                'id_penerima' => $idPenerima,
                'error' => $error->getMessage(),
            ]);
        }
    }
}