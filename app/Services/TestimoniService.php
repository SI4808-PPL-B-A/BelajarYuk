<?php

namespace App\Services;

use App\Models\Pengguna;
use App\Models\Testimoni;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class TestimoniService
{
    public function resolvePenggunaId($user): int
    {
        if ($user instanceof Pengguna) {
            return (int) $user->getKey();
        }

        $attrs = $user->getAttributes();
        $pengguna = Pengguna::firstOrCreate(
            ['email' => $attrs['email']],
            [
                'nama'        => $attrs['name'] ?? 'Pengguna',
                'kata_sandi'  => $attrs['password'] ?? bcrypt('password'),
                'peran'       => $attrs['role'] ?? 'siswa',
                'dibuat_pada' => now(),
            ]
        );

        return (int) $pengguna->getKey();
    }

    public function daftarAdmin(Request $request): LengthAwarePaginator
    {
        $query = Testimoni::with('pengguna');
        $query->orderByDesc('id_testimoni');
        $query->status($request->input('status'));

        return $this->paginateFiltered($query, $request, 10);
    }

    public function daftarGaleri(Request $request): LengthAwarePaginator
    {
        $query = Testimoni::with('pengguna');
        $query->disetujui();
        $query->orderByDesc('tayang_pada');
        $query->orderByDesc('id_testimoni');

        return $this->paginateFiltered($query, $request, 9);
    }

    private function paginateFiltered(Builder $query, Request $request, int $perPage): LengthAwarePaginator
    {
        $query->rating($request->input('rating'));
        $query->cari($request->input('q'));

        $hasil = $query->paginate($perPage);
        $hasil->withQueryString();

        return $hasil;
    }

    public function riwayatSiswa($user): Collection
    {
        $idPengguna = $this->resolvePenggunaId($user);

        return Testimoni::where('id_pengguna', $idPengguna)
            ->orderByDesc('id_testimoni')
            ->get();
    }

    public function simpanUlasan($user, array $validated): Testimoni
    {
        return Testimoni::create([
            'id_pengguna'     => $this->resolvePenggunaId($user),
            'ulasan'          => $validated['ulasan'],
            'rating'          => (int) $validated['rating'],
            'status_moderasi' => 'menunggu',
            'tayang_pada'     => null,
        ]);
    }

    public function perbaruiUlasan(Testimoni $testimoni, $user, array $validated): Testimoni
    {
        $this->pastikanPemilik($testimoni, $user, 'Anda tidak berhak mengubah testimoni pengguna lain.');

        $testimoni->update([
            'ulasan'          => $validated['ulasan'],
            'rating'          => (int) $validated['rating'],
            'status_moderasi' => 'menunggu',
            'tayang_pada'     => null,
        ]);

        return $testimoni;
    }

    public function hapusUlasanSiswa(Testimoni $testimoni, $user): void
    {
        $this->pastikanPemilik($testimoni, $user, 'Anda tidak berhak menghapus testimoni pengguna lain.');
        $testimoni->delete();
    }

    public function moderasi(Testimoni $testimoni, string $statusBaru): Testimoni
    {
        $testimoni->update([
            'status_moderasi' => $statusBaru,
            'tayang_pada'     => $statusBaru === 'disetujui' ? now() : null,
        ]);

        return $testimoni;
    }

    private function pastikanPemilik(Testimoni $testimoni, $user, string $pesan): void
    {
        $idPengguna = $this->resolvePenggunaId($user);
        abort_if((int) $testimoni->id_pengguna !== $idPengguna, 403, $pesan);
    }
}
