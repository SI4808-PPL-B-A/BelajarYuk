<?php

namespace Tests\Browser;

use App\Models\Pengajar;
use App\Models\PermintaanBimbingan;
use App\Models\Siswa;
use App\Models\SlotBimbingan;
use App\Models\User;
use Carbon\Carbon;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi18PenjadwalanBimbinganBrowserTest extends DuskTestCase
{
    public function test_pbi18_penjadwalan_bimbingan_dan_konsultasi(): void
    {
        [$siswaUser, $pengajarUser] = $this->ambilAkunSiswaDanPengajar();

        $kode = uniqid('dusk18_');
        $topikSlot = 'Slot Dusk ' . $kode;
        $topikPermintaan = 'Permintaan Bimbingan ' . $kode;
        $catatanSiswa = 'Mohon bahas latihan soal ' . $kode;
        $catatanPengajar = 'Siap, sampai bertemu di sesi ' . $kode;
        $slotWaktu = Carbon::now()->addDays(25)->setTime(13, random_int(10, 55))->format('Y-m-d\TH:i');
        $idSlot = null;
        $idBimbingan = null;

        try {
            $this->browse(function (Browser $browser) use (
                $siswaUser,
                $pengajarUser,
                $topikSlot,
                $topikPermintaan,
                $catatanSiswa,
                $catatanPengajar,
                $slotWaktu,
                &$idSlot,
                &$idBimbingan
            ) {
                $browser->loginAs($pengajarUser)
                    ->visit(route('bimbingan.index'))
                    ->waitFor('#slot_waktu');

                $this->bukaFormTersembunyi($browser, '#slot_waktu');

                $browser->script("
                    const el = document.getElementById('slot_waktu');
                    el.value = '{$slotWaktu}';
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                ");

                $browser->type('#slot_topik', $topikSlot)
                    ->type('#slot_kuota', '2')
                    ->click('form[action$="/bimbingan/slot"] button[type="submit"]')
                    ->waitForText('Slot bimbingan berhasil dibuka.')
                    ->assertSee($topikSlot);

                $slot = SlotBimbingan::where('topik', $topikSlot)->latest('id_slot')->firstOrFail();
                $idSlot = $slot->id_slot;

                $browser->loginAs($siswaUser)
                    ->visit(route('bimbingan.index'))
                    ->waitForText($topikSlot);

                $this->bukaFormTersembunyi($browser, "#slot-form-{$idSlot}");

                $browser->type("#topik-{$idSlot}", $topikPermintaan)
                    ->type("#catatan-{$idSlot}", $catatanSiswa)
                    ->click("#slot-form-{$idSlot} button[type=\"submit\"]")
                    ->waitForText($topikPermintaan)
                    ->assertSee($topikPermintaan);

                $permintaan = PermintaanBimbingan::where('id_slot', $idSlot)
                    ->where('topik', $topikPermintaan)
                    ->latest('id_bimbingan')
                    ->firstOrFail();
                $idBimbingan = $permintaan->id_bimbingan;

                $browser->loginAs($pengajarUser)
                    ->visit(route('bimbingan.index'))
                    ->waitForText($topikPermintaan);

                $this->bukaFormTersembunyi($browser, "#balasan-{$idBimbingan}");

                $browser->type("#balasan-{$idBimbingan}", $catatanPengajar)
                    ->click("form[action$=\"/bimbingan/{$idBimbingan}/status\"] button[value=\"disetujui\"]")
                    ->waitForText($catatanPengajar)
                    ->assertSee($catatanPengajar);

                $this->assertDatabaseHas('permintaan_bimbingan', [
                    'id_bimbingan' => $idBimbingan,
                    'status' => 'disetujui',
                ]);
            });
        } finally {
            if ($idBimbingan) {
                PermintaanBimbingan::where('id_bimbingan', $idBimbingan)->delete();
            }
            if ($idSlot) {
                SlotBimbingan::where('id_slot', $idSlot)->delete();
            }
        }
    }

    private function ambilAkunSiswaDanPengajar(): array
    {
        $siswaRow = Siswa::with('pengguna')->get()->first(
            fn ($row) => $row->pengguna && User::where('email', $row->pengguna->email)->exists()
        ) ?? Siswa::with('pengguna')->firstOrFail();

        $siswaUser = User::where('email', $siswaRow->pengguna->email)->first()
            ?? User::where('role', 'siswa')->firstOrFail();

        $pengajarRow = Pengajar::with('pengguna')->get()->first(
            fn ($row) => $row->pengguna && User::where('email', $row->pengguna->email)->exists()
        ) ?? Pengajar::with('pengguna')->firstOrFail();

        $pengajarUser = User::where('email', $pengajarRow->pengguna->email)->first()
            ?? User::where('role', 'pengajar')->firstOrFail();

        return [$siswaUser, $pengajarUser];
    }

    private function bukaFormTersembunyi(Browser $browser, string $selector): void
    {
        $selectorEscaped = addslashes($selector);
        $browser->script("
            const target = document.querySelector('{$selectorEscaped}');
            if (target) {
                let el = target;
                while (el && el !== document.body) {
                    el.classList.remove('hidden', 'is-hidden');
                    if (getComputedStyle(el).display === 'none') {
                        el.style.display = 'block';
                    }
                    el = el.parentElement;
                }
                target.scrollIntoView({ block: 'center' });
            }
        ");
    }
}