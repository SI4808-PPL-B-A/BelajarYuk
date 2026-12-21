<?php

namespace App\Services;

use App\Models\Bab;
use App\Models\BankSoal;
use App\Models\KunciJawaban;
use App\Models\Soal;
use App\Models\Topik;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BankSoalService
{
    public function mapelBankTerkunci(BankSoal $bankSoal): bool
    {
        $adaArsip = Soal::where('id_bank_soal', $bankSoal->id_bank_soal)
            ->where('status', 'arsip')
            ->exists();

        if ($adaArsip) {
            return true;
        }

        $idSoalList = Soal::where('id_bank_soal', $bankSoal->id_bank_soal)->pluck('id_soal')->all();

        return ! empty($this->idSoalYangDipakaiKuis($idSoalList));
    }

    public function sinkronkanMapelSoalAktif(BankSoal $bankSoal, int $idMapelBaru): void
    {
        $idBabBaru = Bab::where('id_mapel', $idMapelBaru)->select('id_bab');
        $idTopikBaru = Topik::whereIn('id_bab', $idBabBaru)->select('id_topik');

        $soalAktif = Soal::where('id_bank_soal', $bankSoal->id_bank_soal)->where('status', 'aktif');
        $soalAktif->update(['id_mapel' => $idMapelBaru]);

        $topikLama = Soal::where('id_bank_soal', $bankSoal->id_bank_soal)->where('status', 'aktif');
        $topikLama->whereNotNull('id_topik');
        $topikLama->whereNotIn('id_topik', $idTopikBaru)->update(['id_topik' => null]);
    }

    public function simpanSoalBaruBesertaKunci(BankSoal $bankSoal, array $data, int $versi = 1): Soal
    {
        $soal = $this->simpanRekamanSoalBaru($bankSoal, $data, $versi);
        $this->simpanKunciJawaban($soal, $data);

        return $soal;
    }

    public function prosesPerubahanSoal(BankSoal $bankSoal, Soal $soal, array $data, bool $sudahDipakaiKuis): void
    {
        if ($sudahDipakaiKuis) {
            $soal->update(['status' => 'arsip']);
            $this->simpanSoalBaruBesertaKunci($bankSoal, $data, ((int) $soal->versi) + 1);

            return;
        }

        $this->isiAtributSoal($soal, $bankSoal, $data);
        $soal->save();

        KunciJawaban::where('id_soal', $soal->id_soal)->delete();
        $this->simpanKunciJawaban($soal, $data);
    }

    public function hapusBankSoal(BankSoal $bankSoal): bool
    {
        $idSoalList = Soal::where('id_bank_soal', $bankSoal->id_bank_soal)->pluck('id_soal')->all();
        if (! empty($this->idSoalYangDipakaiKuis($idSoalList))) {
            return false;
        }

        DB::transaction(function () use ($bankSoal, $idSoalList) {
            if (! empty($idSoalList)) {
                KunciJawaban::whereIn('id_soal', $idSoalList)->delete();
                Soal::whereIn('id_soal', $idSoalList)->delete();
            }
            $bankSoal->delete();
        });

        return true;
    }

    public function sudahDipakaiKuis(int $idSoal): bool
    {
        if (! Schema::hasTable('kuis_soal')) {
            return false;
        }

        return DB::table('kuis_soal')->where('id_soal', $idSoal)->exists();
    }

    public function idSoalYangDipakaiKuis(array $idSoalList): array
    {
        if (empty($idSoalList) || ! Schema::hasTable('kuis_soal')) {
            return [];
        }

        $baris = DB::table('kuis_soal')
            ->whereIn('id_soal', $idSoalList)
            ->pluck('id_soal')
            ->all();

        return array_values(array_unique(array_map('intval', $baris)));
    }

    public function daftarMapel(): Collection
    {
        if (Schema::hasTable('mata_pelajaran')) {
            $baris = DB::table('mata_pelajaran')
                ->select('id_mapel', 'nama')
                ->orderBy('nama')
                ->get();

            if ($baris->isNotEmpty()) {
                return $baris;
            }
        }

        return collect([
            (object) ['id_mapel' => 1, 'nama' => 'Mata Pelajaran Umum'],
        ]);
    }

    public function daftarJenjang(): Collection
    {
        $bawaan = ['SD', 'SMP', 'SMA'];

        if (Schema::hasTable('jenjang_pendidikan')) {
            $dariDb = DB::table('jenjang_pendidikan')
                ->orderBy('urutan')
                ->pluck('nama')
                ->all();

            return collect(array_values(array_unique(array_filter(array_merge($dariDb, $bawaan)))));
        }

        return collect($bawaan);
    }

    private function simpanRekamanSoalBaru(BankSoal $bankSoal, array $data, int $versi): Soal
    {
        $soal = new Soal();
        $soal->id_bank_soal = $bankSoal->id_bank_soal;
        $this->isiAtributSoal($soal, $bankSoal, $data);
        $soal->versi = $versi;
        $soal->status = 'aktif';
        $soal->save();

        return $soal;
    }

    private function isiAtributSoal(Soal $soal, BankSoal $bankSoal, array $data): void
    {
        $soal->id_mapel = $bankSoal->id_mapel;
        $soal->id_topik = $data['id_topik'] ?? null;
        $soal->tipe = $data['tipe'];
        $soal->pernyataan = $data['pernyataan'];
        $soal->opsi_a = $data['opsi_a'];
        $soal->opsi_b = $data['opsi_b'];
        $soal->opsi_c = $data['opsi_c'];
        $soal->opsi_d = $data['opsi_d'];
        $soal->bobot = (int) $data['bobot'];
    }

    private function simpanKunciJawaban(Soal $soal, array $data): void
    {
        KunciJawaban::create([
            'id_soal' => $soal->id_soal,
            'jawaban_benar' => $data['jawaban_benar'],
            'pembahasan' => $data['pembahasan'],
        ]);
    }
}
