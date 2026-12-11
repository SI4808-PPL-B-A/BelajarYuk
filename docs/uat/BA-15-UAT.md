# User Acceptance Testing (UAT)

## BA-15 - PBI-20 Manajemen Beasiswa dan Program Pendidikan

### 1. Identitas Pengujian

- Project: BelajarYuk
- Sprint: Sprint 2
- Jira Issue: BA-15
- PIC: M Zacky Dhaffary
- NIM: 102022430021
- Penguji: M Zacky Dhaffary (Developer & PM)
- Aktor: Admin, Pengajar, Siswa, dan Pengguna Tanpa Login (Guest)
- Tanggal Pengujian: 11 Desember 2026
- Metode: Automated Feature Testing (PHPUnit) & Functional Verification
- Environment: Local Development (Laravel 12 / PHP 8.2+)
- Database Pengujian: SQLite in-memory

### 2. Tujuan Pengujian

Memastikan fitur Manajemen Beasiswa dan Program Pendidikan (PBI-20 / BA-15) berjalan sesuai Acceptance Criteria dan Definition of Done Sprint 2:
- Admin dapat melakukan CRUD penuh data beasiswa dan program pendidikan (`POST`, `GET`, `PUT`, `PATCH` status, `DELETE`), termasuk filter status dan pencarian kata kunci.
- Siswa dan pengajar dapat melihat daftar dan detail informasi program yang sedang berstatus `dibuka`, serta tidak dapat melihat program `ditutup`/`arsip`.
- Proteksi otorisasi peran (`role:admin`, `role:pengajar`, `role:siswa`) dan pengalihan *guest* ke halaman `/login` berjalan konsisten.

### 3. Skenario UAT (Berdasarkan Acceptance Criteria)

| ID | AC | Skenario | Langkah Pengujian | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|
| UAT-01 | AC-01 | Admin menambah program beasiswa baru | Login sebagai Admin, buka `/admin/beasiswa`, isi nama program, deskripsi, persyaratan, tenggat, tautan URL valid, dan status `dibuka`, lalu klik Simpan | Data tersimpan di tabel `program_pendidikan` dan tampil di daftar dengan notifikasi sukses | Data berhasil tersimpan di database dan muncul pada daftar | PASS |
| UAT-02 | AC-01 | Validasi input tidak valid | Submit form tambah dengan nama kosong, tautan bukan URL valid, dan status di luar `dibuka`/`ditutup`/`arsip` | Sistem menolak penyimpanan dan menampilkan pesan validasi pada tiap kolom | Pesan validasi `nama_program`, `tautan_pendaftaran`, dan `status` tampil dan data tidak tersimpan | PASS |
| UAT-03 | AC-02 | Admin melihat daftar dan ringkasan statistik | Login sebagai Admin dan akses `GET /admin/beasiswa` | Daftar seluruh program (`dibuka`, `ditutup`, `arsip`) beserta kartu statistik tampil | Seluruh program dan ringkasan statistik tampil akurat | PASS |
| UAT-04 | AC-02 | Filter status dan pencarian kata kunci | Pilih filter status `ditutup` dan uji pencarian kata kunci `Sains` pada `/admin/beasiswa` | Hanya data yang sesuai filter/pencarian yang ditampilkan | Filter status dan pencarian menyaring baris dengan tepat | PASS |
| UAT-05 | AC-03 | Admin memperbarui detail program (`PUT`) | Klik Ubah pada program, perbarui nama, deskripsi, persyaratan, tenggat, tautan, dan status, lalu simpan | Perubahan tersimpan di database dan tampil di tabel | Perubahan tersimpan dan tampil sesuai data terbaru | PASS |
| UAT-06 | AC-03 | Admin mengubah status cepat (`PATCH`) | Ubah status program dari `dibuka` menjadi `arsip` melalui kontrol cepat status | Status berubah menjadi `arsip` tanpa mengubah kolom lain | Status berhasil diperbarui menjadi `arsip` | PASS |
| UAT-07 | AC-04 | Admin menghapus program (`DELETE`) | Klik Hapus dan konfirmasi penghapusan pada salah satu program | Program terhapus permanen dari tabel `program_pendidikan` | Data berhasil terhapus dari database | PASS |
| UAT-08 | AC-05 | Siswa melihat daftar program yang dibuka | Login sebagai Siswa dan akses `/siswa/beasiswa` saat terdapat program `dibuka`, `ditutup`, dan `arsip` | Hanya program berstatus `dibuka` yang tampil | Hanya program `dibuka` yang tampil; `ditutup` dan `arsip` tersembunyi | PASS |
| UAT-09 | AC-05 | Siswa melihat detail program dibuka & blokir arsip | Buka `/siswa/beasiswa/{id}` untuk program `dibuka`, lalu uji akses langsung ke ID program `arsip` | Detail program `dibuka` (deskripsi, persyaratan, tautan) tampil; program `arsip` mengembalikan 404 | Detail program dibuka tampil lengkap; program arsip menghasilkan 404 Not Found | PASS |
| UAT-10 | AC-05 | Pengajar melihat daftar dan detail program | Login sebagai Pengajar, akses `/pengajar/beasiswa` dan buka detail program `dibuka` | Daftar dan detail program beasiswa terbuka tampil | Daftar dan detail tampil sesuai hak akses Pengajar | PASS |
| UAT-11 | Security | Akses tanpa login (Guest) | Akses `/admin/beasiswa`, `/siswa/beasiswa`, dan `/pengajar/beasiswa` tanpa login | Seluruh rute mengarahkan guest ke `/login` | Ketiga rute mengarahkan guest ke `/login` | PASS |
| UAT-12 | Security | Pembatasan akses rute Admin (RBAC) | Login sebagai Siswa dan Pengajar lalu coba akses `GET/POST/PATCH/DELETE` pada `/admin/beasiswa` | Sistem menolak dengan respons `403 Forbidden` | Seluruh percobaan lintas peran diblokir dengan `403 Forbidden` | PASS |

### 4. Automated Testing (PHPUnit)

- Framework: PHPUnit 11 / Laravel Feature Testing
- File Pengujian: `tests/Feature/Pbi20BeasiswaTest.php`
- Database: SQLite in-memory (`RefreshDatabase`)
- Perintah Pengujian:

```bash
php artisan test --filter=Pbi20BeasiswaTest
```

Hasil pengujian:

| Indikator | Hasil |
|---|---|
| Total Tests | 12 |
| Passed | 12 |
| Failed | 0 |
| Assertions | 53 |
| Success Rate | 100% |
| Duration | 1.19s |
| Status | PASS |

### 5. Temuan & Perbaikan Selama Pengembangan

| ID | Temuan | Penyebab | Perbaikan | Status |
|---|---|---|---|---|
| FIX-01 | Guest yang mengakses `/siswa/beasiswa` dan `/pengajar/beasiswa` diarahkan ke `/masuk` alih-alih `/login` | Aturan `redirectTo(guests: ...)` di `bootstrap/app.php` mencocokkan wildcard `siswa/*` dan `pengajar/*` | Menambahkan pengecualian `siswa/beasiswa`, `siswa/beasiswa/*`, `pengajar/beasiswa`, `pengajar/beasiswa/*` di `bootstrap/app.php` | Resolved |

### 6. Kesimpulan

Seluruh 12 skenario UAT dan 12 automated feature tests (53 assertions) pada fitur **BA-15 / PBI-20 Manajemen Beasiswa dan Program Pendidikan** telah lulus 100% (`PASS`). Fitur siap diajukan melalui Pull Request untuk dilakukan *peer code review* sebelum di-merge ke *branch* `main`.
