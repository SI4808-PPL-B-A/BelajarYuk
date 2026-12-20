<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tugas extends Model
{
    public $timestamps = true;
    protected $table = 'tugas';
    protected $primaryKey = 'id_tugas';
    public $incrementing = true;

    protected $fillable = [
        'id_kelas',
        'id_pengajar',
        'user_id',
        'judul',
        'deskripsi',
        'kelas',
        'batas_waktu',
        'metode_pengumpulan',
        'lampiran',
        'status',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'batas_waktu' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function ($tugas) {
            if (empty($tugas->id_pengajar)) {
                $tugas->id_pengajar = $tugas->user_id ?? auth()->id() ?? 1;
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('pengajar')
                && ! \Illuminate\Support\Facades\DB::table('pengajar')->where('id_pengajar', $tugas->id_pengajar)->exists()) {
                $user = User::find($tugas->id_pengajar);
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
            if (empty($tugas->id_kelas)) {
                $kelasId = Kelas::first()?->id_kelas;
                if (! $kelasId) {
                    $jenjang = JenjangPendidikan::firstOrCreate(['nama' => 'SMP'], ['urutan' => 1]);
                    $mapel = MataPelajaran::firstOrCreate(
                        ['kode' => 'UMUM'],
                        ['nama' => 'Umum', 'id_jenjang' => $jenjang->id_jenjang]
                    );
                    $kelas = Kelas::create([
                        'nama'         => $tugas->kelas ?: 'Kelas Umum',
                        'id_mapel'     => $mapel->id_mapel,
                        'id_pengajar'  => $tugas->id_pengajar,
                        'tahun_ajaran' => '2026/2027',
                        'kuota'        => 30,
                        'status_aktif' => true,
                    ]);
                    $kelasId = $kelas->id_kelas;
                }
                $tugas->id_kelas = $kelasId;
            }
        });
    }

    /**
     * Sinkronisasi status antara ENUM database (draf, terbit, tutup)
     * dan UI PBI-10 Bayu (aktif, ditutup).
     */
    public function getStatusAttribute($value)
    {
        if ($value === 'terbit') return 'aktif';
        if ($value === 'tutup') return 'ditutup';
        return $value;
    }

    public function setStatusAttribute($value)
    {
        if ($value === 'aktif') $value = 'terbit';
        if ($value === 'ditutup') $value = 'tutup';
        $this->attributes['status'] = $value;
    }

    /**
     * Accessor agar pemanggilan $tugas->id tetap bekerja kompatibel dengan id_tugas.
     */
    public function getIdAttribute()
    {
        return $this->attributes['id_tugas'] ?? $this->attributes['id'] ?? null;
    }

    public function kelasRelasi()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }

    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }

    public function pengumpulan()
    {
        return $this->hasMany(PengumpulanTugas::class, 'id_tugas');
    }
}
