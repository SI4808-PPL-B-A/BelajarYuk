<?php

namespace App\Models;

use App\Support\EvaluasiHelper;
use App\Support\RelasiTugasResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PengumpulanTugas extends Model
{
    public $timestamps = false;
    protected $table = 'pengumpulan_tugas';
    protected $primaryKey = 'id_pengumpulan';
    public $incrementing = true;

    protected $fillable = [
        'id_tugas', 'id_siswa', 'tugas_id', 'user_id',
        'isi_teks', 'tautan', 'path_berkas', 'berkas', 'catatan',
        'versi', 'waktu_kirim', 'status', 'nilai',
    ];

    protected function casts(): array
    {
        return [
            'waktu_kirim' => 'datetime',
            'versi'       => 'integer',
            'nilai'       => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (PengumpulanTugas $m) => RelasiTugasResolver::lengkapiDefaultPengumpulan($m));
    }

    public function isDraf(): bool
    {
        return $this->status === 'draf';
    }

    public function isFinal(): bool
    {
        return in_array($this->status, ['tepat_waktu', 'terlambat', 'terkirim'], true);
    }

    public function labelStatus(): string
    {
        return EvaluasiHelper::labelStatusPengumpulan($this->status);
    }

    public function resolvedFilePath(): ?string
    {
        return $this->path_berkas ?: $this->berkas;
    }

    public function tugas()
    {
        return $this->belongsTo(Tugas::class, 'id_tugas');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }

    /** Periksa cara pengumpulan sesuai ketentuan sumber tugas. */
    public static function periksaCaraPengumpulan(array $res, array $data, $row, callable $adaBerkas): array
    {
        $m = $res['metode_dari'] ?? null;
        if (! $m) {
            return [null, $data];
        }
        $dari = $m['dari'];
        $kolomMetode = $m['kolom'];
        $idSumber = $data[$dari] ?? $row?->{$dari} ?? null;
        if (! $idSumber) {
            return [null, $data];
        }

        $sumber = ($m['model'])::find($idSumber);
        $metode = $sumber?->{$kolomMetode};
        if (! $metode) {
            return [null, $data];
        }

        $kolom = $m['wajib'][$metode] ?? null;
        $sudahAda = $kolom && (($data[$kolom] ?? null) || $row?->{$kolom});
        if ($kolom && ! $sudahAda && ! $adaBerkas($kolom)) {
            $label = collect($res['fields'])->firstWhere('name', $kolom)['label'] ?? $kolom;

            return [[
                'kolom' => $kolom,
                'pesan' => ($m['pesan'][$metode] ?? 'Cara pengumpulan tidak sesuai instruksi pengajar.')
                    . ' Lengkapi kolom "' . $label . '".',
            ], $data];
        }

        return [null, $data];
    }

    /** Batas pengumpulan pada data atau tugas sumber. */
    private static function batasPengumpulan(array $res, array $data, $row)
    {
        $batas = Schema::hasColumn((new ($res['model']))->getTable(), 'batas_waktu')
            ? ($data['batas_waktu'] ?? $row?->batas_waktu)
            : null;

        if ($batas || ! ($patok = $res['batas_patok'] ?? null)) {
            return $batas;
        }

        $dari = $patok['dari'];
        $kolomBatas = $patok['kolom'];
        $sumber = ($patok['model'])::find($data[$dari] ?? $row?->{$dari});

        return $sumber?->{$kolomBatas};
    }

    /** Tentukan ketepatan waktu saat pengumpulan ditandai terkirim. */
    public static function sesuaikanStatusPengumpulan(array $res, array $data, $row): array
    {
        if (($data['status'] ?? null) !== 'terkirim') {
            return $data;
        }

        $batas = self::batasPengumpulan($res, $data, $row);
        if ($batas) {
            $data['status'] = now()->greaterThan($batas) ? 'terlambat' : 'tepat_waktu';
        }

        return $data;
    }
}
