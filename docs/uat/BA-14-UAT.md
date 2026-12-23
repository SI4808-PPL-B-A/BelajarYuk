# User Acceptance Testing (UAT) — BA-14 (PBI-19 Pengumuman & INF-01 Autentikasi)

- **Kode Jira**: `BA-14`
- **Modul**: PBI-19 Manajemen Pengumuman & INF-01 Autentikasi dan Sesi
- **Penanggung Jawab**: M Zacky Dhaffary (`102022430021`)
- **Desain UI**: Stitch Design System + Dukungan Dark Mode (`data-theme="dark"`)

## Ringkasan Skenario Pengujian

| ID | Aktor | Skenario | Hasil yang Diharapkan | Status |
|---|---|---|---|---|
| UAT-19-01 | Admin | Membuka `/admin/pengumuman` | Menampilkan ringkasan KPI status, filter pencarian/sasaran/status, dan daftar pengumuman | PASS |
| UAT-19-02 | Admin | Membuat pengumuman baru (POST) | Tersimpan di DB, muncul notifikasi sukses, dan tampil di tabel | PASS |
| UAT-19-03 | Admin | Membuat pengumuman dengan tanggal masa depan tanpa status | Status otomatis tersimpan sebagai `jadwal` | PASS |
| UAT-19-04 | Admin | Validasi judul kosong / >150 karakter / sasaran tidak valid | Ditolak dengan pesan error bahasa Indonesia | PASS |
| UAT-19-05 | Admin | Mengubah isi dan judul pengumuman (PUT) | Perubahan tersimpan dan tampil pada daftar | PASS |
| UAT-19-06 | Admin | Mengubah status (Tarik ke draf / Tayangkan / Arsipkan - PATCH) | Status diperbarui sesuai aksi | PASS |
| UAT-19-07 | Admin | Menghapus pengumuman (DELETE) | Data terhapus permanen dari tabel `pengumuman` | PASS |
| UAT-19-08 | Siswa | Membuka `/siswa/pengumuman` | Hanya melihat pengumuman berstatus `tayang`/jadwal lewat untuk `semua` atau `siswa` | PASS |
| UAT-19-09 | Pengajar | Membuka `/pengajar/pengumuman` | Hanya melihat pengumuman berstatus `tayang`/jadwal lewat untuk `semua` atau `pengajar` | PASS |
| UAT-19-10 | Siswa / Pengajar | Mengakses rute `/admin/pengumuman` | Diblokir dengan HTTP `403 Forbidden` | PASS |
| UAT-19-11 | Guest | Mengakses `/admin/pengumuman`, `/register`, `/login` | Guest diarahkan ke `/login`; registrasi akun baru membuat peran `siswa` | PASS |
| UAT-19-12 | Semua Peran | Mengaktifkan Dark Mode (`#btn-toggle-tema`) di halaman Pengumuman | Tema berubah ke `dark`, kontras teks/kartu/modal tetap terbaca jelas | PASS |

## Pengujian Otomatis

- **Unit Test**: `php artisan test --filter=PengumumanModelTest`
- **Feature Test**: `php artisan test --filter="Sprint1PengumumanAndAuthTest|Pbi19PengumumanEdgeCaseTest"`
- **Laravel Dusk E2E**: `php artisan dusk --filter=Pbi19PengumumanDuskTest`
- **Code Smell Check**: `PengumumanController`, `Pengumuman`, `GoogleController`, `RegisterController`, `SavePengumumanRequest`, `UpdateStatusPengumumanRequest` → **risk 0, dup 0.0%**
