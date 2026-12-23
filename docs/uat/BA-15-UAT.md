# Dokumentasi Pengujian & UAT — BA-15 (PBI-20 Beasiswa & Program Pendidikan)

- **Kode Jira**: `BA-15`
- **Modul**: PBI-20 Manajemen Beasiswa & Program Pendidikan
- **Penanggung Jawab**: M Zacky Dhaffary (`102022430021`)
- **Desain UI**: Stitch Design System + Dukungan Dark Mode (`data-theme="dark"`)

---

## Bagian A — Hasil Pengujian Otomatis (Automated Testing)

| Jenis Pengujian | Perintah Eksekusi | Cakupan Utama | Hasil |
|---|---|---|---|
| Unit Test | `php artisan test --filter=BeasiswaServiceTest` | `sisaHariTenggat()`, `labelTenggat()`, `isLewatTenggat()`, `statistikAdmin()` agregasi `groupBy('status')`, filter `hanya_aktif`, sanitasi wildcard `%` | 2 passed |
| Feature Test (Utama) | `php artisan test --filter=Pbi20BeasiswaTest` | CRUD Admin (`GET/POST/PUT/PATCH/DELETE`), portal Siswa & Pengajar, 404 non-dibuka, redirect guest, RBAC 403 | 12 passed |
| Feature Test (Edge-Case & RBAC) | `php artisan test --filter=Pbi20BeasiswaEdgeCaseTest` | Validasi `url:http,https` (tolak `ftp://` & `javascript:`), boundary >150 karakter, tenggat lewat/hari ini/kosong, RBAC 403 lengkap (`POST/PUT/PATCH/DELETE` Siswa & Pengajar + verifikasi DB utuh), 404 `ditutup` & `arsip` untuk Siswa & Pengajar | 6 passed |
| E2E Browser Test (Laravel Dusk) | `php artisan dusk --filter=Pbi20BeasiswaDuskTest` | Alur penuh Chrome headless CRUD Admin, katalog & detail Siswa/Pengajar, salin tautan, Dark Mode toggle (`#btn-toggle-tema`) & kontras komponen, RBAC | 2 passed (16 assertions) |
| Code Smell Explorer | `python code-smell-explorer/analyzer/build.py` | `BeasiswaController`, `BeasiswaService`, `SaveProgramPendidikanRequest`, `ProgramPendidikan` | `risk 0`, `dup 0.0%` |

---

## Bagian B — Verifikasi UAT Manual

- **Tanggal Pelaksanaan**: 23 Desember 2026
- **Lingkungan Uji**: Laravel 12 lokal (`http://127.0.0.1:8000`), SQLite lokal, browser Google Chrome (Light Mode & Dark Mode)

| ID | Aktor | Skenario Uji Manual | Hasil Aktual & Bukti Verifikasi | Status |
|---|---|---|---|---|
| UAT-20-01 | Admin | Buka `/admin/beasiswa` | 4 KPI status, filter status/tenggat/pencarian, dan tabel program tampil rapi di Light & Dark Mode | PASS |
| UAT-20-02 | Admin | Tambah program baru melalui modal `Tambah Program` | Data tersimpan, spasi berlebih dibersihkan, muncul notifikasi sukses | PASS |
| UAT-20-03 | Admin | Uji input tidak valid (nama kosong, URL `ftp://` atau `javascript:`) | Form menolak submit dan menampilkan pesan validasi bahasa Indonesia | PASS |
| UAT-20-04 | Admin | Ubah data (PUT), ubah status cepat (PATCH), dan hapus (DELETE) | Data & KPI langsung terbarui; konfirmasi hapus berjalan | PASS |
| UAT-20-05 | Siswa | Buka `/siswa/beasiswa` & aktifkan filter `Hanya tenggat aktif` | Program berstatus `dibuka` yang tenggatnya lewat disembunyikan saat filter dicentang; tanpa filter tampil badge merah `Tenggat Lewat` | PASS |
| UAT-20-06 | Siswa | Buka detail program tenggat aktif vs tenggat lewat | Tenggat aktif menampilkan `Daftar Sekarang` & tombol `Salin Tautan` (`Tautan Disalin!`); tenggat lewat menonaktifkan tombol menjadi `Pendaftaran Berakhir` | PASS |
| UAT-20-07 | Pengajar | Buka `/pengajar/beasiswa` & detail program | Dapat membaca katalog dan detail program aktif, dan diblokir 404 untuk status `ditutup`/`arsip` | PASS |
| UAT-20-08 | Siswa & Pengajar | Coba akses `/admin/beasiswa` & seluruh aksi admin | Diblokir `403 Forbidden` dan data di database tetap tidak berubah | PASS |
| UAT-20-09 | Semua Peran | Aktifkan toggle Dark Mode (`#btn-toggle-tema`) | Kartu KPI, tabel, modal, dan halaman detail beralih ke tema gelap dengan kontras teks terbaca jelas | PASS |
