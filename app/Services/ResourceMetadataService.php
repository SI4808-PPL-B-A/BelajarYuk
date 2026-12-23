<?php

namespace App\Services;

use App\Support\Tampilan;
use Illuminate\Support\Facades\DB;

class ResourceMetadataService
{
    public function __construct(
        private readonly ResourceQueryHelper $queryHelper,
    ) {
    }

    public function labelForm(array $res): array
    {
        return collect($res['fields'])->mapWithKeys(fn ($f) => [$f['name'] => $f['label']])->all();
    }

    public function medanForm(array $res, callable $bolehUbah): array
    {
        return array_values(array_filter(
            $res['fields'],
            fn ($f) => $bolehUbah($f) && Tampilan::bolehLihat($res, $f['name'])
        ));
    }

    public function tautanSaatIni(array $res, $row)
    {
        $p = $res['pivot'] ?? null;
        if (! $p) {
            return collect();
        }

        $lain = $p['other_model'];
        $pk = (new $lain)->getKeyName();
        $label = $p['other_label_col'] ?? null;
        $pkRes = (new ($res['model']))->getKeyName();

        return DB::table($p['table'])->where($p['self'], $row->{$pkRes})->pluck($p['other'])
            ->map(fn ($id) => $this->muatObjekPivot($lain, $id, $label))
            ->filter()
            ->map(fn ($o) => ['objek' => $o, 'label' => $this->queryHelper->labelObjek($o, $label), 'id' => $o->{$pk}]);
    }

    public function tautanOpsi(array $res, callable $saringQuery): array
    {
        $p = $res['pivot'] ?? null;
        if (! $p) {
            return [];
        }

        return $this->queryHelper->opsiSumber([
            'source' => $p['other_model'],
            'label_col' => $p['other_label_col'] ?? null,
            'saring' => $p['other_saring'] ?? [],
        ], $saringQuery);
    }

    public function anakSaatIni(array $res, $row)
    {
        $c = $res['child'] ?? null;
        if (! $c) {
            return collect();
        }

        $pkRes = (new ($res['model']))->getKeyName();

        return ($c['model'])::where($c['fk'], $row->{$pkRes})
            ->orderBy((new ($c['model']))->getKeyName())->get();
    }

    public function aturanForm(array $res, $row, callable $bolehUbah): array
    {
        $out = [];
        foreach ($res['fields'] as $f) {
            if ($bolehUbah($f)) {
                $out[$f['name']] = $this->aturanSatuField($res, $f, $row);
            }
        }

        return $out;
    }

    public function aturanPatch(array $aturan, array $dikirim): array
    {
        $aturan = array_intersect_key($aturan, $dikirim);
        foreach ($aturan as $k => $v) {
            $aturan[$k] = array_values(array_filter(
                $v,
                fn ($r) => ! str_starts_with($r, 'required') && $r !== 'boolean'
            ));
        }

        return $aturan;
    }

    private function muatObjekPivot(string $model, $id, ?string $label)
    {
        return $label && str_contains($label, '.')
            ? $model::with(explode('.', $label)[0])->find($id)
            : $model::find($id);
    }

    private function aturanSatuField(array $res, array $f, $row): array
    {
        if (($f['type'] ?? '') === 'file') {
            $rules = ['nullable', 'file', 'max:' . ($f['max_kb'] ?? 20480)];
            if (! empty($f['mimes'])) {
                $rules[] = 'mimes:' . $f['mimes'];
            }

            return $rules;
        }

        if (Tampilan::profilOtomatis($f['auto'] ?? null) !== null) {
            return ['nullable'];
        }

        $rules = array_values(array_filter(array_map('trim', explode('|', $f['rules'] ?? 'nullable'))));

        return $row ? $this->sesuaikanUniqueUpdate($rules, $res, $f, $row) : $rules;
    }

    private function sesuaikanUniqueUpdate(array $rules, array $res, array $f, $row): array
    {
        $pk = (new ($res['model']))->getKeyName();

        return array_map(function ($r) use ($f, $row, $pk) {
            if (! str_starts_with($r, 'unique:')) {
                return $r;
            }
            [$tbl, $kolom] = array_pad(explode(',', substr($r, 7), 2), 2, null);

            return "unique:{$tbl}," . ($kolom ?? $f['name']) . ",{$row->{$pk}},{$pk}";
        }, $rules);
    }
}
