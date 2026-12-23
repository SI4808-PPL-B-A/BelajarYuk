# User Acceptance Testing (UAT) — BA-15 (PBI-20 Beasiswa & Program Pendidikan)

- **Kode Jira**: `BA-15`
- **Modul**: PBI-20 Manajemen Beasiswa & Program Pendidikan
- **Penanggung Jawab**: M Zacky Dhaffary (`102022430021`)
- **Desain UI**: Stitch Design System + Dukungan Dark Mode (`data-theme="dark"`)

## Ringkasan Skenario Pengujian

| ID | Aktor | Skenario | Hasil yang Diharapkan | Status |
|---|---|---|---|---|
| UAT-20-01 | Admin | Membuka `/admin/beasiswa` | Menampilkan 4 KPI status, filter status/tenggat/pencarian, dan tabel program | PASS |
| UAT-20-02 | Admin | Menambah program beasiswa baru via modal (POST) | Tersimpan dengan trimming spasi & validasi URL `http`/`https` | PASS |
| UAT-20-03 | Admin | Input nama kosong / >150 karakter / URL `javascript:` / status salah | Validasi menolak dengan pesan error bahasa Indonesia | PASS |
| UAT-20-04 | Admin | Filter status (`dibuka`/`ditutup`/`arsip`), tenggat (`aktif`/`lewat`), & pencarian wildcard `%` | Data terfilter akurat tanpa SQL wildcard bypass | PASS |
| UAT-20-05 | Admin | Memperbarui data program via modal ubah (PUT) | Informasi, tenggat, dan status terbarui | PASS |
| UAT-20-06 | Admin | Ubah status cepat (Buka / Tutup / Arsipkan - PATCH) | Status berubah dan statistik KPI diperbarui | PASS |
| UAT-20-07 | Admin | Menghapus program (DELETE) | Data terhapus permanen setelah konfirmasi | PASS |
| UAT-20-08 | Siswa | Melihat katalog `/siswa/beasiswa` & filter `Hanya tenggat aktif` | Hanya program berstatus `dibuka` (dan tenggat belum lewat bila dicentang) yang tampil | PASS |
| UAT-20-09 | Siswa | Membuka detail program & klik `Salin Tautan` | Menampilkan deskripsi, persyaratan, hitung mundur tenggat, dan feedback salin tautan | PASS |
| UAT-20-10 | Siswa / Pengajar | Mengakses detail program berstatus `ditutup`/`arsip` | Diblokir dengan HTTP `404 Not Found` | PASS |
| UAT-20-11 | Pengajar | Membuka katalog & detail `/pengajar/beasiswa` | Menampilkan program berstatus `dibuka` | PASS |
| UAT-20-12 | Guest / Siswa / Pengajar | Guest akses portal & non-admin akses `/admin/beasiswa` | Guest ke `/login`, non-admin mendapat `403 Forbidden` | PASS |
| UAT-20-13 | Semua Peran | Mengaktifkan Dark Mode (`#btn-toggle-tema`) di halaman Beasiswa | Tema gelap aktif dengan kontras kartu, tabel, dan modal terjaga | PASS |

## Pengujian Otomatis

- **Unit Test**: `php artisan test --filter=BeasiswaServiceTest`
- **Feature Test**: `php artisan test --filter="Pbi20BeasiswaTest|Pbi20BeasiswaEdgeCaseTest"`
- **Laravel Dusk E2E**: `php artisan dusk --filter=Pbi20BeasiswaDuskTest`
- **Code Smell Check**: `BeasiswaController`, `BeasiswaService`, `SaveProgramPendidikanRequest`, `ProgramPendidikan` → **risk 0, dup 0.0%**
