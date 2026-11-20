<?php

/*
| Definisi 21 Product Backlog Item BelajarYuk.
|
| Setiap entri dipakai ResourceController untuk membangkitkan delapan endpoint
| (POST, GET daftar, GET detail, PUT, PATCH, DELETE) beserta formulirnya, sehingga
| siklus CRUD tiap PBI dapat ditelusuri dari satu tempat.
|
|   manage : peran yang boleh membuat/mengubah/menghapus
|   read   : peran yang boleh melihat daftar
|   own    : pembatas baris, 'siswa'|'pengajar'|'pembuat'|'peserta' berarti pengguna
|            hanya melihat baris yang menyangkut dirinya
|   fields : definition formulir; type select_with_source memakai model sumber
*/

return [

    // ─── Tiara Nurul Islami ────────────────────────────────────────────────
    'PBI-01' => [
        'slug' => 'siswa', 'model' => App\Models\Siswa::class, 'kelompok' => 'Manajemen Pengguna',
        'label' => 'Data Siswa', 'satu' => 'Siswa',
        'manage' => ['admin'], 'read' => ['admin', 'pengajar'], 'own' => null,
        'columns' => ['nis', 'pengguna.nama', 'jenjang.nama', 'alamat'],
        'fields' => [
            ['name' => 'id_pengguna', 'label' => 'Akun pengguna', 'type' => 'source', 'source' => App\Models\Pengguna::class, 'label_col' => 'nama', 'saring' => ['peran' => 'siswa'], 'rules' => 'required', 'hint' => 'Hanya akun berperan siswa'],
            ['name' => 'nis', 'label' => 'NIS', 'type' => 'text', 'rules' => 'required|digits:10|unique:siswa,nis', 'hint' => '10 digit angka'],
            ['name' => 'id_jenjang', 'label' => 'Jenjang pendidikan', 'type' => 'source', 'source' => App\Models\JenjangPendidikan::class, 'label_col' => 'nama', 'rules' => 'nullable'],
            ['name' => 'tanggal_lahir', 'label' => 'Tanggal lahir', 'type' => 'date', 'rules' => 'nullable|date'],
            ['name' => 'alamat', 'label' => 'Alamat', 'type' => 'textarea', 'rules' => 'nullable'],
        ],
    ],

    'PBI-02' => [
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

    'PBI-03' => [
        'slug' => 'keahlian', 'model' => App\Models\KeahlianPengajar::class, 'kelompok' => 'Manajemen Pengguna',
        'label' => 'Keahlian Pengajar', 'satu' => 'Keahlian',
        'manage' => ['admin'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => null,
        'pivot' => ['table' => 'pengajar_keahlian', 'self' => 'id_keahlian', 'other' => 'id_pengajar',
                    'other_model' => App\Models\Pengajar::class, 'other_label' => 'Pengajar', 'other_label_col' => 'pengguna.nama',
                    'block_delete_if_used' => ['pengajar_keahlian' => 'id_keahlian']],
        'columns' => ['kode', 'nama_bidang', 'deskripsi'],
        'fields' => [
            ['name' => 'kode', 'label' => 'Kode bidang', 'type' => 'text', 'rules' => 'required|string|min:3|max:20|unique:keahlian_pengajar,kode', 'hint' => '3-20 karakter'],
            ['name' => 'nama_bidang', 'label' => 'Nama bidang', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'deskripsi', 'label' => 'Deskripsi', 'type' => 'textarea', 'rules' => 'nullable'],
        ],
    ],

    // ─── Ramdani Cahyo Bagaskara ───────────────────────────────────────────
    'PBI-04' => [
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
        'slug' => 'mapel', 'model' => App\Models\MataPelajaran::class, 'kelompok' => 'Data Induk Akademik',
        'label' => 'Mata Pelajaran', 'satu' => 'Mata Pelajaran',
        'manage' => ['admin'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => null,
        'columns' => ['kode', 'nama', 'jenjang.nama'],
        'block_delete_if_used' => ['bab' => 'id_mapel', 'soal' => 'id_mapel', 'kelas' => 'id_mapel'],
        'fields' => [
            ['name' => 'kode', 'label' => 'Kode', 'type' => 'text', 'rules' => 'required|string|min:3|max:20|unique:mata_pelajaran,kode', 'hint' => '3-20 karakter'],
            ['name' => 'nama', 'label' => 'Nama mata pelajaran', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'id_jenjang', 'label' => 'Jenjang induk', 'type' => 'source', 'source' => App\Models\JenjangPendidikan::class, 'label_col' => 'nama', 'rules' => 'required'],
        ],
    ],

    'PBI-06' => [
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

    // ─── Muhammad Manhal Syariffudin ───────────────────────────────────────
    'PBI-07' => [
        'slug' => 'materi', 'model' => App\Models\Materi::class, 'kelompok' => 'Konten Pembelajaran',
        'label' => 'Materi Belajar', 'satu' => 'Materi',
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'kelas',
        'lewat_kelas' => ['topik.bab', 'id_mapel'],
        'columns' => ['judul', 'tipe', 'topik.judul', 'unggah_pada'],
        'fields' => [
            ['name' => 'id_topik', 'label' => 'Topik', 'type' => 'source', 'source' => App\Models\Topik::class, 'label_col' => 'judul', 'rules' => 'required'],
            ['name' => 'id_pengajar', 'label' => 'Pengajar', 'type' => 'source', 'source' => App\Models\Pengajar::class, 'label_col' => 'pengguna.nama', 'auto' => 'pengajar', 'rules' => 'nullable'],
            ['name' => 'tipe', 'label' => 'Tipe', 'type' => 'choice', 'options' => ['pdf' => 'PDF', 'video' => 'Video', 'teks' => 'Teks'], 'rules' => 'required'],
            ['name' => 'judul', 'label' => 'Judul', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'isi_teks', 'label' => 'Isi teks', 'type' => 'textarea', 'rules' => 'nullable'],
            ['name' => 'tautan', 'label' => 'Tautan', 'type' => 'text', 'rules' => 'nullable', 'hint' => 'Alamat halaman atau video, misalnya https://...'],
            ['name' => 'path_berkas', 'label' => 'Berkas materi', 'type' => 'file', 'mimes' => 'pdf,doc,docx,ppt,pptx,xls,xlsx,zip,mp4', 'max_kb' => 20480, 'rules' => 'nullable', 'hint' => 'PDF, dokumen, slide, atau video maksimal 20 MB'],
        ],
    ],

    'PBI-08' => [
        'slug' => 'bab', 'model' => App\Models\Bab::class, 'kelompok' => 'Konten Pembelajaran',
        'label' => 'Bab dan Topik', 'satu' => 'Bab',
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
        'slug' => 'topik', 'model' => App\Models\Topik::class, 'kelompok' => 'Konten Pembelajaran',
        'label' => 'Topik', 'satu' => 'Topik', 'hide_menu' => true,
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => null,
        'columns' => ['judul', 'bab.judul', 'urutan'],
        'block_delete_if_used' => ['materi' => 'id_topik', 'soal' => 'id_topik'],
        'fields' => [
            ['name' => 'id_bab', 'label' => 'Bab induk', 'type' => 'source', 'source' => App\Models\Bab::class, 'label_col' => 'judul', 'rules' => 'required'],
            ['name' => 'judul', 'label' => 'Judul topik', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'urutan', 'label' => 'Urutan', 'type' => 'number', 'rules' => 'required|integer|min:1'],
        ],
    ],

    'PBI-09' => [
        'slug' => 'soal', 'model' => App\Models\Soal::class, 'kelompok' => 'Konten Pembelajaran',
        'label' => 'Bank Soal dan Kunci', 'satu' => 'Soal',
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar'], 'own' => null,
        'columns' => ['pernyataan', 'tipe', 'mataPelajaran.nama', 'versi', 'status'],
        'block_delete_if_used' => ['kuis_soal' => 'id_soal'],
        'child' => ['model' => App\Models\KunciJawaban::class, 'fk' => 'id_soal', 'label' => 'Kunci jawaban',
                    'fields' => [['name' => 'jawaban_benar', 'label' => 'Jawaban benar', 'type' => 'textarea', 'rules' => 'required'],
                                 ['name' => 'pembahasan', 'label' => 'Pembahasan', 'type' => 'textarea', 'rules' => 'nullable']]],
        'fields' => [
            ['name' => 'id_mapel', 'label' => 'Mata pelajaran', 'type' => 'source', 'source' => App\Models\MataPelajaran::class, 'label_col' => 'nama', 'rules' => 'required'],
            ['name' => 'id_topik', 'label' => 'Topik', 'type' => 'source', 'source' => App\Models\Topik::class, 'label_col' => 'judul', 'rules' => 'nullable'],
            ['name' => 'tipe', 'label' => 'Tipe soal', 'type' => 'choice', 'options' => ['pilihan_ganda' => 'Pilihan ganda', 'benar_salah' => 'Benar/Salah', 'isian' => 'Isian', 'uraian' => 'Uraian'], 'rules' => 'required'],
            ['name' => 'pernyataan', 'label' => 'Pernyataan soal', 'type' => 'textarea', 'rules' => 'required'],
            ['name' => 'versi', 'label' => 'Versi', 'type' => 'number', 'rules' => 'required|integer|min:1'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'choice', 'options' => ['aktif' => 'Aktif', 'arsip' => 'Arsip'], 'rules' => 'required'],
        ],
    ],

    // ─── Bayu Samudera ─────────────────────────────────────────────────────
    'PBI-10' => [
        'slug' => 'tugas', 'model' => App\Models\Tugas::class, 'kelompok' => 'Penugasan dan Evaluasi',
        'label' => 'Tugas', 'satu' => 'Tugas',
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'kelas',
        'columns' => ['judul', 'kelas.nama', 'batas_waktu', 'status', 'metode_pengumpulan'],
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

    'PBI-11' => [
        'slug' => 'pengumpulan', 'model' => App\Models\PengumpulanTugas::class, 'kelompok' => 'Penugasan dan Evaluasi',
        'label' => 'Pengumpulan Tugas', 'satu' => 'Pengumpulan',
        'manage' => ['siswa'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'siswa',
        'columns' => ['tugas.judul', 'siswa.pengguna.nama', 'waktu_kirim', 'status'],
        'metode_dari' => ['model' => App\Models\Tugas::class, 'dari' => 'id_tugas', 'kolom' => 'metode_pengumpulan',
                          'wajib' => ['berkas' => 'path_berkas', 'tautan' => 'tautan', 'ketikan' => 'isi_teks'],
                          'pesan' => ['berkas' => 'Tugas ini dikumpulkan dengan mengunggah berkas.',
                                      'tautan' => 'Tugas ini dikumpulkan dengan menyalin tautan.',
                                      'ketikan' => 'Tugas ini dikumpulkan dengan mengetik jawaban.']],
        'batas_patok' => ['model' => App\Models\Tugas::class, 'dari' => 'id_tugas', 'kolom' => 'batas_waktu'],
        'fields' => [
            ['name' => 'id_tugas', 'label' => 'Tugas yang dikumpulkan', 'type' => 'source', 'source' => App\Models\Tugas::class,
             'label_col' => 'judul', 'label_tambahan' => 'kelas.nama', 'penyaring' => 'tugas_saya',
             'rules' => 'required', 'hint' => 'Hanya tugas pada kelas Anda yang muncul di sini'],
            ['name' => 'id_siswa', 'label' => 'Siswa', 'type' => 'source', 'source' => App\Models\Siswa::class, 'label_col' => 'pengguna.nama', 'auto' => 'siswa', 'rules' => 'required'],
            ['name' => 'path_berkas', 'label' => 'Berkas jawaban', 'type' => 'file', 'untuk_metode' => ['berkas'],
             'mimes' => 'pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,zip', 'max_kb' => 20480, 'rules' => 'nullable',
             'hint' => 'PDF, Word, PowerPoint, atau gambar maksimal 20 MB'],
            ['name' => 'tautan', 'label' => 'Tautan jawaban', 'type' => 'text', 'untuk_metode' => ['tautan'], 'rules' => 'nullable',
             'hint' => 'Tempel tautan video atau berkas daring, misalnya https://youtu.be/...'],
            ['name' => 'isi_teks', 'label' => 'Jawaban ketikan', 'type' => 'textarea', 'untuk_metode' => ['ketikan'], 'rules' => 'nullable'],
            ['name' => 'status', 'label' => 'Pengumpulan', 'type' => 'choice',
             'options' => ['draf' => 'Simpan sebagai draf', 'terkirim' => 'Kumpulkan sekarang'], 'rules' => 'required'],
        ],
    ],

    'PBI-12' => [
        'slug' => 'kuis', 'model' => App\Models\Kuis::class, 'kelompok' => 'Penugasan dan Evaluasi',
        'label' => 'Kuis dan Ujian', 'satu' => 'Kuis',
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'kelas',
        'columns' => ['judul', 'kelas.nama', 'mulai_pada', 'status'],
        'pivot' => ['table' => 'kuis_soal', 'self' => 'id_kuis', 'other' => 'id_soal',
                    'other_model' => App\Models\Soal::class, 'other_label' => 'Daftar soal', 'other_label_col' => 'pernyataan',
                    'extra' => ['bobot' => 1, 'urutan' => 1]],
        'child' => ['model' => App\Models\JawabanKuis::class, 'fk' => 'id_kuis', 'label' => 'Jawaban siswa',
                    'readonly' => true],
        'fields' => [
            ['name' => 'id_kelas', 'label' => 'Kelas', 'type' => 'source', 'source' => App\Models\Kelas::class, 'label_col' => 'nama', 'rules' => 'required'],
            ['name' => 'id_pengajar', 'label' => 'Pengajar', 'type' => 'source', 'source' => App\Models\Pengajar::class, 'label_col' => 'pengguna.nama', 'auto' => 'pengajar', 'rules' => 'required'],
            ['name' => 'judul', 'label' => 'Judul kuis', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'mulai_pada', 'label' => 'Mulai', 'type' => 'datetime', 'rules' => 'nullable|date'],
            ['name' => 'selesai_pada', 'label' => 'Selesai', 'type' => 'datetime', 'rules' => 'nullable|date'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'choice', 'options' => ['draf' => 'Draf', 'aktif' => 'Aktif', 'selesai' => 'Selesai'], 'rules' => 'required'],
        ],
    ],

    // ─── Hans Dhika Slamet ─────────────────────────────────────────────────
    'PBI-13' => [
        'slug' => 'nilai', 'model' => App\Models\Nilai::class, 'kelompok' => 'Penilaian dan Pemantauan',
        'label' => 'Nilai Siswa', 'satu' => 'Nilai',
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'siswa',
        'columns' => ['siswa.pengguna.nama', 'kelas.nama', 'sumber', 'skor'],
        'fields' => [
            ['name' => 'id_siswa', 'label' => 'Siswa', 'type' => 'source', 'source' => App\Models\Siswa::class, 'label_col' => 'pengguna.nama', 'rules' => 'required'],
            ['name' => 'id_kelas', 'label' => 'Kelas', 'type' => 'source', 'source' => App\Models\Kelas::class, 'label_col' => 'nama', 'rules' => 'required'],
            ['name' => 'sumber', 'label' => 'Sumber nilai', 'type' => 'choice', 'options' => ['tugas' => 'Tugas', 'kuis' => 'Kuis', 'absensi' => 'Absensi', 'catatan' => 'Catatan', 'manual' => 'Manual'], 'rules' => 'required'],
            ['name' => 'id_referensi', 'label' => 'ID referensi sumber', 'type' => 'number', 'rules' => 'nullable|integer'],
            ['name' => 'skor', 'label' => 'Skor', 'type' => 'number', 'rules' => 'required|numeric|min:0|max:100'],
            ['name' => 'diubah_oleh', 'label' => 'Diubah oleh', 'type' => 'source', 'source' => App\Models\Pengguna::class, 'label_col' => 'nama', 'rules' => 'nullable'],
        ],
    ],

    'PBI-14' => [
        'slug' => 'absensi', 'model' => App\Models\Absensi::class, 'kelompok' => 'Penilaian dan Pemantauan',
        'label' => 'Kehadiran', 'satu' => 'Absensi',
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'siswa',
        'columns' => ['siswa.pengguna.nama', 'tanggal_pertemuan', 'status', 'keterangan'],
        'fields' => [
            ['name' => 'id_kelas', 'label' => 'Kelas', 'type' => 'source', 'source' => App\Models\Kelas::class, 'label_col' => 'nama', 'rules' => 'required'],
            ['name' => 'id_siswa', 'label' => 'Siswa', 'type' => 'source', 'source' => App\Models\Siswa::class, 'label_col' => 'pengguna.nama', 'rules' => 'required'],
            ['name' => 'tanggal_pertemuan', 'label' => 'Tanggal pertemuan', 'type' => 'date', 'rules' => 'required|date'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'choice', 'options' => ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'], 'rules' => 'required'],
            ['name' => 'keterangan', 'label' => 'Keterangan', 'type' => 'textarea', 'rules' => 'nullable'],
        ],
    ],

    'PBI-15' => [
        'slug' => 'perkembangan', 'model' => App\Models\CatatanPerkembangan::class, 'kelompok' => 'Penilaian dan Pemantauan',
        'label' => 'Catatan Perkembangan', 'satu' => 'Catatan',
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'siswa',
        'columns' => ['siswa.pengguna.nama', 'tanggal_catatan', 'deskripsi'],
        'fields' => [
            ['name' => 'id_siswa', 'label' => 'Siswa', 'type' => 'source', 'source' => App\Models\Siswa::class, 'label_col' => 'pengguna.nama', 'rules' => 'required'],
            ['name' => 'id_pengajar', 'label' => 'Pengajar', 'type' => 'source', 'source' => App\Models\Pengajar::class, 'label_col' => 'pengguna.nama', 'auto' => 'pengajar', 'rules' => 'required'],
            ['name' => 'deskripsi', 'label' => 'Deskripsi perkembangan', 'type' => 'textarea', 'rules' => 'required'],
            ['name' => 'tanggal_catatan', 'label' => 'Tanggal catatan', 'type' => 'date', 'rules' => 'required|date'],
        ],
    ],

    // ─── Ahmad Dzakki Nafiis Naaaifah ──────────────────────────────────────
    'PBI-16' => [
        'slug' => 'forum', 'model' => App\Models\TopikDiskusi::class, 'kelompok' => 'Interaksi dan Konsultasi',
        'label' => 'Forum Diskusi Publik', 'satu' => 'Topik diskusi',
        'manage' => ['siswa', 'pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => null,
        'columns' => ['judul', 'pembuat.nama', 'status', 'dibuat_pada'],
        'child' => ['model' => App\Models\BalasanDiskusi::class, 'fk' => 'id_topik_diskusi', 'label' => 'Balasan',
                    'manage' => ['siswa', 'pengajar'],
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
        'slug' => 'percakapan', 'model' => App\Models\PercakapanPribadi::class, 'kelompok' => 'Interaksi dan Konsultasi',
        'label' => 'Percakapan Pribadi', 'satu' => 'Percakapan',
        'manage' => ['siswa', 'pengajar'], 'read' => ['siswa', 'pengajar'], 'own' => 'peserta',
        'tampilan' => 'chat',
        'dengan' => ['pesan.pengirim'],
        'nilai_awal' => ['status' => 'terbuka'],
        'columns' => ['siswa.pengguna.nama', 'pengajar.pengguna.nama', 'terbuka_pada'],
        'child' => ['model' => App\Models\PesanPribadi::class, 'fk' => 'id_percakapan', 'label' => 'Pesan',
                    'manage' => ['siswa', 'pengajar'],
                    'fields' => [['name' => 'id_pengguna_pengirim', 'label' => 'Pengirim', 'type' => 'source', 'source' => App\Models\Pengguna::class, 'label_col' => 'nama', 'rules' => 'required'],
                                 ['name' => 'isi', 'label' => 'Isi pesan', 'type' => 'textarea', 'rules' => 'required'],
                                 ['name' => 'dibaca_pada', 'label' => 'Waktu dibaca', 'type' => 'datetime', 'rules' => 'nullable']]],
        'fields' => [
            ['name' => 'id_siswa', 'label' => 'Siswa', 'type' => 'source', 'source' => App\Models\Siswa::class, 'label_col' => 'pengguna.nama', 'auto' => 'siswa', 'rules' => 'required'],
            ['name' => 'id_pengajar', 'label' => 'Pengajar yang dihubungi', 'type' => 'source', 'source' => App\Models\Pengajar::class, 'label_col' => 'pengguna.nama', 'auto' => 'pengajar', 'rules' => 'required'],
        ],
    ],

    'PBI-18' => [
        'slug' => 'slot', 'model' => App\Models\SlotBimbingan::class, 'kelompok' => 'Interaksi dan Konsultasi',
        'label' => 'Slot Bimbingan', 'satu' => 'Slot',
        'manage' => ['pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'pengajar',
        'baca_semua' => true,
        'columns' => ['slot_waktu', 'pengajar.pengguna.nama', 'topik', 'kuota', 'status'],
        'block_delete_if_used' => ['permintaan_bimbingan' => 'id_slot'],
        'fields' => [
            ['name' => 'id_pengajar', 'label' => 'Pengajar', 'type' => 'source', 'source' => App\Models\Pengajar::class, 'label_col' => 'pengguna.nama', 'auto' => 'pengajar', 'rules' => 'required'],
            ['name' => 'slot_waktu', 'label' => 'Waktu slot', 'type' => 'datetime', 'rules' => 'required|date'],
            ['name' => 'topik', 'label' => 'Topik yang dibahas', 'type' => 'text', 'rules' => 'nullable', 'hint' => 'Kosongkan bila topik bebas'],
            ['name' => 'kuota', 'label' => 'Kuota siswa', 'type' => 'number', 'rules' => 'required|integer|min:1'],
            ['name' => 'status', 'label' => 'Status slot', 'type' => 'choice', 'options' => ['terbuka' => 'Masih dibuka', 'terkunci' => 'Ditutup'], 'rules' => 'required'],
        ],
    ],

    'PBI-18b' => [
        'slug' => 'bimbingan', 'model' => App\Models\PermintaanBimbingan::class, 'kelompok' => 'Interaksi dan Konsultasi',
        'label' => 'Pemesanan Bimbingan', 'satu' => 'Pemesanan',
        'manage' => ['siswa', 'pengajar'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'bimbingan',
        'nilai_awal' => ['status' => 'menunggu'],
        'salin_dari' => ['dari' => 'id_slot', 'model' => App\Models\SlotBimbingan::class,
                         'kolom' => ['id_pengajar' => 'id_pengajar', 'topik' => 'topik', 'slot_waktu' => 'slot_waktu']],
        'columns' => ['slot.slot_waktu', 'siswa.pengguna.nama', 'pengajar.pengguna.nama', 'status'],
        'fields' => [
            ['name' => 'id_slot', 'label' => 'Slot yang dipesan', 'type' => 'source', 'source' => App\Models\SlotBimbingan::class,
             'label_col' => 'nama', 'penyaring' => 'slot_terbuka', 'rules' => 'required', 'hint' => 'Hanya slot yang masih dibuka dan belum lewat waktunya'],
            ['name' => 'id_siswa', 'label' => 'Siswa', 'type' => 'source', 'source' => App\Models\Siswa::class, 'label_col' => 'pengguna.nama', 'auto' => 'siswa', 'rules' => 'required'],
            ['name' => 'catatan_siswa', 'label' => 'Catatan untuk pengajar', 'type' => 'textarea', 'rules' => 'nullable'],
            ['name' => 'status', 'label' => 'Keputusan pengajar', 'type' => 'choice', 'oleh' => ['pengajar', 'admin'],
             'options' => ['menunggu' => 'Menunggu persetujuan', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'], 'rules' => 'required'],
            ['name' => 'catatan_pengajar', 'label' => 'Catatan pengajar', 'type' => 'textarea', 'oleh' => ['pengajar', 'admin'], 'rules' => 'nullable'],
        ],
    ],

    // ─── M. Zacky Dhaffary ─────────────────────────────────────────────────
    'PBI-19' => [
        'slug' => 'pengumuman', 'model' => App\Models\Pengumuman::class, 'kelompok' => 'Informasi Publik dan Umpan Balik',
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

    'PBI-20' => [
        'slug' => 'program', 'model' => App\Models\ProgramPendidikan::class, 'kelompok' => 'Informasi Publik dan Umpan Balik',
        'label' => 'Beasiswa dan Program', 'satu' => 'Program',
        'manage' => ['admin'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => null,
        'columns' => ['nama_program', 'tenggat', 'status'],
        'fields' => [
            ['name' => 'nama_program', 'label' => 'Nama program', 'type' => 'text', 'rules' => 'required'],
            ['name' => 'deskripsi', 'label' => 'Deskripsi', 'type' => 'textarea', 'rules' => 'nullable'],
            ['name' => 'persyaratan', 'label' => 'Persyaratan', 'type' => 'textarea', 'rules' => 'nullable'],
            ['name' => 'tenggat', 'label' => 'Tenggat', 'type' => 'date', 'rules' => 'nullable|date'],
            ['name' => 'tautan_pendaftaran', 'label' => 'Tautan pendaftaran', 'type' => 'text', 'rules' => 'nullable'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'choice', 'options' => ['dibuka' => 'Dibuka', 'ditutup' => 'Ditutup', 'arsip' => 'Arsip'], 'rules' => 'required'],
        ],
    ],

    'PBI-21' => [
        'slug' => 'testimoni', 'model' => App\Models\Testimoni::class, 'kelompok' => 'Informasi Publik dan Umpan Balik',
        'label' => 'Testimoni dan Umpan Balik', 'satu' => 'Testimoni',
        'manage' => ['siswa', 'admin'], 'read' => ['admin', 'pengajar', 'siswa'], 'own' => 'pengguna',
        'columns' => ['pengguna.nama', 'ulasan', 'rating', 'status_moderasi'],
        'fields' => [
            ['name' => 'id_pengguna', 'label' => 'Pengirim', 'type' => 'source', 'source' => App\Models\Pengguna::class, 'label_col' => 'nama', 'rules' => 'required'],
            ['name' => 'ulasan', 'label' => 'Ulasan atas aplikasi dan fiturnya', 'type' => 'textarea', 'rules' => 'required'],
            ['name' => 'rating', 'label' => 'Rating (1–5)', 'type' => 'number', 'rules' => 'nullable|integer|min:1|max:5'],
            ['name' => 'status_moderasi', 'label' => 'Status moderasi', 'type' => 'choice', 'options' => ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'], 'rules' => 'required'],
        ],
    ],

    // ─── Infrastruktur pendukung (INF-01, INF-02, INF-03) ──────────────────
    'INF-03a' => [
        'slug' => 'notifikasi', 'model' => App\Models\Notifikasi::class, 'kelompok' => 'Infrastruktur',
        'label' => 'Notifikasi', 'satu' => 'Notifikasi',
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
        'slug' => 'audit', 'model' => App\Models\LogAudit::class, 'kelompok' => 'Infrastruktur',
        'label' => 'Log Audit', 'satu' => 'Catatan audit',
        'manage' => [], 'read' => ['admin'], 'own' => null, 'read_only' => true,
        'columns' => ['waktu', 'pengguna.nama', 'aksi', 'tabel_terdampak', 'id_baris'],
        'fields' => [],
    ],
];
