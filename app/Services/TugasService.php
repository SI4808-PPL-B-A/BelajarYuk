<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Pengajar;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Support\EvaluasiHelper;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Mengelola logika domain, kepemilikan, lampiran, dan duplikasi tugas (PBI-10 / BA-13).
 */
class TugasService
{
    public function daftarTugasUntukPengelola(Authenticatable $user, string $orderColumn = 'created_at'): Collection
    {
        $query = Tugas::withCount('pengumpulan')->orderByDesc($orderColumn);

        if (EvaluasiHelper::peran($user) === 'pengajar') {
            $this->scopeMilikPengajar($query, $user);
        }

        return $query->get();
    }

    public function pengumpulanAktifSiswa(Authenticatable $user): Collection
    {
        $idSiswa = $user->siswa?->id_siswa;
        if (! $idSiswa) {
            return collect();
        }

        return PengumpulanTugas::where('id_siswa', $idSiswa)
            ->orderByDesc('versi')
            ->get()
            ->unique('id_tugas')
            ->keyBy('id_tugas');
    }

    public function adalahPemilikTugas(Tugas $tugas, Authenticatable $user): bool
    {
        $uid = EvaluasiHelper::userId($user);
        $pengajarId = $this->resolvePengajarId($user);

        if ($pengajarId !== null && $tugas->id_pengajar !== null) {
            return (int) $tugas->id_pengajar === $pengajarId;
        }

        if ($tugas->user_id !== null && (int) $tugas->user_id === $uid) {
            if ($tugas->id_pengajar === null) {
                return true;
            }

            $pemilikUid = Pengajar::where('id_pengajar', $tugas->id_pengajar)->value('id_pengguna');

            return $pemilikUid === null || (int) $pemilikUid === $uid;
        }

        return false;
    }

    public function duplikatTugas(Tugas $tugas, Authenticatable $user, string $kelas, ?string $batasWaktu): Tugas
    {
        $pengajar = EvaluasiHelper::resolvePengajar($user);
        $kelasTujuan = Kelas::where('nama', 'like', "%{$kelas}%")->value('id_kelas')
            ?? $tugas->id_kelas;

        return Tugas::create([
            'id_kelas'           => $kelasTujuan,
            'id_pengajar'        => $pengajar->id_pengajar,
            'user_id'            => EvaluasiHelper::userId($user),
            'judul'              => $tugas->judul,
            'deskripsi'          => $tugas->deskripsi,
            'lampiran'           => $this->salinLampiran($tugas->lampiran),
            'kelas'              => $kelas,
            'batas_waktu'        => ! empty($batasWaktu) ? Carbon::parse($batasWaktu) : $tugas->batas_waktu,
            'metode_pengumpulan' => $tugas->metode_pengumpulan ?? 'berkas',
            'status'             => 'aktif',
        ]);
    }

    public function hapusLampiranJikaTidakDipakai(?string $path, int $kecualiIdTugas): void
    {
        if (! $path) {
            return;
        }

        $dipakaiTugasLain = Tugas::where('lampiran', $path)
            ->where('id_tugas', '!=', $kecualiIdTugas)
            ->exists();

        if (! $dipakaiTugasLain && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function barisCsvRekap(Collection $daftarTugas): array
    {
        return $daftarTugas->map(fn (Tugas $t) => [
            $t->id_tugas,
            $t->judul,
            $t->kelas,
            $t->metode_pengumpulan ?? 'berkas',
            $t->batas_waktu ? $t->batas_waktu->format('Y-m-d H:i') : '-',
            $t->status,
            $t->pengumpulan_count ?? 0,
        ])->all();
    }

    private function resolvePengajarId(Authenticatable $user): ?int
    {
        $id = Pengajar::where('id_pengguna', EvaluasiHelper::userId($user))->value('id_pengajar');

        return $id !== null ? (int) $id : null;
    }

    private function scopeMilikPengajar(Builder $query, Authenticatable $user): void
    {
        $uid = EvaluasiHelper::userId($user);
        $pengajarId = $this->resolvePengajarId($user);

        $query->where(function (Builder $q) use ($uid, $pengajarId) {
            if ($pengajarId !== null) {
                $q->where('id_pengajar', $pengajarId)
                    ->orWhere(fn (Builder $sub) => $sub->whereNull('id_pengajar')->where('user_id', $uid));
            } else {
                $q->whereNull('id_pengajar')->where('user_id', $uid);
            }
        });
    }

    private function salinLampiran(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $ext = pathinfo($path, PATHINFO_EXTENSION);
        $tujuan = 'lampiran_tugas/' . Str::uuid() . ($ext !== '' ? '.' . $ext : '');
        Storage::disk('public')->copy($path, $tujuan);

        return $tujuan;
    }
}
