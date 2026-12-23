<?php

namespace App\Services;

use App\Models\ProgramPendidikan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class BeasiswaService
{
    public function daftarAdmin(Request $request): LengthAwarePaginator
    {
        $query = ProgramPendidikan::query();
        $query->orderByDesc('id_program');

        $status = $request->input('status');
        if (is_string($status) && in_array($status, ProgramPendidikan::STATUS_VALID, true)) {
            $query->where('status', $status);
        }

        if ($request->input('tenggat') === 'aktif') {
            $query->tenggatAktif();
        } elseif ($request->input('tenggat') === 'lewat') {
            $query->whereNotNull('tenggat')->whereDate('tenggat', '<', now()->toDateString());
        }

        $query->cari($request->input('q'));

        $hasil = $query->paginate(10);
        $hasil->withQueryString();

        return $hasil;
    }

    public function daftarPortal(Request $request): LengthAwarePaginator
    {
        $query = ProgramPendidikan::query();
        $query->terbuka();

        if ($request->boolean('hanya_aktif')) {
            $query->tenggatAktif();
        }

        $query->cari($request->input('q'));
        $query->orderByRaw('tenggat IS NULL');
        $query->orderBy('tenggat');
        $query->orderByDesc('id_program');

        $hasil = $query->paginate(9);
        $hasil->withQueryString();

        return $hasil;
    }

    public function statistikAdmin(): array
    {
        $perStatus = ProgramPendidikan::query()
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $dibuka = (int) ($perStatus['dibuka'] ?? 0);
        $ditutup = (int) ($perStatus['ditutup'] ?? 0);
        $arsip = (int) ($perStatus['arsip'] ?? 0);

        return [
            'total'   => $dibuka + $ditutup + $arsip,
            'dibuka'  => $dibuka,
            'ditutup' => $ditutup,
            'arsip'   => $arsip,
        ];
    }

    public function simpan(array $data): ProgramPendidikan
    {
        return ProgramPendidikan::create($data);
    }

    public function perbarui(ProgramPendidikan $program, array $data): ProgramPendidikan
    {
        $program->update($data);

        return $program;
    }

    public function ubahStatus(ProgramPendidikan $program, string $status): ProgramPendidikan
    {
        $program->update(['status' => $status]);

        return $program;
    }
}
