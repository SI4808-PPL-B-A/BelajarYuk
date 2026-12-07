
# User Acceptance Testing (UAT)

## BA-12 - PBI-03 Manajemen Bidang Keahlian Pengajar

### 1. Identitas Pengujian

- Project: BelajarYuk
- Sprint: Sprint 2
- Jira Issue: BA-12
- PIC: Tiara Nurul Islami
- NIM: 102022400230
- Penguji: Tiara Nurul Islami (Developer)
- Aktor: Admin, Siswa, dan Pengguna Tanpa Login
- Tanggal Pengujian: 7 Desember 2026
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

### 4. Automated Testing

- Framework: PHPUnit / Laravel Feature Testing
- File: tests/Feature/KeahlianPengajarTest.php
- Database: SQLite in-memory
- Tanggal Pengujian: 7 Desember 2026
- Perintah Pengujian:

    php artisan test --filter=KeahlianPengajarTest

Hasil pengujian terakhir setelah perbaikan notifikasi:

| Indikator | Hasil |
|---|---|
| Total Tests | 16 |
| Passed | 16 |
| Failed | 0 |
| Assertions | 44 |
| Success Rate | 100% |
| Duration | 2.05 seconds |
| Status | PASS |

Seluruh automated feature testing berhasil dijalankan,
mencakup AC-01 hingga AC-05, validasi input, dependensi
kelas aktif, dependensi bimbingan aktif, serta pembatasan
hak akses pengguna.

### 5. Temuan dan Perbaikan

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

### 6. Regression Testing

Pengujian ulang dilakukan setelah perbaikan BUG-01.

| ID | Skenario | Actual Result | Status |
|---|---|---|---|
| RT-01 | Menambahkan keahlian baru | Notifikasi keberhasilan muncul satu kali dan data berhasil ditambahkan | PASS |
| RT-02 | Menambahkan kode duplikat | Notifikasi error muncul satu kali dan data duplikat ditolak | PASS |
| RT-03 | Menjalankan ulang automated feature testing | 16 tests passed dengan 44 assertions | PASS |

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

### 8. Hasil Akhir Pengujian

| Indikator | Hasil |
|---|---|
| Total Skenario Manual | 14 |
| Passed | 14 |
| Failed | 0 |
| Not Tested | 0 |
| Manual Testing Success Rate | 100% |
| Automated Tests Passed | 16/16 |
| Total Assertions | 44 |
| Regression Testing | 3/3 PASS |
| Temuan Minor | 1 |
| Temuan Terselesaikan | 1 |
| Tanggal Pengujian | 7 Desember 2026 |
| Status Functional Testing | PASS |
| Status End-User Acceptance | Pending |

### 9. Kesimpulan

Berdasarkan hasil pengujian manual dan automated feature
testing, fitur manajemen bidang keahlian pengajar telah
memenuhi skenario pengujian yang disusun berdasarkan
acceptance criteria BA-12.

Seluruh 14 skenario pengujian manual dan 16 automated
feature tests berhasil dijalankan tanpa kegagalan pada
hasil akhir pengujian.

Temuan notifikasi ganda telah diperbaiki dan diverifikasi
melalui regression testing.

Fitur dinyatakan lulus pengujian fungsional oleh developer
dan siap diajukan untuk Pull Request serta peer code review.

Persetujuan UAT oleh pengguna akhir dan pengujian browser
otomatis menggunakan Laravel Dusk belum dilakukan.
