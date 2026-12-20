<?php

namespace Tests\Browser;

use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\PercakapanPribadi;
use App\Models\PesanPribadi;
use App\Models\Siswa;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi17PercakapanPribadiBrowserTest extends DuskTestCase
{
    public function test_siswa_dapat_memulai_percakapan_dan_mengirim_pesan_pribadi(): void
    {
        $siswa = Siswa::with('pengguna')->firstOrFail();
        $pengajar = Pengajar::with('pengguna')->firstOrFail();
        $akunSiswa = Pengguna::findOrFail($siswa->id_pengguna);

        $ruangTerbukaSebelumnya = PercakapanPribadi::where('id_siswa', $siswa->id_siswa)
            ->where('id_pengajar', $pengajar->id_pengajar)
            ->where('status', 'terbuka')
            ->exists();

        $penanda = 'DuskPBI17-' . time();
        $pesanAwal = "Halo Pak/Bu, uji mulai percakapan {$penanda}";
        $pesanLanjutan = "Pesan lanjutan {$penanda}";
        $idPercakapanDipakai = null;

        try {
            $this->browse(function (Browser $browser) use ($akunSiswa, $pengajar, $pesanAwal, $pesanLanjutan) {
                $browser->loginAs($akunSiswa)
                    ->visit('/percakapan/baru')
                    ->waitFor('form[action$="/percakapan"]', 10)
                    ->select('#id_pengajar', (string) $pengajar->id_pengajar)
                    ->type('form[action$="/percakapan"] textarea', $pesanAwal)
                    ->click('form[action$="/percakapan"] button[type="submit"]')
                    ->waitFor('#formSendMsg', 10)
                    ->assertSee($pesanAwal)
                    ->type('#formSendMsg textarea[name="isi"]', $pesanLanjutan)
                    ->click('#formSendMsg button[type="submit"]')
                    ->waitForText($pesanLanjutan, 10)
                    ->assertSee($pesanLanjutan);
            });

            $pesanTersimpan = PesanPribadi::where('isi', $pesanAwal)->first();
            $this->assertNotNull($pesanTersimpan);
            $idPercakapanDipakai = $pesanTersimpan->id_percakapan;

            $this->assertDatabaseHas('pesan_pribadi', [
                'id_percakapan' => $idPercakapanDipakai,
                'isi' => $pesanLanjutan,
            ]);
        } finally {
            PesanPribadi::whereIn('isi', [$pesanAwal, $pesanLanjutan])->delete();
            if ($idPercakapanDipakai && ! $ruangTerbukaSebelumnya) {
                PercakapanPribadi::where('id_percakapan', $idPercakapanDipakai)->delete();
            }
        }
    }
}