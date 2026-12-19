<?php

namespace App\Models;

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

    protected static function booted(): void
    {
        static::creating(function (PengumpulanTugas $m) {
            if (empty($m->id_tugas) && ! empty($m->tugas_id)) {
                $m->id_tugas = $m->tugas_id;
            }
            if (empty($m->id_siswa) && ! empty($m->user_id)) {
                $siswaId = \Illuminate\Support\Facades\DB::table('siswa')
                    ->where('id_pengguna', $m->user_id)
                    ->value('id_siswa');
                if (! $siswaId) {
                    $siswaId = \Illuminate\Support\Facades\DB::table('siswa')->insertGetId([
                        'id_pengguna' => $m->user_id,
                        'nis'         => str_pad((string) (2026000000 + $m->user_id), 10, '0', STR_PAD_LEFT),
                    ]);
                }
                $m->id_siswa = $siswaId;
            }
            if (empty($m->versi)) {
                $m->versi = 1;
            }
        });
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
