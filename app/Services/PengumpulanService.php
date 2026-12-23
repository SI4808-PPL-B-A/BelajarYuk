<?php

namespace App\Services;

use App\Models\PengumpulanTugas;
use App\Models\Siswa;
use App\Models\Tugas;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola logika domain pengumpulan jawaban tugas (PBI-11 / BA-18):
 * validasi adaptif, penyimpanan/revisi berkas, penentuan ketepatan waktu,
 * perhitungan versi, statistik, dan siswa belum mengumpulkan.
 */
class PengumpulanService
{
    private const RULE_BERKAS_OPTIONAL = ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,png,jpg,jpeg,zip'];
    private const RULE_BERKAS_REQUIRED = ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,png,jpg,jpeg,zip'];

    public function normalisasiAksi(?string $aksi): string
    {
        return in_array($aksi, ['kirim', 'draf'], true) ? $aksi : 'kirim';
    }

    public function tentukanStatusKetepatan(Tugas $tugas, ?CarbonInterface $waktu = null): string
    {
        if (! $tugas->batas_waktu) {
            return 'tepat_waktu';
        }

        $acuan = $waktu ?? now();

        return $acuan->lessThanOrEqualTo($tugas->batas_waktu) ? 'tepat_waktu' : 'terlambat';
    }

    public function versiBerikutnya(int $idTugas, int $idSiswa): int
    {
        $versiTerakhir = (int) PengumpulanTugas::where('id_tugas', $idTugas)
            ->where('id_siswa', $idSiswa)
            ->max('versi');

        return $versiTerakhir + 1;
    }

    public function hitungStatistik(Collection $pengumpulan): array
    {
        return [
            'total'       => $pengumpulan->count(),
            'tepat_waktu' => $pengumpulan->where('status', 'tepat_waktu')->count(),
            'terlambat'   => $pengumpulan->where('status', 'terlambat')->count(),
            'draf'        => $pengumpulan->where('status', 'draf')->count(),
            'dinilai'     => $pengumpulan->whereNotNull('nilai')->count(),
        ];
    }

    public function siswaBelumMengumpulkan(Tugas $tugas): Collection
    {
        if (! $tugas->id_kelas || ! Schema::hasTable('anggota_kelas')) {
            return collect();
        }

        $idSudah = PengumpulanTugas::where('id_tugas', $tugas->id_tugas)
            ->pluck('id_siswa')
            ->all();

        $idAnggota = DB::table('anggota_kelas')
            ->where('id_kelas', $tugas->id_kelas)
            ->pluck('id_siswa')
            ->all();

        $idBelum = array_values(array_diff($idAnggota, $idSudah));
        if (empty($idBelum)) {
            return collect();
        }

        return Siswa::with('pengguna')
            ->whereIn('id_siswa', $idBelum)
            ->orderBy('nis')
            ->get();
    }

    public function simpanPengumpulan(Request $request, Tugas $tugas, Siswa $siswa, string $aksi): PengumpulanTugas
    {
        $validated = $this->validasiInput($request, $tugas, $aksi === 'kirim');

        $drafLama = PengumpulanTugas::where('id_tugas', $tugas->id_tugas)
            ->where('id_siswa', $siswa->id_siswa)
            ->where('status', 'draf')
            ->latest('id_pengumpulan')
            ->first();

        $pathBerkas = $this->simpanAtauGantiBerkas($request, $drafLama?->resolvedFilePath());
        $status = $aksi === 'draf' ? 'draf' : $this->tentukanStatusKetepatan($tugas);
        $waktuKirim = $aksi === 'draf' ? null : now();

        if ($drafLama) {
            $drafLama->update([
                'isi_teks'    => $validated['isi_teks'] ?? $drafLama->isi_teks,
                'tautan'      => $validated['tautan'] ?? $drafLama->tautan,
                'path_berkas' => $pathBerkas,
                'berkas'      => $pathBerkas,
                'catatan'     => $validated['catatan'] ?? $drafLama->catatan,
                'waktu_kirim' => $waktuKirim,
                'status'      => $status,
            ]);

            return $drafLama->refresh();
        }

        return PengumpulanTugas::create([
            'id_tugas'    => $tugas->id_tugas,
            'tugas_id'    => $tugas->id_tugas,
            'id_siswa'    => $siswa->id_siswa,
            'user_id'     => $siswa->id_pengguna,
            'isi_teks'    => $validated['isi_teks'] ?? null,
            'tautan'      => $validated['tautan'] ?? null,
            'path_berkas' => $pathBerkas,
            'berkas'      => $pathBerkas,
            'catatan'     => $validated['catatan'] ?? null,
            'versi'       => $this->versiBerikutnya((int) $tugas->id_tugas, (int) $siswa->id_siswa),
            'waktu_kirim' => $waktuKirim,
            'status'      => $status,
        ]);
    }

