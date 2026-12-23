# User Acceptance Testing (UAT)

## BA-12 - PBI-03 Manajemen Bidang Keahlian Pengajar

### 1. Identitas Pengujian

- Project: BelajarYuk
- Sprint: Sprint 2
- Jira Issue: BA-12
- PIC: Tiara Nurul Islami
- NIM: 102022400230
- Penguji: Tiara Nurul Islami (Developer)
- Aktor: Admin, Pengajar, Siswa, dan Pengguna Tanpa Login
- Tanggal Pengujian Awal: 7 Desember 2026
- Tanggal Pengujian Revisi: 11 Desember 2026
- Metode: Manual Functional Testing dan Automated Feature Testing
- Environment: Local Development
- Database Pengujian: SQLite

### 2. Tujuan Pengujian

Memastikan fitur manajemen bidang keahlian pengajar
berfungsi sesuai acceptance criteria, termasuk penambahan,
penautan, pencarian, perubahan, pelepasan tautan, dan
penghapusan data keahlian.

Pengujian juga dilakukan untuk memastikan validasi data,
perlindungan terhadap dependensi kelas dan bimbingan aktif,
serta pembatasan hak akses pengguna.

Pengujian tambahan dilakukan berdasarkan hasil peer code
review untuk memastikan perubahan kode keahlian dapat
dilakukan melalui form edit, kode duplikat ditolak, dan
pengguna dengan peran pengajar tidak dapat mengakses
halaman manajemen keahlian khusus admin.

### 3. Skenario UAT

| ID | AC | Skenario | Langkah Pengujian | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|
| UAT-01 | AC-01 | Menambahkan keahlian | Isi kode MTK, nama Matematika, dan deskripsi, lalu simpan | Data berhasil ditambahkan | Keahlian Matematika berhasil ditambahkan | PASS |
| UAT-02 | AC-01 | Validasi kode duplikat | Tambahkan kembali keahlian dengan kode MTK | Sistem menolak kode duplikat | Pesan validasi kode duplikat ditampilkan | PASS |
| UAT-03 | AC-01 | Validasi data kosong | Simpan tanpa mengisi kode dan nama bidang | Sistem menampilkan validasi | Browser menolak pengiriman formulir karena kolom wajib kosong | PASS |
| UAT-04 | AC-02 | Menautkan beberapa keahlian | Tautkan Fisika dan Matematika kepada Sari | Seluruh keahlian berhasil ditautkan | Kedua keahlian berhasil ditautkan kepada Sari | PASS |
| UAT-05 | AC-03 | Melihat daftar keahlian | Buka halaman manajemen keahlian | Daftar keahlian dan jumlah pengajar ditampilkan | Daftar dan jumlah pengajar berhasil ditampilkan | PASS |
| UAT-06 | AC-03 | Filter pengajar | Pilih filter Matematika | Hanya pengajar terkait yang ditampilkan | Sistem menampilkan Sari sebagai pengajar terkait | PASS |
| UAT-07 | AC-04 | Mengubah keahlian | Ubah Matematika menjadi Matematika Lanjutan | Perubahan berhasil disimpan | Nama dan deskripsi berhasil diperbarui | PASS |
| UAT-08 | AC-04 | Melepas tautan | Lepaskan Fisika dari Ramdani tanpa dependensi aktif | Tautan berhasil dilepas | Fisika berhasil dilepas dari Ramdani | PASS |
| UAT-09 | AC-05 | Menghapus keahlian | Hapus Biologi yang tidak digunakan | Data berhasil dihapus | Keahlian Biologi berhasil dihapus | PASS |
| UAT-10 | AC-05 | Validasi kelas aktif | Hapus keahlian Sari yang memiliki kelas aktif | Sistem menolak penghapusan | Penghapusan ditolak karena terdapat kelas aktif | PASS |
| UAT-11 | AC-05 | Validasi bimbingan aktif | Hapus Kimia yang tertaut kepada Ramdani dengan bimbingan aktif | Sistem menolak penghapusan | Penghapusan ditolak karena terdapat bimbingan berjalan | PASS |
| UAT-12 | AC-04, AC-05 | Validasi pelepasan tautan | Lepaskan keahlian pengajar dengan kelas atau bimbingan aktif | Sistem menolak pelepasan tautan | Pelepasan ditolak pada kedua kondisi dependensi | PASS |
| UAT-13 | Security | Akses tanpa login | Buka /admin/keahlian tanpa login | Sistem mengarahkan pengguna ke halaman login | Pengguna diarahkan ke halaman login | PASS |
| UAT-14 | Security | Akses sebagai siswa | Login sebagai siswa dan akses /admin/keahlian | Sistem menolak akses | Sistem menampilkan 403 Forbidden | PASS |
| UAT-15 | AC-04 | Menampilkan kolom kode pada form edit | Buka form edit bidang keahlian Fisika | Form menampilkan kode, nama bidang, dan deskripsi | Ketiga kolom berhasil ditampilkan | PASS |
| UAT-16 | AC-04 | Mengubah kode keahlian | Ubah kode FIS menjadi FIS-01 melalui form edit | Sistem menerima perubahan kode yang valid | Notifikasi keberhasilan pembaruan ditampilkan | PASS |
| UAT-17 | AC-04 | Validasi kode duplikat saat edit | Ubah kode Fisika menjadi KIM yang telah digunakan bidang Kimia | Sistem menolak perubahan kode duplikat | Pesan validasi kode sudah digunakan ditampilkan | PASS |

