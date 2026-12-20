<?php

/*
| Definisi Product Backlog Item BelajarYuk — Sprint 1.
|
| Cakupan Sprint 1:
|   INF-01, INF-02, PBI-01, PBI-02, PBI-04, PBI-05, PBI-06,
|   PBI-07, PBI-08, PBI-10, PBI-14, PBI-16, PBI-19 (+ INF-03 notifikasi & audit).
*/

return [

    // ─── Tiara Nurul Islami (Manajemen Pengguna) ───────────────────────────
    'PBI-01' => [
        'pbi' => 'PBI-01', 'cakupan_modul' => 'PBI-01, PBI-02 & INF-02', 'pic' => 'Tiara Nurul Islami',
        'slug' => 'siswa', 'model' => App\Models\Siswa::class, 'kelompok' => 'Manajemen Pengguna',
        'label' => 'Data Siswa', 'satu' => 'Siswa',
        'manage' => ['admin'], 'read' => ['admin', 'pengajar'], 'own' => null,
        'columns' => ['nis', 'pengguna.nama', 'jenjang.nama', 'alamat'],
        'column_labels' => [
            'pengguna.nama' => 'Nama Siswa',
            'jenjang.nama' => 'Jenjang Pendidikan',
        ],
        'fields' => [
            ['name' => 'id_pengguna', 'label' => 'Akun pengguna', 'type' => 'source', 'source' => App\Models\Pengguna::class, 'label_col' => 'nama', 'saring' => ['peran' => 'siswa'], 'rules' => 'required', 'hint' => 'Hanya akun berperan siswa'],
            ['name' => 'nis', 'label' => 'NIS', 'type' => 'text', 'rules' => 'required|digits:10|unique:siswa,nis', 'hint' => '10 digit angka'],
            ['name' => 'id_jenjang', 'label' => 'Jenjang pendidikan', 'type' => 'source', 'source' => App\Models\JenjangPendidikan::class, 'label_col' => 'nama', 'rules' => 'nullable'],
            ['name' => 'tanggal_lahir', 'label' => 'Tanggal lahir', 'type' => 'date', 'rules' => 'nullable|date'],
            ['name' => 'alamat', 'label' => 'Alamat', 'type' => 'textarea', 'rules' => 'nullable'],
        ],
    ],

    'PBI-02' => [
        'pbi' => 'PBI-02', 'cakupan_modul' => 'PBI-01, PBI-02 & INF-02', 'pic' => 'Tiara Nurul Islami',
        'slug' => 'pengajar', 'model' => App\Models\Pengajar::class, 'kelompok' => 'Manajemen Pengguna',
        'label' => 'Profil Pengajar', 'satu' => 'Pengajar',
        'manage' => ['admin'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => null,
        'columns' => ['nidn', 'pengguna.nama', 'pendidikan_terakhir'],
        'kolom_terbatas' => ['nidn' => ['admin', 'pengajar']],
        'fields' => [
            ['name' => 'id_pengguna', 'label' => 'Akun pengguna', 'type' => 'source', 'source' => App\Models\Pengguna::class, 'label_col' => 'nama', 'saring' => ['peran' => 'pengajar'], 'rules' => 'required', 'hint' => 'Hanya akun berperan pengajar'],
            ['name' => 'nidn', 'label' => 'NIDN', 'type' => 'text', 'rules' => 'required|digits:12|unique:pengajar,nidn', 'hint' => '12 digit angka'],
            ['name' => 'biografi', 'label' => 'Biografi', 'type' => 'textarea', 'rules' => 'nullable'],
            ['name' => 'pendidikan_terakhir', 'label' => 'Pendidikan terakhir', 'type' => 'text', 'rules' => 'nullable'],
        ],
    ],

    // ─── Ramdani Cahyo Bagaskara (Data Induk Akademik) ─────────────────────
    'PBI-04' => [
        'pbi' => 'PBI-04', 'cakupan_modul' => 'PBI-04 s/d PBI-06', 'pic' => 'Ramdani Cahyo Bagaskara',
        'slug' => 'jenjang', 'model' => App\Models\JenjangPendidikan::class, 'kelompok' => 'Data Induk Akademik',
        'label' => 'Jenjang Pendidikan', 'satu' => 'Jenjang',
        'manage' => ['admin'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => null,
        'columns' => ['nama', 'deskripsi', 'urutan'],
        'block_delete_if_used' => ['siswa' => 'id_jenjang', 'mata_pelajaran' => 'id_jenjang'],
        'fields' => [
            ['name' => 'nama', 'label' => 'Nama jenjang', 'type' => 'text', 'rules' => 'required|unique:jenjang_pendidikan,nama'],
            ['name' => 'deskripsi', 'label' => 'Deskripsi', 'type' => 'textarea', 'rules' => 'nullable'],
            ['name' => 'urutan', 'label' => 'Urutan', 'type' => 'number', 'rules' => 'required|integer|min:1'],
        ],
    ],

    'PBI-05' => [
        'pbi' => 'PBI-05', 'cakupan_modul' => 'PBI-04 s/d PBI-06', 'pic' => 'Ramdani Cahyo Bagaskara',
        'slug' => 'mapel', 'model' => App\Models\MataPelajaran::class, 'kelompok' => 'Data Induk Akademik',
        'label' => 'Mata Pelajaran', 'satu' => 'Mata Pelajaran',
        'manage' => ['admin'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => null,
        'columns' => ['kode', 'nama', 'jenjang.nama'],
        'block_delete_if_used' => ['bab' => 'id_mapel', 'kelas' => 'id_mapel'],
        'fields' => [
            ['name' => 'kode', 'label' => 'Kode', 'type' => 'text', 'rules' => 'required|string|min:3|max:20|unique:mata_pelajaran,kode', 'hint' => '3-20 karakter'],
            ['name' => 'nama', 'label' => 'Nama mata pelajaran', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'id_jenjang', 'label' => 'Jenjang induk', 'type' => 'source', 'source' => App\Models\JenjangPendidikan::class, 'label_col' => 'nama', 'rules' => 'required'],
        ],
    ],

    'PBI-06' => [
        'pbi' => 'PBI-06', 'cakupan_modul' => 'PBI-04 s/d PBI-06', 'pic' => 'Ramdani Cahyo Bagaskara',
        'slug' => 'kelas', 'model' => App\Models\Kelas::class, 'kelompok' => 'Data Induk Akademik',
        'label' => 'Kelas Pembelajaran', 'satu' => 'Kelas',
        'manage' => ['pengajar', 'admin'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'anggota',
        'columns' => ['nama', 'mataPelajaran.nama', 'pengajar.pengguna.nama', 'tahun_ajaran', 'status_aktif'],
        'pivot' => ['table' => 'anggota_kelas', 'self' => 'id_kelas', 'other' => 'id_siswa',
                    'other_model' => App\Models\Siswa::class, 'other_label' => 'Anggota kelas', 'other_label_col' => 'pengguna.nama',
                    'extra' => ['bergabung_pada' => 'now']],
        'fields' => [
            ['name' => 'nama', 'label' => 'Nama kelas', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'id_mapel', 'label' => 'Mata pelajaran', 'type' => 'source', 'source' => App\Models\MataPelajaran::class, 'label_col' => 'nama', 'rules' => 'required'],
            ['name' => 'id_pengajar', 'label' => 'Pengampu', 'type' => 'source', 'source' => App\Models\Pengajar::class, 'label_col' => 'pengguna.nama', 'auto' => 'pengajar', 'rules' => 'required'],
            ['name' => 'tahun_ajaran', 'label' => 'Tahun ajaran', 'type' => 'text', 'rules' => 'required|string|min:7|max:11', 'hint' => 'contoh 2026/2027'],
            ['name' => 'kuota', 'label' => 'Kuota', 'type' => 'number', 'rules' => 'required|integer|min:1'],
            ['name' => 'status_aktif', 'label' => 'Status aktif', 'type' => 'checkbox', 'rules' => 'nullable'],
        ],
    ],

    // ─── Muhammad Manhal Syariffudin (Konten Pembelajaran: Bab > Topik > Materi) ───
    'PBI-07' => [
        'pbi' => 'PBI-08 & PBI-07', 'cakupan_modul' => 'PBI-08 Bab & Topik ➔ PBI-07 Materi Belajar', 'pic' => 'Muhammad Manhal Syariffudin',
        'slug' => 'materi', 'model' => App\Models\Materi::class, 'kelompok' => 'Konten Pembelajaran',
        'label' => 'Bab, Topik & Materi Belajar', 'satu' => 'Materi',
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'kelas',
        'lewat_kelas' => ['topik.bab', 'id_mapel'],
        'dengan' => ['topik.bab.mataPelajaran'],
        'columns' => ['judul', 'tipe', 'topik.judul', 'unggah_pada'],
        'fields' => [
            ['name' => 'id_topik', 'label' => 'Topik', 'type' => 'source', 'source' => App\Models\Topik::class, 'label_col' => 'judul', 'label_tambahan' => 'bab.judul', 'rules' => 'required'],
            ['name' => 'id_pengajar', 'label' => 'Pengajar', 'type' => 'source', 'source' => App\Models\Pengajar::class, 'label_col' => 'pengguna.nama', 'auto' => 'pengajar', 'rules' => 'nullable'],
            ['name' => 'tipe', 'label' => 'Tipe', 'type' => 'choice', 'options' => ['pdf' => 'PDF', 'video' => 'Video', 'teks' => 'Teks'], 'rules' => 'required'],
            ['name' => 'judul', 'label' => 'Judul', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'isi_teks', 'label' => 'Isi teks', 'type' => 'textarea', 'rules' => 'nullable'],
            ['name' => 'tautan', 'label' => 'Tautan', 'type' => 'text', 'rules' => 'nullable', 'hint' => 'Alamat halaman atau video, misalnya https://...'],
            ['name' => 'path_berkas', 'label' => 'Berkas materi', 'type' => 'file', 'mimes' => 'pdf,doc,docx,ppt,pptx,xls,xlsx,zip,mp4', 'max_kb' => 20480, 'rules' => 'nullable', 'hint' => 'PDF, dokumen, slide, atau video maksimal 20 MB'],
        ],
    ],

    'PBI-08' => [
        'pbi' => 'PBI-08', 'cakupan_modul' => 'PBI-08 Bab & Topik ➔ PBI-07 Materi Belajar', 'pic' => 'Muhammad Manhal Syariffudin',
        'slug' => 'bab', 'model' => App\Models\Bab::class, 'kelompok' => 'Konten Pembelajaran',
        'label' => 'Bab dan Topik', 'satu' => 'Bab', 'hide_menu' => true,
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => null,
        'columns' => ['judul', 'mataPelajaran.nama', 'urutan'],
        'block_delete_if_used' => ['topik' => 'id_bab'],
        'fields' => [
            ['name' => 'id_mapel', 'label' => 'Mata pelajaran', 'type' => 'source', 'source' => App\Models\MataPelajaran::class, 'label_col' => 'nama', 'rules' => 'required'],
            ['name' => 'judul', 'label' => 'Judul bab', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'urutan', 'label' => 'Urutan', 'type' => 'number', 'rules' => 'required|integer|min:1'],
        ],
    ],

    'PBI-08b' => [
        'pbi' => 'PBI-08', 'cakupan_modul' => 'PBI-07 s/d PBI-08', 'pic' => 'Muhammad Manhal Syariffudin',
        'slug' => 'topik', 'model' => App\Models\Topik::class, 'kelompok' => 'Konten Pembelajaran',
        'label' => 'Topik', 'satu' => 'Topik', 'hide_menu' => true,
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => null,
        'columns' => ['judul', 'bab.judul', 'urutan'],
        'block_delete_if_used' => ['materi' => 'id_topik'],
        'fields' => [
            ['name' => 'id_bab', 'label' => 'Bab induk', 'type' => 'source', 'source' => App\Models\Bab::class, 'label_col' => 'judul', 'rules' => 'required'],
            ['name' => 'judul', 'label' => 'Judul topik', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'urutan', 'label' => 'Urutan', 'type' => 'number', 'rules' => 'required|integer|min:1'],
        ],
    ],

    // ─── Bayu Samudera (Penugasan dan Evaluasi) ────────────────────────────
    'PBI-10' => [
        'pbi' => 'PBI-10', 'cakupan_modul' => 'PBI-10', 'pic' => 'Bayu Samudera',
        'slug' => 'tugas', 'model' => App\Models\Tugas::class, 'kelompok' => 'Penugasan dan Evaluasi',
        'label' => 'Tugas', 'satu' => 'Tugas',
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'kelas',
        'columns' => ['judul', 'kelasRelasi.nama', 'batas_waktu', 'status', 'metode_pengumpulan'],
        'block_delete_if_used' => ['pengumpulan_tugas' => 'id_tugas'],
        'fields' => [
            ['name' => 'id_kelas', 'label' => 'Kelas penerima', 'type' => 'source', 'source' => App\Models\Kelas::class, 'label_col' => 'nama', 'rules' => 'required'],
            ['name' => 'id_pengajar', 'label' => 'Pengajar', 'type' => 'source', 'source' => App\Models\Pengajar::class, 'label_col' => 'pengguna.nama', 'auto' => 'pengajar', 'rules' => 'required'],
            ['name' => 'judul', 'label' => 'Judul tugas', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'deskripsi', 'label' => 'Deskripsi', 'type' => 'textarea', 'rules' => 'nullable'],
            ['name' => 'batas_waktu', 'label' => 'Batas waktu', 'type' => 'datetime', 'rules' => 'required|date'],
            ['name' => 'metode_pengumpulan', 'label' => 'Cara pengumpulan yang diminta', 'type' => 'choice',
             'options' => ['berkas' => 'Unggah berkas (PDF/DOCX/PPT)', 'tautan' => 'Salin tautan (video/Drive)', 'ketikan' => 'Ketik jawaban langsung'],
             'rules' => 'required', 'hint' => 'Siswa hanya bisa mengumpulkan sesuai cara yang Anda pilih di sini'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'choice', 'options' => ['draf' => 'Draf', 'terbit' => 'Terbit', 'tutup' => 'Tutup'], 'rules' => 'required'],
        ],
    ],

    // ─── Hans Dhika Slamet (Penilaian dan Pemantauan) ──────────────────────
    'PBI-14' => [
        'pbi' => 'PBI-14', 'cakupan_modul' => 'PBI-14', 'pic' => 'Hans Dhika Slamet',
        'slug' => 'absensi', 'model' => App\Models\Absensi::class, 'kelompok' => 'Penilaian dan Pemantauan',
        'label' => 'Kehadiran', 'satu' => 'Absensi',
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'siswa',
        'columns' => ['sesi.nama', 'siswa.pengguna.nama', 'tanggal_pertemuan', 'status', 'keterangan'],
        'fields' => [
            ['name' => 'id_kelas', 'label' => 'Kelas', 'type' => 'source', 'source' => App\Models\Kelas::class, 'label_col' => 'nama', 'penyaring' => 'kelas_pengajar', 'rules' => 'required'],
            ['name' => 'id_siswa', 'label' => 'Siswa', 'type' => 'source', 'source' => App\Models\Siswa::class, 'label_col' => 'pengguna.nama', 'penyaring' => 'siswa_kelas_pengajar', 'rules' => 'required'],
            ['name' => 'id_sesi', 'label' => 'Sesi pertemuan', 'type' => 'source', 'source' => App\Models\SesiAbsensi::class, 'label_col' => 'nama', 'label_tambahan' => 'kelas.nama', 'penyaring' => 'sesi_kelas_pengajar', 'rules' => 'required|integer|exists:sesi_absensi,id_sesi'],
            ['name' => 'tanggal_pertemuan', 'label' => 'Tanggal pertemuan', 'type' => 'date', 'rules' => 'required|date'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'choice', 'options' => ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'], 'rules' => 'required'],
            ['name' => 'keterangan', 'label' => 'Keterangan', 'type' => 'textarea', 'rules' => 'nullable'],
        ],
    ],

    // ─── Ahmad Dzakki Nafiis Naaaifah (Interaksi dan Konsultasi) ───────────
    'PBI-16' => [
        'pbi' => 'PBI-16', 'cakupan_modul' => 'PBI-16', 'pic' => 'Ahmad Dzakki Nafiis Naaaifah',
        'slug' => 'forum', 'route_prefix' => 'pbi_forum', 'model' => App\Models\TopikDiskusi::class, 'kelompok' => 'Interaksi dan Konsultasi',
        'label' => 'Forum Diskusi Publik', 'satu' => 'Topik diskusi',
        'manage' => ['admin', 'pengajar', 'siswa'], 'moderasi' => ['admin', 'pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => null,
        'columns' => ['judul', 'pembuat.nama', 'status', 'dibuat_pada'],
        'child' => ['model' => App\Models\BalasanDiskusi::class, 'fk' => 'id_topik_diskusi', 'label' => 'Balasan',
                    'manage' => ['admin', 'pengajar', 'siswa'],
                    'fields' => [['name' => 'id_penulis', 'label' => 'Penulis', 'type' => 'source', 'source' => App\Models\Pengguna::class, 'label_col' => 'nama', 'rules' => 'required'],
                                 ['name' => 'isi', 'label' => 'Isi balasan', 'type' => 'textarea', 'rules' => 'required'],
                                 ['name' => 'diterima_sebagai_jawaban_utama', 'label' => 'Jawaban utama', 'type' => 'checkbox', 'rules' => 'nullable']]],
        'fields' => [
            ['name' => 'id_kelas', 'label' => 'Kelas', 'type' => 'source', 'source' => App\Models\Kelas::class, 'label_col' => 'nama', 'rules' => 'nullable'],
            ['name' => 'id_pembuat', 'label' => 'Pembuat', 'type' => 'source', 'source' => App\Models\Pengguna::class, 'label_col' => 'nama', 'rules' => 'required'],
            ['name' => 'judul', 'label' => 'Judul topik', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'isi', 'label' => 'Isi pertanyaan', 'type' => 'textarea', 'rules' => 'required'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'choice', 'options' => ['buka' => 'Buka', 'tertutup' => 'Tertutup', 'arsip' => 'Arsip'], 'rules' => 'required'],
        ],
    ],

    'PBI-17' => [
        'pbi' => 'PBI-17', 'cakupan_modul' => 'PBI-17', 'pic' => 'Ahmad Dzakki Nafiis Naaaifah',
        'slug' => 'percakapan', 'tampilan' => 'chat', 'model' => App\Models\PercakapanPribadi::class, 'kelompok' => 'Interaksi dan Konsultasi',
        'label' => 'Percakapan Pribadi', 'satu' => 'Percakapan',
        'manage' => ['siswa', 'pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'peserta',
        'columns' => ['siswa.pengguna.nama', 'pengajar.pengguna.nama', 'status', 'terbuka_pada'],
        'child' => ['model' => App\Models\PesanPribadi::class, 'fk' => 'id_percakapan', 'label' => 'Pesan',
                    'manage' => ['siswa', 'pengajar'],
                    'fields' => [['name' => 'id_pengguna_pengirim', 'label' => 'Pengirim', 'type' => 'source', 'source' => App\Models\Pengguna::class, 'label_col' => 'nama', 'rules' => 'required'],
                                 ['name' => 'isi', 'label' => 'Isi pesan', 'type' => 'textarea', 'rules' => 'required'],
                                 ['name' => 'dibaca_pada', 'label' => 'Dibaca pada', 'type' => 'datetime', 'rules' => 'nullable']]],
        'fields' => [
            ['name' => 'id_siswa', 'label' => 'Siswa', 'type' => 'source', 'source' => App\Models\Siswa::class, 'label_col' => 'pengguna.nama', 'auto' => 'siswa', 'rules' => 'required'],
            ['name' => 'id_pengajar', 'label' => 'Pengajar', 'type' => 'source', 'source' => App\Models\Pengajar::class, 'label_col' => 'pengguna.nama', 'auto' => 'pengajar', 'rules' => 'required'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'choice', 'options' => ['terbuka' => 'Terbuka', 'tertutup' => 'Tertutup'], 'rules' => 'required'],
        ],
    ],

    // ─── M. Zacky Dhaffary (Informasi Publik) ──────────────────────────────

    'PBI-18' => [
        'pbi' => 'PBI-18', 'cakupan_modul' => 'PBI-16 s/d PBI-18', 'pic' => 'Ahmad Dzakki Nafiis Naaaifah',
        'slug' => 'bimbingan', 'model' => App\Models\PermintaanBimbingan::class, 'kelompok' => 'Interaksi dan Konsultasi',
        'label' => 'Penjadwalan Bimbingan', 'satu' => 'Bimbingan',
        'manage' => ['admin', 'pengajar', 'siswa'], 'read' => ['admin', 'pengajar', 'siswa'],
        'columns' => ['topik', 'slot_waktu', 'status'],
        'fields' => [
            ['name' => 'topik', 'label' => 'Topik', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'slot_waktu', 'label' => 'Slot waktu', 'type' => 'datetime', 'rules' => 'required|date'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'choice', 'options' => ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'], 'rules' => 'required'],
        ],
    ],

    'PBI-19' => [
        'pbi' => 'PBI-19', 'cakupan_modul' => 'PBI-19 & INF-01', 'pic' => 'Zacky Dhaffary',
        'slug' => 'pengumuman', 'model' => App\Models\Pengumuman::class, 'kelompok' => 'Informasi Publik',
        'label' => 'Pengumuman', 'satu' => 'Pengumuman',
        'manage' => ['admin'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => null,
        'columns' => ['judul', 'tanggal_tayang', 'peran_sasaran', 'status'],
        'fields' => [
            ['name' => 'id_pembuat', 'label' => 'Pembuat', 'type' => 'source', 'source' => App\Models\Pengguna::class, 'label_col' => 'nama', 'rules' => 'required'],
            ['name' => 'judul', 'label' => 'Judul', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'isi', 'label' => 'Isi', 'type' => 'textarea', 'rules' => 'required'],
            ['name' => 'tanggal_tayang', 'label' => 'Tanggal tayang', 'type' => 'datetime', 'rules' => 'nullable|date'],
            ['name' => 'peran_sasaran', 'label' => 'Peran sasaran', 'type' => 'choice', 'options' => ['semua' => 'Semua', 'siswa' => 'Siswa', 'pengajar' => 'Pengajar'], 'rules' => 'required'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'choice', 'options' => ['draf' => 'Draf', 'terjadwal' => 'Terjadwal', 'tayang' => 'Tayang', 'arsip' => 'Arsip'], 'rules' => 'required'],
        ],
    ],

    // ─── Infrastruktur pendukung (notifikasi lonceng & jejak audit) ────────
    'INF-03a' => [
        'pbi' => 'INF-01', 'cakupan_modul' => 'PBI-19 & INF-01', 'pic' => 'Zacky Dhaffary',
        'slug' => 'notifikasi', 'model' => App\Models\Notifikasi::class, 'kelompok' => 'Infrastruktur',
        'label' => 'Notifikasi', 'satu' => 'Notifikasi', 'hide_menu' => true,
        'manage' => ['admin'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'penerima',
        'tandai_dibaca' => true,
        'columns' => ['tipe', 'isi', 'dikirim_pada', 'dibaca_pada'],
        'fields' => [
            ['name' => 'id_penerima', 'label' => 'Penerima', 'type' => 'source', 'source' => App\Models\Pengguna::class, 'label_col' => 'nama', 'rules' => 'required'],
            ['name' => 'tipe', 'label' => 'Tipe', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'isi', 'label' => 'Isi', 'type' => 'textarea', 'rules' => 'required'],
        ],
    ],

    'INF-03b' => [
        'pbi' => 'INF-02', 'cakupan_modul' => 'PBI-01, PBI-02 & INF-02', 'pic' => 'Tiara Nurul Islami',
        'slug' => 'audit', 'model' => App\Models\LogAudit::class, 'kelompok' => 'Infrastruktur',
        'label' => 'Log Audit', 'satu' => 'Catatan audit', 'hide_menu' => true,
        'manage' => [], 'read' => ['admin'], 'own' => null, 'read_only' => true,
        'columns' => ['waktu', 'pengguna.nama', 'aksi', 'tabel_terdampak', 'id_baris'],
        'fields' => [],
    ],
];
