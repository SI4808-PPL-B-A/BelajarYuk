<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'kelas';
    protected $primaryKey = 'id_kelas';

    protected $fillable = [
        'nama',
        'id_mapel',
        'id_pengajar',
        'tahun_ajaran',
        'kuota',
        'status_aktif',
    ];

    protected $casts = [
        'status_aktif' => 'boolean',
        'kuota'        => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Kelas $kelas) {
            if (! empty($kelas->id_pengajar) && \Illuminate\Support\Facades\Schema::hasTable('pengajar')) {
                $exists = \Illuminate\Support\Facades\DB::table('pengajar')
                    ->where('id_pengajar', $kelas->id_pengajar)
                    ->exists();
                if (! $exists) {
                    $user = User::find($kelas->id_pengajar);
                    if ($user) {
                        if (! \Illuminate\Support\Facades\DB::table('pengguna')->where('id_pengguna', $user->id)->exists()) {
                            \Illuminate\Support\Facades\DB::table('pengguna')->insert([
                                'id_pengguna' => $user->id,
                                'nama'        => $user->name,
                                'email'       => $user->email,
                                'kata_sandi'  => $user->password,
                                'peran'       => $user->role ?: 'pengajar',
                                'dibuat_pada' => now(),
                            ]);
                        }
                        \Illuminate\Support\Facades\DB::table('pengajar')->insert([
                            'id_pengajar' => $user->id,
                            'id_pengguna' => $user->id,
                            'nidn'        => str_pad((string) (102022000000 + $user->id), 12, '0', STR_PAD_LEFT),
                        ]);
                    }
                }
            }
        });
    }

    /**
     * Mata pelajaran yang diampu kelas ini.
     */
    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'id_mapel', 'id_mapel');
    }

    /**
     * Pengajar yang mengampu kelas ini.
     */
    public function pengajar(): BelongsTo
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar', 'id_pengajar');
    }

    /**
     * Siswa anggota kelas.
     */
    public function siswa(): BelongsToMany
    {
        return $this->belongsToMany(Siswa::class, 'anggota_kelas', 'id_kelas', 'id_siswa');
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class, 'id_kelas');
    }

    public function kuis(): HasMany
    {
        return $this->hasMany(Kuis::class, 'id_kelas');
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class, 'id_kelas');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'id_kelas');
    }

    public function topikDiskusi(): HasMany
    {
        return $this->hasMany(TopikDiskusi::class, 'id_kelas');
    }
}
