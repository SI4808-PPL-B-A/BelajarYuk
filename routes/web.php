<?php

use App\Http\Controllers\Admin\KeahlianController;
use App\Http\Controllers\AbsensiBulkController;
use App\Http\Controllers\AkademikController;
use App\Http\Controllers\AnggotaKelasController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BeasiswaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DualResourceController;
use App\Http\Controllers\ForumDiskusiController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\JenjangPendidikanController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\MataPelajaranController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\PercakapanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\BimbinganController;
use App\Http\Controllers\ProgressNoteController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\TestimoniController;
use App\Http\Controllers\TugasController;
use App\Models\Tugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return match (auth()->user()->role) {
            'admin'    => redirect()->route('admin.dashboard'),
            'pengajar' => redirect()->route('pengajar.dashboard'),
            default    => redirect()->route('siswa.dashboard'),
        };
    }
    return redirect()->route('login');
});

// Guest Only (Sprint 1 + Portal /masuk)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/masuk', [AuthController::class, 'form'])->name('masuk');
    Route::post('/masuk', [AuthController::class, 'masuk'])->middleware('throttle:12,1')->name('login.proses');

    Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
});

// PBI-04, PBI-05, PBI-06: Data Induk Akademik (Bagas) + Dual-Mode JSON API / ResourceController HTML
Route::get('/akademik', [AkademikController::class, 'index'])->name('akademik.index');
Route::patch('kelas/{id}/status', [KelasController::class, 'toggleStatus'])
    ->middleware(['auth', 'role:admin,pengajar'])->whereNumber('id');

$dualModules = [
    'PBI-04' => ['slug' => 'jenjang', 'api' => JenjangPendidikanController::class],
    'PBI-05' => ['slug' => 'mapel',   'api' => MataPelajaranController::class],
    'PBI-06' => ['slug' => 'kelas',   'api' => KelasController::class],
];

foreach ($dualModules as $pbiKey => $cfg) {
    $s = $cfg['slug'];
    $api = $cfg['api'];
    $manageRole = $s === 'kelas' ? 'admin,pengajar' : 'admin';
    $readRole = 'admin,pengajar,siswa';

    Route::get($s, [DualResourceController::class, 'index'])
        ->middleware(['auth', "role:{$readRole}"])
        ->defaults('pbi', $pbiKey)->defaults('api', $api)->name("{$s}.index");

    Route::get("{$s}/baru", [ResourceController::class, 'create'])
        ->middleware(['auth', "role:{$manageRole}"])->defaults('pbi', $pbiKey)->name("{$s}.create");

    Route::post($s, [DualResourceController::class, 'store'])
        ->middleware(['auth', "role:{$manageRole}"])
        ->defaults('pbi', $pbiKey)->defaults('api', $api)->name("{$s}.store");

    Route::get("{$s}/{id}", [DualResourceController::class, 'show'])
        ->middleware(['auth', "role:{$readRole}"])
        ->defaults('pbi', $pbiKey)->defaults('api', $api)->whereNumber('id')->name("{$s}.show");

    Route::get("{$s}/{id}/ubah", [ResourceController::class, 'edit'])
        ->middleware(['auth', "role:{$manageRole}"])->defaults('pbi', $pbiKey)->whereNumber('id')->name("{$s}.edit");

    Route::put("{$s}/{id}", [DualResourceController::class, 'update'])
        ->middleware(['auth', "role:{$manageRole}"])
        ->defaults('pbi', $pbiKey)->defaults('api', $api)->whereNumber('id')->name("{$s}.update");

    Route::patch("{$s}/{id}", [DualResourceController::class, 'partial'])
        ->middleware(['auth', "role:{$manageRole}"])
        ->defaults('pbi', $pbiKey)->defaults('api', $api)->whereNumber('id')->name("{$s}.partial");

    Route::delete("{$s}/{id}", [DualResourceController::class, 'destroy'])
        ->middleware(['auth', "role:{$manageRole}"])
        ->defaults('pbi', $pbiKey)->defaults('api', $api)->whereNumber('id')->name("{$s}.destroy");

    Route::middleware('auth')->group(function () use ($s, $pbiKey) {
        $pivotController = $s === 'kelas' ? AnggotaKelasController::class : ResourceController::class;
        Route::post("{$s}/{id}/tautan", [$pivotController, 'attach'])->middleware('role:admin,pengajar')->defaults('pbi', $pbiKey)->whereNumber('id')->name("{$s}.attach");
        Route::delete("{$s}/{id}/tautan", [$pivotController, 'detach'])->middleware('role:admin,pengajar')->defaults('pbi', $pbiKey)->whereNumber('id')->name("{$s}.detach");
        Route::post("{$s}/{id}/anak", [ResourceController::class, 'storeChild'])->defaults('pbi', $pbiKey)->whereNumber('id')->name("{$s}.anak.store");
        Route::patch("{$s}/{id}/anak/{anak}", [ResourceController::class, 'updateChild'])->defaults('pbi', $pbiKey)->whereNumber('id')->name("{$s}.anak.ubah");
        Route::delete("{$s}/{id}/anak/{anak}", [ResourceController::class, 'destroyChild'])->defaults('pbi', $pbiKey)->whereNumber('id')->name("{$s}.anak.hapus");
    });
}

