<?php

namespace Tests\Browser;

use App\Models\Pengguna;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi16ForumDiskusiBrowserTest extends DuskTestCase
{
    public function test_siswa_dapat_membuat_topik_dan_mengirim_balasan_forum(): void
    {
        $siswa = Siswa::with('pengguna')->firstOrFail();
        $akunSiswa = Pengguna::findOrFail($siswa->id_pengguna);

        $penanda = 'DuskPBI16-' . time();
        $judulTopik = "Diskusi Uji {$penanda}";
        $isiTopik = "Isi pertanyaan forum diskusi {$penanda}";
        $isiBalasan = "Balasan uji forum {$penanda}";
        $idTopikDibuat = null;

        try {
            $this->browse(function (Browser $browser) use ($akunSiswa, $judulTopik, $isiTopik, $isiBalasan, &$idTopikDibuat) {
                $browser->loginAs($akunSiswa)
                    ->visit('/forum-diskusi')
                    ->waitForText('Forum Diskusi', 10);

                $browser->script("
                    const el = Array.from(document.querySelectorAll('a, button, summary, label'))
                        .find(n => (n.textContent || '').toLowerCase().replace(/\\s+/g, ' ').includes('tambah topik'));
                    if (el) el.click();
                    const inp = document.querySelector('input[name=\"judul\"]');
                    if (inp) {
                        let cur = inp;
                        while (cur && cur !== document.body) {
                            cur.removeAttribute('hidden');
                            if (getComputedStyle(cur).display === 'none') cur.style.display = 'block';
                            cur = cur.parentElement;
                        }
                        inp.scrollIntoView();
                    }
                ");

                $browser->waitFor('input[name="judul"]', 10)
                    ->type('input[name="judul"]', $judulTopik)
                    ->type('textarea[name="isi"]', $isiTopik);

                $browser->script("
                    const form = document.querySelector('input[name=\"judul\"]').closest('form');
                    form.querySelector('button[type=\"submit\"]').click();
                ");

                $browser->waitForText($judulTopik, 10)
                    ->assertSee($judulTopik);

                $topik = DB::table('topik_diskusi')->where('judul', $judulTopik)->first();
                $this->assertNotNull($topik);
                $kolomId = property_exists($topik, 'id_topik') ? 'id_topik' : (property_exists($topik, 'id_topik_diskusi') ? 'id_topik_diskusi' : 'id'); $idTopikDibuat = $topik->{$kolomId};

                $browser->visit("/forum-diskusi/{$idTopikDibuat}")
                    ->waitFor('form[action$="/balasan"] textarea[name="isi"]', 10)
                    ->type('form[action$="/balasan"] textarea[name="isi"]', $isiBalasan)
                    ->click('form[action$="/balasan"] button[type="submit"]')
                    ->waitForText($isiBalasan, 10)
                    ->assertSee($isiBalasan);
            });

            $this->assertDatabaseHas('topik_diskusi', ['judul' => $judulTopik]);
        } finally {
            if ($idTopikDibuat) {
                try {
                    DB::table('balasan_diskusi')->where('id_topik', $idTopikDibuat)->delete();
                } catch (\Throwable) {
                }
                DB::table('topik_diskusi')->where('judul', $judulTopik)->delete();
            }
        }
    }
}