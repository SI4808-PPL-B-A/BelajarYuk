<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\SesiAbsensi;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AbsensiBulkController extends Controller
{
    private const STATUSES = ['hadir', 'izin', 'sakit', 'alpa'];

    public function create(Request $request): View
    {
        $filters = $request->validate([
            'id_kelas' => ['nullable', 'integer', Rule::exists('kelas', 'id_kelas')],
            'tanggal_pertemuan' => ['nullable', 'date_format:Y-m-d'],
            'id_sesi' => ['nullable', 'integer', Rule::exists('sesi_absensi', 'id_sesi')],
        ]);
        $kelasOptions = $this->kelasYangBisaDikelola()
            ->orderBy('nama')
            ->get(['id_kelas', 'nama']);
        $tanggal = $filters['tanggal_pertemuan'] ?? now()->toDateString();
        $kelas = null;
        $sessions = collect();
        $session = null;
        $daftarSiswa = collect();

        if (! empty($filters['id_kelas'])) {
            $kelas = $this->kelasYangBisaDikelola()
                ->with(['siswa.pengguna'])
                ->findOrFail($filters['id_kelas']);
            $sessions = $kelas->sesiAbsensi()
                ->whereDate('tanggal_pertemuan', $tanggal)
                ->orderBy('jam_mulai')
                ->orderBy('nama')
                ->get();

            if (! empty($filters['id_sesi'])) {
                $session = $sessions->firstWhere('id_sesi', (int) $filters['id_sesi']);
                abort_if(! $session, 404);
                $tersimpan = Absensi::where('id_sesi', $session->id_sesi)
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
        }

        return view('pbi.absensi-bulk', compact(
            'kelasOptions',
            'kelas',
            'tanggal',
            'sessions',
            'session',
            'daftarSiswa'
        ));
    }

    public function storeSession(Request $request): RedirectResponse
    {
        $classData = $request->validate([
            'id_kelas' => ['required', 'integer', Rule::exists('kelas', 'id_kelas')],
            'tanggal_pertemuan' => ['required', 'date_format:Y-m-d'],
        ]);
        $kelas = $this->kelasYangBisaDikelola()->findOrFail($classData['id_kelas']);

        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:120',
                Rule::unique('sesi_absensi', 'nama')->where(
                    fn ($query) => $query->where('id_kelas', $kelas->id_kelas)
                        ->whereDate('tanggal_pertemuan', $classData['tanggal_pertemuan'])
                ),
            ],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'after:jam_mulai'],
        ]);
        $session = SesiAbsensi::create([
            ...$classData,
            ...$data,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('absensi.bulk.index', [
            ...$classData,
            'id_sesi' => $session->id_sesi,
        ])->with('sukses', 'Sesi pertemuan berhasil dibuat.');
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
            'id_sesi' => ['required', 'integer', Rule::exists('sesi_absensi', 'id_sesi')],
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

        $session = $kelas->sesiAbsensi()
            ->whereDate('tanggal_pertemuan', $data['tanggal_pertemuan'])
            ->findOrFail($data['id_sesi']);
        if ($anggota !== $dikirim) {
            throw ValidationException::withMessages([
                'attendances' => 'Daftar presensi harus mencakup siswa yang terdaftar pada kelas tersebut.',
            ]);
        }

        $duplikatLama = DB::table('absensi')
            ->select('id_siswa')
            ->where('id_sesi', $session->id_sesi)
            ->groupBy('id_siswa')
            ->havingRaw('COUNT(*) > 1')
            ->exists();
        if ($duplikatLama) {
            throw ValidationException::withMessages([
                'id_sesi' => 'Sesi ini memiliki absensi ganda. Minta admin memeriksa data sebelum menyimpan.',
            ]);
        }

        DB::transaction(function () use ($data, $kelas, $session): void {
            Kelas::query()->whereKey($kelas->id_kelas)->lockForUpdate()->firstOrFail();
            SesiAbsensi::query()->whereKey($session->id_sesi)->lockForUpdate()->firstOrFail();

            foreach ($data['attendances'] as $entry) {
                $absensi = Absensi::query()
                    ->where('id_sesi', $session->id_sesi)
                    ->where('id_siswa', $entry['id_siswa'])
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
                    'id_sesi' => $session->id_sesi,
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
            'id_sesi' => $session->id_sesi,
        ])->with('sukses', 'Lembar presensi kelas berhasil disimpan.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'id_kelas' => ['nullable', 'integer', Rule::exists('kelas', 'id_kelas')],
            'id_sesi' => ['nullable', 'integer', Rule::exists('sesi_absensi', 'id_sesi')],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $kelasQuery = $this->kelasYangBisaDikelola();
        if (! empty($filters['id_kelas'])) {
            $kelasQuery->findOrFail($filters['id_kelas']);
        }
        $sessionsQuery = SesiAbsensi::query()
            ->whereIn('id_kelas', $kelasQuery->select('id_kelas'));
        if (! empty($filters['id_kelas'])) {
            $sessionsQuery->where('id_kelas', $filters['id_kelas']);
        }
        if (! empty($filters['id_sesi'])) {
            $sessionsQuery->findOrFail($filters['id_sesi']);
        }

        $query = Absensi::query()
            ->with(['kelas', 'sesi', 'siswa.pengguna'])
            ->whereIn('id_kelas', $kelasQuery->select('id_kelas'))
            ->when(
                ! empty($filters['id_sesi']),
                fn (Builder $query) => $query->where('id_sesi', $filters['id_sesi'])
            )
            ->when(
                ! empty($filters['id_kelas']),
                fn (Builder $query) => $query->where('id_kelas', $filters['id_kelas'])
            )
            ->when(
                ! empty($filters['tanggal_dari']),
                fn (Builder $query) => $query->where('tanggal_pertemuan', '>=', $filters['tanggal_dari'])
            )
            ->when(
                ! empty($filters['tanggal_sampai']),
                fn (Builder $query) => $query->where('tanggal_pertemuan', '<=', $filters['tanggal_sampai'])
            )
            ->when(! empty($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']));

        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('status', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhereHas('sesi', fn (Builder $session) => $session->where('nama', 'like', "%{$search}%"))
                    ->orWhereHas('siswa.pengguna', fn (Builder $student) => $student->where('nama', 'like', "%{$search}%"));
            });
        }

        $rows = $query->orderBy('tanggal_pertemuan')
            ->orderBy('id_kelas')
            ->orderBy('id_absensi')
            ->lazy(500)
            ->map(fn (Absensi $absensi) => [
                $absensi->kelas?->nama ?? 'Kelas',
                $absensi->siswa?->pengguna?->nama ?? 'Siswa',
                $absensi->sesi?->nama ?? 'Arsip lama',
                $absensi->tanggal_pertemuan,
                $absensi->status,
                $absensi->keterangan,
            ]);

        return Csv::download('laporan-presensi', [
            'Kelas',
            'Siswa',
            'Sesi',
            'Tanggal Pertemuan',
            'Status',
            'Keterangan',
        ], $rows);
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
