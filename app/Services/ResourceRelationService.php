<?php

namespace App\Services;

use App\Models\LogAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ResourceRelationService
{
    public function __construct(
        private readonly ResourcePayloadService $payloadService,
    ) {
    }

    public function hapusRelasi(array $res, $id): void
    {
        if ($pivot = $res['pivot'] ?? null) {
            DB::table($pivot['table'])->where($pivot['self'], $id)->delete();
        }
        if ($child = $res['child'] ?? null) {
            ($child['model'])::where($child['fk'], $id)->delete();
        }
    }

    public function halanganHapus(array $res, $row): ?string
    {
        $cek = $res['block_delete_if_used'] ?? $res['pivot']['block_delete_if_used'] ?? [];
        foreach ($cek ?: [] as $tabel => $foreignKey) {
            if (Schema::hasTable($tabel) && DB::table($tabel)->where($foreignKey, $row->getKey())->exists()) {
                return "Penghapusan ditolak: data ini masih dipakai pada tabel \"{$tabel}\".";
            }
        }

        return null;
    }

    public function attach(array $pivot, $row, int $target): bool
    {
        $relasi = [$pivot['self'] => $row->getKey(), $pivot['other'] => $target];
        if (! $target || DB::table($pivot['table'])->where($relasi)->exists()) {
            return false;
        }

        $extra = collect($pivot['extra'] ?? [])->map(fn ($value) => $value === 'now' ? now() : $value)->all();
        DB::table($pivot['table'])->insert(array_merge($relasi, $extra));
        LogAudit::catatResource($row, 'tautkan');

        return true;
    }

    public function detach(array $pivot, $id, int $target): void
    {
        DB::table($pivot['table'])
            ->where($pivot['self'], $id)
            ->where($pivot['other'], $target)
            ->delete();
    }

    public function storeChild(Request $request, array $res, $row): string
    {
        if ($res['slug'] === 'percakapan' && ($row->status ?? '') === 'tertutup') {
            abort(403, 'Percakapan sudah tertutup.');
        }

        $definisi = $res['child'];
        $fields = collect($definisi['fields'] ?? [])->keyBy('name');
        $data = $this->validasiAnak($request, $fields);
        $data = $this->payloadService->isianCheckbox($fields, $request) + $data;

        $model = $definisi['model'];
        $data[$definisi['fk']] = $row->getKey();
        $model::create($this->payloadService->isiMetadataAnak((new $model)->getTable(), $data));
        LogAudit::catatResource($row, 'tambah_' . Str::slug($definisi['label']));

        return $definisi['label'];
    }

    public function updateChild(Request $request, array $res, array $konteks): string
    {
        $row = $konteks['row'];
        $definisi = $res['child'];
        $anak = ($definisi['model'])::where($definisi['fk'], $row->getKey())->findOrFail($konteks['childId']);
        $percakapan = $res['slug'] === 'percakapan';

        if ($percakapan) {
            abort_unless((int) $anak->id_pengguna_pengirim === (int) auth()->id(), 403, 'Anda hanya dapat mengubah pesan milik sendiri.');
        }

        $fields = collect($definisi['fields'] ?? [])->keyBy('name');
        $data = array_intersect_key($request->only($fields->keys()->all()), $request->except(['_token', '_method']));
        $data = array_replace($data, $this->payloadService->isianCheckbox($fields, $request));

        if ($percakapan) {
            unset($data['id_pengguna_pengirim'], $data['dibaca_pada']);
        } elseif (array_key_exists('dibaca_pada', $data) && ! $data['dibaca_pada']) {
            $data['dibaca_pada'] = now();
        }

        $anak->fill($data)->save();

        return $definisi['label'];
    }

    public function destroyChild(array $res, $row, $childId): string
    {
        $definisi = $res['child'] ?? null;
        abort_unless($definisi, 404);
        $anak = ($definisi['model'])::where($definisi['fk'], $row->getKey())->findOrFail($childId);

        if (! auth()->user()->isAdmin()) {
            $penulis = collect(['id_penulis', 'id_pengguna_pengirim', 'id_pembuat'])
                ->first(fn ($kolom) => Schema::hasColumn($anak->getTable(), $kolom));
            if ($penulis && (int) $anak->{$penulis} !== (int) auth()->id()) {
                abort(403, 'Hanya penulis yang dapat menghapus kontennya.');
            }
        }

        $anak->delete();

        return $definisi['label'];
    }

    private function validasiAnak(Request $request, $fields): array
    {
        $aturan = $fields->map(fn ($field) => array_values(array_filter(explode('|', $field['rules'] ?? 'nullable'))))->all();
        $identitas = array_fill_keys(['id_penulis', 'id_pengguna_pengirim', 'id_pembuat'], ['nullable', 'integer']);
        $label = $fields->map(fn ($field) => $field['label'])->all();

        return $request->validate(array_replace($aturan, array_intersect_key($identitas, $aturan)), [], $label);
    }
}
