<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi10TugasDuskTest extends DuskTestCase
{
    protected function tearDown(): void
    {
        static::closeAll();
        parent::tearDown();
    }

    public function test_pengajar_dapat_membuat_menutup_dan_menghapus_tugas_pbi10(): void
    {
        $judulUnik = 'Tugas Dusk PBI-10 ' . time();
        $tenggat = now()->addDays(3)->format('Y-m-d\TH:i');

        $this->browse(function (Browser $browser) use ($judulUnik, $tenggat) {
            $browser->visit('/login')
                ->waitFor('#email', 10)
                ->type('#email', 'pengajar@belajaryuk.com')
                ->type('#password', 'password')
                ->click('button.tombol-utama')
                ->waitForLocation('/attendance', 10)
                ->visit('/pengajar/dashboard')
                ->waitForText('Kelola Tugas', 10)
                ->assertSee('Kelola Tugas')
                ->script("const btn = Array.from(document.querySelectorAll('button')).find(b => b.textContent.trim().includes('+ Buat Tugas')); btn.scrollIntoView({ block: 'center' }); btn.click();");

            $browser->waitFor('#modalCreate.active', 10)
                ->select('#create_kelas', '8A')
                ->select('#create_metode', 'ketikan');

            $judulJson = json_encode($judulUnik);
            $browser->script("
                const setVal = (id, val) => {
                    const el = document.getElementById(id);
                    el.value = val;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                };
                setVal('create_judul', {$judulJson});
                setVal('create_deskripsi', 'Instruksi uji otomatis Dusk PBI-10');
                setVal('create_batas_waktu', '{$tenggat}');
                document.querySelector('#modalCreate button[type=\"submit\"]').scrollIntoView({ block: 'center' });
            ");

            $browser->assertInputValue('#create_judul', $judulUnik);

            $validCheck = $browser->script("
                const f = document.querySelector('#modalCreate form');
                return {
                    valid: f.checkValidity(),
                    invalid: Array.from(f.querySelectorAll(':invalid')).map(e => e.id + ':' + e.validationMessage)
                };
            ")[0];
            $this->assertTrue($validCheck['valid'], 'Form modalCreate tidak valid: ' . json_encode($validCheck['invalid']));

            $browser->script("document.querySelector('#modalCreate form').requestSubmit();");

            $browser->waitForText('berhasil dibuat', 10)
                ->assertSee($judulUnik);

            $browser->script("
                const cari = document.getElementById('cariTugasPengajar');
                cari.value = {$judulJson};
                cari.dispatchEvent(new Event('input', { bubbles: true }));
            ");
            $browser->pause(300)
                ->script("
                    const rows = Array.from(document.querySelectorAll('.pbi-table tbody tr'));
                    const row = rows.find(r => r.textContent.includes({$judulJson}));
                    if (!row) throw new Error('Baris tugas tidak ditemukan');
                    row.querySelector('form[action$=\"/status\"] button[type=\"submit\"]').click();
                ");

            $browser->waitForText('berhasil ditutup', 10);

            $browser->script("
                const cari = document.getElementById('cariTugasPengajar');
                cari.value = {$judulJson};
                cari.dispatchEvent(new Event('input', { bubbles: true }));
            ");
            $browser->pause(300)
                ->script("
                    window.confirm = () => true;
                    const rows = Array.from(document.querySelectorAll('.pbi-table tbody tr'));
                    const row = rows.find(r => r.textContent.includes({$judulJson}));
                    if (!row) throw new Error('Baris tugas tidak ditemukan');
                    row.querySelector('button.action-delete').click();
                ");

            $browser->waitForText('berhasil dihapus permanen', 10)
                ->assertDontSeeIn('.pbi-table', $judulUnik);
        });
    }

    public function test_siswa_dapat_melihat_daftar_tugas_pbi10_tanpa_tombol_buat_tugas(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->waitFor('#email', 10)
                ->type('#email', 'siswa@belajaryuk.com')
                ->type('#password', 'password')
                ->click('button.tombol-utama')
                ->waitForLocation('/siswa/dashboard', 10)
                ->assertSee('Tugas Siswa')
                ->assertDontSee('+ Buat Tugas');
        });
    }
}
