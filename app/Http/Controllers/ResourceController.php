<?php

namespace App\Http\Controllers;

use App\Models\LogAudit;
use App\Models\Notifikasi;
use App\Services\PengajarProfilService;
use App\Services\ResourceAbsensiService;
use App\Services\ResourceAuthorizationService;
use App\Services\ResourceMetadataService;
use App\Services\ResourcePayloadService;
use App\Services\ResourceQueryHelper;
use App\Services\ResourceRelationService;
use App\Services\ResourceScopeService;
use App\Support\Tampilan;
use Illuminate\Http\Request;

class ResourceController extends Controller
{
    public function __construct(
        protected ResourceAuthorizationService $authorization,
        protected ResourceScopeService $scopeService,
        protected ResourceRelationService $relations,
    ) {
    }

    protected function res(Request $request): array
    {
        $res = config('resources.' . $request->route('pbi'));
        abort_unless($res, 404, 'Modul tidak ditemukan.');

        return $res;
    }

    protected function pk(array $res): string
    {
        return (new ($res['model']))->getKeyName();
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

    protected function scoped(array $res)
    {
        return $this->scopeService->query($res, auth()->user());
    }

    protected function item(array $res, $id)
    {
        $row = $this->scoped($res)->whereKey($id)->first();
        abort_unless($row, 404, 'Data tidak ditemukan atau bukan milik Anda.');

        return $row;
    }

    protected function tandaiDibaca(array $res, iterable $rows): void
    {
        if ($res['tandai_dibaca'] ?? false) {
            Notifikasi::tandaiBarisDibaca($rows);
        }
    }

    public function index(Request $request)
    {
        $res = $this->res($request);
        abort_unless($this->canRead($res), 403, 'Peran Anda tidak berhak melihat modul ini.');

        $cari = trim((string) $request->query('q'));
        $query = $this->scoped($res);
        $dataPresensi = app(ResourceAbsensiService::class)->dataPresensi($request, $res, $query);

        $queryHelper = app(ResourceQueryHelper::class);
        $queryHelper->saringPencarian($query, $res, $cari);
        $modulKelas = $res['slug'] === 'kelas';
        $rows = $query->with($queryHelper->relasiDaftar($res))
            ->orderBy($this->pk($res), $modulKelas ? 'asc' : 'desc')
            ->paginate($modulKelas ? 30 : 25)->withQueryString();

        $this->tandaiDibaca($res, $rows->getCollection());

        if (($res['tampilan'] ?? null) === 'chat') {
            return view('resource.chat-daftar', compact('res', 'rows', 'cari'))
                ->with('canManage', $this->canManage($res))
                ->with('saya', auth()->id());
        }

        return view('resource.index', compact('res', 'rows', 'cari') + $dataPresensi)
            ->with('canManage', $this->canManage($res))
            ->with('canModerate', $this->canModerate($res));
    }

    protected function pastikanBolehBuat(array $res): void
    {
        abort_unless($this->canManage($res), 403);
        if ($res['slug'] === 'percakapan') {
            abort_unless($this->peranPengguna() === 'siswa', 403);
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
        $user = auth()->user();
        $queryHelper = app(ResourceQueryHelper::class);

        return view('resource.form', [
            'res' => $res,
            'row' => $row,
            'opsi' => $queryHelper->opsi($res, fn ($query, $field) => $this->scopeService->saringOpsi($query, $field, $user)),
            'medan' => app(ResourceMetadataService::class)->medanForm($res, fn ($field) => $this->authorization->canEditField($field)),
            'metodePeta' => $queryHelper->petaMetode($res, fn ($query) => $this->scopeService->queryTugas($query, $user)),
        ]);
    }

    public function store(Request $request)
    {
        $res = $this->res($request);
        $this->pastikanBolehBuat($res);

        if ($res['slug'] === 'pengajar') {
            return app(PenggunaController::class)->simpanProfilPengajarResource($request, $res);
        }

        $metadata = app(ResourceMetadataService::class);
        $rules = $metadata->aturanForm($res, null, fn ($field) => $this->authorization->canEditField($field));
        $data = $request->validate($rules, [], $metadata->labelForm($res));
        [$tidakSesuai, $data] = app(ResourcePayloadService::class)->siapkanPenyimpanan($res, $request, ['data' => $data]);
        if ($tidakSesuai) {
            return back()->withInput()->withErrors([$tidakSesuai['kolom'] => $tidakSesuai['pesan']]);
        }

        $row = ($res['slug'] ?? '') === 'absensi'
            ? app(ResourceAbsensiService::class)->buat($res, $data)
            : ($res['model'])::create($data);

        LogAudit::catatResource($row, 'buat');
        Notifikasi::kirimResourceTerbit($res, $row);

        return redirect()->route(($res['route_prefix'] ?? $res['slug']) . '.show', $row->getKey())
            ->with('sukses', $res['satu'] . ' berhasil dibuat.');
    }

    public function show(Request $request, $id)
    {
        $res = $this->res($request);
        abort_unless($this->canRead($res), 403);
        $row = $this->item($res, $id);
        $this->tandaiDibaca($res, [$row]);

        if (($res['tampilan'] ?? null) === 'chat') {
            return $this->tampilkanPercakapan($res, $row);
        }

        $user = auth()->user();
        $metadata = app(ResourceMetadataService::class);

        return view('resource.show', $this->dataAksesDetail($res, $row) + [
            'statusMedan' => collect($res['fields'])->first(fn ($field) => ($field['type'] ?? '') === 'choice'
                && in_array($field['name'], ['status', 'status_moderasi'], true)
                && $this->authorization->canEditField($field)),
            'tautan' => $metadata->tautanSaatIni($res, $row),
            'tautanOpsi' => $metadata->tautanOpsi($res, fn ($query, $field) => $this->scopeService->saringOpsi($query, $field, $user)),
            'anak' => $metadata->anakSaatIni($res, $row),
            'anakFields' => $res['child']['fields'] ?? [],
        ]);
    }

    protected function dataAksesDetail(array $res, $row): array
    {
        return [
            'res' => $res,
            'row' => $row,
            'canManage' => $this->canManage($res),
            'canModerate' => $this->canModerate($res),
            'canModerateRow' => $this->canModerate($res, $row),
        ];
    }

    protected function tampilkanPercakapan(array $res, $row)
    {
        $model = $res['child']['model'];
        $kunciAnak = (new $model)->getKeyName();
        $pesan = app(ResourceMetadataService::class)->anakSaatIni($res, $row)->keyBy($kunciAnak);
        $saya = auth()->id();

        $belum = $pesan->where('dibaca_pada', null)->where('id_pengguna_pengirim', '!=', $saya);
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

    public function edit(Request $request, $id)
    {
        $res = $this->res($request);
        $row = $this->item($res, $id);
        abort_unless($this->canModerate($res, $row), 403);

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
        abort_unless($this->canModerate($res, $sebagian ? null : $row), 403);

        if ($res['slug'] === 'pengajar') {
            return app(PenggunaController::class)->simpanProfilPengajarResource($request, $res, $row, $sebagian);
        }

        $metadata = app(ResourceMetadataService::class);
        $aturan = $metadata->aturanForm($res, $row, fn ($field) => $this->authorization->canEditField($field));
        if ($sebagian) {
            $aturan = $metadata->aturanPatch($aturan, $request->except(['_token', '_method']));
        }

        $data = $request->validate($aturan, [], $metadata->labelForm($res));
        [$tidakSesuai, $data] = app(ResourcePayloadService::class)->siapkanPenyimpanan($res, $request, ['data' => $data, 'row' => $row]);
        if ($tidakSesuai) {
            return back()->withInput()->withErrors([$tidakSesuai['kolom'] => $tidakSesuai['pesan']]);
        }

        $row = ($res['slug'] ?? '') === 'absensi'
            ? app(ResourceAbsensiService::class)->ubah($res, $row, $data)
            : tap($row, fn ($item) => $item->fill($data)->save());

        LogAudit::catatResource($row, $sebagian ? 'ubah_sebagian' : 'ubah');

        return redirect()->route(($res['route_prefix'] ?? $res['slug']) . '.show', $id)
            ->with('sukses', $sebagian ? 'Sebagian data berhasil diperbarui.' : 'Seluruh data berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        $res = $this->res($request);
        $row = $this->item($res, $id);
        abort_unless($this->canModerate($res, $row), 403);

        $profilPengajar = $res['slug'] === 'pengajar';
        $halangan = ($profilPengajar ? PengajarProfilService::halanganHapusProfil($row) : null)
            ?: $this->relations->halanganHapus($res, $row);
        if ($halangan) {
            return back()->with('gagal', $halangan);
        }
        if ($profilPengajar) {
            return app(PenggunaController::class)->hapusProfilPengajarResource($res, $row);
        }

        LogAudit::catatResource($row, 'hapus');
        $this->relations->hapusRelasi($res, $id);
        $row->delete();

        return redirect()->route(($res['route_prefix'] ?? $res['slug']) . '.index')
            ->with('sukses', $res['satu'] . ' berhasil dihapus.');
    }

    protected function aksesPivot(Request $request, $id): array
    {
        $res = $this->res($request);
        abort_unless($this->canManage($res), 403);
        $pivot = $res['pivot'] ?? null;
        abort_unless($pivot, 404);

        return [$pivot, $this->item($res, $id)];
    }

    public function attach(Request $request, $id)
    {
        [$pivot, $row] = $this->aksesPivot($request, $id);
        if (! $this->relations->attach($pivot, $row, (int) $request->input('target'))) {
            return back()->with('gagal', 'Tautan itu sudah ada atau tidak valid.');
        }

        return back()->with('sukses', $pivot['other_label'] . ' berhasil ditautkan.');
    }

    public function detach(Request $request, $id)
    {
        [$pivot] = $this->aksesPivot($request, $id);
        $this->relations->detach($pivot, $id, (int) $request->input('target'));

        return back()->with('sukses', 'Tautan berhasil dilepas.');
    }

    protected function aksesUbahAnak(Request $request, $id): array
    {
        $res = $this->res($request);
        $child = $res['child'] ?? null;
        abort_unless($child && ! ($child['readonly'] ?? false) && $this->canManage($res), 403);

        return [$res, $this->item($res, $id)];
    }

    public function storeChild(Request $request, $id)
    {
        [$res, $row] = $this->aksesUbahAnak($request, $id);
        $label = $this->relations->storeChild($request, $res, $row);

        return back()->with('sukses', $label . ' berhasil ditambahkan.');
    }

    public function updateChild(Request $request, $id, $childId)
    {
        [$res, $row] = $this->aksesUbahAnak($request, $id);
        $label = $this->relations->updateChild($request, $res, ['row' => $row, 'childId' => $childId]);

        return back()->with('sukses', $label . ' berhasil diperbarui.');
    }

    public function destroyChild(Request $request, $id, $childId)
    {
        $res = $this->res($request);
        $row = $this->item($res, $id);
        $label = $this->relations->destroyChild($res, $row, $childId);

        return back()->with('sukses', $label . ' berhasil dihapus.');
    }
}
