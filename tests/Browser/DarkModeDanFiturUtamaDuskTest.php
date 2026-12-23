<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DarkModeDanFiturUtamaDuskTest extends DuskTestCase
{
    protected function tearDown(): void
    {
        static::closeAll();
        parent::tearDown();
    }

    public function test_dark_mode_switch_berfungsi_dan_persisten_lintas_halaman(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->waitFor('#email', 10)
                ->type('#email', 'siswa@belajaryuk.com')
                ->type('#password', 'password')
                ->click('button.tombol-utama')
                ->waitForLocation('/siswa/dashboard', 10)
                ->assertPresent('#btn-toggle-tema')
                ->assertPresent('.lonceng');

            $sebelum = $browser->script("
                const btn = document.getElementById('btn-toggle-tema');
                const bell = document.querySelector('.lonceng');
                return {
                    tema: document.documentElement.getAttribute('data-theme'),
                    btnLeft: btn.getBoundingClientRect().left,
                    bellLeft: bell.getBoundingClientRect().left
                };
            ")[0];
            $this->assertNull($sebelum['tema']);
            $this->assertLessThan($sebelum['bellLeft'], $sebelum['btnLeft'], 'Tombol dark mode harus berada di sebelah kiri ikon notifikasi.');

            $browser->script("document.getElementById('btn-toggle-tema').click();");
            $browser->waitUsing(5, 100, fn () => ($browser->script("return document.documentElement.getAttribute('data-theme');")[0]) === 'dark');

            $storedDark = $browser->script("return localStorage.getItem('belajaryuk_theme');")[0];
            $this->assertSame('dark', $storedDark);

            $browser->visit('/kuis')
                ->waitForText('Kuis dan Ujian', 10);

            $cekKuis = $browser->script("
                const theme = document.documentElement.getAttribute('data-theme');
                const bodyBg = getComputedStyle(document.body).backgroundColor;
                const kpi = document.querySelector('.nb-kpi');
                const td = document.querySelector('table.nb-table td');
                const calBtn = document.querySelector('.calendar-nav-btn');
                const calTitle = document.querySelector('.calendar-month-year');
                const cta = document.querySelector('.nb-btn-black, .tombol-utama, .btn-brutal');
                return {
                    theme,
                    bodyBg,
                    kpiBg: kpi ? getComputedStyle(kpi).backgroundColor : null,
                    tdBg: td ? getComputedStyle(td).backgroundColor : null,
                    tdColor: td ? getComputedStyle(td).color : null,
                    calBtnBg: calBtn ? getComputedStyle(calBtn).backgroundColor : null,
                    calTitleColor: calTitle ? getComputedStyle(calTitle).color : null,
                    ctaBg: cta ? getComputedStyle(cta).backgroundColor : null,
                    ctaColor: cta ? getComputedStyle(cta).color : null
                };
            ")[0];
            $this->assertSame('dark', $cekKuis['theme']);
            $this->assertSame('rgb(9, 9, 11)', $cekKuis['bodyBg']);
            $this->assertNotSame('rgb(255, 255, 255)', $cekKuis['kpiBg'], 'Kartu KPI tidak boleh putih di dark mode.');
            if ($cekKuis['tdBg'] !== null) {
                $this->assertNotSame('rgb(255, 255, 255)', $cekKuis['tdBg'], 'Sel tabel kuis tidak boleh putih di dark mode.');
                $this->assertNotSame($cekKuis['tdBg'], $cekKuis['tdColor'], 'Teks dan background sel tabel tidak boleh sama.');
            }
            $this->assertNotSame('rgb(255, 255, 255)', $cekKuis['calBtnBg'], 'Tombol navigasi kalender tidak boleh putih di dark mode.');
            $this->assertSame('rgb(250, 250, 250)', $cekKuis['calTitleColor'], 'Judul bulan kalender harus terang di dark mode.');
            if ($cekKuis['ctaBg'] !== null) {
                $this->assertNotSame($cekKuis['ctaBg'], $cekKuis['ctaColor'], 'Warna teks dan background tombol CTA tidak boleh sama di dark mode.');
            }

            $browser->visit('/pengumpulan')
                ->waitForText('Pengumpulan Jawaban', 10);

            $cekPengumpulan = $browser->script("
                const td = document.querySelector('table.nb-table td');
                return {
                    theme: document.documentElement.getAttribute('data-theme'),
                    tdBg: td ? getComputedStyle(td).backgroundColor : null,
                    tdColor: td ? getComputedStyle(td).color : null
                };
            ")[0];
            $this->assertSame('dark', $cekPengumpulan['theme']);
            if ($cekPengumpulan['tdBg'] !== null) {
                $this->assertNotSame('rgb(255, 255, 255)', $cekPengumpulan['tdBg'], 'Sel tabel pengumpulan tidak boleh putih di dark mode.');
                $this->assertNotSame($cekPengumpulan['tdBg'], $cekPengumpulan['tdColor']);
            }

            $browser->script("window.scrollTo(0, 0); document.getElementById('btn-toggle-tema').click();");
            $browser->waitUsing(5, 100, fn () => ($browser->script("return document.documentElement.getAttribute('data-theme');")[0]) === null);
            $this->assertSame('light', $browser->script("return localStorage.getItem('belajaryuk_theme');")[0]);
        });
    }

    public function test_seluruh_halaman_utama_siswa_terbuka_tanpa_error_dan_label_internal(): void
    {
        $ruteSiswa = [
            '/beranda',
            '/siswa/dashboard',
            '/pengumpulan',
            '/kuis',
            '/materi',
            '/forum',
            '/siswa/pengumuman',
            '/percakapan',
            '/bimbingan',
        ];

        $this->browse(function (Browser $browser) use ($ruteSiswa) {
            $browser->visit('/login')
                ->waitFor('#email', 10)
                ->type('#email', 'siswa@belajaryuk.com')
                ->type('#password', 'password')
                ->click('button.tombol-utama')
                ->waitForLocation('/siswa/dashboard', 10);

            foreach ($ruteSiswa as $rute) {
                $browser->visit($rute)
                    ->waitFor('.topbar', 15)
                    ->assertDontSee('Server Error')
                    ->assertDontSee('Whoops')
                    ->assertDontSee('PBI-');
            }
        });
    }

    public function test_seluruh_halaman_utama_pengajar_terbuka_tanpa_error(): void
    {
        $rutePengajar = [
            '/attendance',
            '/pengajar/dashboard',
            '/pengumpulan',
            '/kuis',
            '/materi',
            '/nilai',
            '/absensi/lembar',
            '/forum',
        ];

        $this->browse(function (Browser $browser) use ($rutePengajar) {
            $browser->visit('/login')
                ->waitFor('#email', 10)
                ->type('#email', 'pengajar@belajaryuk.com')
                ->type('#password', 'password')
                ->click('button.tombol-utama')
                ->waitForLocation('/attendance', 10);

            foreach ($rutePengajar as $rute) {
                $browser->visit($rute)
                    ->waitFor('.topbar, .sidebar', 15)
                    ->assertDontSee('Server Error')
                    ->assertDontSee('Whoops');
            }

            // Toggle dark mode di layout pbi (/nilai)
            $browser->visit('/nilai')
                ->waitFor('#btn-toggle-tema', 10);
            $browser->script("document.getElementById('btn-toggle-tema').click();");
            $browser->waitUsing(5, 100, fn () => ($browser->script("return document.documentElement.getAttribute('data-theme');")[0]) === 'dark');
            $browser->script("document.getElementById('btn-toggle-tema').click();");
        });
    }

    public function test_seluruh_halaman_utama_admin_terbuka_tanpa_error(): void
    {
        $ruteAdmin = [
            '/beranda',
            '/admin/pengguna',
            '/akademik',
            '/admin/pengumuman',
            '/kuis',
        ];

        $this->browse(function (Browser $browser) use ($ruteAdmin) {
            $browser->visit('/login')
                ->waitFor('#email', 10)
                ->type('#email', 'admin@belajaryuk.com')
                ->type('#password', 'password')
                ->click('button.tombol-utama')
                ->waitFor('.topbar', 15);

            foreach ($ruteAdmin as $rute) {
                $browser->visit($rute)
                    ->waitFor('.topbar, .sidebar', 15)
                    ->assertDontSee('Server Error')
                    ->assertDontSee('Whoops');
            }
        });
    }
}