Skenario UAT-01 hingga UAT-14 dilaksanakan pada
7 Desember 2026.

Skenario UAT-15 hingga UAT-17 merupakan pengujian tambahan
pada 11 Desember 2026 setelah perbaikan berdasarkan hasil
peer code review.

Seluruh skenario manual tersebut dilaksanakan oleh
developer sebagai pengujian fungsional berdasarkan
acceptance criteria.

### 4. Automated Testing

- Framework: PHPUnit / Laravel Feature Testing
- File: tests/Feature/KeahlianPengajarTest.php
- Database: SQLite in-memory
- Tanggal Pengujian Awal: 7 Desember 2026
- Tanggal Pengujian Terakhir: 11 Desember 2026

Perintah pengujian:

```powershell
$env:APP_ENV = "testing"
$env:DB_CONNECTION = "sqlite"
$env:DB_DATABASE = ":memory:"
$env:DB_URL = ""

php artisan config:clear
php artisan test --filter=KeahlianPengajarTest
```

#### 4.1 Daftar Automated Feature Tests

| No. | Skenario Pengujian | Status |
|---|---|---|
| 1 | Admin dapat menambahkan keahlian | PASS |
| 2 | Kode keahlian tidak boleh duplikat | PASS |
| 3 | Nama dan kode keahlian wajib diisi | PASS |
| 4 | Admin dapat menautkan beberapa keahlian | PASS |
| 5 | Admin dapat melihat daftar keahlian | PASS |
| 6 | Daftar keahlian menampilkan jumlah pengajar | PASS |
| 7 | Admin dapat memfilter pengajar berdasarkan keahlian | PASS |
| 8 | Admin dapat mengubah keahlian | PASS |
| 9 | Admin dapat mengubah kode keahlian | PASS |
| 10 | Admin tidak dapat mengubah kode keahlian menjadi duplikat | PASS |
| 11 | Admin dapat melepas tautan keahlian | PASS |
| 12 | Admin dapat menghapus keahlian yang tidak digunakan | PASS |
| 13 | Keahlian tidak dapat dihapus jika ada kelas aktif | PASS |
| 14 | Keahlian tidak dapat dilepas jika ada kelas aktif | PASS |
| 15 | Keahlian tidak dapat dihapus jika ada bimbingan aktif | PASS |
| 16 | Keahlian tidak dapat dilepas jika ada bimbingan aktif | PASS |
| 17 | Pengguna belum login tidak dapat mengakses keahlian | PASS |
| 18 | Siswa tidak dapat mengakses manajemen keahlian | PASS |
| 19 | Pengajar tidak dapat mengakses manajemen keahlian | PASS |

#### 4.2 Perbandingan Hasil Automated Testing

| Indikator | 7 Desember 2026 | 11 Desember 2026 |
|---|---|---|
| Total Tests | 16 | 19 |
| Passed | 16 | 19 |
| Failed | 0 | 0 |
| Assertions | 44 | 55 |
| Success Rate | 100% | 100% |
| Duration | 2.05 seconds | 8.58 seconds |
| Status | PASS | PASS |

Hasil pengujian terakhir:

```text
PASS Tests\Feature\KeahlianPengajarTest

Tests:    19 passed (55 assertions)
Duration: 8.58s
```

