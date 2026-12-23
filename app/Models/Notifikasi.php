<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Notifikasi extends Model
{
    public $timestamps = false;
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';
    public $incrementing = true;
    protected $fillable = ['id_penerima', 'tipe', 'isi', 'dikirim_pada', 'dibaca_pada'];

    public function penerima()
    {
        return $this->belongsTo(Pengguna::class, 'id_penerima');
    }

    /** Tandai notifikasi yang sudah dibuka oleh penerimanya. */
    public static function tandaiBarisDibaca(iterable $rows): void
    {
        foreach ($rows as $baris) {
            if (empty($baris->dibaca_pada)) {
                $baris->forceFill(['dibaca_pada' => now()])->save();
            }
        }
    }

    /** Kirim notifikasi saat tugas, pengumuman, atau kuis diterbitkan. */
    public static function kirimResourceTerbit(array $res, $row): void
    {
        $pemicu = ['tugas' => 'terbit', 'pengumuman' => 'tayang', 'kuis' => 'aktif'];
        $slug = $res['slug'];

        if (! isset($pemicu[$slug]) || ($row->status ?? null) !== $pemicu[$slug]) {
            return;
        }

        $peran = $slug === 'pengumuman' ? ['siswa', 'pengajar'] : ['siswa'];

        foreach (Pengguna::whereIn('peran', $peran)->pluck('id_pengguna') as $id) {
            self::create([
                'id_penerima' => $id,
                'tipe' => $slug,
                'isi' => $res['label'].' baru: '.Str::limit((string) ($row->judul ?? $row->nama ?? ''), 60),
                'dikirim_pada' => now(),
            ]);
        }
    }
}
