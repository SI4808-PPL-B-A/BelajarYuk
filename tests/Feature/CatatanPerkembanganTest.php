<?php

namespace Tests\Feature;

use App\Models\ProgressNote;
use App\Models\ProgressNoteHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CatatanPerkembanganTest extends TestCase
{
    use RefreshDatabase;

    protected User $pengajar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pengajar = User::factory()->create(['role' => 'pengajar']);
        $this->actingAs($this->pengajar);
    }

    public function test_pengajar_dapat_melihat_daftar_catatan_perkembangan(): void
    {
        $siswa = $this->buatSiswa();
        ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Mulai aktif bertanya di kelas.',
        ]);

        $this->get('/catatan')
            ->assertOk()
            ->assertSee('PBI-15 · Catatan Perkembangan')
            ->assertSee($siswa->name)
            ->assertSee($this->pengajar->name)
            ->assertSee('Mulai aktif bertanya di kelas.');
    }

    public function test_pengajar_dapat_memfilter_catatan_menurut_siswa_dan_kata_kunci(): void
    {
        $siswaA = $this->buatSiswa();
        $siswaB = User::factory()->create([
            'name' => 'Siswa Budi',
            'role' => 'siswa',
        ]);
        ProgressNote::create([
            'user_id' => $siswaA->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Aktif mengikuti diskusi.',
        ]);
        ProgressNote::create([
            'user_id' => $siswaB->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Perlu latihan membaca.',
        ]);

        $this->get('/catatan?search=Aktif')
            ->assertOk()
            ->assertSee('Aktif mengikuti diskusi.')
            ->assertDontSee('Perlu latihan membaca.');

        $this->get('/catatan?user_id='.$siswaB->id)
            ->assertOk()
            ->assertSee('Perlu latihan membaca.')
            ->assertDontSee('Aktif mengikuti diskusi.');
    }

    public function test_filter_pengajar_dan_rentang_tanggal_membatasi_catatan(): void
    {
        $siswa = $this->buatSiswa();
        $pengajarLain = User::factory()->create(['role' => 'pengajar']);
        ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Tindak lanjut dari pengajar utama.',
        ]);
        ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $pengajarLain->id,
            'note' => 'Catatan dari pengajar lain.',
        ]);

        $this->get(route('progress-notes.index', [
            'created_by' => $this->pengajar->id,
            'tanggal_dari' => now()->toDateString(),
            'tanggal_sampai' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Tindak lanjut dari pengajar utama.')
            ->assertDontSee('Catatan dari pengajar lain.');
    }

    public function test_ekspor_catatan_mengikuti_filter_dan_menyertakan_tindak_lanjut(): void
    {
        $siswaTerpilih = $this->buatSiswa();
        $siswaLain = $this->buatSiswa();
        ProgressNote::create([
            'user_id' => $siswaTerpilih->id,
            'created_by' => $this->pengajar->id,
            'note' => '=HYPERLINK("https://example.test")',
            'follow_up_at' => '2040-04-25',
            'follow_up_status' => 'menunggu',
        ]);
        ProgressNote::create([
            'user_id' => $siswaLain->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Catatan yang tidak dipilih.',
        ]);

        $response = $this->get(route('progress-notes.export', ['user_id' => $siswaTerpilih->id]))
            ->assertOk()
            ->assertDownload('laporan-catatan-perkembangan.csv');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Siswa;Catatan;Pengajar', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('2040-04-25', $csv);
        $this->assertStringNotContainsString('Catatan yang tidak dipilih.', $csv);
    }

    public function test_siswa_tidak_dapat_mengunduh_ekspor_catatan(): void
    {
        $this->actingAs($this->buatSiswa())
            ->get(route('progress-notes.export'))
            ->assertForbidden();
    }

    public function test_daftar_catatan_dipaginasi_dan_mempertahankan_filter(): void
    {
        $siswa = $this->buatSiswa();
        foreach (range(1, 26) as $urutan) {
            ProgressNote::create([
                'user_id' => $siswa->id,
                'created_by' => $this->pengajar->id,
                'note' => "Perkembangan {$urutan}",
            ]);
        }

        $this->get(route('progress-notes.index', ['search' => 'Perkembangan']))
            ->assertOk()
            ->assertViewHas('progressNotes', fn ($notes) => $notes->total() === 26
                && $notes->count() === 25
                && $notes->hasMorePages())
            ->assertSee('search=Perkembangan');
    }

    public function test_daftar_tindak_lanjut_menampilkan_yang_terlambat_dan_filter_status(): void
    {
        $siswa = $this->buatSiswa();
        ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Tindak lanjut yang terlambat.',
            'follow_up_at' => now()->subDay()->toDateString(),
            'follow_up_status' => 'menunggu',
        ]);
        ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Tindak lanjut mendatang.',
            'follow_up_at' => now()->addDay()->toDateString(),
            'follow_up_status' => 'menunggu',
        ]);
        ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Tindak lanjut selesai.',
            'follow_up_at' => now()->subDay()->toDateString(),
            'follow_up_status' => 'selesai',
        ]);

        $this->get('/catatan?follow_up_overdue=1')
            ->assertOk()
            ->assertSee('Tindak lanjut yang terlambat.')
            ->assertDontSee('Tindak lanjut mendatang.')
            ->assertDontSee('Tindak lanjut selesai.')
            ->assertSee('Terlambat')
            ->assertSee('<strong>1</strong>', false);

        $this->get('/catatan?follow_up_status=selesai')
            ->assertOk()
            ->assertSee('Tindak lanjut selesai.')
            ->assertDontSee('Tindak lanjut yang terlambat.');

    }

    public function test_filter_tenggat_menampilkan_tindak_lanjut_tujuh_hari_ke_depan(): void
    {
        $siswa = $this->buatSiswa();
        ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Tenggat masih dekat.',
            'follow_up_at' => now()->addDays(3)->toDateString(),
            'follow_up_status' => 'menunggu',
        ]);
        ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Tenggat tepat tujuh hari lagi.',
            'follow_up_at' => now()->addDays(7)->toDateString(),
            'follow_up_status' => 'menunggu',
        ]);
        ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Tenggat masih lama.',
            'follow_up_at' => now()->addDays(8)->toDateString(),
            'follow_up_status' => 'menunggu',
        ]);

        $this->get(route('progress-notes.index', ['follow_up_due' => 'soon']))
            ->assertOk()
            ->assertSee('Tenggat masih dekat.')
            ->assertSee('Tenggat tepat tujuh hari lagi.')
            ->assertDontSee('Tenggat masih lama.')
            ->assertViewHas('followUpSummary', fn ($summary) => (int) $summary->segera === 2)
            ->assertSee('Jatuh tempo 7 hari ke depan');
    }

    public function test_perubahan_dan_penghapusan_catatan_menyimpan_snapshot_audit(): void
    {
        $siswa = $this->buatSiswa();

        $this->post(route('progress-notes.store'), [
            'user_id' => $siswa->id,
            'note' => 'Catatan awal.',
        ])->assertRedirect(route('progress-notes.index'));

        $catatan = ProgressNote::where('note', 'Catatan awal.')->firstOrFail();
        $this->put(route('progress-notes.update', $catatan), [
            'user_id' => $siswa->id,
            'note' => 'Catatan setelah revisi.',
            'reason_change' => 'Perbaikan ejaan.',
        ])->assertRedirect(route('progress-notes.index'));

        $this->delete(route('progress-notes.destroy', $catatan), [
            'reason_change' => 'Catatan duplikat.',
        ])
            ->assertRedirect(route('progress-notes.index'));

        $this->assertDatabaseCount('progress_note_histories', 3);
        $this->assertDatabaseHas('progress_note_histories', [
            'progress_note_id' => $catatan->id,
            'action' => 'created',
            'student_id' => $siswa->id,
            'student_name' => $siswa->name,
            'changed_by' => $this->pengajar->id,
        ]);
        $this->assertDatabaseHas('progress_note_histories', [
            'action' => 'updated',
            'reason_change' => 'Perbaikan ejaan.',
        ]);
        $perubahan = ProgressNoteHistory::where('action', 'updated')->firstOrFail();
        $this->assertSame('Catatan awal.', $perubahan->before['note']);
        $this->assertSame('Catatan setelah revisi.', $perubahan->after['note']);

        $penghapusan = ProgressNoteHistory::where('action', 'deleted')->firstOrFail();
        $this->assertSame($catatan->id, $penghapusan->progress_note_id);
        $this->assertSame('Catatan setelah revisi.', $penghapusan->before['note']);
        $this->assertNull($penghapusan->after);
        $this->assertSame($siswa->name, $penghapusan->student_name);
        $this->assertSame('Catatan duplikat.', $penghapusan->reason_change);
    }

    public function test_pengajar_dapat_menandai_tindak_lanjut_selesai_dan_aksi_idempoten(): void
    {
        $catatan = ProgressNote::create([
            'user_id' => $this->buatSiswa()->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Perlu tindak lanjut.',
            'follow_up_at' => now()->toDateString(),
            'follow_up_status' => 'menunggu',
        ]);

        $this->patch(route('progress-notes.follow-up.complete', $catatan))
            ->assertRedirect(route('progress-notes.index'))
            ->assertSessionHas('success');
        $this->patch(route('progress-notes.follow-up.complete', $catatan))
            ->assertRedirect(route('progress-notes.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('progress_notes', [
            'id' => $catatan->id,
            'follow_up_status' => 'selesai',
        ]);
        $this->assertDatabaseCount('progress_note_histories', 1);
        $this->assertDatabaseHas('progress_note_histories', [
            'progress_note_id' => $catatan->id,
            'action' => 'follow_up_completed',
            'reason_change' => 'Tindak lanjut ditandai selesai.',
        ]);
    }

    public function test_pengajar_tidak_dapat_menyelesaikan_tindak_lanjut_milik_pengajar_lain(): void
    {
        $pengajarLain = User::factory()->create(['role' => 'pengajar']);
        $catatan = ProgressNote::create([
            'user_id' => $this->buatSiswa()->id,
            'created_by' => $pengajarLain->id,
            'note' => 'Tindak lanjut privat.',
            'follow_up_at' => now()->toDateString(),
            'follow_up_status' => 'menunggu',
        ]);

        $this->patch(route('progress-notes.follow-up.complete', $catatan))
            ->assertForbidden();

        $this->assertDatabaseHas('progress_notes', [
            'id' => $catatan->id,
            'follow_up_status' => 'menunggu',
        ]);
        $this->assertDatabaseCount('progress_note_histories', 0);
    }

    public function test_riwayat_catatan_dapat_difilter_dan_diekspor(): void
    {
        $siswaTerpilih = $this->buatSiswa();
        $siswaLain = $this->buatSiswa();
        foreach ([$siswaTerpilih, $siswaLain] as $siswa) {
            $this->post(route('progress-notes.store'), [
                'user_id' => $siswa->id,
                'note' => "Riwayat untuk {$siswa->name}.",
            ])->assertRedirect(route('progress-notes.index'));
        }

        $this->get(route('progress-notes.history', [
            'student_id' => $siswaTerpilih->id,
            'action' => 'created',
        ]))
            ->assertOk()
            ->assertSee($siswaTerpilih->name)
            ->assertSee("Riwayat untuk {$siswaTerpilih->name}")
            ->assertDontSee("Riwayat untuk {$siswaLain->name}");

        $response = $this->get(route('progress-notes.history.export', [
            'student_id' => $siswaTerpilih->id,
        ]))
            ->assertOk()
            ->assertDownload('riwayat-catatan-perkembangan.csv');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Catatan Sesudah', $csv);
        $this->assertStringContainsString("Riwayat untuk {$siswaTerpilih->name}", $csv);
        $this->assertStringNotContainsString("Riwayat untuk {$siswaLain->name}", $csv);
    }

    public function test_perintah_pengingat_mengirim_notifikasi_sekali_per_tenggat(): void
    {
        $this->travelTo(Carbon::parse('2040-04-20 08:00:00'));
        $siswa = $this->buatSiswa();
        foreach ([
            ['Tenggat sepekan lagi.', now()->addDays(7)->toDateString()],
            ['Tenggat hari ini.', now()->toDateString()],
            ['Tenggat kemarin.', now()->subDay()->toDateString()],
            ['Tenggat terlewat saat scheduler mati.', now()->subDays(10)->toDateString()],
            ['Tenggat masih jauh.', now()->addDays(3)->toDateString()],
        ] as [$note, $dueDate]) {
            ProgressNote::create([
                'user_id' => $siswa->id,
                'created_by' => $this->pengajar->id,
                'note' => $note,
                'follow_up_at' => $dueDate,
                'follow_up_status' => 'menunggu',
            ]);
        }

        $this->assertSame('2040-04-20', now()->toDateString());
        $this->assertSame(5, ProgressNote::where('follow_up_status', 'menunggu')->count());
        $this->artisan('progress-notes:send-follow-up-reminders')->assertExitCode(0);
        $this->assertDatabaseCount('progress_note_reminders', 4);
        $this->artisan('progress-notes:send-follow-up-reminders')->assertExitCode(0);

        $this->assertDatabaseCount('progress_note_reminders', 4);
        $this->assertDatabaseCount('notifikasi', 4);
        $this->assertDatabaseHas('notifikasi', [
            'id_penerima' => $this->pengajar->id,
            'tipe' => 'catatan_tindak_lanjut',
        ]);
    }

    public function test_tindak_lanjut_menunggu_wajib_memiliki_tanggal(): void
    {
        $siswa = $this->buatSiswa();

        $this->post('/catatan', [
            'user_id' => $siswa->id,
            'note' => 'Perlu tindak lanjut.',
            'follow_up_status' => 'menunggu',
        ])->assertSessionHasErrors('follow_up_at');

        $this->assertDatabaseCount('progress_notes', 0);
    }

    public function test_update_dari_form_lama_mempertahankan_tindak_lanjut(): void
    {
        $siswa = $this->buatSiswa();
        $tanggal = now()->addDays(3)->toDateString();
        $catatan = ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Catatan awal perkembangan.',
            'follow_up_at' => $tanggal,
            'follow_up_status' => 'menunggu',
        ]);

        $this->put(route('progress-notes.update', $catatan), [
            'user_id' => $siswa->id,
            'note' => 'Catatan diperbarui tanpa mengubah jadwal tindak lanjut.',
        ])->assertRedirect(route('progress-notes.index'));

        $catatan->refresh();

        $this->assertSame($tanggal, $catatan->follow_up_at->format('Y-m-d'));
        $this->assertSame('menunggu', $catatan->follow_up_status);
    }

    public function test_pengajar_dapat_menyimpan_catatan_untuk_siswa(): void
    {
        $siswa = $this->buatSiswa();

        $this->post('/catatan', [
            'user_id' => $siswa->id,
            'note' => 'Menunjukkan kemajuan dalam membaca.',
        ])->assertRedirect(route('progress-notes.index'));

        $this->assertDatabaseHas('progress_notes', [
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Menunjukkan kemajuan dalam membaca.',
        ]);
    }

    public function test_catatan_memerlukan_siswa_valid_dan_isi(): void
    {
        $this->post('/catatan', [
            'user_id' => $this->pengajar->id,
            'note' => 'Catatan harus tetap terisi setelah validasi gagal.',
        ])->assertSessionHasErrors(['user_id']);

        $this->get('/catatan')
            ->assertOk()
            ->assertSee('user id yang dipilih tidak ditemukan.')
            ->assertSee('Catatan harus tetap terisi setelah validasi gagal.');

        $this->assertDatabaseCount('progress_notes', 0);
    }

    public function test_pengajar_dapat_memperbarui_catatan_miliknya(): void
    {
        $siswa = $this->buatSiswa();
        $catatan = $this->buatCatatan($siswa);

        $this->put(route('progress-notes.update', $catatan), [
            'user_id' => $siswa->id,
            'note' => 'Sudah menyelesaikan latihan mandiri.',
        ])->assertRedirect(route('progress-notes.index'));

        $this->assertDatabaseHas('progress_notes', [
            'id' => $catatan->id,
            'note' => 'Sudah menyelesaikan latihan mandiri.',
        ]);
    }

    public function test_input_edit_dan_catatan_tetap_terjaga_saat_validasi_gagal(): void
    {
        $siswa = $this->buatSiswa();
        $catatan = $this->buatCatatan($siswa);

        $this->from(route('progress-notes.index'))
            ->put(route('progress-notes.update', $catatan), [
                'progress_note_id' => $catatan->id,
                'user_id' => $this->pengajar->id,
                'note' => 'Catatan revisi yang harus tetap terlihat.',
                'return_to' => 'catatan',
            ])
            ->assertRedirect(route('progress-notes.index'))
            ->assertSessionHasErrors(['user_id']);

        $this->get(route('progress-notes.index'))
            ->assertOk()
            ->assertSee('<details open>', false)
            ->assertSee('Catatan revisi yang harus tetap terlihat.')
            ->assertSee('user id yang dipilih tidak ditemukan.');

        $this->assertDatabaseHas('progress_notes', [
            'id' => $catatan->id,
            'note' => 'Catatan awal perkembangan.',
        ]);
    }

    public function test_pengajar_dapat_menghapus_catatan_miliknya(): void
    {
        $siswa = $this->buatSiswa();
        $catatan = $this->buatCatatan($siswa);

        $this->delete(route('progress-notes.destroy', $catatan))
            ->assertRedirect(route('progress-notes.index'));

        $this->assertDatabaseMissing('progress_notes', ['id' => $catatan->id]);
    }

    public function test_halaman_catatan_meminta_konfirmasi_sebelum_menghapus(): void
    {
        $siswa = $this->buatSiswa();
        $this->buatCatatan($siswa);

        $this->get('/catatan')
            ->assertOk()
            ->assertSee("confirm('Yakin ingin menghapus catatan perkembangan ini? Tindakan ini tidak dapat dibatalkan.')", false);
    }

    public function test_pengajar_tidak_dapat_mengubah_atau_menghapus_catatan_milik_pengajar_lain(): void
    {
        $siswa = $this->buatSiswa();
        $pengajarLain = User::factory()->create(['role' => 'pengajar']);
        $catatan = ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $pengajarLain->id,
            'note' => 'Catatan pribadi pengajar lain.',
        ]);

        $this->put(route('progress-notes.update', $catatan), [
            'user_id' => $siswa->id,
            'note' => 'Perubahan tidak diizinkan.',
        ])->assertForbidden();

        $this->delete(route('progress-notes.destroy', $catatan))
            ->assertForbidden();

        $this->assertDatabaseHas('progress_notes', [
            'id' => $catatan->id,
            'note' => 'Catatan pribadi pengajar lain.',
        ]);
    }

    private function buatSiswa(): User
    {
        return User::factory()->create(['role' => 'siswa']);
    }

    private function buatCatatan(User $siswa): ProgressNote
    {
        return ProgressNote::create([
            'user_id' => $siswa->id,
            'created_by' => $this->pengajar->id,
            'note' => 'Catatan awal perkembangan.',
        ]);
    }
}