Seluruh automated feature testing berhasil dijalankan,
mencakup AC-01 hingga AC-05, validasi input, dependensi
kelas aktif, dependensi bimbingan aktif, serta pembatasan
hak akses pengguna.

Pengujian tambahan memastikan perubahan kode keahlian
tersimpan pada database tanpa menghilangkan tautan
keahlian pengajar, kode duplikat ditolak, dan akses
halaman manajemen keahlian oleh pengajar menghasilkan
HTTP 403 Forbidden.

### 5. Temuan dan Perbaikan

#### 5.1 Temuan Pengujian Fungsional

| ID | Temuan | Penyebab | Perbaikan | Status |
|---|---|---|---|---|
| BUG-01 | Notifikasi sukses dan error muncul dua kali | Notifikasi dirender pada halaman keahlian dan layout global | Menghapus blok notifikasi redundan pada halaman keahlian | Resolved |

File yang diperbaiki:

    resources/views/admin/keahlian/index.blade.php

Commit perbaikan:

    7a9803c BA-12 fix: remove duplicate expertise feedback messages

Perbaikan hanya dilakukan pada halaman manajemen keahlian
tanpa mengubah layout global maupun fitur anggota kelompok
lain.

#### 5.2 Temuan Peer Code Review

Perbaikan dilakukan pada 11 Desember 2026 berdasarkan
masukan reviewer pada Pull Request #16.

| ID | Temuan Reviewer | Tindakan Perbaikan | Status |
|---|---|---|---|
| CR-01 | Terdapat baris kosong sebelum tag pembuka PHP pada routes/web.php | Menghapus baris kosong untuk menghindari potensi masalah headers already sent | Addressed |
| CR-02 | Indentasi kartu manajemen keahlian pada dashboard admin kurang konsisten | Merapikan indentasi kartu tanpa mengubah fungsi | Addressed |
| CR-03 | Indentasi method detach() tidak konsisten | Merapikan indentasi method tanpa mengubah logika program | Addressed |
| CR-04 | Form edit belum menyediakan kolom kode keahlian | Menambahkan input kode keahlian beserta label pada form edit | Addressed |
| CR-05 | Pengujian hak akses belum mencakup peran pengajar | Menambahkan automated feature test untuk memastikan akses pengajar menghasilkan HTTP 403 | Addressed |

#### 5.3 Riwayat Commit Perbaikan

| Commit | Deskripsi |
|---|---|
| fb786bf | BA-12 fix: remove leading whitespace in routes file |
| c3bc122 | BA-12 style: fix dashboard card indentation |
| d45ea2f | BA-12 style: fix detach method indentation |
| d5e1fa5 | BA-12 feat: enable expertise code editing |
| 85bd61f | BA-12 test: cover expertise code updates and teacher access restriction |

Seluruh perubahan telah diverifikasi melalui pemeriksaan
Git diff, pemeriksaan sintaks PHP pada file terkait,
pengujian manual tambahan, dan automated feature testing.

Perbaikan dibuat dalam commit terpisah agar setiap
perubahan dapat ditelusuri dan diperiksa oleh reviewer.

Status Addressed menunjukkan bahwa perbaikan telah
dilakukan oleh developer. Persetujuan akhir reviewer
masih menunggu proses review ulang.

### 6. Regression Testing

Pengujian ulang dilakukan setelah perbaikan BUG-01
dan setelah penyelesaian catatan peer code review.

| ID | Tanggal | Skenario | Actual Result | Status |
|---|---|---|---|---|
| RT-01 | 7 Desember 2026 | Menambahkan keahlian baru | Notifikasi keberhasilan muncul satu kali dan data berhasil ditambahkan | PASS |
| RT-02 | 7 Desember 2026 | Menambahkan kode duplikat | Notifikasi error muncul satu kali dan data duplikat ditolak | PASS |
| RT-03 | 7 Desember 2026 | Menjalankan ulang automated feature testing | 16 tests passed dengan 44 assertions | PASS |
| RT-04 | 11 Desember 2026 | Mengubah kode keahlian | Notifikasi keberhasilan ditampilkan dan automated test memastikan kode tersimpan serta tautan pengajar tetap tersedia | PASS |
| RT-05 | 11 Desember 2026 | Mengubah kode menjadi duplikat | Sistem menolak kode duplikat dan automated test memastikan data sebelumnya tetap tersimpan | PASS |
| RT-06 | 11 Desember 2026 | Mengakses halaman keahlian sebagai pengajar melalui feature test | Sistem mengembalikan HTTP 403 Forbidden | PASS |
| RT-07 | 11 Desember 2026 | Menjalankan ulang seluruh automated feature testing BA-12 | 19 tests passed dengan 55 assertions | PASS |

