<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Kelas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AbsensiBulkController extends Controller
{
    private const STATUSES = ['hadir', 'izin', 'sakit', 'alpa'];

    public function create(Request $request): View
    {
        $filters = $request->validate([
            'id_kelas' => ['nullable', 'integer', Rule::exists('kelas', 'id_kelas')],
            'tanggal_pertemuan' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $kelasOptions = $this->kelasYangBisaDikelola()
            ->orderBy('nama')
            ->get(['id_kelas', 'nama']);
        $tanggal = $filters['tanggal_pertemuan'] ?? now()->toDateString();
        $kelas = null;
        $daftarSiswa = collect();

        if (! empty($filters['id_kelas'])) {
            $kelas = $this->kelasYangBisaDikelola()
                ->with(['siswa.pengguna'])
                ->findOrFail($filters['id_kelas']);
            $tersimpan = Absensi::where('id_kelas', $kelas->id_kelas)
                ->where('tanggal_pertemuan', $tanggal)
                ->get()
                ->keyBy('id_siswa');
            $daftarSiswa = $kelas->siswa
                ->sortBy(fn ($siswa) => mb_strtolower($siswa->pengguna?->nama ?? ''))
                ->values()
                ->map(fn ($siswa) => [
                    'id_siswa' => $siswa->id_siswa,
                    'nama' => $siswa->pengguna?->nama ?? 'Siswa',
                    'status' => $tersimpan->get($siswa->id_siswa)?->status ?? '',
                    'keterangan' => $tersimpan->get($siswa->id_siswa)?->keterangan ?? '',
                ]);
        }

        return view('pbi.absensi-bulk', compact('kelasOptions', 'kelas', 'tanggal', 'daftarSiswa'));
    }

    public function store(Request $request): RedirectResponse
    {
        $kelasTerpilih = $request->validate([
            'id_kelas' => ['required', 'integer', Rule::exists('kelas', 'id_kelas')],
        ]);
        $kelas = $this->kelasYangBisaDikelola()
            ->with('siswa')
            ->findOrFail($kelasTerpilih['id_kelas']);

        $data = $request->validate([
            'tanggal_pertemuan' => ['required', 'date_format:Y-m-d'],
            'attendances' => ['required', 'array', 'min:1'],
            'attendances.*.id_siswa' => ['required', 'integer', 'distinct', Rule::exists('siswa', 'id_siswa')],
            'attendances.*.status' => ['required', Rule::in(self::STATUSES)],
            'attendances.*.keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $anggota = $kelas->siswa()
            ->orderBy('siswa.id_siswa')
            ->pluck('siswa.id_siswa')
            ->map(fn ($id) => (int) $id)
            ->all();
        $dikirim = collect($data['attendances'])
            ->pluck('id_siswa')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();
        sort($anggota);

        if ($anggota !== $dikirim) {
            throw ValidationException::withMessages([
                'attendances' => 'Daftar presensi harus mencakup siswa yang terdaftar pada kelas tersebut.',
            ]);
        }

        $duplikatLama = DB::table('absensi')
            ->select('id_siswa')
            ->where('id_kelas', $kelas->id_kelas)
            ->where('tanggal_pertemuan', $data['tanggal_pertemuan'])
            ->groupBy('id_siswa')
            ->havingRaw('COUNT(*) > 1')
            ->exists();
        if ($duplikatLama) {
            throw ValidationException::withMessages([
                'tanggal_pertemuan' => 'Data lama memiliki absensi ganda. Minta admin memeriksa arsip sebelum menyimpan lembar ini.',
            ]);
        }

        DB::transaction(function () use ($data, $kelas): void {
            Kelas::query()->whereKey($kelas->id_kelas)->lockForUpdate()->firstOrFail();

            foreach ($data['attendances'] as $entry) {
                $absensi = Absensi::query()
                    ->where('id_kelas', $kelas->id_kelas)
                    ->where('id_siswa', $entry['id_siswa'])
                    ->where('tanggal_pertemuan', $data['tanggal_pertemuan'])
                    ->lockForUpdate()
                    ->first();

                if ($absensi) {
                    $absensi->update([
                        'status' => $entry['status'],
                        'keterangan' => $entry['keterangan'] ?? null,
                    ]);
                    continue;
                }

                Absensi::create([
                    'id_kelas' => $kelas->id_kelas,
                    'id_siswa' => $entry['id_siswa'],
                    'tanggal_pertemuan' => $data['tanggal_pertemuan'],
                    'status' => $entry['status'],
                    'keterangan' => $entry['keterangan'] ?? null,
                ]);
            }
        });

        return redirect()->route('absensi.index', [
            'id_kelas' => $kelas->id_kelas,
            'tanggal_dari' => $data['tanggal_pertemuan'],
            'tanggal_sampai' => $data['tanggal_pertemuan'],
        ])->with('sukses', 'Lembar presensi kelas berhasil disimpan.');
    }

    private function kelasYangBisaDikelola(): Builder
    {
        $query = Kelas::query();
        $user = auth()->user();

        if ($user->isPengajar()) {
            $query->where('id_pengajar', $user->pengajar?->id_pengajar ?? 0);
        }

        return $query;
    }
}