    public function perbaruiPengumpulan(Request $request, PengumpulanTugas $pengumpulan, string $aksi): PengumpulanTugas
    {
        $tugas = $pengumpulan->tugas;
        $berkasLama = $pengumpulan->resolvedFilePath();
        $validated = $this->validasiInput($request, $tugas, $aksi === 'kirim', ! empty($berkasLama));

        $pathBerkas = $this->simpanAtauGantiBerkas($request, $berkasLama);
        $statusBaru = $aksi === 'draf' ? 'draf' : $this->tentukanStatusKetepatan($tugas);
        $versiBaru = $pengumpulan->isFinal() ? ($pengumpulan->versi + 1) : $pengumpulan->versi;

        $pengumpulan->update([
            'isi_teks'    => $validated['isi_teks'] ?? $pengumpulan->isi_teks,
            'tautan'      => $validated['tautan'] ?? $pengumpulan->tautan,
            'path_berkas' => $pathBerkas,
            'berkas'      => $pathBerkas,
            'catatan'     => $validated['catatan'] ?? $pengumpulan->catatan,
            'versi'       => $versiBaru,
            'waktu_kirim' => $aksi === 'draf' ? null : now(),
            'status'      => $statusBaru,
        ]);

        return $pengumpulan->refresh();
    }

    public function hapusBerkasJikaAda(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function simpanAtauGantiBerkas(Request $request, ?string $pathLama): ?string
    {
        if (! $request->hasFile('berkas')) {
            return $pathLama;
        }

        $this->hapusBerkasJikaAda($pathLama);

        return $request->file('berkas')->store('pengumpulan_tugas', 'public');
    }

    private function validasiInput(Request $request, Tugas $tugas, bool $wajibFinal, bool $sudahAdaBerkas = false): array
    {
        $metode = $tugas->metode_pengumpulan ?: 'berkas';
        $rules = [
            'catatan'  => ['nullable', 'string', 'max:1000'],
            'berkas'   => self::RULE_BERKAS_OPTIONAL,
            'tautan'   => ['nullable', 'url', 'max:500'],
            'isi_teks' => ['nullable', 'string'],
        ];

        if ($wajibFinal) {
            if ($metode === 'berkas' && ! $sudahAdaBerkas) {
                $rules['berkas'] = self::RULE_BERKAS_REQUIRED;
            } elseif ($metode === 'tautan') {
                $rules['tautan'] = ['required', 'url', 'max:500'];
            } elseif ($metode === 'ketikan') {
                $rules['isi_teks'] = ['required', 'string'];
            }
        }

        $validated = $request->validate($rules, $this->pesanValidasi());

        if (! $wajibFinal && ! $this->drafMemilikiIsi($request, $validated, $sudahAdaBerkas)) {
            throw ValidationException::withMessages([
                'catatan' => 'Isi berkas, tautan, ketikan, atau catatan sebelum menyimpan draf.',
            ]);
        }

        return $validated;
    }

    private function drafMemilikiIsi(Request $request, array $validated, bool $sudahAdaBerkas): bool
    {
        return $request->hasFile('berkas')
            || $sudahAdaBerkas
            || ! empty($validated['tautan'])
            || ! empty($validated['isi_teks'])
            || ! empty($validated['catatan']);
    }

    private function pesanValidasi(): array
    {
        return [
            'berkas.required'   => 'Berkas jawaban wajib diunggah sebelum dikirim.',
            'berkas.mimes'      => 'Format berkas harus PDF, Word, Excel, PPT, Gambar, atau ZIP.',
            'berkas.max'        => 'Ukuran berkas maksimal 10MB.',
            'tautan.required'   => 'Tautan jawaban wajib diisi sebelum dikirim.',
            'tautan.url'        => 'Format tautan harus berupa URL yang valid (contoh: https://...).',
            'isi_teks.required' => 'Teks jawaban wajib diisi sebelum dikirim.',
        ];
    }
}
