<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\LogAudit;
use App\Models\Materi;
use App\Models\Pengajar;
use App\Models\Pengumuman;
use App\Models\Siswa;
use App\Models\TopikDiskusi;
use App\Models\Tugas;
use Illuminate\Support\Facades\DB;

/**
 * Beranda dengan sudut pandang (POV) berbeda per peran: Admin, Pengajar, dan Siswa (Sprint 1).
 */
class DashboardController extends Controller
{
    public function beranda()
    {
        $user = auth()->user();

        return match ($user->peran) {
            'admin' => view('dashboard.beranda_admin', $this->admin()),
            'pengajar' => view('dashboard.beranda_pengajar', $this->pengajar($user)),
            default => view('dashboard.beranda_siswa', $this->siswa($user)),
        };
    }

    /** Paket statistik untuk kartu di beranda Admin. */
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
                ['label' => 'Kelas aktif', 'nilai' => Kelas::where('status_aktif', true)->count(), 'satu' => 'kelas', 'rute' => 'kelas.index'],
                ['label' => 'Materi terbit', 'nilai' => Materi::count(), 'satu' => 'berkas', 'rute' => 'materi.index'],
                ['label' => 'Pengumuman', 'nilai' => Pengumuman::count(), 'satu' => 'pengumuman', 'rute' => 'pengumuman.index'],
            ],
            'jenjang' => $perJenjang,
            'audit' => LogAudit::with('pengguna')->latest('id_audit')->limit(12)->get(),
        ];
    }

    protected function pengajar($user): array
    {
        $pengajar = $user->pengajar;
        $id = $pengajar->id_pengajar ?? 0;
        $kelas = Kelas::where('id_pengajar', $id)->pluck('id_kelas')->all();

        return [
            'judul' => 'Ruang Kerja Pengajar',
            'kartu' => [
                ['label' => 'Kelas yang saya ampu', 'nilai' => count($kelas), 'satu' => 'kelas', 'rute' => 'kelas.index'],
                ['label' => 'Siswa di kelas saya', 'nilai' => DB::table('anggota_kelas')->whereIn('id_kelas', $kelas ?: [0])->distinct('id_siswa')->count('id_siswa'), 'satu' => 'siswa', 'rute' => 'kelas.index'],
                ['label' => 'Materi saya unggah', 'nilai' => Materi::where('id_pengajar', $id)->count(), 'satu' => 'materi', 'rute' => 'materi.index'],
                ['label' => 'Tugas berjalan', 'nilai' => Tugas::where('id_pengajar', $id)->where('status', 'terbit')->count(), 'satu' => 'tugas', 'rute' => 'tugas.index'],
            ],
            'kelas' => Kelas::with('mataPelajaran', 'siswa')->where('id_pengajar', $id)->limit(6)->get(),
            'tenggat' => Tugas::with('kelasRelasi')->where('id_pengajar', $id)->where('status', 'terbit')->orderBy('batas_waktu')->limit(6)->get(),
            'forum' => TopikDiskusi::with('pembuat')->whereIn('id_kelas', $kelas ?: [0])->latest('id_topik_diskusi')->limit(6)->get(),
        ];
    }

    protected function siswa($user): array
    {
        $siswa = $user->siswa;
        $id = $siswa->id_siswa ?? 0;
        $kelas = DB::table('anggota_kelas')->where('id_siswa', $id)->pluck('id_kelas')->all();

        $tugasAktif = Tugas::with('kelasRelasi')->whereIn('id_kelas', $kelas ?: [0])->where('status', 'terbit')->orderBy('batas_waktu')->limit(6)->get();
        $hadir = Absensi::where('id_siswa', $id)->where('status', 'hadir')->count();
        $total = Absensi::where('id_siswa', $id)->count();

        return [
            'judul' => 'Belajar Saya',
            'kartu' => [
                ['label' => 'Kelas saya', 'nilai' => count($kelas), 'satu' => 'kelas', 'rute' => 'kelas.index'],
                ['label' => 'Materi tersedia', 'nilai' => Materi::whereIn('id_topik', DB::table('topik')->whereIn('id_bab', DB::table('bab')->whereIn('id_mapel', DB::table('kelas')->whereIn('id_kelas', $kelas ?: [0])->pluck('id_mapel'))->pluck('id_bab'))->pluck('id_topik'))->count(), 'satu' => 'materi', 'rute' => 'materi.index'],
                ['label' => 'Kehadiran', 'nilai' => $total ? round($hadir / $total * 100).'%' : '—', 'satu' => "$hadir dari $total pertemuan", 'rute' => 'absensi.index'],
                ['label' => 'Topik forum saya', 'nilai' => TopikDiskusi::where('id_pembuat', $user->id_pengguna)->count(), 'satu' => 'topik', 'rute' => 'pbi_forum.index'],
            ],
            'menunggu' => $tugasAktif,
            'pengumuman' => Pengumuman::where('status', 'tayang')->orderByDesc('tanggal_tayang')->limit(5)->get(),
        ];
    }
}