### 7. Catatan Implementasi dan Batasan

Validasi dependensi dilakukan melalui relasi pengajar
karena tabel kelas dan bimbingan belum memiliki relasi
langsung dengan bidang keahlian.

Penghapusan dan pelepasan tautan dibatasi apabila pengajar
terkait masih memiliki kelas aktif atau bimbingan dengan
status menunggu atau disetujui.

Dengan demikian, pembatasan berlaku terhadap keahlian
pengajar yang memiliki dependensi aktif, bukan berdasarkan
hubungan langsung antara keahlian dan kelas tertentu.

Pengujian manual menggunakan database SQLite sementara
yang terpisah dari database utama.

Data bimbingan simulasi telah dihapus dan status Kelas 11D
telah dikembalikan menjadi aktif setelah pengujian.

Data keahlian pengujian masih tersimpan pada database
sementara dan tidak menjadi bagian dari commit.

Pengujian perubahan kode keahlian dilakukan menggunakan
database SQLite sementara. Kode Fisika dikembalikan
menjadi FIS setelah pengujian.

Automated feature testing menggunakan SQLite in-memory
untuk menghindari perubahan terhadap database pengujian
manual maupun database utama.

Pengujian hak akses pengajar dilakukan melalui PHPUnit
dengan memeriksa respons HTTP 403 Forbidden pada halaman
manajemen keahlian.

Pengujian ulang PHPUnit terbatas pada file
KeahlianPengajarTest.php dan tidak mencakup seluruh
automated test suite milik anggota kelompok lain.

Pengujian browser otomatis menggunakan Laravel Dusk
dan persetujuan UAT oleh pengguna akhir belum dilakukan.

### 8. Hasil Akhir Pengujian

| Indikator | Hasil |
|---|---|
| Total Skenario Manual | 17 |
| Manual Tests Passed | 17 |
| Manual Tests Failed | 0 |
| Not Tested pada Skenario Manual Terdaftar | 0 |
| Manual Testing Success Rate | 100% |
| Automated Tests Passed | 19/19 |
| Automated Tests Failed | 0 |
| Total Assertions | 55 |
| Automated Testing Success Rate | 100% |
| Automated Testing Duration | 8.58 seconds |
| Regression Testing | 7/7 PASS |
| Temuan Pengujian Fungsional | 1 |
| Temuan Fungsional Terselesaikan | 1 |
| Catatan Peer Code Review | 5 |
| Catatan Review Ditangani Developer | 5/5 |
| Tanggal Pengujian Awal | 7 Desember 2026 |
| Tanggal Pengujian Terakhir | 11 Desember 2026 |
| Status Functional Testing | PASS |
| Status Peer Re-review | Pending |
| Status Laravel Dusk Testing | Not Tested |
| Status End-User Acceptance | Pending |

### 9. Kesimpulan

Berdasarkan hasil pengujian manual dan automated feature
testing, fitur manajemen bidang keahlian pengajar telah
memenuhi skenario pengujian yang disusun berdasarkan
acceptance criteria BA-12.

Sebanyak 17 skenario pengujian manual dan 19 automated
feature tests berhasil dijalankan tanpa kegagalan pada
skenario yang telah diuji.

Temuan notifikasi ganda telah diperbaiki dan diverifikasi
melalui regression testing.

Seluruh lima catatan peer code review telah ditangani,
meliputi perbaikan format kode, penambahan kolom kode
pada form edit, serta penambahan pengujian hak akses
pengajar.

Pengujian ulang PHPUnit menghasilkan 19 passed dengan
55 assertions dan tidak ditemukan kegagalan pada
automated feature testing BA-12.

Fitur dinyatakan lulus pengujian fungsional oleh developer
dan siap diajukan kembali untuk peer code review pada
Pull Request #16.

Persetujuan akhir reviewer, persetujuan UAT oleh pengguna
akhir, dan pengujian browser otomatis menggunakan
Laravel Dusk masih belum dilakukan.
