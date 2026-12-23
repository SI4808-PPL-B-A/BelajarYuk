<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\LogAudit;
use App\Models\Notifikasi;
use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\PengumpulanTugas;
use App\Models\SesiAbsensi;
use App\Models\User;
use App\Services\ResourceAuthorizationService;
use App\Services\ResourceSideEffectService;
use App\Support\Tampilan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ResourceController extends Controller
{
    public function __construct(
        protected ResourceAuthorizationService $authorization,
        protected ResourceSideEffectService $sideEffects,
    ) {
    }

    protected function res(Request $request): array
    {
        $key = $request->route('pbi');
        $res = config("resources.{$key}");
        abort_unless($res, 404, 'Modul tidak ditemukan.');

        return $res;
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
        return $this->authorization->canManage($res);
    }

    protected function canModerate(array $res, $row = null): bool
    {
        return $this->authorization->canModerate($res, $row);
    }

    protected function canRead(array $res): bool
    {
        return $this->authorization->canRead($res);
    }

    protected function peranPengguna(): string
    {
        return $this->authorization->role();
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
        $row = Pengguna::queryResource($res, auth()->user())->whereKey($id)->first();
        abort_unless($row, 404, 'Data tidak ditemukan atau bukan milik Anda.');

        return $row;
    }

    protected function siapkanInputForm(array $fields, Request $request, array $data): array
    {
        $data = array_replace($data, $this->isianCheckbox($fields, $request));

        foreach ($fields as $field) {
            if (($field['type'] ?? '') === 'file' && ! $request->hasFile($field['name'])) {
                unset($data[$field['name']]);
            }
        }

        return $data;
    }

    /** Nilai checkbox yang tidak dicentang harus tetap tercatat sebagai false. */
    protected function isianCheckbox(iterable $fields, Request $request): array
    {
        $hasil = [];
        foreach ($fields as $field) {
            if (($field['type'] ?? '') === 'checkbox') {
                $hasil[$field['name']] = $request->boolean($field['name']);
            }
        }

        return $hasil;
    }

    /** Identitas otomatis selalu mengikuti profil pengguna yang sedang login. */
    protected function isiProfilForm(array $fields, array $data): array
    {
        foreach ($fields as $field) {
            $nilai = Tampilan::profilOtomatis($field['auto'] ?? null);
            if ($nilai !== null) {
                $data[$field['name']] = $nilai;
            }
        }

        return $data;
    }

    protected function isiIdentitasPembuat(array $kolomTabel, Request $request, array $data): array
    {
        $idPengguna = auth()->user()->id_pengguna;
        foreach (['id_pembuat', 'id_penulis', 'id_pengguna_pengirim', 'diubah_oleh'] as $kolom) {
            if (in_array($kolom, $kolomTabel, true) && empty($data[$kolom]) && $request->has($kolom) === false) {
                $data[$kolom] = $idPengguna;
            }
        }

        return $data;
    }

    protected function hapusInputDiLuarWewenang(array $fields, array $data): array
    {
        foreach ($fields as $field) {
            if (isset($field['oleh']) && ! Pengguna::bolehUbahMedanResource($field, auth()->user())) {
                unset($data[$field['name']]);
            }
        }

        return $data;
    }

    /** Nilai seperti pengajar dan waktu bimbingan mengikuti slot induknya. */
    protected function salinNilaiDariInduk(array $res, array $data, $row): array
    {
        $salin = $res['salin_dari'] ?? null;
        if (! $salin) {
            return $data;
        }

        $dari = $salin['dari'];
        $sumber = ($salin['model'])::find($data[$dari] ?? $row?->{$dari});
        if ($sumber) {
            foreach ($salin['kolom'] as $tujuan => $kolom) {
                if ($sumber->{$kolom} !== null) {
                    $data[$tujuan] = $sumber->{$kolom};
                }
            }
        }

        return $data;
    }

    protected function isiNilaiAwal(array $kolomTabel, array $nilaiAwal, array $data): array
    {
        foreach (['dibuat_pada', 'unggah_pada', 'waktu_kirim', 'dikirim_pada', 'terbuka_pada', 'dicatat_pada'] as $kolom) {
            if (in_array($kolom, $kolomTabel, true) && empty($data[$kolom])) {
                $data[$kolom] = now();
            }
        }
        foreach ($nilaiAwal as $kolom => $nilai) {
            if (empty($data[$kolom])) {
                $data[$kolom] = $nilai;
            }
        }

        return $data;
    }

    /**
     * Menyimpan berkas yang diunggah pada kolom bertipe file ke folder public/uploads
     * dan mengembalikan nama berkasnya untuk kolom path_berkas.
     */
    protected function simpanBerkas(array $res, Request $request): array
    {
        $pathBerkas = [];
        foreach ($res['fields'] as $field) {
            $namaKolom = $field['name'];
            if (($field['type'] ?? '') !== 'file' || ! $request->hasFile($namaKolom)) {
                continue;
            }

            $berkas = $request->file($namaKolom);
            $arah = 'uploads/' . $res['slug'];
            $nama = Str::slug(pathinfo($berkas->getClientOriginalName(), PATHINFO_FILENAME))
                . '-' . Str::random(8) . '.' . strtolower($berkas->getClientOriginalExtension());

            $berkas->move(public_path($arah), $nama);
            $pathBerkas[$namaKolom] = $arah . '/' . $nama;
        }

        return $pathBerkas;
    }

    /** Tandai baris yang sebelumnya sudah dibatasi oleh query akses pengguna. */
    protected function tandaiDibaca(array $res, iterable $rows): void
    {
        if ($res['tandai_dibaca'] ?? false) {
            Notifikasi::tandaiBarisDibaca($rows);
        }
    }

    // ─── GET /{modul} ──────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $res = $this->res($request);
        abort_unless(Pengguna::bolehBacaResource($res, auth()->user()), 403, 'Peran Anda tidak berhak melihat modul ini.');

        $cari = trim((string) $request->query('q'));
        $query = Pengguna::queryResource($res, auth()->user());
        $dataPresensi = $this->dataPresensi($request, $res, $query);

        Tampilan::saringPencarianResource($query, $res, $cari);

        $modulKelas = $res['slug'] === 'kelas';
        $query->with(Tampilan::relasiDaftarResource($res))
            ->orderBy($this->pk($res), $modulKelas ? 'asc' : 'desc');
        $rows = $query->paginate($modulKelas ? 30 : 25)->withQueryString();

        $this->tandaiDibaca($res, $rows->getCollection());

        if (($res['tampilan'] ?? null) === 'chat') {
            return view('resource.chat-daftar', compact('res', 'rows', 'cari'))
                ->with('canManage', Pengguna::bolehKelolaResource($res, auth()->user()))
                ->with('saya', auth()->id());
        }

        return view('resource.index', compact('res', 'rows', 'cari') + $dataPresensi)
            ->with('canManage', Pengguna::bolehKelolaResource($res, auth()->user()))
            ->with('canModerate', Pengguna::bolehModerasiResource($res, auth()->user()));
    }

    /** Filter, pilihan kelas, sesi, dan rekap presensi menggunakan query yang sudah dibatasi hak akses. */
    protected function dataPresensi(Request $request, array $res, $query): array
    {
        $filters = [];
        $classOptions = collect();
        $sessionOptions = collect();
        $rekapPresensi = null;

        if (($res['slug'] ?? '') !== 'absensi') {
            return compact('filters', 'classOptions', 'sessionOptions', 'rekapPresensi');
        }

        $filters = $request->validate([
            'id_kelas' => ['nullable', 'integer', Rule::exists('kelas', 'id_kelas')],
            'id_sesi' => ['nullable', 'integer', Rule::exists('sesi_absensi', 'id_sesi')],
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
            'status' => ['nullable', Rule::in(['hadir', 'izin', 'sakit', 'alpa'])],
        ]);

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

        if (! empty($filters['id_kelas'])) {
            $query->where('id_kelas', $filters['id_kelas']);
        }
        if (! empty($filters['id_sesi'])) {
            abort_if(! $sessionOptions->contains('id_sesi', (int) $filters['id_sesi']), 404);
            $query->where('id_sesi', $filters['id_sesi']);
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

        return compact('filters', 'classOptions', 'sessionOptions', 'rekapPresensi');
    }

    // ─── GET /{modul}/baru  &  POST /{modul} ───────────────────────────────
    protected function pastikanBolehBuat(array $res): void
    {
        abort_unless(Pengguna::bolehKelolaResource($res, auth()->user()), 403);
        if ($res['slug'] === 'percakapan') {
            abort_unless((auth()->user()?->peran ?? auth()->user()?->role) === 'siswa', 403);
        }
    }

    public function create(Request $request)
    {
        $res = $this->res($request);
        $this->pastikanBolehBuat($res);

        return $this->formResource($res, null);
    }

    protected function formResource(array $res, $row)
    {
        return view('resource.form', [
            'res' => $res,
            'row' => $row,
            'opsi' => Tampilan::opsiResource($res, fn ($query, $field) => Pengguna::saringOpsiResource($query, $field, auth()->user())),
            'medan' => Tampilan::medanFormResource($res, fn ($field) => Pengguna::bolehUbahMedanResource($field, auth()->user())),
            'metodePeta' => Tampilan::petaMetodeResource($res, fn ($query) => Pengguna::queryTugasResource($query, auth()->user())),
        ]);
    }

    public function store(Request $request)
    {
        $res = $this->res($request);
        $this->pastikanBolehBuat($res);

        if ($res['slug'] === 'pengajar') {
            return app(PenggunaController::class)->simpanProfilPengajarResource($request, $res);
        }

        $data = $request->validate(
            Tampilan::aturanFormResource($res, null, fn ($field) => Pengguna::bolehUbahMedanResource($field, auth()->user())),
            [],
            Tampilan::labelFormResource($res)
        );
        [$tidakSesuai, $data] = $this->siapkanPenyimpanan($res, $request, $data);
        if ($tidakSesuai) {
            return back()->withInput()->withErrors([$tidakSesuai['kolom'] => $tidakSesuai['pesan']]);
        }

        $row = ($res['slug'] ?? '') === 'absensi'
            ? $this->buatAbsensi($res, $data)
            : ($res['model'])::create($data);

        LogAudit::catatResource($row, 'buat');
        Notifikasi::kirimResourceTerbit($res, $row);

        return redirect()->route(($res['route_prefix'] ?? $res['slug']) . '.show', $row->getKey())
            ->with('sukses', $res['satu'] . ' berhasil dibuat.');
    }

    /** Persiapan simpan bersama untuk pembuatan dan pembaruan data. */
    protected function siapkanPenyimpanan(array $res, Request $request, array $data, $row = null): array
    {
        $kolomTabel = array_map('strtolower', Schema::getColumnListing((new ($res['model']))->getTable()));
        $data = $this->siapkanInputForm($res['fields'], $request, $data);
        $data = $this->isiProfilForm($res['fields'], $data);
        $data = $this->hapusInputDiLuarWewenang($res['fields'], $data);
        $data = $this->isiIdentitasPembuat($kolomTabel, $request, $data);
        $data = $this->salinNilaiDariInduk($res, $data, $row);

        if (! $row) {
            $data = $this->isiNilaiAwal($kolomTabel, $res['nilai_awal'] ?? [], $data);
        }

        // Versi pertama bernilai 1; setiap perubahan menaikkan nilai versi.
        if (in_array('versi', $kolomTabel, true)) {
            $data['versi'] = $row ? (int) $row->versi + 1 : 1;
        }

        $data = PengumpulanTugas::sesuaikanStatusPengumpulan($res, $data, $row);
        [$tidakSesuai, $data] = PengumpulanTugas::periksaCaraPengumpulan(
            $res, $data, $row, fn ($kolom) => $request->hasFile($kolom)
        );

        if (! $tidakSesuai) {
            $data = array_replace($data, $this->simpanBerkas($res, $request));
        }

        return [$tidakSesuai, $data];
    }

    // ─── GET /{modul}/{id} ─────────────────────────────────────────────────
    public function show(Request $request, $id)
    {
        $res = $this->res($request);
        abort_unless(Pengguna::bolehBacaResource($res, auth()->user()), 403);
        $row = $this->item($res, $id);
        $this->tandaiDibaca($res, [$row]);

        if (($res['tampilan'] ?? null) === 'chat') {
            return $this->tampilkanPercakapan($res, $row);
        }

        return view('resource.show', $this->dataAksesDetail($res, $row) + [
            'statusMedan' => collect($res['fields'])->first(fn ($field) => ($field['type'] ?? '') === 'choice'
                && in_array($field['name'], ['status', 'status_moderasi'], true)
                && Pengguna::bolehUbahMedanResource($field, auth()->user())),
            'tautan' => Tampilan::tautanSaatIniResource($res, $row),
            'tautanOpsi' => Tampilan::tautanOpsiResource($res, fn ($query, $field) => Pengguna::saringOpsiResource($query, $field, auth()->user())),
            'anak' => Tampilan::anakSaatIniResource($res, $row),
            'anakFields' => $res['child']['fields'] ?? [],
        ]);
    }

    /** Data akses bersama untuk tampilan detail maupun percakapan. */
    protected function dataAksesDetail(array $res, $row): array
    {
        $user = auth()->user();

        return [
            'res' => $res,
            'row' => $row,
            'canManage' => Pengguna::bolehKelolaResource($res, $user),
            'canModerate' => Pengguna::bolehModerasiResource($res, $user),
            'canModerateRow' => Pengguna::bolehModerasiResource($res, $user, $row),
        ];
    }

    protected function tampilkanPercakapan(array $res, $row)
    {
        $model = $res['child']['model'];
        $kunciAnak = (new $model)->getKeyName();
        $pesan = Tampilan::anakSaatIniResource($res, $row)->keyBy($kunciAnak);
        $saya = auth()->id();

        $belum = $pesan->where('dibaca_pada', null)
            ->where('id_pengguna_pengirim', '!=', $saya);
        if ($belum->isNotEmpty()) {
            $model::whereIn($kunciAnak, $belum->keys())->update(['dibaca_pada' => now()]);
            $belum->each(fn ($pesanBaru) => $pesanBaru->dibaca_pada = now());
        }

        return view('resource.chat', $this->dataAksesDetail($res, $row) + [
            'anak' => $pesan,
            'mitra' => Tampilan::mitra($row),
            'saya' => $saya,
        ]);
    }

    // ─── GET /{modul}/{id}/ubah, PUT, PATCH ────────────────────────────────
    public function edit(Request $request, $id)
    {
        $res = $this->res($request);
        $row = $this->item($res, $id);
        abort_unless(Pengguna::bolehModerasiResource($res, auth()->user(), $row), 403);

        return $this->formResource($res, $row);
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
        $izin = Pengguna::bolehModerasiResource($res, auth()->user(), $sebagian ? null : $row);
        abort_unless($izin, 403);

        if ($res['slug'] === 'pengajar') {
            return app(PenggunaController::class)->simpanProfilPengajarResource($request, $res, $row, $sebagian);
        }

        $aturan = Tampilan::aturanFormResource($res, $row, fn ($field) => Pengguna::bolehUbahMedanResource($field, auth()->user()));

        if ($sebagian) {
            $aturan = Tampilan::aturanPatchResource($aturan, $request->except(['_token', '_method']));
        }

        $data = $request->validate($aturan, [], Tampilan::labelFormResource($res));
        [$tidakSesuai, $data] = $this->siapkanPenyimpanan($res, $request, $data, $row);
        if ($tidakSesuai) {
            return back()->withInput()->withErrors([$tidakSesuai['kolom'] => $tidakSesuai['pesan']]);
        }

        if (($res['slug'] ?? '') === 'absensi') {
            $row = $this->ubahAbsensi($res, $row, $data);
        } else {
            $row->fill($data)->save();
        }

        LogAudit::catatResource($row, $sebagian ? 'ubah_sebagian' : 'ubah');

        return redirect()->route(($res['route_prefix'] ?? $res['slug']) . '.show', $id)->with('sukses', $sebagian
            ? 'Sebagian data berhasil diperbarui.'
            : 'Seluruh data berhasil diperbarui.');
    }

    /** Simpan presensi dengan validasi dan penguncian kelas serta sesi. */
    protected function buatAbsensi(array $res, array $data)
    {
        return DB::transaction(function () use ($res, $data) {
            Kelas::query()->whereKey($data['id_kelas'])->lockForUpdate()->firstOrFail();
            SesiAbsensi::query()
                ->where('id_kelas', $data['id_kelas'])
                ->whereDate('tanggal_pertemuan', $data['tanggal_pertemuan'])
                ->whereKey($data['id_sesi'])
                ->lockForUpdate()
                ->firstOrFail();
            $this->validateAbsensi($data);

            return ($res['model'])::create($data);
        });
    }

    /** Pembaruan presensi mengunci baris yang diakses dan kelas/sesi secara berurutan. */
    protected function ubahAbsensi(array $res, $row, array $data)
    {
        return DB::transaction(function () use ($res, $row, $data) {
            $lockedRow = ($res['model'])::query()->lockForUpdate()->findOrFail($row->getKey());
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
                'id_siswa' => 'Siswa tidak terdaftar pada kelas yang dipilih.',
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

    // ─── DELETE /{modul}/{id} ──────────────────────────────────────────────
    public function destroy(Request $request, $id)
    {
        $res = $this->res($request);
        $row = $this->item($res, $id);
        abort_unless(Pengguna::bolehModerasiResource($res, auth()->user(), $row), 403);
        $profilPengajar = $res['slug'] === 'pengajar';
        $halangan = $profilPengajar ? Pengajar::halanganHapusProfil($row) : null;
        $halangan = $halangan ?: $this->halanganHapus($res, $row);

        if ($halangan) {
            return back()->with('gagal', $halangan);
        }

        if ($profilPengajar) {
            return app(PenggunaController::class)->hapusProfilPengajarResource($res, $row);
        }

        LogAudit::catatResource($row, 'hapus');
        $this->hapusRelasiResource($res, $id);
        $row->delete();

        return redirect()
            ->route(($res['route_prefix'] ?? $res['slug']) . '.index')
            ->with('sukses', $res['satu'] . ' berhasil dihapus.');
    }

    protected function hapusRelasiResource(array $res, $id): void
    {
        if ($pivot = $res['pivot'] ?? null) {
            DB::table($pivot['table'])->where($pivot['self'], $id)->delete();
        }
        if ($child = $res['child'] ?? null) {
            ($child['model'])::where($child['fk'], $id)->delete();
        }
    }

    protected function halanganHapus(array $res, $row): ?string
    {
        $cek = $res['block_delete_if_used'] ?? $res['pivot']['block_delete_if_used'] ?? [];

        foreach ($cek ?: [] as $tabel => $foreignKey) {
            if (Schema::hasTable($tabel) && DB::table($tabel)->where($foreignKey, $row->getKey())->exists()) {
                return "Penghapusan ditolak: data ini masih dipakai pada tabel \"{$tabel}\".";
            }
        }

        return null;
    }

    // ─── Pivot: menautkan & melepas (PBI-03, PBI-06, PBI-12) ───────────────
    protected function aksesPivot(Request $request, $id): array
    {
        $res = $this->res($request);
        abort_unless(Pengguna::bolehKelolaResource($res, auth()->user()), 403);
        $pivot = $res['pivot'] ?? null;
        abort_unless($pivot, 404);

        return [$pivot, $this->item($res, $id)];
    }

    public function attach(Request $request, $id)
    {
        [$pivot, $row] = $this->aksesPivot($request, $id);

        $target = (int) $request->input('target');
        $relasi = [$pivot['self'] => $id, $pivot['other'] => $target];
        $tabelPivot = $pivot['table'];

        if (! $target || DB::table($tabelPivot)->where($relasi)->exists()) {
            return back()->with('gagal', 'Tautan itu sudah ada atau tidak valid.');
        }

        DB::table($tabelPivot)->insert(array_merge(
            $relasi,
            collect($pivot['extra'] ?? [])->map(fn ($nilai) => $nilai === 'now' ? now() : $nilai)->all()
        ));
        LogAudit::catatResource($row, 'tautkan');

        return back()->with('sukses', $pivot['other_label'] . ' berhasil ditautkan.');
    }

    public function detach(Request $request, $id)
    {
        [$pivot] = $this->aksesPivot($request, $id);

        DB::table($pivot['table'])
            ->where($pivot['self'], $id)
            ->where($pivot['other'], (int) $request->input('target'))
            ->delete();

        return back()->with('sukses', 'Tautan berhasil dilepas.');
    }

    // ─── Anak: balasan, pesan, kunci jawaban, jawaban kuis ─────────────────
    protected function aksesUbahAnak(Request $request, $id): array
    {
        $res = $this->res($request);
        $child = $res['child'] ?? null;
        abort_unless($child && ! ($child['readonly'] ?? false), 403);
        abort_unless(Pengguna::bolehKelolaResource($res, auth()->user()), 403);

        return [$res, $child, $this->item($res, $id)];
    }

    public function storeChild(Request $request, $id)
    {
        [$res, $definisiAnak, $row] = $this->aksesUbahAnak($request, $id);
        if ($res['slug'] === 'percakapan' && ($row->status ?? '') === 'tertutup') {
            abort(403, 'Percakapan sudah tertutup.');
        }

        $fields = collect($definisiAnak['fields'] ?? [])->keyBy('name');
        $aturan = $fields->map(fn ($field) => array_values(array_filter(explode('|', $field['rules'] ?? 'nullable'))))->all();
        $label = $fields->map(fn ($field) => $field['label'])->all();

        // Pemilik entri anak selalu diisi otomatis, jadi tidak wajib dikirim.
        $aturanIdentitas = array_fill_keys(['id_penulis', 'id_pengguna_pengirim', 'id_pembuat'], ['nullable', 'integer']);
        $aturan = array_replace($aturan, array_intersect_key($aturanIdentitas, $aturan));

        $data = $request->validate($aturan, [], $label);
        $data = $this->isianCheckbox($fields, $request) + $data;

        $model = $definisiAnak['model'];
        $tabel = (new $model)->getTable();
        $data[$definisiAnak['fk']] = $row->getKey();

        $data = $this->isiMetadataAnak($tabel, $data);

        $model::create($data);
        LogAudit::catatResource($row, 'tambah_' . Str::slug($definisiAnak['label']));

        return back()->with('sukses', $definisiAnak['label'] . ' berhasil ditambahkan.');
    }

    protected function isiMetadataAnak(string $tabel, array $data): array
    {
        $kolomTabel = array_map('strtolower', Schema::getColumnListing($tabel));
        foreach (['id_penulis', 'id_pengguna_pengirim', 'id_pembuat'] as $kolom) {
            if (in_array($kolom, $kolomTabel, true) && ($kolom === 'id_pengguna_pengirim' || empty($data[$kolom]))) {
                $data[$kolom] = auth()->id();
            }
        }
        foreach (['dibuat_pada' => now(), 'waktu_kirim' => now()] as $kolom => $nilai) {
            if (in_array($kolom, $kolomTabel, true) && empty($data[$kolom])) {
                $data[$kolom] = $nilai;
            }
        }

        return $data;
    }

    public function updateChild(Request $request, $id, $childId)
    {
        [$res, $definisiAnak, $row] = $this->aksesUbahAnak($request, $id);

        $anak = ($definisiAnak['model'])::where($definisiAnak['fk'], $row->getKey())->findOrFail($childId);
        $percakapan = $res['slug'] === 'percakapan';
        if ($percakapan) {
            abort_unless((int) $anak->id_pengguna_pengirim === (int) auth()->id(), 403, 'Anda hanya dapat mengubah pesan milik sendiri.');
        }
        $fields = collect($definisiAnak['fields'] ?? [])->keyBy('name');
        $dikirim = $request->except(['_token', '_method']);
        $data = array_intersect_key($request->only($fields->keys()->all()), $dikirim);

        $data = array_replace($data, $this->isianCheckbox($fields, $request));
        if ($percakapan) {
            unset($data['id_pengguna_pengirim'], $data['dibaca_pada']);
        } elseif (array_key_exists('dibaca_pada', $data) && ! $data['dibaca_pada']) {
            $data['dibaca_pada'] = now();
        }

        $anak->fill($data)->save();

        return back()->with('sukses', $definisiAnak['label'] . ' berhasil diperbarui.');
    }

    public function destroyChild(Request $request, $id, $childId)
    {
        $res = $this->res($request);
        $definisiAnak = $res['child'] ?? null;
        abort_unless($definisiAnak, 404);
        $row = $this->item($res, $id);
        $anak = ($definisiAnak['model'])::where($definisiAnak['fk'], $row->getKey())->findOrFail($childId);

        if (! auth()->user()->isAdmin()) {
            $penulis = collect(['id_penulis', 'id_pengguna_pengirim', 'id_pembuat'])
                ->first(fn ($kolom) => Schema::hasColumn($anak->getTable(), $kolom));
            if ($penulis && (int) $anak->{$penulis} !== (int) auth()->id()) {
                abort(403, 'Hanya penulis yang dapat menghapus kontennya.');
            }
        }

        $anak->delete();

        return back()->with('sukses', $definisiAnak['label'] . ' berhasil dihapus.');
    }
}