<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResourceScopeService
{
    public function query(array $res, $user)
    {
        $query = ($res['model'])::query();
        $pemilik = $res['own'] ?? null;

        if ($this->bisaLihatSemua($res, $user, $pemilik)) {
            return $query;
        }

        $kolomLangsung = ['pembuat' => 'id_pembuat', 'pengguna' => 'id_pengguna', 'penerima' => 'id_penerima'];
        if (isset($kolomLangsung[$pemilik])) {
            return $query->where($kolomLangsung[$pemilik], $user->id_pengguna);
        }

        $ids = $this->identitasPeran($user);

        return $this->terapkanScopeRelasi($query, $res, $ids);
    }

    public function saringOpsi($query, array $field, $user)
    {
        $penyaring = $field['penyaring'] ?? null;
        if ($penyaring === 'tugas_saya') {
            return $this->queryTugas($query, $user);
        }
        if ($penyaring === 'slot_terbuka') {
            return $query->where('status', 'terbuka')->where('slot_waktu', '>=', now());
        }

        return $user->isPengajar() ? $this->saringOpsiPengajar($query, $penyaring, $user) : $query;
    }

    public function queryTugas($query, $user)
    {
        if (! $user->isSiswa()) {
            return $query->where('status', '!=', 'draf');
        }

        $kelas = $this->kelasSiswa(optional($user->siswa)->id_siswa);

        return $query->whereIn('id_kelas', $kelas ?: [0])->where('status', '!=', 'draf');
    }

    private function bisaLihatSemua(array $res, $user, ?string $pemilik): bool
    {
        if ($user->isAdmin() && $pemilik !== 'penerima') {
            return true;
        }

        return ($res['baca_semua'] ?? false) && ! in_array($user->peran, $res['manage'], true);
    }

    private function identitasPeran($user): array
    {
        return [
            'siswa' => $user->isSiswa() ? optional($user->siswa)->id_siswa : null,
            'pengajar' => $user->isPengajar() ? optional($user->pengajar)->id_pengajar : null,
        ];
    }

    private function terapkanScopeRelasi($query, array $res, array $ids)
    {
        $pemilik = $res['own'] ?? null;
        if ($pemilik === 'siswa' && ($res['slug'] ?? '') === 'absensi' && $ids['pengajar']) {
            return $query->whereIn('id_kelas', $this->kelasPengajar($ids['pengajar']) ?: [0]);
        }

        return match ($pemilik) {
            'siswa' => $this->saringProfilSiswa($query, $ids),
            'pengajar' => $query->where('id_pengajar', $ids['pengajar'] ?? 0),
            'peserta', 'bimbingan' => $this->saringPeserta($query, $ids),
            'anggota' => $this->saringAnggotaKelas($query, $ids),
            'kelas' => $this->saringMenurutKelas($query, $res, $ids),
            default => $query,
        };
    }

    private function saringOpsiPengajar($query, ?string $penyaring, $user)
    {
        $pengajarId = $user->pengajar?->id_pengajar ?? 0;
        if ($penyaring === 'kelas_pengajar') {
            return $query->where('id_pengajar', $pengajarId);
        }
        if ($penyaring === 'sesi_kelas_pengajar') {
            return $query->whereIn('id_kelas', $this->kelasPengajar($pengajarId) ?: [0]);
        }
        if ($penyaring === 'siswa_kelas_pengajar') {
            $siswaIds = DB::table('anggota_kelas')
                ->whereIn('id_kelas', $this->kelasPengajar($pengajarId) ?: [0])
                ->distinct()->pluck('id_siswa')->all();

            return $query->whereIn('id_siswa', $siswaIds ?: [0]);
        }

        return $query;
    }

    private function saringProfilSiswa($query, array $ids)
    {
        if (! $ids['pengajar']) {
            return $query->where('id_siswa', $ids['siswa'] ?? 0);
        }

        $murid = DB::table('anggota_kelas')
            ->whereIn('id_kelas', $this->kelasPengajar($ids['pengajar']) ?: [0])
            ->pluck('id_siswa')->all();

        return $query->whereIn('id_siswa', $murid ?: [0]);
    }

    private function saringPeserta($query, array $ids)
    {
        return $query->where(fn ($q) => $q->where('id_siswa', $ids['siswa'] ?? 0)
            ->orWhere('id_pengajar', $ids['pengajar'] ?? 0));
    }

    private function saringAnggotaKelas($query, array $ids)
    {
        $anggota = $this->kelasSiswa($ids['siswa']);

        return $query->where(function ($q) use ($ids, $anggota) {
            $q->where('id_pengajar', $ids['pengajar'] ?? 0);
            if ($anggota) {
                $q->orWhereIn('id_kelas', $anggota);
            }
        });
    }

    private function saringMenurutKelas($query, array $res, array $ids)
    {
        if ($ids['pengajar']) {
            return $query->where('id_pengajar', $ids['pengajar']);
        }

        $kelas = $this->kelasSiswa($ids['siswa']);
        if (Schema::hasColumn((new ($res['model']))->getTable(), 'id_kelas')) {
            return $query->whereIn('id_kelas', $kelas ?: [0]);
        }

        if ($jalur = $res['lewat_kelas'] ?? null) {
            $mapel = DB::table('kelas')->whereIn('id_kelas', $kelas ?: [0])->pluck('id_mapel')->all();

            return $query->whereHas($jalur[0], fn ($q) => $q->whereIn($jalur[1], $mapel ?: [0]));
        }

        return $query;
    }

    private function kelasPengajar($pengajarId): array
    {
        return DB::table('kelas')->where('id_pengajar', $pengajarId)->pluck('id_kelas')->all();
    }

    private function kelasSiswa($siswaId): array
    {
        return DB::table('anggota_kelas')->where('id_siswa', $siswaId ?? 0)->pluck('id_kelas')->all();
    }
}
