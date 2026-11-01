<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\BalasanDiskusi;
use App\Models\CatatanPerkembangan;
use App\Models\Kelas;
use App\Models\LogAudit;
use App\Models\Materi;
use App\Models\Nilai;
use App\Models\Pengajar;
use App\Models\PengumpulanTugas;
use App\Models\Pengumuman;
use App\Models\PercakapanPribadi;
use App\Models\PermintaanBimbingan;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Testimoni;
use App\Models\TopikDiskusi;
use App\Models\Tugas;
use Illuminate\Support\Facades\DB;

/**
 * Beranda dengan sudut pandang (POV) berbeda per peran: Admin, Pengajar, dan Siswa.
 */
class DashboardController extends Controller
{
    public function beranda()
    {
        $user = auth()->user();

        return match ($user->peran) {
            'admin' => view('dashboard.admin', $this->admin()),
            'pengajar' => view('dashboard.pengajar', $this->pengajar($user)),
            default => view('dashboard.siswa', $this->siswa($user)),
        };
    }

    /** Paket statistik untuk kartu di beranda. */
    protected function admin(): array
    {
        $perJenjang = Siswa::select(DB::raw('COALESCE(j.nama,"Tanpa jenjang") as nama'), DB::raw('count(*) as jumlah'))
            ->leftJoin('jenjang_pendidikan as j', 'j.id_jenjang', '=', 'siswa.id_jenjang')
            ->groupBy('j.nama')->get();

        return [
            'judul' => 'Pusat Kendali Admin',
            'kartu' => [
                ['label' => 'Siswa terdaftar', 'nilai' => Siswa::count(), 'satu' => 'akun', 'rute' => 'siswa.index'],
                ['label' => 'Pengajar', 'nilai' => Pengajar::count(), 'satu' => 'profil', 'rute' => 'pengajar.index'],
                ['label' => 'Bidang keahlian', 'nilai' => DB::table('keahlian_pengajar')->count(), 'satu' => 'keahlian', 'rute' => 'keahlian.index'],
                ['label' => 'Kelas aktif', 'nilai' => Kelas::where('status_aktif', true)->count(), 'satu' => 'kelas', 'rute' => 'kelas.index'],
                ['label' => 'Materi terbit', 'nilai' => Materi::count(), 'satu' => 'berkas', 'rute' => 'materi.index'],
                ['label' => 'Bank soal', 'nilai' => Soal::count(), 'satu' => 'soal', 'rute' => 'soal.index'],
                ['label' => 'Pengumuman', 'nilai' => Pengumuman::count(), 'satu' => 'pengumuman', 'rute' => 'pengumuman.index'],
                ['label' => 'Testimoni menunggu', 'nilai' => Testimoni::where('status_moderasi', 'menunggu')->count(), 'satu' => 'ulasan', 'rute' => 'testimoni.index'],
            ],
            'jenjang' => $perJenjang,
            'audit' => LogAudit::with('pengguna')->latest('id_audit')->limit(12)->get(),
            'tingkatModerasi' => Testimoni::selectRaw('status_moderasi, count(*) as jumlah')->groupBy('status_moderasi')->pluck('jumlah', 'status_moderasi'),
        ];
    }

    protected function pengajar($user): array
    {
        $pengajar = $user->pengajar;
        $id = $pengajar->id_pengajar ?? 0;
        $kelas = Kelas::where('id_pengajar', $id)->pluck('id_kelas')->all();
        $belumDinilai = PengumpulanTugas::whereIn('id_tugas', DB::table('tugas')->where('id_pengajar', $id)->pluck('id_tugas'))
            ->whereIn('status', ['terkirim', 'tepat_waktu', 'terlambat'])->count();

        return [
            'judul' => 'Ruang Kerja Pengajar',
            'kartu' => [
                ['label' => 'Kelas yang saya ampu', 'nilai' => count($kelas), 'satu' => 'kelas', 'rute' => 'kelas.index'],
                ['label' => 'Siswa di kelas saya', 'nilai' => DB::table('anggota_kelas')->whereIn('id_kelas', $kelas ?: [0])->distinct('id_siswa')->count('id_siswa'), 'satu' => 'siswa', 'rute' => 'kelas.index'],
                ['label' => 'Materi saya unggah', 'nilai' => Materi::where('id_pengajar', $id)->count(), 'satu' => 'materi', 'rute' => 'materi.index'],
                ['label' => 'Tugas berjalan', 'nilai' => Tugas::where('id_pengajar', $id)->where('status', 'terbit')->count(), 'satu' => 'tugas', 'rute' => 'tugas.index'],
                ['label' => 'Jawaban perlu dinilai', 'nilai' => $belumDinilai, 'satu' => 'pengumpulan', 'rute' => 'pengumpulan.index'],
                ['label' => 'Soal di bank saya', 'nilai' => Soal::whereIn('id_mapel', DB::table('kelas')->where('id_pengajar', $id)->pluck('id_mapel'))->count(), 'satu' => 'soal', 'rute' => 'soal.index'],
                ['label' => 'Permintaan bimbingan', 'nilai' => PermintaanBimbingan::where('id_pengajar', $id)->where('status', 'menunggu')->count(), 'satu' => 'permintaan', 'rute' => 'bimbingan.index'],
                ['label' => 'Percakapan aktif', 'nilai' => PercakapanPribadi::where('id_pengajar', $id)->where('status', 'terbuka')->count(), 'satu' => 'kanal', 'rute' => 'percakapan.index'],
            ],
            'kelas' => Kelas::with('mataPelajaran', 'siswa')->where('id_pengajar', $id)->limit(6)->get(),
            'tenggat' => Tugas::with('kelas')->where('id_pengajar', $id)->where('status', 'terbit')->orderBy('batas_waktu')->limit(6)->get(),
            'forum' => TopikDiskusi::with('pembuat')->whereIn('id_kelas', $kelas ?: [0])->latest('id_topik_diskusi')->limit(6)->get(),
            'catatan' => CatatanPerkembangan::with('siswa')->where('id_pengajar', $id)->latest('id_catatan')->limit(5)->get(),
        ];
    }

