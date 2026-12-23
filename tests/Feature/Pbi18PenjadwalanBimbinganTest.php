<?php

namespace Tests\Feature;

use App\Models\Pengajar;
use App\Models\Pengguna;
use App\Models\PermintaanBimbingan;
use App\Models\Siswa;
use App\Models\SlotBimbingan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Pbi18PenjadwalanBimbinganTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function buatPenggunaDanSiswaTambahan(string $email): Siswa
    {
        $contohSiswa = Siswa::with('pengguna')->firstOrFail();
        $contohPengguna = $contohSiswa->pengguna;

        $penggunaBaru = $contohPengguna->replicate();
        $penggunaBaru->nama = 'Siswa Uji ' . substr(md5($email), 0, 5);
        $penggunaBaru->email = $email;
        $penggunaBaru->save();

        $siswaBaru = $contohSiswa->replicate();
        $siswaBaru->id_pengguna = $penggunaBaru->id_pengguna;
        if (isset($siswaBaru->nis)) {
            $siswaBaru->nis = '99' . random_int(100000, 999999);
        }
        $siswaBaru->save();

        return $siswaBaru->fresh('pengguna');
    }

    private function buatPenggunaDanPengajarTambahan(string $email): Pengajar
    {
        $contohPengajar = Pengajar::with('pengguna')->firstOrFail();
        $contohPengguna = $contohPengajar->pengguna;

        $penggunaBaru = $contohPengguna->replicate();
        $penggunaBaru->nama = 'Pengajar Uji ' . substr(md5($email), 0, 5);
        $penggunaBaru->email = $email;
        $penggunaBaru->save();

        $pengajarBaru = $contohPengajar->replicate();
        $pengajarBaru->id_pengguna = $penggunaBaru->id_pengguna;
        if (isset($pengajarBaru->nidn)) {
            $pengajarBaru->nidn = '88' . random_int(1000000000, 9999999999);
        }
        $pengajarBaru->save();

        return $pengajarBaru->fresh('pengguna');
    }

    public function test_pengajar_dapat_membuka_slot_bimbingan_baru(): void
    {
        $pengajar = Pengajar::with('pengguna')->firstOrFail();

        $res = $this->actingAs($pengajar->pengguna)
            ->post(route('bimbingan.slot.store'), [
                'slot_waktu' => now()->addDays(2)->setTime(10, 0)->format('Y-m-d H:i:s'),
                'topik' => 'Konsultasi Persiapan Ujian',
                'kuota' => 2,
            ]);

        $res->assertRedirect(route('bimbingan.index'));
        $this->assertDatabaseHas('slot_bimbingan', [
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Konsultasi Persiapan Ujian',
            'kuota' => 2,
            'status' => 'terbuka',
        ]);
    }

    public function test_siswa_tidak_dapat_membuka_slot_bimbingan(): void
    {
        $siswa = Siswa::with('pengguna')->firstOrFail();

        $this->actingAs($siswa->pengguna)
            ->post(route('bimbingan.slot.store'), [
                'slot_waktu' => now()->addDays(3)->setTime(9, 0)->format('Y-m-d H:i:s'),
                'topik' => 'Slot Ilegal',
                'kuota' => 1,
            ])
            ->assertForbidden();
    }

    public function test_siswa_dapat_mengajukan_bimbingan_pada_slot_tersedia_dan_sistem_menyimpan_permintaan(): void
    {
        $pengajar = Pengajar::with('pengguna')->firstOrFail();
        $siswa = Siswa::with('pengguna')->firstOrFail();

        $slot = SlotBimbingan::create([
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Konsultasi Fisika',
            'slot_waktu' => now()->addDays(4)->setTime(13, 0)->format('Y-m-d H:i:s'),
            'kuota' => 1,
            'status' => 'terbuka',
            'dibuat_pada' => now(),
        ]);

        $res = $this->actingAs($siswa->pengguna)
            ->post(route('bimbingan.store'), [
                'id_slot' => $slot->id_slot,
                'topik' => 'Bahas Soal Kinematika',
                'catatan_siswa' => 'Kesulitan di nomor 4',
            ]);

        $res->assertRedirect(route('bimbingan.index'));
        $this->assertDatabaseHas('permintaan_bimbingan', [
            'id_slot' => $slot->id_slot,
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Bahas Soal Kinematika',
            'status' => 'menunggu',
        ]);
        $this->assertSame('penuh', $slot->fresh()->status);
    }

    public function test_sistem_mencegah_pemesanan_pada_slot_yang_sudah_terisi(): void
    {
        $pengajar = Pengajar::with('pengguna')->firstOrFail();
        $siswa1 = Siswa::with('pengguna')->firstOrFail();
        $siswa2 = $this->buatPenggunaDanSiswaTambahan('siswa2.bimbingan@test.local');

        $slot = SlotBimbingan::create([
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Slot Kuota 1',
            'slot_waktu' => now()->addDays(5)->setTime(14, 0)->format('Y-m-d H:i:s'),
            'kuota' => 1,
            'status' => 'terbuka',
            'dibuat_pada' => now(),
        ]);

        $this->actingAs($siswa1->pengguna)
            ->post(route('bimbingan.store'), [
                'id_slot' => $slot->id_slot,
                'topik' => 'Booking Pertama',
            ])
            ->assertRedirect(route('bimbingan.index'));

        $this->actingAs($siswa2->pengguna)
            ->post(route('bimbingan.store'), [
                'id_slot' => $slot->id_slot,
                'topik' => 'Booking Kedua Harus Ditolak',
            ])
            ->assertSessionHasErrors('id_slot');

        $this->assertDatabaseMissing('permintaan_bimbingan', [
            'id_slot' => $slot->id_slot,
            'id_siswa' => $siswa2->id_siswa,
        ]);
    }

    public function test_pengajar_dapat_menerima_permintaan_dan_siswa_dapat_melihat_statusnya(): void
    {
        $pengajar = Pengajar::with('pengguna')->firstOrFail();
        $siswa = Siswa::with('pengguna')->firstOrFail();

        $slot = SlotBimbingan::create([
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Konsultasi Kimia',
            'slot_waktu' => now()->addDays(6)->setTime(10, 0)->format('Y-m-d H:i:s'),
            'kuota' => 1,
            'status' => 'penuh',
            'dibuat_pada' => now(),
        ]);

        $permintaan = PermintaanBimbingan::create([
            'id_slot' => $slot->id_slot,
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Stoikiometri',
            'slot_waktu' => $slot->slot_waktu,
            'status' => 'menunggu',
        ]);

        $this->actingAs($pengajar->pengguna)
            ->patch(route('bimbingan.status', $permintaan), [
                'status' => 'disetujui',
                'catatan_pengajar' => 'Siapkan buku latihan ya.',
            ])
            ->assertRedirect(route('bimbingan.index'));

        $this->assertDatabaseHas('permintaan_bimbingan', [
            'id_bimbingan' => $permintaan->id_bimbingan,
            'status' => 'disetujui',
            'catatan_pengajar' => 'Siapkan buku latihan ya.',
        ]);

        $this->actingAs($siswa->pengguna)
            ->get(route('bimbingan.index'))
            ->assertOk()
            ->assertSee('Stoikiometri')
            ->assertSee('disetujui')
            ->assertSee('Siapkan buku latihan ya.');
    }

    public function test_pengajar_menolak_permintaan_membuka_kembali_slot_yang_penuh(): void
    {
        $pengajar = Pengajar::with('pengguna')->firstOrFail();
        $siswa = Siswa::with('pengguna')->firstOrFail();

        $slot = SlotBimbingan::create([
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Konsultasi Biologi',
            'slot_waktu' => now()->addDays(7)->setTime(11, 0)->format('Y-m-d H:i:s'),
            'kuota' => 1,
            'status' => 'penuh',
            'dibuat_pada' => now(),
        ]);

        $permintaan = PermintaanBimbingan::create([
            'id_slot' => $slot->id_slot,
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Genetika',
            'slot_waktu' => $slot->slot_waktu,
            'status' => 'menunggu',
        ]);

        $this->actingAs($pengajar->pengguna)
            ->patch(route('bimbingan.status', $permintaan), [
                'status' => 'ditolak',
                'catatan_pengajar' => 'Jadwal bentrok rapat.',
            ])
            ->assertRedirect(route('bimbingan.index'));

        $this->assertSame('ditolak', $permintaan->fresh()->status);
        $this->assertSame('terbuka', $slot->fresh()->status);
    }

    public function test_pengajar_lain_tidak_dapat_memproses_permintaan_bimbingan_milik_pengajar_lain(): void
    {
        $pengajar1 = Pengajar::with('pengguna')->firstOrFail();
        $pengajar2 = $this->buatPenggunaDanPengajarTambahan('pengajar2.bimbingan@test.local');
        $siswa = Siswa::with('pengguna')->firstOrFail();

        $permintaan = PermintaanBimbingan::create([
            'id_slot' => null,
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar1->id_pengajar,
            'topik' => 'Konsultasi Privat',
            'slot_waktu' => now()->addDays(8)->setTime(15, 0)->format('Y-m-d H:i:s'),
            'status' => 'menunggu',
        ]);

        $this->actingAs($pengajar2->pengguna)
            ->patch(route('bimbingan.status', $permintaan), [
                'status' => 'disetujui',
            ])
            ->assertForbidden();
    }

    public function test_siswa_dapat_membatalkan_permintaan_menunggu_dan_slot_terbuka_kembali(): void
    {
        $pengajar = Pengajar::with('pengguna')->firstOrFail();
        $siswa = Siswa::with('pengguna')->firstOrFail();

        $slot = SlotBimbingan::create([
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Konsultasi Bahasa Inggris',
            'slot_waktu' => now()->addDays(9)->setTime(16, 0)->format('Y-m-d H:i:s'),
            'kuota' => 1,
            'status' => 'penuh',
            'dibuat_pada' => now(),
        ]);

        $permintaan = PermintaanBimbingan::create([
            'id_slot' => $slot->id_slot,
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Grammar Practice',
            'slot_waktu' => $slot->slot_waktu,
            'status' => 'menunggu',
        ]);

        $this->actingAs($siswa->pengguna)
            ->patch(route('bimbingan.status', $permintaan), [
                'status' => 'dibatalkan',
            ])
            ->assertRedirect(route('bimbingan.index'));

        $this->assertSame('dibatalkan', $permintaan->fresh()->status);
        $this->assertSame('terbuka', $slot->fresh()->status);
    }

    public function test_siswa_dapat_mengubah_topik_dan_catatan_permintaan_menunggu(): void
    {
        $siswaUser = \App\Models\Pengguna::where('email', 'siswa@belajaryuk.com')->firstOrFail();
        $pengajar = \App\Models\Pengajar::firstOrFail();
        $siswa = \App\Models\Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();

        $slot = \App\Models\SlotBimbingan::create([
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Konsultasi Awal',
            'slot_waktu' => now()->addDays(4)->setTime(10, 0, 0),
            'kuota' => 2,
            'status' => 'terbuka',
            'dibuat_pada' => now(),
        ]);

        $bimbingan = \App\Models\PermintaanBimbingan::create([
            'id_slot' => $slot->id_slot,
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Topik Lama',
            'slot_waktu' => $slot->slot_waktu,
            'status' => 'menunggu',
            'catatan_siswa' => 'Catatan awal',
        ]);

        $this->actingAs($siswaUser)
            ->put(route('bimbingan.update', $bimbingan), [
                'topik' => 'Topik Baru Setelah Revisi',
                'catatan_siswa' => 'Catatan sudah diperjelas',
            ])
            ->assertRedirect(route('bimbingan.index'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('permintaan_bimbingan', [
            'id_bimbingan' => $bimbingan->id_bimbingan,
            'topik' => 'Topik Baru Setelah Revisi',
            'catatan_siswa' => 'Catatan sudah diperjelas',
        ]);
    }

    public function test_siswa_tidak_dapat_mengubah_permintaan_yang_sudah_disetujui(): void
    {
        $siswaUser = \App\Models\Pengguna::where('email', 'siswa@belajaryuk.com')->firstOrFail();
        $pengajar = \App\Models\Pengajar::firstOrFail();
        $siswa = \App\Models\Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();

        $slot = \App\Models\SlotBimbingan::create([
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Konsultasi Terkunci',
            'slot_waktu' => now()->addDays(5)->setTime(11, 0, 0),
            'kuota' => 2,
            'status' => 'terbuka',
            'dibuat_pada' => now(),
        ]);

        $bimbingan = \App\Models\PermintaanBimbingan::create([
            'id_slot' => $slot->id_slot,
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Topik Terkunci',
            'slot_waktu' => $slot->slot_waktu,
            'status' => 'disetujui',
            'catatan_siswa' => 'Awal',
        ]);

        $this->actingAs($siswaUser)
            ->put(route('bimbingan.update', $bimbingan), [
                'topik' => 'Coba Ubah Paksa',
                'catatan_siswa' => 'Harusnya ditolak',
            ])
            ->assertSessionHasErrors('bimbingan');

        $this->assertDatabaseHas('permintaan_bimbingan', [
            'id_bimbingan' => $bimbingan->id_bimbingan,
            'topik' => 'Topik Terkunci',
        ]);
    }

    public function test_pengajar_tidak_dapat_membuka_slot_di_waktu_masa_lalu(): void
    {
        $pengajarUser = \App\Models\Pengguna::where('email', 'pengajar@belajaryuk.com')->firstOrFail();

        $this->actingAs($pengajarUser)
            ->post(route('bimbingan.slot.store'), [
                'slot_waktu' => now()->subDay()->format('Y-m-d\TH:i'),
                'topik' => 'Slot Masa Lalu',
                'kuota' => 1,
            ])
            ->assertSessionHasErrors('slot_waktu');
    }

    public function test_filter_pengajar_pada_siswa_memfilter_slot_dan_permintaan(): void
    {
        $siswaUser = \App\Models\Pengguna::where('email', 'siswa@belajaryuk.com')->firstOrFail();
        $siswa = \App\Models\Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();

        $daftarPengajar = \App\Models\Pengajar::orderBy('id_pengajar')->take(2)->get();
        $this->assertGreaterThanOrEqual(2, $daftarPengajar->count());

        $pengajarA = $daftarPengajar->get(0);
        $pengajarB = $daftarPengajar->get(1);

        $slotA = \App\Models\SlotBimbingan::create([
            'id_pengajar' => $pengajarA->id_pengajar,
            'topik' => 'Slot Khusus Pengajar A',
            'slot_waktu' => now()->addDays(2),
            'kuota' => 2,
            'status' => 'terbuka',
            'dibuat_pada' => now(),
        ]);

        \App\Models\SlotBimbingan::create([
            'id_pengajar' => $pengajarB->id_pengajar,
            'topik' => 'Slot Khusus Pengajar B',
            'slot_waktu' => now()->addDays(3),
            'kuota' => 2,
            'status' => 'terbuka',
            'dibuat_pada' => now(),
        ]);

        \App\Models\PermintaanBimbingan::create([
            'id_slot' => $slotA->id_slot,
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajarA->id_pengajar,
            'topik' => 'Permintaan Ke Pengajar A',
            'slot_waktu' => $slotA->slot_waktu,
            'status' => 'disetujui',
            'catatan_siswa' => 'Catatan uji',
        ]);

        $this->actingAs($siswaUser)
            ->get(route('bimbingan.index', [
                'pengajar' => $pengajarB->id_pengajar,
                'status' => 'disetujui',
            ]))
            ->assertOk()
            ->assertSee('Slot Khusus Pengajar B')
            ->assertDontSee('Slot Khusus Pengajar A')
            ->assertDontSee('Permintaan Ke Pengajar A')
            ->assertSee('Belum ada permintaan bimbingan.');
    }

    public function test_siswa_dapat_membuka_percakapan_pribadi_langsung_dari_bimbingan(): void
    {
        $siswaUser = \App\Models\Pengguna::where('email', 'siswa@belajaryuk.com')->firstOrFail();
        $siswa = \App\Models\Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = \App\Models\Pengajar::orderBy('id_pengajar')->firstOrFail();
        $adminUser = \App\Models\Pengguna::where('peran', 'admin')->firstOrFail();

        $slot = \App\Models\SlotBimbingan::create([
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Slot Uji Percakapan',
            'slot_waktu' => now()->addDays(2),
            'kuota' => 2,
            'status' => 'terbuka',
            'dibuat_pada' => now(),
        ]);

        $bimbingan = \App\Models\PermintaanBimbingan::create([
            'id_slot' => $slot->id_slot,
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Bahas Latihan',
            'slot_waktu' => $slot->slot_waktu,
            'status' => 'disetujui',
        ]);

        $res = $this->actingAs($siswaUser)->get(route('bimbingan.percakapan', $bimbingan));
        $percakapan = \App\Models\PercakapanPribadi::where('id_siswa', $siswa->id_siswa)
            ->where('id_pengajar', $pengajar->id_pengajar)
            ->orderByDesc('id_percakapan')
            ->firstOrFail();

        $res->assertRedirect(route('percakapan.show', $percakapan->id_percakapan));

        $this->actingAs($adminUser)
            ->get(route('bimbingan.percakapan', $bimbingan))
            ->assertForbidden();
    }

    public function test_siswa_tidak_dapat_menghapus_permintaan_ditolak_atau_memesan_slot_terlewat(): void
    {
        $siswaUser = \App\Models\Pengguna::where('email', 'siswa@belajaryuk.com')->firstOrFail();
        $siswa = \App\Models\Siswa::where('id_pengguna', $siswaUser->id_pengguna)->firstOrFail();
        $pengajar = \App\Models\Pengajar::orderBy('id_pengajar')->firstOrFail();

        $slotLewat = \App\Models\SlotBimbingan::create([
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Slot Sudah Lewat',
            'slot_waktu' => now()->subHour(),
            'kuota' => 2,
            'status' => 'terbuka',
            'dibuat_pada' => now()->subDay(),
        ]);

        $this->actingAs($siswaUser)
            ->post(route('bimbingan.store'), [
                'id_slot' => $slotLewat->id_slot,
                'topik' => 'Coba Pesan Slot Lewat',
            ])
            ->assertSessionHasErrors('id_slot');

        $bimbinganDitolak = \App\Models\PermintaanBimbingan::create([
            'id_slot' => $slotLewat->id_slot,
            'id_siswa' => $siswa->id_siswa,
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Riwayat Ditolak',
            'slot_waktu' => $slotLewat->slot_waktu,
            'status' => 'ditolak',
        ]);

        $this->actingAs($siswaUser)
            ->delete(route('bimbingan.destroy', $bimbinganDitolak))
            ->assertSessionHasErrors('bimbingan');

        $this->assertDatabaseHas('permintaan_bimbingan', [
            'id_bimbingan' => $bimbinganDitolak->id_bimbingan,
            'status' => 'ditolak',
        ]);
    }

    public function test_pengajuan_dan_keputusan_bimbingan_mengirim_notifikasi(): void
    {
        $siswaUser = \App\Models\Pengguna::where('email', 'siswa@belajaryuk.com')->firstOrFail();
        $pengajarUser = \App\Models\Pengguna::where('email', 'pengajar@belajaryuk.com')->firstOrFail();
        $pengajar = \App\Models\Pengajar::where('id_pengguna', $pengajarUser->id_pengguna)->firstOrFail();

        $slot = \App\Models\SlotBimbingan::create([
            'id_pengajar' => $pengajar->id_pengajar,
            'topik' => 'Slot Uji Notifikasi',
            'slot_waktu' => now()->addDays(4),
            'kuota' => 2,
            'status' => 'terbuka',
            'dibuat_pada' => now(),
        ]);

        $this->actingAs($siswaUser)
            ->post(route('bimbingan.store'), [
                'id_slot' => $slot->id_slot,
                'topik' => 'Bimbingan Notifikasi',
            ])
            ->assertRedirect(route('bimbingan.index'));

        $this->assertDatabaseHas('notifikasi', [
            'id_penerima' => $pengajarUser->id_pengguna,
            'tipe' => 'bimbingan',
        ]);

        $bimbingan = \App\Models\PermintaanBimbingan::where('id_slot', $slot->id_slot)->firstOrFail();

        $this->actingAs($pengajarUser)
            ->patch(route('bimbingan.status', $bimbingan), [
                'status' => 'disetujui',
                'catatan_pengajar' => 'Siap, sampai ketemu.',
            ])
            ->assertRedirect(route('bimbingan.index'));

        $this->assertDatabaseHas('notifikasi', [
            'id_penerima' => $siswaUser->id_pengguna,
            'tipe' => 'bimbingan',
        ]);
    }

    public function test_index_fail_closed_tanpa_profil_dan_validasi_slot_terlewat_serta_status_percakapan(): void
    {
        $pengajarPemilik = Pengajar::with('pengguna')->firstOrFail();
        $siswaPemilik = Siswa::with('pengguna')->firstOrFail();

        $slotAktif = SlotBimbingan::create([
            'id_pengajar' => $pengajarPemilik->id_pengajar,
            'topik' => 'Slot Rahasia Pengajar',
            'slot_waktu' => now()->addDays(3)->setTime(10, 0)->format('Y-m-d H:i:s'),
            'kuota' => 2,
            'status' => 'terbuka',
            'dibuat_pada' => now(),
        ]);

        $permintaanMenunggu = PermintaanBimbingan::create([
            'id_slot' => $slotAktif->id_slot,
            'id_siswa' => $siswaPemilik->id_siswa,
            'id_pengajar' => $pengajarPemilik->id_pengajar,
            'topik' => 'Permintaan Rahasia',
            'slot_waktu' => $slotAktif->slot_waktu,
            'status' => 'menunggu',
            'catatan_siswa' => 'Masih menunggu',
        ]);

        $akunPengajarTanpaProfil = $pengajarPemilik->pengguna->replicate();
        $akunPengajarTanpaProfil->nama = 'Pengajar Tanpa Profil';
        $akunPengajarTanpaProfil->email = 'pengajar.tanpa.profil@belajaryuk.test';
        $akunPengajarTanpaProfil->save();

        $akunSiswaTanpaProfil = $siswaPemilik->pengguna->replicate();
        $akunSiswaTanpaProfil->nama = 'Siswa Tanpa Profil';
        $akunSiswaTanpaProfil->email = 'siswa.tanpa.profil@belajaryuk.test';
        $akunSiswaTanpaProfil->save();

        $this->actingAs($akunPengajarTanpaProfil)
            ->get(route('bimbingan.index'))
            ->assertOk()
            ->assertDontSee('Slot Rahasia Pengajar')
            ->assertDontSee('Permintaan Rahasia');

        $this->actingAs($akunSiswaTanpaProfil)
            ->get(route('bimbingan.index'))
            ->assertOk()
            ->assertDontSee('Permintaan Rahasia');

        // Percakapan pribadi ditolak jika status masih menunggu
        $this->actingAs($siswaPemilik->pengguna)
            ->get(route('bimbingan.percakapan', $permintaanMenunggu))
            ->assertSessionHasErrors('bimbingan');

        // Slot terlewat yang tertutup tidak dapat dibuka kembali via toggleSlot
        $slotLewat = SlotBimbingan::create([
            'id_pengajar' => $pengajarPemilik->id_pengajar,
            'topik' => 'Slot Terlewat Tertutup',
            'slot_waktu' => now()->subDay()->format('Y-m-d H:i:s'),
            'kuota' => 1,
            'status' => 'tertutup',
            'dibuat_pada' => now()->subDays(2),
        ]);

        $this->actingAs($pengajarPemilik->pengguna)
            ->patch(route('bimbingan.slot.toggle', $slotLewat))
            ->assertSessionHasErrors('slot_waktu');
        $this->assertDatabaseHas('slot_bimbingan', [
            'id_slot' => $slotLewat->id_slot,
            'status' => 'tertutup',
        ]);
    }
}
