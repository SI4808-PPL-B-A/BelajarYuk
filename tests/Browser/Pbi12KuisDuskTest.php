<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi12KuisDuskTest extends DuskTestCase
{
    protected function tearDown(): void
    {
        static::closeAll();
        parent::tearDown();
    }

    public function test_pengajar_dapat_membuka_halaman_pbi12_dan_melihat_statistik_kuis(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->waitFor('#email', 10)
                ->type('#email', 'pengajar@belajaryuk.com')
                ->type('#password', 'password')
                ->click('button.tombol-utama')
                ->waitForLocation('/pengajar/dashboard', 10)
                ->visit('/kuis')
                ->waitForText('PBI-12 Kuis dan Ujian', 10)
                ->assertSee('Total Kuis')
                ->assertSee('+ Buat Kuis');
        });
    }

    public function test_siswa_dapat_membuka_halaman_pbi12_tanpa_tombol_buat_kuis(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->waitFor('#email', 10)
                ->type('#email', 'siswa@belajaryuk.com')
                ->type('#password', 'password')
                ->click('button.tombol-utama')
                ->waitForLocation('/siswa/dashboard', 10)
                ->visit('/kuis')
                ->waitForText('PBI-12 Kuis dan Ujian', 10)
                ->assertSee('Sudah Dikerjakan')
                ->assertDontSee('+ Buat Kuis');
        });
    }
}
