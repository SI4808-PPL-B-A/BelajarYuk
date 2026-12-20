<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\LogAudit;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Models\SesiAbsensi;
use App\Models\User;
use App\Support\Tampilan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ResourceController extends Controller
{
    protected function res(Request $request): array
    {
        $key = $request->route('pbi');
        abort_unless(config("resources.{$key}"), 404, 'Modul tidak ditemukan.');

        return config("resources.{$key}");
    }

    protected function pk(array $res): string
    {
        return (new ($res['model']))->getKeyName();
    }

    protected function tbl(array $res): string
    {
        return (new ($res['model']))->getTable();
    }

    protected function punyaKolom(array $res, string $col): bool
    {
        return Schema::hasColumn($this->tbl($res), $col);
    }

    protected function canManage(array $res): bool
    {
        return ! ($res['read_only'] ?? false)
            && in_array($this->peranPengguna(), $res['manage'], true);
    }

    protected function canModerate(array $res, $row = null): bool
    {
        if ($res['read_only'] ?? false) {
            return false;
        }

        $roles = $res['moderasi'] ?? $res['manage'];
        if (in_array($this->peranPengguna(), $roles, true)) {
            return true;
        }

        if ($row && $this->canManage($res) && isset($row->id_pembuat)) {
            return (int) $row->id_pembuat === (int) auth()->id();
        }

        return false;
    }

    protected function canRead(array $res): bool
    {
        return in_array($this->peranPengguna(), $res['read'], true);
    }

    protected function peranPengguna(): string
    {
        $user = auth()->user();

        return (string) ($user?->peran ?? $user?->role ?? '');
    }

    /** Baris yang boleh dilihat peran saat ini. */
    protected function scoped(array $res)
    {
        $query = ($res['model'])::query();
        $user = auth()->user();

        // Profil dibaca sesuai peran akun. Baris profil yang tertinggal dari peran
        // lain tidak boleh mengubah cara pengguna ini melihat datanya.
        $siswaId = $user->isSiswa() ? optional($user->siswa)->id_siswa : null;
        $pengajarId = $user->isPengajar() ? optional($user->pengajar)->id_pengajar : null;

        if ($user->isAdmin() && $res['own'] !== 'penerima') {
            return $query;
        }

        // Modul yang dibaca bersama (misalnya slot bimbingan) tidak dipotong ke
        // baris milik pengguna bagi peran yang hanya membaca.
        if (($res['baca_semua'] ?? false) && ! in_array($user->peran, $res['manage'], true)) {
            return $query;
        }

        switch ($res['own'] ?? null) {
            case 'siswa':
                if (($res['slug'] ?? '') === 'absensi' && $pengajarId) {
                    $kelasPengajar = DB::table('kelas')
                        ->where('id_pengajar', $pengajarId)
                        ->pluck('id_kelas')
                        ->all();

                    return $query->whereIn('id_kelas', $kelasPengajar ?: [0]);
                }
                if ($pengajarId) {
                    $murid = DB::table('anggota_kelas')
                        ->whereIn('id_kelas', DB::table('kelas')->where('id_pengajar', $pengajarId)->pluck('id_kelas'))
                        ->pluck('id_siswa')->all();

                    return $query->whereIn('id_siswa', $murid ?: [0]);
                }

                return $query->where('id_siswa', $siswaId ?? 0);
            case 'pengajar':
                return $query->where('id_pengajar', $pengajarId ?? 0);
            case 'pembuat':
                return $query->where('id_pembuat', $user->id_pengguna);
            case 'pengguna':
                return $query->where('id_pengguna', $user->id_pengguna);
            case 'penerima':
                return $query->where('id_penerima', $user->id_pengguna);
            case 'peserta':
            case 'bimbingan':
                return $query->where(function ($q) use ($siswaId, $pengajarId) {
                    $q->where('id_siswa', $siswaId ?? 0)->orWhere('id_pengajar', $pengajarId ?? 0);
                });
            case 'anggota':
                $anggota = DB::table('anggota_kelas')->where('id_siswa', $siswaId ?? 0)->pluck('id_kelas')->all();

                return $query->where(function ($q) use ($pengajarId, $anggota) {
                    $q->where('id_pengajar', $pengajarId ?? 0);
                    if ($anggota) {
                        $q->orWhereIn('id_kelas', $anggota);
                    }
                });
            case 'kelas':
                if ($pengajarId) {
                    return $query->where('id_pengajar', $pengajarId);
                }
                $kelas = DB::table('anggota_kelas')->where('id_siswa', $siswaId ?? 0)->pluck('id_kelas')->all();

                if (Schema::hasColumn($this->tbl($res), 'id_kelas')) {
                    return $query->whereIn('id_kelas', $kelas ?: [0]);
                }

                // Modul tanpa kolom kelas (misalnya materi) disaring lewat mata pelajaran
                // yang diampu pada kelas tempat siswa ini terdaftar.
                if ($jalur = $res['lewat_kelas'] ?? null) {
                    $mapel = DB::table('kelas')->whereIn('id_kelas', $kelas ?: [0])->pluck('id_mapel')->all();

                    return $query->whereHas($jalur[0], fn ($q) => $q->whereIn($jalur[1], $mapel ?: [0]));
                }

                return $query;
        }

        return $query;
    }

    protected function item(array $res, $id)
    {
        $row = $this->scoped($res)->whereKey($id)->first();
        abort_unless($row, 404, 'Data tidak ditemukan atau bukan milik Anda.');

        return $row;
    }

    protected function fieldNames(array $res): array
    {
        return array_column($res['fields'], 'name');
    }

    protected function rules(array $res, $row = null): array
    {
        $out = [];
        foreach ($res['fields'] as $f) {
            if (! $this->bolehUbah($f)) {
                continue;
            }

            $aturan = array_values(array_filter(array_map('trim', explode('|', $f['rules'] ?? 'nullable'))));

            if (($f['type'] ?? '') === 'file') {
                $aturan = ['nullable', 'file', 'max:'.($f['max_kb'] ?? 20480)];
                if (! empty($f['mimes'])) {
                    $aturan[] = 'mimes:'.$f['mimes'];
                }
            } elseif ($this->nilaiProfil($f['auto'] ?? null) !== null) {
                $aturan = ['nullable'];
            } elseif ($row) {
                $aturan = array_map(function ($r) use ($res, $row, $f) {
                    if (! str_starts_with($r, 'unique:')) {
                        return $r;
                    }
                    [$tbl, $kolom] = array_pad(explode(',', substr($r, 7), 2), 2, null);
                    $kolom ??= $f['name'];

                    return "unique:{$tbl},{$kolom},{$row->{$this->pk($res)}},{$this->pk($res)}";
                }, $aturan);
            }

            $out[$f['name']] = $aturan;
        }

        return $out;
    }

    protected function labels(array $res): array
    {
        return collect($res['fields'])->mapWithKeys(fn ($f) => [$f['name'] => $f['label']])->all();
    }

    /** Isian otomatis dan penyesuaian nilai sebelum disimpan. */
    protected function prepare(array $res, Request $request, array $data, $row = null): array
    {
        $user = auth()->user();

        foreach ($res['fields'] as $f) {
            if (($f['type'] ?? '') === 'checkbox') {
                $data[$f['name']] = $request->boolean($f['name']);
            }
            if (($f['type'] ?? '') === 'file' && ! $request->hasFile($f['name'])) {
                unset($data[$f['name']]);
            }
            $nilai = $this->nilaiProfil($f['auto'] ?? null);
            if ($nilai !== null) {
                $data[$f['name']] = $nilai;
            }
            if (isset($f['oleh']) && ! $this->bolehUbah($f)) {
                unset($data[$f['name']]);
            }
        }

        $isiOtomatis = [
            'id_pembuat' => $user->id_pengguna,
            'id_penulis' => $user->id_pengguna,
            'id_pengguna_pengirim' => $user->id_pengguna,
            'diubah_oleh' => $user->id_pengguna,
        ];
        foreach ($isiOtomatis as $kolom => $nilai) {
            if ($this->punyaKolom($res, $kolom) && empty($data[$kolom]) && $request->has($kolom) === false) {
                $data[$kolom] = $nilai;
            }
        }

        // Nilai yang ikut pada induknya, misalnya pengajar dan waktu slot bimbingan
        // yang sudah ditentukan saat slot dibuka.
        if ($s = $res['salin_dari'] ?? null) {
            $dari = $s['dari'];
            $sumber = ($s['model'])::find($data[$dari] ?? $row?->{$dari});
            foreach ($s['kolom'] as $kolomTujuan => $kolomSumber) {
                if ($sumber && $sumber->{$kolomSumber} !== null) {
                    $data[$kolomTujuan] = $sumber->{$kolomSumber};
                }
            }
        }

        if (! $row) {
            foreach (['dibuat_pada', 'unggah_pada', 'waktu_kirim', 'dikirim_pada', 'terbuka_pada', 'dicatat_pada'] as $kolom) {
                if ($this->punyaKolom($res, $kolom) && empty($data[$kolom])) {
                    $data[$kolom] = now();
                }
            }
            foreach ($res['nilai_awal'] ?? [] as $kolom => $nilai) {
                if (empty($data[$kolom])) {
                    $data[$kolom] = $nilai;
                }
            }
        }

        // Versi pengumpulan dikelola sistem: versi pertama bernilai 1 dan tiap
        // perubahan menaikkan angkanya, jadi kolom ini tidak ada di formulir.
        if ($this->punyaKolom($res, 'versi')) {
            $data['versi'] = $row ? (int) $row->versi + 1 : 1;
        }

        // Ketepatan waktu dibandingkan dengan batas tugasnya, bukan kolom di tabel ini.
        if (isset($data['status']) && $data['status'] === 'terkirim') {
            $batas = $this->punyaKolom($res, 'batas_waktu')
                ? ($data['batas_waktu'] ?? $row?->batas_waktu)
                : null;

            if (! $batas && $p = $res['batas_patok'] ?? null) {
                $dari = $p['dari'];
                $kolomBatas = $p['kolom'];
                $sumber = ($p['model'])::find($data[$dari] ?? $row?->{$dari});
                $batas = $sumber?->{$kolomBatas};
            }

            if ($batas) {
                $data['status'] = now()->greaterThan($batas) ? 'terlambat' : 'tepat_waktu';
            }
        }

        return $data;
    }

    /** Identitas profil yang melekat pada peran saat ini. */
    protected function nilaiProfil(?string $auto)
    {
        return Tampilan::profilOtomatis($auto);
    }

    /** Kolom yang boleh diubah peran yang sedang bertugas (misalnya status bimbingan). */
    protected function bolehUbah(array $f): bool
    {
        return ! isset($f['oleh']) || in_array($this->peranPengguna(), $f['oleh'], true);
    }

    /** Definisi kolom untuk formulir peran saat ini. */
    protected function medanForm(array $res): array
    {
        return array_values(array_filter(
            $res['fields'],
            fn ($f) => $this->bolehUbah($f) && Tampilan::bolehLihat($res, $f['name'])
        ));
    }

    /**
     * Cara pengumpulan ditentukan pengajar pada tugasnya, jadi kolom jawaban yang
     * tidak sesuai cara tersebut tidak mungkin dikosongkan oleh siswa.
     */
    protected function paksaMetode(array $res, Request $request, array $data, $row = null): array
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
        if ($kolom && ! $sudahAda && ! $request->hasFile($kolom)) {
            $label = collect($res['fields'])->firstWhere('name', $kolom)['label'] ?? $kolom;

            return [[
                'kolom' => $kolom,
                'pesan' => ($m['pesan'][$metode] ?? 'Cara pengumpulan tidak sesuai instruksi pengajar.')
                    .' Lengkapi kolom "'.$label.'".',
            ], $data];
        }

        return [null, $data];
    }

    /**
     * Menyimpan berkas yang diunggah pada kolom bertipe file ke folder public/uploads
     * dan mengembalikan nama berkasnya untuk kolom path_berkas.
     */
    protected function simpanBerkas(array $res, Request $request, array $data): array
    {
        foreach ($res['fields'] as $f) {
            if (($f['type'] ?? '') !== 'file' || ! $request->hasFile($f['name'])) {
                continue;
            }

            $berkas = $request->file($f['name']);
            $arah = 'uploads/'.$res['slug'];
            $nama = Str::slug(pathinfo($berkas->getClientOriginalName(), PATHINFO_FILENAME))
                .'-'.Str::random(8).'.'.strtolower($berkas->getClientOriginalExtension());

            $berkas->move(public_path($arah), $nama);
            $data[$f['name']] = $arah.'/'.$nama;
        }

        return $data;
    }

    /**
     * Menandai pesan sebagai dibaca pada saat dibuka (INF-03a), sehingga lencana
     * lonceng di bilah atas berkurang lalu hilang sendiri.
     */
    protected function tandaiDibaca(array $res, iterable $rows): void
    {
        if (! ($res['tandai_dibaca'] ?? false)) {
            return;
        }

        foreach ($rows as $baris) {
            if (empty($baris->dibaca_pada)) {
                $baris->forceFill(['dibaca_pada' => now()])->save();
            }
        }
    }

    // ─── GET /{modul} ──────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $res = $this->res($request);
        abort_unless($this->canRead($res), 403, 'Peran Anda tidak berhak melihat modul ini.');

        $cari = trim((string) $request->query('q'));
        $query = $this->scoped($res);
        $filters = [];
        $classOptions = collect();
        $sessionOptions = collect();
        $rekapPresensi = null;

        if (($res['slug'] ?? '') === 'absensi') {
            $filters = $request->validate([
                'id_kelas' => ['nullable', 'integer', Rule::exists('kelas', 'id_kelas')],
                'id_sesi' => ['nullable', 'integer', Rule::exists('sesi_absensi', 'id_sesi')],
                'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
                'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
                'status' => ['nullable', Rule::in(['hadir', 'izin', 'sakit', 'alpa'])],
            ]);

            if (! empty($filters['id_kelas'])) {
                $query->where('id_kelas', $filters['id_kelas']);
            }
            if (! empty($filters['tanggal_dari'])) {
                $query->where('tanggal_pertemuan', '>=', $filters['tanggal_dari']);
            }
            if (! empty($filters['tanggal_sampai'])) {
                $query->where('tanggal_pertemuan', '<=', $filters['tanggal_sampai']);
            }
            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            $user = auth()->user();
            $kelasQuery = Kelas::query();
            if ($user->isPengajar()) {
                $kelasQuery->where('id_pengajar', $user->pengajar?->id_pengajar ?? 0);
            } elseif ($user->isSiswa()) {
                $kelasQuery->whereHas('siswa', fn ($q) => $q->where(
                    'siswa.id_siswa',
                    $user->siswa?->id_siswa ?? 0
                ));
            }
            $classOptions = (clone $kelasQuery)->orderBy('nama')->get(['id_kelas', 'nama']);
            $sessionOptionsQuery = SesiAbsensi::query()
                ->whereIn('id_kelas', (clone $kelasQuery)->select('id_kelas'));
            if (! empty($filters['id_kelas'])) {
                $sessionOptionsQuery->where('id_kelas', $filters['id_kelas']);
            }
            $sessionOptions = $sessionOptionsQuery
                ->orderByDesc('tanggal_pertemuan')
                ->orderBy('jam_mulai')
                ->orderBy('nama')
                ->get();

            if (! empty($filters['id_sesi'])) {
                abort_if(! $sessionOptions->contains('id_sesi', (int) $filters['id_sesi']), 404);
                $query->where('id_sesi', $filters['id_sesi']);
            }

            $rekapPresensi = (clone $query)
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as hadir', ['hadir'])
                ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as izin', ['izin'])
                ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as sakit', ['sakit'])
                ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as alpa', ['alpa'])
                ->first();
            $rekapPresensi->persentase_hadir = (int) $rekapPresensi->total > 0
                ? round(((int) $rekapPresensi->hadir / (int) $rekapPresensi->total) * 100, 1)
                : 0;
        }

        if ($cari !== '') {
            $kolomTeks = collect($res['fields'])->whereIn('type', ['text', 'textarea', 'choice'])->pluck('name')->all();
            $kolomTeks = array_values(array_filter(
                $kolomTeks,
                fn (string $c) => Tampilan::bolehLihat($res, $c)
            ));
            $kolomRelasi = collect($res['columns'] ?? [])
                ->filter(fn ($c) => str_contains($c, '.'))
                ->values()
                ->all();

            $query->where(function ($q) use ($kolomTeks, $kolomRelasi, $cari) {
                foreach ($kolomTeks as $c) {
                    $q->orWhere($c, 'like', "%{$cari}%");
                }
                foreach ($kolomRelasi as $jalur) {
                    $bagian = explode('.', $jalur);
                    $kolomAkhir = array_pop($bagian);
                    $relasi = implode('.', $bagian);
                    if ($relasi && $kolomAkhir) {
                        $q->orWhereHas($relasi, function ($rq) use ($kolomAkhir, $cari) {
                            $rq->where($kolomAkhir, 'like', "%{$cari}%");
                        });
                    }
                }
            });
        }

        $perHalaman = ($res['slug'] ?? '') === 'kelas' ? 30 : 25;
        $rows = $query->with($this->eager($res))
            ->when(
                ($res['slug'] ?? '') === 'kelas',
                fn ($q) => $q->orderBy($this->pk($res)),
                fn ($q) => $q->orderByDesc($this->pk($res))
            )
            ->paginate($perHalaman)
            ->withQueryString();

        $this->tandaiDibaca($res, $rows->getCollection());

        if (($res['tampilan'] ?? null) === 'chat') {
            return view('resource.chat-daftar', compact('res', 'rows', 'cari'))
                ->with('canManage', $this->canManage($res))
                ->with('saya', auth()->id());
        }

        return view('resource.index', compact(
            'res',
            'rows',
            'cari',
            'filters',
            'classOptions',
            'sessionOptions',
            'rekapPresensi'
        ))
            ->with('canManage', $this->canManage($res))->with('canModerate', $this->canModerate($res));
    }

    /** Jalur relasi yang dimuat lebih awal dari kolom bertitik, tanpa atribut terakhir. */
    protected function eager(array $res): array
    {
        return collect($res['columns'])
            ->filter(fn ($c) => substr_count($c, '.') >= 1)
            ->map(fn ($c) => implode('.', array_slice(explode('.', $c), 0, -1)))
            ->merge($res['dengan'] ?? [])
            ->unique()->values()->all();
    }

    // ─── GET /{modul}/baru  &  POST /{modul} ───────────────────────────────
    public function create(Request $request)
    {
        $res = $this->res($request);
        abort_unless($this->canManage($res), 403);
        if (($res['slug'] ?? '') === 'percakapan') {
            abort_unless((auth()->user()?->peran ?? auth()->user()?->role) === 'siswa', 403);
        }

        return view('resource.form', [
            'res' => $res,
            'row' => null,
            'opsi' => $this->opsi($res),
            'medan' => $this->medanForm($res),
            'metodePeta' => $this->metodePeta($res),
        ]);
    }

    public function store(Request $request)
    {
        $res = $this->res($request);
        abort_unless($this->canManage($res), 403);
        if (($res['slug'] ?? '') === 'percakapan') {
            abort_unless((auth()->user()?->peran ?? auth()->user()?->role) === 'siswa', 403);
        }

        if ($res['slug'] === 'pengajar') {
            return $this->simpanProfilPengajar($request, $res);
        }

        $data = $request->validate($this->rules($res), [], $this->labels($res));
        $data = $this->prepare($res, $request, $data);

        [$tidakSesuai, $data] = $this->paksaMetode($res, $request, $data);
        if ($tidakSesuai) {
            return back()->withInput()->withErrors([$tidakSesuai['kolom'] => $tidakSesuai['pesan']]);
        }

        $data = $this->simpanBerkas($res, $request, $data);

        $row = ($res['slug'] ?? '') === 'absensi'
            ? DB::transaction(function () use ($res, $data) {
                Kelas::query()->whereKey($data['id_kelas'])->lockForUpdate()->firstOrFail();
                SesiAbsensi::query()
                    ->where('id_kelas', $data['id_kelas'])
                    ->whereDate('tanggal_pertemuan', $data['tanggal_pertemuan'])
                    ->whereKey($data['id_sesi'])
                    ->lockForUpdate()
                    ->firstOrFail();
                $this->validateAbsensi($data);

                return ($res['model'])::create($data);
            })
            : ($res['model'])::create($data);
        $this->audit($row, 'buat');
        $this->notifikasi($res, $row);

        return redirect()->route(($res['route_prefix'] ?? $res['slug']).'.show', $row->{$this->pk($res)})
            ->with('sukses', $res['satu'].' berhasil dibuat.');
    }

    /** Peta id sumber → cara pengumpulan, dipakai formulir agar kolom jawaban menyesuaikan. */
    protected function metodePeta(array $res): array
    {
        $m = $res['metode_dari'] ?? null;
        if (! $m) {
            return [];
        }

        $medan = collect($res['fields'])->firstWhere('name', $m['dari']);
        $query = ($m['model'])::query();
        if (($medan['penyaring'] ?? null) === 'tugas_saya') {
            $query = $this->tugasMilikSiswa($query);
        }
        $pk = (new ($m['model']))->getKeyName();

        return $query->get()->mapWithKeys(fn ($o) => [(string) $o->{$pk} => $o->{$m['kolom']}])->all();
    }

    // ─── GET /{modul}/{id} ─────────────────────────────────────────────────
    public function show(Request $request, $id)
    {
        $res = $this->res($request);
        abort_unless($this->canRead($res), 403);
        $row = $this->item($res, $id);
        $this->tandaiDibaca($res, [$row]);

        if (($res['tampilan'] ?? null) === 'chat') {
            $model = $res['child']['model'];
            $pkAnak = (new $model)->getKeyName();
            $pesan = $this->anakSaatIni($res, $row)->keyBy($pkAnak);
            $saya = auth()->id();

            $belum = $pesan->where('dibaca_pada', null)
                ->where('id_pengguna_pengirim', '!=', $saya);
            if ($belum->isNotEmpty()) {
                $model::whereIn($pkAnak, $belum->keys())->update(['dibaca_pada' => now()]);
                $belum->each(fn ($m) => $m->dibaca_pada = now());
            }

            return view('resource.chat', [
                'res' => $res,
                'row' => $row,
                'canManage' => $this->canManage($res),
                'canModerate' => $this->canModerate($res),
                'canModerateRow' => $this->canModerate($res, $row),
                'anak' => $pesan,
                'mitra' => $this->mitra($row),
                'saya' => $saya,
            ]);
        }

        return view('resource.show', [
            'res' => $res,
            'row' => $row,
            'canManage' => $this->canManage($res),
            'canModerate' => $this->canModerate($res),
            'canModerateRow' => $this->canModerate($res, $row),
            'statusMedan' => collect($res['fields'])->first(fn ($f) => ($f['type'] ?? '') === 'choice'
                && in_array($f['name'], ['status', 'status_moderasi'], true)
                && $this->bolehUbah($f)),
            'tautan' => $this->tautanSaatIni($res, $row),
            'tautanOpsi' => $this->tautanOpsi($res),
            'anak' => $this->anakSaatIni($res, $row),
            'anakFields' => $res['child']['fields'] ?? [],
        ]);
    }

    /** Siapa yang diajak bicara pada percakapan pribadi, dari sudut pandang yang sedang login. */
    protected function mitra($row): array
    {
        return Tampilan::mitra($row);
    }

    // ─── GET /{modul}/{id}/ubah, PUT, PATCH ────────────────────────────────
    public function edit(Request $request, $id)
    {
        $res = $this->res($request);
        $row = $this->item($res, $id);
        abort_unless($this->canModerate($res, $row), 403);

        return view('resource.form', [
            'res' => $res,
            'row' => $row,
            'opsi' => $this->opsi($res),
            'medan' => $this->medanForm($res),
            'metodePeta' => $this->metodePeta($res),
        ]);
    }

    /** Penyimpanan khusus BA-11; identitas akun dan profil tetap sinkron. */
    protected function simpanProfilPengajar(Request $request, array $res, $row = null, bool $sebagian = false)
    {
        $pengguna = $row ? $row->pengguna : null;
        $user = $pengguna ? User::find($pengguna->id_pengguna) : null;
        if ($row) {
            abort_unless($pengguna && $user && $user->role === 'pengajar'
                && $pengguna->peran === 'pengajar', 409, 'Akun pengajar tidak sinkron.');
        }

        $emailUser = Rule::unique('users', 'email');
        $emailPengguna = Rule::unique('pengguna', 'email');
        $nidn = Rule::unique('pengajar', 'nidn');
        if ($row) {
            $emailUser->ignore($user->id);
            $emailPengguna->ignore($pengguna->id_pengguna, 'id_pengguna');
            $nidn->ignore($row->getKey(), $row->getKeyName());
        }

        $aturan = [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', $emailUser, $emailPengguna],
            'nidn' => ['required', 'digits:12', $nidn],
            'biografi' => ['nullable', 'string', 'max:500'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:100'],
        ];
        if ($sebagian) {
            foreach ($aturan as &$rules) {
                array_unshift($rules, 'sometimes');
            }
            unset($rules);
        }
        $data = $request->validate($aturan);

        // BA-11: PATCH harus mengandung minimal satu field yang valid.
        if ($sebagian && empty($data)) {
            return back()->withErrors([
                'data' => 'Minimal satu kolom profil pengajar harus diperbarui.',
            ]);
        }

        $baru = $row === null;

        $row = DB::transaction(function () use ($data, $row, $user, $pengguna, $res, $sebagian, $baru) {
            if ($baru) {
                // Model User otomatis membuat pengguna dan profil pengajar.
                $user = User::create([
                    'name' => $data['nama'],
                    'email' => $data['email'],
                    'password' => Str::random(64),
                    'role' => 'pengajar',
                ]);
                $pengguna = Pengguna::findOrFail($user->id);
                abort_unless($pengguna->email === $user->email && $pengguna->peran === 'pengajar', 409, 'Akun pengajar tidak sinkron.');
                $row = ($res['model'])::where('id_pengguna', $user->id)->firstOrFail();
            } else {
                if (array_key_exists('nama', $data)) {
                    $user->name = $data['nama'];
                    $pengguna->nama = $data['nama'];
                }
                if (array_key_exists('email', $data)) {
                    $user->email = $data['email'];
                    $pengguna->email = $data['email'];
                }
                $user->save();
                $pengguna->save();
            }

            foreach (['nidn', 'biografi', 'pendidikan_terakhir'] as $kolom) {
                if (array_key_exists($kolom, $data)) {
                    $row->{$kolom} = $data[$kolom];
                } elseif (! $sebagian && $kolom !== 'nidn') {
                    $row->{$kolom} = null;
                }
            }
            $row->save();
            $this->audit($row, $baru ? 'buat' : ($sebagian ? 'ubah_sebagian' : 'ubah'));

            return $row;
        });

        return redirect()->route(($res['route_prefix'] ?? $res['slug']).'.show', $row->getKey())
            ->with('sukses', $baru ? 'Pengajar berhasil dibuat.' : ($sebagian
                ? 'Sebagian data berhasil diperbarui.' : 'Seluruh data berhasil diperbarui.'));
    }

    public function update(Request $request, $id)
    {
        return $this->simpan($request, $id, false);
    }

    public function partialUpdate(Request $request, $id)
    {
        return $this->simpan($request, $id, true);
    }

    protected function simpan(Request $request, $id, bool $sebagian)
    {
        $res = $this->res($request);
        $row = $this->item($res, $id);
        $izin = $sebagian ? $this->canModerate($res) : $this->canModerate($res, $row);
        abort_unless($izin, 403);

        if ($res['slug'] === 'pengajar') {
            return $this->simpanProfilPengajar($request, $res, $row, $sebagian);
        }

        $aturan = $this->rules($res, $row);

        if ($sebagian) {
            $dikirim = $request->except(['_token', '_method']);
            $aturan = array_intersect_key($aturan, $dikirim);
            foreach ($aturan as $k => $v) {
                $aturan[$k] = array_values(array_filter($v, function ($r) {
                    return ! str_starts_with($r, 'required') && $r !== 'boolean';
                }));
            }
        }

        $data = $request->validate($aturan, [], $this->labels($res));
        $data = $this->prepare($res, $request, $data, $row);

        [$tidakSesuai, $data] = $this->paksaMetode($res, $request, $data, $row);
        if ($tidakSesuai) {
            return back()->withInput()->withErrors([$tidakSesuai['kolom'] => $tidakSesuai['pesan']]);
        }

        $data = $this->simpanBerkas($res, $request, $data);
        if (($res['slug'] ?? '') === 'absensi') {
            $row = DB::transaction(function () use ($res, $row, $data, $id) {
                $lockedRow = ($res['model'])::query()->lockForUpdate()->findOrFail($id);
                $payload = array_merge($lockedRow->getAttributes(), $data);
                $classIds = array_values(array_unique([
                    (int) $lockedRow->id_kelas,
                    (int) $payload['id_kelas'],
                ]));
                sort($classIds);
                Kelas::query()->whereIn('id_kelas', $classIds)
                    ->orderBy('id_kelas')
                    ->lockForUpdate()
                    ->get();
                SesiAbsensi::query()
                    ->where('id_kelas', $payload['id_kelas'])
                    ->whereDate('tanggal_pertemuan', $payload['tanggal_pertemuan'])
                    ->whereKey($payload['id_sesi'])
                    ->lockForUpdate()
                    ->firstOrFail();
                $this->validateAbsensi($payload, $lockedRow);
                $lockedRow->fill($data)->save();

                return $lockedRow;
            });
        } else {
            $row->fill($data)->save();
        }

        $this->audit($row, $sebagian ? 'ubah_sebagian' : 'ubah');

        return redirect()->route(($res['route_prefix'] ?? $res['slug']).'.show', $id)->with('sukses', $sebagian
            ? 'Sebagian data berhasil diperbarui.'
            : 'Seluruh data berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        $res = $this->res($request);
        $row = $this->item($res, $id);
        abort_unless($this->canModerate($res, $row), 403);

        $halangan = $this->halanganHapus($res, $row);
        if ($halangan) {
            return back()->with('gagal', $halangan);
        }

        // BA-11: Penghapusan profil dan akun pengajar
        if (($res['slug'] ?? '') === 'pengajar') {
            DB::transaction(function () use ($row) {
                $pengguna = $row->pengguna;
                $this->audit($row, 'hapus');
                $row->delete();

                if ($pengguna) {
                    User::where('email', $pengguna->email)
                        ->where('role', 'pengajar')
                        ->delete();
                    $pengguna->delete();
                }
            });

            return redirect()
                ->route(($res['route_prefix'] ?? $res['slug']).'.index')
                ->with('sukses', 'Pengajar berhasil dihapus.');
        }

        // Mekanisme penghapusan bawaan untuk PBI lainnya
        $this->audit($row, 'hapus');

        if ($p = $res['pivot'] ?? null) {
            DB::table($p['table'])
                ->where($p['self'], $id)
                ->delete();
        }

        if ($c = $res['child'] ?? null) {
            ($c['model'])::where($c['fk'], $id)->delete();
        }

        $row->delete();

        return redirect()
            ->route(($res['route_prefix'] ?? $res['slug']).'.index')
            ->with('sukses', $res['satu'].' berhasil dihapus.');
    }

    protected function halanganHapus(array $res, $row): ?string
    {
        // BA-11 - PBI-02: Perlindungan penghapusan profil pengajar
        if (($res['slug'] ?? '') === 'pengajar') {

            $memilikiKelasAktif = DB::table('kelas')
                ->where('id_pengajar', $row->getKey())
                ->where('status_aktif', true)
                ->exists();

            if ($memilikiKelasAktif) {
                return 'Penghapusan ditolak. Pengajar masih mengelola kelas aktif.';
            }

            // Melindungi riwayat kelas yang sudah tidak aktif
            $memilikiRiwayatKelas = DB::table('kelas')
                ->where('id_pengajar', $row->getKey())
                ->exists();

            if ($memilikiRiwayatKelas) {
                return 'Penghapusan ditolak. Pengajar masih memiliki riwayat kelas. Alihkan pengampu kelas terlebih dahulu.';
            }
        }

        // Pemeriksaan relasi bawaan untuk modul lainnya
        $cek = $res['block_delete_if_used']
            ?? ($res['pivot']['block_delete_if_used'] ?? null);

        if (! $cek) {
            return null;
        }

        foreach ($cek as $tabel => $fk) {
            if (
                Schema::hasTable($tabel)
                && DB::table($tabel)
                    ->where($fk, $row->{$this->pk($res)})
                    ->exists()
            ) {
                return "Penghapusan ditolak: data ini masih dipakai pada tabel \"{$tabel}\".";
            }
        }

        return null;
    }

    /** Opsi untuk field bertipe source. */
    protected function opsi(array $res): array
    {
        $out = [];
        foreach ($res['fields'] as $f) {
            if (($f['type'] ?? '') === 'source') {
                $out[$f['name']] = $this->opsiSumber($f);
            }
        }

        return $out;
    }

    /**
     * Daftar pilihan satu kolom sumber. Kolom label_col menentukan teks yang tampil
     * (nama, bukan nomor induk), saring membatasi baris sumber, dan penyaring
     * membatasi baris sesuai peran yang sedang bertugas.
     */
    protected function opsiSumber(array $f): array
    {
        $m = $f['source'];
        $pk = (new $m)->getKeyName();
        $label = $f['label_col'] ?? null;

        $query = $m::query();
        foreach ($f['saring'] ?? [] as $kolom => $nilai) {
            $query->where($kolom, $nilai);
        }
        $user = auth()->user();
        if (($f['penyaring'] ?? null) === 'kelas_pengajar' && $user->isPengajar()) {
            $query->where('id_pengajar', $user->pengajar?->id_pengajar ?? 0);
        }
        if (($f['penyaring'] ?? null) === 'siswa_kelas_pengajar' && $user->isPengajar()) {
            $kelasPengajar = DB::table('kelas')
                ->where('id_pengajar', $user->pengajar?->id_pengajar ?? 0)
                ->pluck('id_kelas')
                ->all();
            $siswaKelasPengajar = DB::table('anggota_kelas')
                ->whereIn('id_kelas', $kelasPengajar ?: [0])
                ->distinct()
                ->pluck('id_siswa')
                ->all();
            $query->whereIn('id_siswa', $siswaKelasPengajar ?: [0]);
        }
        if (($f['penyaring'] ?? null) === 'sesi_kelas_pengajar' && $user->isPengajar()) {
            $kelasPengajar = DB::table('kelas')
                ->where('id_pengajar', $user->pengajar?->id_pengajar ?? 0)
                ->pluck('id_kelas')
                ->all();
            $query->whereIn('id_kelas', $kelasPengajar ?: [0]);
        }
        if (($f['penyaring'] ?? null) === 'tugas_saya') {
            $query = $this->tugasMilikSiswa($query);
        }
        if (($f['penyaring'] ?? null) === 'slot_terbuka') {
            $query = $this->slotTerbuka($query);
        }

        $label = $f['label_col'] ?? null;
        $tambahan = $f['label_tambahan'] ?? null;
        $dengan = array_filter([$label, $tambahan], fn ($c) => $c && str_contains($c, '.'));
        $dengan = array_values(array_unique(array_map(fn ($c) => explode('.', $c)[0], $dengan)));
        if ($dengan) {
            $query->with($dengan);
        }

        $baris = $query->limit(300)->get();
        $petakan = function ($o) use ($label, $tambahan, $pk) {
            $teks = $this->label($o, $label);
            if ($tambahan && ($lain = data_get($o, $tambahan))) {
                $teks .= ' — '.(is_object($lain) ? $this->label($lain) : $lain);
            }

            return [$o->{$pk} => Str::limit($teks, 90)];
        };

        if (Schema::hasColumn($baris->first()?->getTable() ?? '', 'urutan')) {
            return $baris->sortBy(fn ($o) => (int) $o->urutan)->mapWithKeys($petakan)->all();
        }

        return $baris->mapWithKeys($petakan)->sortBy(fn ($v) => Str::lower($v))->all();
    }

    protected function validateAbsensi(array $data, $row = null): void
    {
        $user = auth()->user();
        $idKelas = (int) ($data['id_kelas'] ?? 0);
        $idSiswa = (int) ($data['id_siswa'] ?? 0);
        $idSesi = (int) ($data['id_sesi'] ?? 0);

        $kelasQuery = DB::table('kelas')->where('id_kelas', $idKelas);
        if ($user->isPengajar()) {
            $kelasQuery->where('id_pengajar', $user->pengajar?->id_pengajar ?? 0);
        }
        if (! $kelasQuery->exists()) {
            throw ValidationException::withMessages([
                'id_kelas' => 'Pilih kelas yang Anda kelola.',
            ]);
        }

        if (! DB::table('sesi_absensi')
            ->where('id_sesi', $idSesi)
            ->where('id_kelas', $idKelas)
            ->whereDate('tanggal_pertemuan', $data['tanggal_pertemuan'])
            ->exists()) {
            throw ValidationException::withMessages([
                'id_sesi' => 'Pilih sesi pertemuan yang sesuai dengan kelas dan tanggal.',
            ]);
        }

        if (! DB::table('anggota_kelas')
            ->where('id_kelas', $idKelas)
            ->where('id_siswa', $idSiswa)
            ->exists()) {
            throw ValidationException::withMessages([
                'id_siswa' => 'Siswa yang dipilih bukan anggota kelas tersebut.',
            ]);
        }

        $duplikat = DB::table('absensi')
            ->where('id_sesi', $idSesi)
            ->where('id_siswa', $idSiswa);
        if ($row) {
            $duplikat->where('id_absensi', '<>', $row->getKey());
        }
        if ($duplikat->exists()) {
            throw ValidationException::withMessages([
                'id_sesi' => 'Absensi siswa untuk sesi pertemuan ini sudah tercatat.',
            ]);
        }
    }

    /** Tugas yang layak dikumpulkan siswa ini: terbit atau tutup pada kelasnya. */
    protected function tugasMilikSiswa($query)
    {
        $user = auth()->user();
        if (! $user->isSiswa()) {
            return $query->where('status', '!=', 'draf');
        }

        $siswaId = optional($user->siswa)->id_siswa;
        $kelas = DB::table('anggota_kelas')->where('id_siswa', $siswaId ?? 0)->pluck('id_kelas')->all();

        return $query->whereIn('id_kelas', $kelas ?: [0])->where('status', '!=', 'draf');
    }

    /** Slot bimbingan yang masih bisa dipesan. */
    protected function slotTerbuka($query)
    {
        return $query->where('status', 'terbuka')->where('slot_waktu', '>=', now());
    }

    protected function label($o, ?string $kolom = null): string
    {
        foreach (array_values(array_filter(array_merge(
            $kolom ? [$kolom] : [],
            ['nama', 'nama_bidang', 'nama_program', 'judul', 'pernyataan', 'topik', 'pengguna.nama', 'kode', 'tipe']
        ))) as $c) {
            $nilai = data_get($o, $c);
            if ($nilai) {
                return Str::limit((string) $nilai, 60);
            }
        }

        return class_basename($o).' #'.($o->{$o->getKeyName()} ?? '');
    }

    // ─── Pivot: menautkan & melepas (PBI-03, PBI-06, PBI-12) ───────────────
    public function attach(Request $request, $id)
    {
        $res = $this->res($request);
        abort_unless($this->canManage($res), 403);
        $p = $res['pivot'] ?? null;
        abort_unless($p, 404);
        $row = $this->item($res, $id);

        $target = (int) $request->input('target');
        $ada = DB::table($p['table'])->where($p['self'], $id)->where($p['other'], $target)->exists();

        if (! $target || $ada) {
            return back()->with('gagal', 'Tautan itu sudah ada atau tidak valid.');
        }

        DB::table($p['table'])->insert(array_merge(
            [$p['self'] => $id, $p['other'] => $target],
            collect($p['extra'] ?? [])->map(fn ($v) => $v === 'now' ? now() : $v)->all()
        ));
        $this->audit($row, 'tautkan');

        return back()->with('sukses', $p['other_label'].' berhasil ditautkan.');
    }

    public function detach(Request $request, $id)
    {
        $res = $this->res($request);
        abort_unless($this->canManage($res), 403);
        $p = $res['pivot'] ?? null;
        abort_unless($p, 404);
        $this->item($res, $id);

        DB::table($p['table'])->where($p['self'], $id)->where($p['other'], (int) $request->input('target'))->delete();

        return back()->with('sukses', 'Tautan berhasil dilepas.');
    }

    protected function tautanSaatIni(array $res, $row)
    {
        $p = $res['pivot'] ?? null;
        if (! $p) {
            return collect();
        }
        $lain = $p['other_model'];
        $pk = (new $lain)->getKeyName();
        $label = $p['other_label_col'] ?? null;
        $ambil = fn ($id) => $label && str_contains($label, '.')
            ? $lain::with(explode('.', $label)[0])->find($id)
            : $lain::find($id);

        return DB::table($p['table'])->where($p['self'], $row->{$this->pk($res)})->pluck($p['other'])
            ->map(fn ($v) => $ambil($v))->filter()
            ->map(fn ($o) => ['objek' => $o, 'label' => $this->label($o, $label), 'id' => $o->{$pk}]);
    }

    protected function tautanOpsi(array $res): array
    {
        $p = $res['pivot'] ?? null;
        if (! $p) {
            return [];
        }

        return collect($this->opsiSumber([
            'source' => $p['other_model'],
            'label_col' => $p['other_label_col'] ?? null,
            'saring' => $p['other_saring'] ?? [],
        ]))->all();
    }

    // ─── Anak: balasan, pesan, kunci jawaban, jawaban kuis ─────────────────
    public function storeChild(Request $request, $id)
    {
        $res = $this->res($request);
        $c = $res['child'] ?? null;
        abort_unless($c && ! ($c['readonly'] ?? false), 403);
        abort_unless($this->canManage($res), 403);
        $row = $this->item($res, $id);
        if (($res['slug'] ?? '') === 'percakapan' && ($row->status ?? '') === 'tertutup') {
            abort(403, 'Percakapan sudah tertutup.');
        }

        $fields = collect($c['fields'] ?? [])->keyBy('name');
        $aturan = $fields->map(fn ($f) => array_values(array_filter(explode('|', $f['rules'] ?? 'nullable'))))->all();
        $label = $fields->map(fn ($f) => $f['label'])->all();

        // Pemilik entri anak selalu diisi otomatis, jadi tidak wajib dikirim.
        foreach (['id_penulis', 'id_pengguna_pengirim', 'id_pembuat'] as $kolom) {
            if ($fields->has($kolom)) {
                $aturan[$kolom] = ['nullable', 'integer'];
            }
        }

        $data = $request->validate($aturan, [], $label);
        $data = $fields->filter(fn ($f) => ($f['type'] ?? '') === 'checkbox')
            ->keys()->mapWithKeys(fn ($n) => [$n => $request->boolean($n)])->all() + $data;

        $model = $c['model'];
        $tbl = (new $model)->getTable();
        $data[$c['fk']] = $row->{$this->pk($res)};

        foreach (['id_penulis', 'id_pengguna_pengirim', 'id_pembuat'] as $kolom) {
            if (Schema::hasColumn($tbl, $kolom) && ($kolom === 'id_pengguna_pengirim' || empty($data[$kolom]))) {
                $data[$kolom] = auth()->id();
            }
        }
        foreach (['dibuat_pada' => now(), 'waktu_kirim' => now()] as $kolom => $nilai) {
            if (Schema::hasColumn($tbl, $kolom) && empty($data[$kolom])) {
                $data[$kolom] = $nilai;
            }
        }

        $model::create($data);
        $this->audit($row, 'tambah_'.Str::slug($c['label']));

        return back()->with('sukses', $c['label'].' berhasil ditambahkan.');
    }

    public function updateChild(Request $request, $id, $childId)
    {
        $res = $this->res($request);
        $c = $res['child'] ?? null;
        abort_unless($c && ! ($c['readonly'] ?? false), 403);
        abort_unless($this->canManage($res), 403);
        $row = $this->item($res, $id);

        $anak = ($c['model'])::where($c['fk'], $row->{$this->pk($res)})->findOrFail($childId);
        if (($res['slug'] ?? null) === 'percakapan') {
            abort_unless((int) $anak->id_pengguna_pengirim === (int) auth()->id(), 403, 'Anda hanya dapat mengubah pesan milik sendiri.');
        }
        $fields = collect($c['fields'] ?? [])->keyBy('name');
        $dikirim = $request->except(['_token', '_method']);
        $data = array_intersect_key($request->only($fields->keys()->all()), $dikirim);

        foreach ($fields as $n => $f) {
            if (($f['type'] ?? '') === 'checkbox') {
                $data[$n] = $request->boolean($n);
            }
            if (in_array(($f['type'] ?? ''), ['source', 'choice'], true) && ! array_key_exists($n, $data)) {
                unset($data[$n]);
            }
        }
        if (($res['slug'] ?? null) === 'percakapan') {
            unset($data['id_pengguna_pengirim'], $data['dibaca_pada']);
        }
        if (array_key_exists('dibaca_pada', $data) && ! $data['dibaca_pada']) {
            $data['dibaca_pada'] = now();
        }

        $anak->fill($data)->save();

        return back()->with('sukses', $c['label'].' berhasil diperbarui.');
    }

    public function destroyChild(Request $request, $id, $childId)
    {
        $res = $this->res($request);
        $c = $res['child'] ?? null;
        abort_unless($c, 404);
        $row = $this->item($res, $id);
        $anak = ($c['model'])::where($c['fk'], $row->{$this->pk($res)})->findOrFail($childId);

        if (! auth()->user()->isAdmin()) {
            $penulis = collect(['id_penulis', 'id_pengguna_pengirim', 'id_pembuat'])
                ->first(fn ($kolom) => Schema::hasColumn($anak->getTable(), $kolom));
            if ($penulis && (int) $anak->{$penulis} !== (int) auth()->id()) {
                abort(403, 'Hanya penulis yang dapat menghapus kontennya.');
            }
        }

        $anak->delete();

        return back()->with('sukses', $c['label'].' berhasil dihapus.');
    }

    protected function anakSaatIni(array $res, $row)
    {
        $c = $res['child'] ?? null;
        if (! $c) {
            return collect();
        }

        return ($c['model'])::where($c['fk'], $row->{$this->pk($res)})
            ->orderBy((new ($c['model']))->getKeyName())->get();
    }

    // ─── INF-03: jejak audit dan notifikasi ────────────────────────────────
    protected function audit($row, string $aksi): void
    {
        LogAudit::create([
            'id_pengguna' => auth()->id(),
            'aksi' => $aksi,
            'tabel_terdampak' => $row->getTable(),
            'id_baris' => (int) $row->{$row->getKeyName()},
            'waktu' => now(),
            'alamat_ip' => request()->ip(),
        ]);
    }

    protected function notifikasi(array $res, $row): void
    {
        $pemicu = ['tugas' => 'terbit', 'pengumuman' => 'tayang', 'kuis' => 'aktif'];
        $slug = $res['slug'];

        if (! isset($pemicu[$slug]) || ($row->status ?? null) !== $pemicu[$slug]) {
            return;
        }

        $peran = $slug === 'pengumuman' ? ['siswa', 'pengajar'] : ['siswa'];

        foreach (Pengguna::whereIn('peran', $peran)->pluck('id_pengguna') as $id) {
            Notifikasi::create([
                'id_penerima' => $id,
                'tipe' => $slug,
                'isi' => $res['label'].' baru: '.Str::limit((string) ($row->judul ?? $row->nama ?? ''), 60),
                'dikirim_pada' => now(),
            ]);
        }
    }
}