    protected function siswa($user): array
    {
        $siswa = $user->siswa;
        $id = $siswa->id_siswa ?? 0;
        $kelas = DB::table('anggota_kelas')->where('id_siswa', $id)->pluck('id_kelas')->all();

        $tugasAktif = Tugas::whereIn('id_kelas', $kelas ?: [0])->where('status', 'terbit')->orderBy('batas_waktu')->get();
        $sayaKirim = PengumpulanTugas::where('id_siswa', $id)->pluck('id_tugas')->all();
        $menunggu = $tugasAktif->reject(fn ($t) => in_array($t->id_tugas, $sayaKirim, true))->take(6);

        $nilai = Nilai::where('id_siswa', $id)->avg('skor');
        $hadir = Absensi::where('id_siswa', $id)->where('status', 'hadir')->count();
        $total = Absensi::where('id_siswa', $id)->count();

        return [
            'judul' => 'Belajar Saya',
            'kartu' => [
                ['label' => 'Kelas saya', 'nilai' => count($kelas), 'satu' => 'kelas', 'rute' => 'kelas.index'],
                ['label' => 'Materi tersedia', 'nilai' => Materi::whereIn('id_topik', DB::table('topik')->whereIn('id_bab', DB::table('bab')->whereIn('id_mapel', DB::table('kelas')->whereIn('id_kelas', $kelas ?: [0])->pluck('id_mapel'))->pluck('id_bab'))->pluck('id_topik'))->count(), 'satu' => 'materi', 'rute' => 'materi.index'],
                ['label' => 'Tugas menunggu', 'nilai' => $menunggu->count(), 'satu' => 'tenggat', 'rute' => 'pengumpulan.index'],
                ['label' => 'Jawaban terkirim', 'nilai' => count($sayaKirim), 'satu' => 'pengumpulan', 'rute' => 'pengumpulan.index'],
                ['label' => 'Rata-rata nilai', 'nilai' => $nilai ? round($nilai, 1) : '—', 'satu' => 'dari 100', 'rute' => 'nilai.index'],
                ['label' => 'Kehadiran', 'nilai' => $total ? round($hadir / $total * 100). '%' : '—', 'satu' => "$hadir dari $total pertemuan", 'rute' => 'absensi.index'],
                ['label' => 'Topik forum saya', 'nilai' => TopikDiskusi::where('id_pembuat', $user->id_pengguna)->count(), 'satu' => 'topik', 'rute' => 'forum.index'],
                ['label' => 'Balasan masuk', 'nilai' => BalasanDiskusi::whereIn('id_topik_diskusi', TopikDiskusi::where('id_pembuat', $user->id_pengguna)->pluck('id_topik_diskusi'))->count(), 'satu' => 'balasan', 'rute' => 'forum.index'],
            ],
            'menunggu' => $menunggu,
            'pengumuman' => Pengumuman::where('status', 'tayang')->orderByDesc('tanggal_tayang')->limit(5)->get(),
            'program' => \App\Models\ProgramPendidikan::where('status', 'dibuka')->limit(4)->get(),
            'bimbingan' => PermintaanBimbingan::with('pengajar')->where('id_siswa', $id)->latest('id_bimbingan')->limit(5)->get(),
            'percakapan' => PercakapanPribadi::with('pengajar')->where('id_siswa', $id)->limit(5)->get(),
        ];
    }
}
