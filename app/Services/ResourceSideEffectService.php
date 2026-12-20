<?php

namespace App\Services;

use App\Models\LogAudit;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use Illuminate\Support\Str;

class ResourceSideEffectService
{
    public function audit($row, string $action): void
    {
        LogAudit::create([
            'id_pengguna' => auth()->id(),
            'aksi' => $action,
            'tabel_terdampak' => $row->getTable(),
            'id_baris' => (int) $row->{$row->getKeyName()},
            'waktu' => now(),
            'alamat_ip' => request()->ip(),
        ]);
    }

    public function notify(array $resource, $row): void
    {
        $triggers = ['tugas' => 'terbit', 'pengumuman' => 'tayang', 'kuis' => 'aktif'];
        $slug = $resource['slug'];

        if (! isset($triggers[$slug]) || ($row->status ?? null) !== $triggers[$slug]) {
            return;
        }

        $roles = $slug === 'pengumuman' ? ['siswa', 'pengajar'] : ['siswa'];

        foreach (Pengguna::whereIn('peran', $roles)->pluck('id_pengguna') as $id) {
            Notifikasi::create([
                'id_penerima' => $id,
                'tipe' => $slug,
                'isi' => $resource['label'].' baru: '.Str::limit((string) ($row->judul ?? $row->nama ?? ''), 60),
                'dikirim_pada' => now(),
            ]);
        }
    }
}