// Authenticated
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('keluar');

    // PBI-13, PBI-14, PBI-15: Penilaian dan Pemantauan (Hans)
    Route::middleware('role:admin,pengajar')->group(function () {
        Route::get('/absensi/ekspor', [AbsensiBulkController::class, 'export'])->name('absensi.export');
        Route::get('/absensi/lembar', [AbsensiBulkController::class, 'create'])->name('absensi.bulk.index');
        Route::post('/absensi/sesi', [AbsensiBulkController::class, 'storeSession'])->name('absensi.sessions.store');
        Route::post('/absensi/lembar', [AbsensiBulkController::class, 'store'])->name('absensi.bulk.store');

        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/store', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::put('/attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');
        Route::delete('/attendance/{attendance}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');

        Route::get('/nilai/ekspor', [GradeController::class, 'export'])->name('grades.export');
        Route::get('/nilai/riwayat/ekspor', [GradeController::class, 'exportHistory'])->name('grades.history.export');
        Route::get('/nilai/template-csv', [GradeController::class, 'template'])->name('grades.template');
        Route::post('/nilai/impor-csv', [GradeController::class, 'import'])->name('grades.import');
        Route::get('/nilai', [GradeController::class, 'index'])->name('grades.index');
        Route::post('/nilai', [GradeController::class, 'store'])->name('grades.store');
        Route::put('/nilai/{grade}', [GradeController::class, 'update'])->name('grades.update');
        Route::delete('/nilai/{grade}', [GradeController::class, 'destroy'])->name('grades.destroy');

        Route::get('/catatan/ekspor', [ProgressNoteController::class, 'export'])->name('progress-notes.export');
        Route::get('/catatan/riwayat/ekspor', [ProgressNoteController::class, 'exportHistory'])->name('progress-notes.history.export');
        Route::get('/catatan/riwayat', [ProgressNoteController::class, 'history'])->name('progress-notes.history');
        Route::get('/catatan', [ProgressNoteController::class, 'index'])->name('progress-notes.index');
        Route::post('/catatan', [ProgressNoteController::class, 'store'])->name('progress-notes.store');
        Route::patch('/catatan/{progressNote}/tindak-lanjut/selesai', [ProgressNoteController::class, 'completeFollowUp'])->name('progress-notes.follow-up.complete');
        Route::put('/catatan/{progressNote}', [ProgressNoteController::class, 'update'])->name('progress-notes.update');
        Route::delete('/catatan/{progressNote}', [ProgressNoteController::class, 'destroy'])->name('progress-notes.destroy');
    });

    // Portal 21-PBI Beranda & Profil
    Route::get('/beranda', [DashboardController::class, 'beranda'])->name('beranda');
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/sandi', [ProfilController::class, 'gantiSandi'])->name('profil.sandi');
    Route::delete('/profil/foto', [ProfilController::class, 'hapusFoto'])->name('profil.foto.hapus');

    // ---------------------------------------------------------
    // ADMIN AREA (INF-02 Role: Admin)
    // ---------------------------------------------------------
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', fn () => view('dashboard.admin'))->name('dashboard');

        // PBI-19: Kelola Pengumuman
        Route::get('/pengumuman', [PengumumanController::class, 'indexAdmin'])->name('pengumuman.index');
        Route::post('/pengumuman', [PengumumanController::class, 'store'])->name('pengumuman.store');
        Route::put('/pengumuman/{id}', [PengumumanController::class, 'update'])->name('pengumuman.update');
        Route::patch('/pengumuman/{id}/status', [PengumumanController::class, 'updateStatus'])->name('pengumuman.status');
        Route::delete('/pengumuman/{id}', [PengumumanController::class, 'destroy'])->name('pengumuman.destroy');

        // BA-15 - PBI-20: Kelola Beasiswa & Program Pendidikan (Zacky)
        Route::get('/beasiswa', [BeasiswaController::class, 'indexAdmin'])->name('beasiswa.index');
        Route::post('/beasiswa', [BeasiswaController::class, 'store'])->name('beasiswa.store');
        Route::put('/beasiswa/{program}', [BeasiswaController::class, 'update'])->name('beasiswa.update');
        Route::patch('/beasiswa/{program}/status', [BeasiswaController::class, 'updateStatus'])->name('beasiswa.status');
        Route::delete('/beasiswa/{program}', [BeasiswaController::class, 'destroy'])->name('beasiswa.destroy');

        // BA-16 - PBI-21: Moderasi Testimoni & Umpan Balik (Zacky)
        Route::get('/testimoni', [TestimoniController::class, 'indexAdmin'])->name('testimoni.index');
        Route::patch('/testimoni/{testimoni}/moderasi', [TestimoniController::class, 'moderate'])->name('testimoni.moderate');
        Route::delete('/testimoni/{testimoni}', [TestimoniController::class, 'destroyAdmin'])->name('testimoni.destroy');

        // PBI-01, PBI-02: Kelola Pengguna (Siswa & Pengajar - Tiara)
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::get('/pengguna/siswa/{id}', [PenggunaController::class, 'showSiswa'])->name('pengguna.siswa.show');
        Route::post('/pengguna/siswa', [PenggunaController::class, 'storeSiswa'])->name('pengguna.siswa.store');
        Route::put('/pengguna/siswa/{id}', [PenggunaController::class, 'updateSiswa'])->name('pengguna.siswa.update');
        Route::patch('/pengguna/siswa/{id}', [PenggunaController::class, 'patchSiswa'])->name('pengguna.siswa.patch');
        Route::delete('/pengguna/siswa/{id}', [PenggunaController::class, 'destroySiswa'])->name('pengguna.siswa.destroy');
        Route::post('/pengguna/pengajar', [PenggunaController::class, 'storePengajar'])->name('pengguna.pengajar.store');
        Route::delete('/pengguna/pengajar/{id}', [PenggunaController::class, 'destroyPengajar'])->name('pengguna.pengajar.destroy');

        // BA-12 - PBI-03: Manajemen Bidang Keahlian Pengajar (Tiara)
        Route::get('/keahlian', [KeahlianController::class, 'index'])
            ->name('keahlian.index');

        Route::post('/keahlian', [KeahlianController::class, 'store'])
            ->name('keahlian.store');

        Route::post('/keahlian/pengajar/{pengajar}', [KeahlianController::class, 'attach'])
            ->name('keahlian.attach');

        Route::patch('/keahlian/{keahlian}', [KeahlianController::class, 'update'])
            ->name('keahlian.update');

        Route::patch('/keahlian/pengajar/{pengajar}/{keahlian}', [KeahlianController::class, 'detach'])
            ->name('keahlian.detach');

        Route::delete('/keahlian/{keahlian}', [KeahlianController::class, 'destroy'])
            ->name('keahlian.destroy');
    });

    // ---------------------------------------------------------
    // PENGAJAR AREA (INF-02 Role: Pengajar)
    // ---------------------------------------------------------
    Route::middleware('role:pengajar')->prefix('pengajar')->name('pengajar.')->group(function () {
        Route::get('/dashboard', [TugasController::class, 'index'])->name('dashboard');
        Route::get('/pengumuman', [PengumumanController::class, 'indexPengajar'])->name('pengumuman');

        // BA-15 - PBI-20: Portal Beasiswa & Program (Pengajar)
        Route::get('/beasiswa', [BeasiswaController::class, 'indexPortal'])->name('beasiswa.index');
        Route::get('/beasiswa/{program}', [BeasiswaController::class, 'showPortal'])->name('beasiswa.show');

        // BA-16 - PBI-21: Daftar Testimoni Terpublikasi (Pengajar)
        Route::get('/testimoni', [TestimoniController::class, 'indexPengajar'])->name('testimoni.index');
    });

    // ---------------------------------------------------------
    // SISWA AREA (INF-02 Role: Siswa)
    // ---------------------------------------------------------
    Route::middleware('role:siswa')->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('/dashboard', [TugasController::class, 'index'])->name('dashboard');
        Route::get('/pengumuman', [PengumumanController::class, 'indexSiswa'])->name('pengumuman');

        // BA-15 - PBI-20: Portal Beasiswa & Program (Siswa)
        Route::get('/beasiswa', [BeasiswaController::class, 'indexPortal'])->name('beasiswa.index');
        Route::get('/beasiswa/{program}', [BeasiswaController::class, 'showPortal'])->name('beasiswa.show');

        // BA-16 - PBI-21: Testimoni & Umpan Balik (Siswa)
        Route::get('/testimoni', [TestimoniController::class, 'indexSiswa'])->name('testimoni.index');
        Route::post('/testimoni', [TestimoniController::class, 'storeSiswa'])->name('testimoni.store');
        Route::put('/testimoni/{testimoni}', [TestimoniController::class, 'updateSiswa'])->name('testimoni.update');
        Route::delete('/testimoni/{testimoni}', [TestimoniController::class, 'destroySiswa'])->name('testimoni.destroy');
    });

    // ---------------------------------------------------------
    // PBI-16: FORUM DISKUSI PUBLIK (BA-26 - Dzakki)
    // ---------------------------------------------------------
    Route::prefix('forum-diskusi')->name('forum.')->group(function () {
        Route::get('/', [ForumDiskusiController::class, 'index'])->name('index');
        Route::post('/', [ForumDiskusiController::class, 'store'])->name('store');
        Route::get('/{id}', [ForumDiskusiController::class, 'show'])->name('show');
        Route::put('/{id}', [ForumDiskusiController::class, 'update'])->name('update');
        Route::patch('/{id}/status', [ForumDiskusiController::class, 'toggleStatus'])->name('toggle-status');
        Route::delete('/{id}', [ForumDiskusiController::class, 'destroy'])->name('destroy');

        Route::post('/{idTopik}/balasan', [ForumDiskusiController::class, 'storeBalasan'])->name('balasan.store');
        Route::patch('/{idTopik}/balasan/{idBalasan}/jawaban-utama', [ForumDiskusiController::class, 'terimaJawabanUtama'])->name('balasan.jawaban-utama');
        Route::delete('/{idTopik}/balasan/{idBalasan}', [ForumDiskusiController::class, 'destroyBalasan'])->name('balasan.destroy');
    });

    // Alias routes for dashboard redirection compatibility
    Route::get('/dashboard/admin', fn () => redirect()->route('admin.dashboard'))->name('dashboard.admin');
    Route::get('/dashboard/pengajar', [TugasController::class, 'index'])->name('dashboard.pengajar');
    Route::get('/dashboard/siswa', [TugasController::class, 'index'])->name('dashboard.siswa');
    Route::get('/dashboard/tugas-pengajar', fn () => redirect()->route('pengajar.dashboard'));
    Route::get('/dashboard/tugas-siswa', fn () => redirect()->route('siswa.dashboard'));

    // ---------------------------------------------------------
    // PBI-10: Manajemen Tugas (Dual-mode Sprint 1 + ResourceController)
    // ---------------------------------------------------------
    Route::get('/tugas', [ResourceController::class, 'index'])->defaults('pbi', 'PBI-10')->name('tugas.index');
    Route::get('/tugas/baru', [ResourceController::class, 'create'])->defaults('pbi', 'PBI-10')->name('tugas.create');
    Route::get('/tugas/{id}', [ResourceController::class, 'show'])->defaults('pbi', 'PBI-10')->whereNumber('id')->name('tugas.show');
    Route::get('/tugas/{id}/ubah', [ResourceController::class, 'edit'])->defaults('pbi', 'PBI-10')->whereNumber('id')->name('tugas.edit');
    Route::patch('/tugas/{id}', [ResourceController::class, 'partialUpdate'])->defaults('pbi', 'PBI-10')->whereNumber('id')->name('tugas.partial');
    Route::post('/tugas', function (Request $request) {
        if ($request->has('_resource') || $request->has('id_kelas')) {
            return app(ResourceController::class)->store($request);
        }
        return app(TugasController::class)->store($request);
    })->defaults('pbi', 'PBI-10')->name('tugas.store');
    Route::put('/tugas/{tugas}', function (Request $request, Tugas $tugas) {
        if ($request->has('_resource') || $request->has('id_kelas')) {
            return app(ResourceController::class)->update($request, $tugas->id_tugas);
        }
        return app(TugasController::class)->update($request, $tugas);
    })->defaults('pbi', 'PBI-10')->name('tugas.update');
    Route::patch('/tugas/{tugas}/status', [TugasController::class, 'toggleStatus'])->name('tugas.status');
    Route::patch('/tugas/{tugas}/perpanjang', [TugasController::class, 'perpanjang'])->name('tugas.perpanjang');
    Route::delete('/tugas/{tugas}', function (Request $request, Tugas $tugas) {
        if ($request->has('_resource')) {
            return app(ResourceController::class)->destroy($request, $tugas->id_tugas);
        }
        return app(TugasController::class)->destroy($tugas);
    })->defaults('pbi', 'PBI-10')->name('tugas.destroy');

    // ---------------------------------------------------------
    // Seluruh Modul PBI lainnya lewat ResourceController (PBI-01..21 + INF-03)
    // ---------------------------------------------------------
    // ---------------------------------------------------------
    // PBI-18: Penjadwalan Bimbingan dan Konsultasi (BA-29)
    // ---------------------------------------------------------
    Route::get('/bimbingan', [BimbinganController::class, 'index'])->name('bimbingan.index');
    Route::post('/bimbingan/slot', [BimbinganController::class, 'storeSlot'])->name('bimbingan.slot.store');
    Route::patch('/bimbingan/slot/{slot}/tutup', [BimbinganController::class, 'toggleSlot'])->name('bimbingan.slot.toggle');
    Route::delete('/bimbingan/slot/{slot}', [BimbinganController::class, 'destroySlot'])->name('bimbingan.slot.destroy');
    Route::post('/bimbingan', [BimbinganController::class, 'store'])->name('bimbingan.store');
    Route::put('/bimbingan/{bimbingan}', [BimbinganController::class, 'update'])->name('bimbingan.update');
    Route::get('/bimbingan/{bimbingan}/percakapan', [BimbinganController::class, 'bukaPercakapan'])->name('bimbingan.percakapan');
    Route::patch('/bimbingan/{bimbingan}/status', [BimbinganController::class, 'updateStatus'])->name('bimbingan.status');
    Route::delete('/bimbingan/{bimbingan}', [BimbinganController::class, 'destroy'])->name('bimbingan.destroy');

    // PBI-17 — Percakapan Pribadi (BA-28)
    Route::get('percakapan', [PercakapanController::class, 'index'])->name('percakapan.index');
    Route::get('percakapan/baru', [PercakapanController::class, 'create'])->name('percakapan.create');
    Route::post('percakapan', [PercakapanController::class, 'store'])->name('percakapan.store');
    Route::get('percakapan/{id}', [PercakapanController::class, 'show'])->whereNumber('id')->name('percakapan.show');
    Route::get('percakapan/{id}/ubah', [PercakapanController::class, 'edit'])->whereNumber('id')->name('percakapan.edit');
    Route::put('percakapan/{id}', [PercakapanController::class, 'update'])->whereNumber('id')->name('percakapan.update');
    Route::patch('percakapan/{id}', [PercakapanController::class, 'partialUpdate'])->whereNumber('id')->name('percakapan.partial');
    Route::delete('percakapan/{id}', [PercakapanController::class, 'destroy'])->whereNumber('id')->name('percakapan.destroy');
    Route::get('percakapan/{id}/ekspor-csv', [PercakapanController::class, 'exportCsv'])->whereNumber('id')->name('percakapan.export');
    Route::patch('percakapan/{id}/status-baca', [PercakapanController::class, 'ubahStatusBaca'])->whereNumber('id')->name('percakapan.status-baca');
    Route::post('percakapan/{id}/anak', [PercakapanController::class, 'storeChild'])->whereNumber('id')->name('percakapan.anak.store');
    Route::patch('percakapan/{id}/anak/{anak}', [PercakapanController::class, 'updateChild'])->whereNumber('id')->whereNumber('anak')->name('percakapan.anak.ubah');
    Route::delete('percakapan/{id}/anak/{anak}', [PercakapanController::class, 'destroyChild'])->whereNumber('id')->whereNumber('anak')->name('percakapan.anak.hapus');

    $skipSlugs = ['jenjang', 'mapel', 'kelas', 'tugas', 'bimbingan', 'percakapan'];
    foreach (config('resources') as $kunci => $r) {
        $s = $r['slug'];
        if (in_array($s, $skipSlugs, true)) {
            continue;
        }
        $rn = $r['route_prefix'] ?? $s;

        Route::get($s, [ResourceController::class, 'index'])->defaults('pbi', $kunci)->name("{$rn}.index");
        Route::get("{$s}/baru", [ResourceController::class, 'create'])->defaults('pbi', $kunci)->name("{$rn}.create");
        Route::post($s, [ResourceController::class, 'store'])->defaults('pbi', $kunci)->name("{$rn}.store");
        Route::get("{$s}/{id}", [ResourceController::class, 'show'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$rn}.show");
        Route::get("{$s}/{id}/ubah", [ResourceController::class, 'edit'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$rn}.edit");
        Route::put("{$s}/{id}", [ResourceController::class, 'update'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$rn}.update");
        Route::patch("{$s}/{id}", [ResourceController::class, 'partialUpdate'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$rn}.partial");
        Route::delete("{$s}/{id}", [ResourceController::class, 'destroy'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$rn}.destroy");

        Route::post("{$s}/{id}/tautan", [ResourceController::class, 'attach'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$rn}.attach");
        Route::delete("{$s}/{id}/tautan", [ResourceController::class, 'detach'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$rn}.detach");
        Route::post("{$s}/{id}/anak", [ResourceController::class, 'storeChild'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$rn}.anak.store");
        Route::patch("{$s}/{id}/anak/{anak}", [ResourceController::class, 'updateChild'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$rn}.anak.ubah");
        Route::delete("{$s}/{id}/anak/{anak}", [ResourceController::class, 'destroyChild'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$rn}.anak.hapus");
    }
});
