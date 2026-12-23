# User Acceptance Testing (UAT) — BA-10

## 1. Informasi Pengujian

| Keterangan | Detail |
|---|---|
| Project | BelajarYuk |
| Jira Issue | BA-10 |
| Product Backlog Item | PBI-01 — Manajemen Data Siswa |
| Sprint | Sprint 1 |
| Developer | Tiara Nurul Islami |
| Role | Admin |
| Branch | BA-10-data-siswa |
| Framework | Laravel 12 |
| Database Testing | SQLite |
| Testing Tools | PHPUnit dan Laravel Dusk |

## 2. User Story

Sebagai admin, saya ingin mengelola data siswa agar informasi siswa yang terdaftar pada platform dapat dikelola dengan baik.

## 3. Acceptance Criteria

1. Admin dapat menambahkan data siswa dengan mengisi informasi yang diwajibkan (POST).
2. Admin dapat melihat daftar dan detail data siswa (GET).
3. Admin dapat mengubah data siswa yang sudah tersimpan (PUT).
4. Admin dapat mengubah satu kolom data siswa saja tanpa mengirim ulang seluruh data (PATCH).
5. Admin dapat menghapus data siswa setelah melakukan konfirmasi (DELETE).

## 4. Skenario Pengujian

| ID | AC | Skenario | Expected Result | Status |
|---|---|---|---|---|
| UAT-01 | AC-01 | Menambahkan siswa dengan data valid | Data siswa berhasil disimpan | PASS |
| UAT-02 | AC-01 | Menambahkan siswa dengan email duplikat | Sistem menolak data | PASS |
| UAT-03 | AC-01 | Menambahkan siswa dengan NIS duplikat | Sistem menolak data | PASS |
| UAT-04 | AC-01 | Mengosongkan kolom wajib | Form menolak pengiriman data | PASS |
| UAT-05 | AC-02 | Membuka daftar siswa | Daftar siswa berhasil ditampilkan | PASS |
| UAT-06 | AC-02 | Membuka detail siswa | Informasi siswa berhasil ditampilkan | PASS |
| UAT-07 | AC-03 | Memperbarui data siswa | Perubahan berhasil disimpan | PASS |
| UAT-08 | AC-03 | Mengubah email menjadi email yang sudah digunakan | Sistem menolak perubahan | PASS |
| UAT-09 | AC-04 | Memperbarui alamat siswa saja | Alamat berhasil diperbarui | PASS |
| UAT-10 | AC-04 | Memeriksa kolom lain setelah PATCH | Kolom lain tidak mengalami perubahan | PASS |
| UAT-11 | AC-05 | Membatalkan konfirmasi penghapusan | Data siswa tetap tersimpan | PASS |
| UAT-12 | AC-05 | Menyetujui konfirmasi penghapusan | Data siswa berhasil dihapus | PASS |
| UAT-13 | AC-05 | Memeriksa penghapusan pada tabel users, pengguna, dan siswa | Data dummy terhapus dari ketiga tabel | PASS |
| UAT-14 | AC-01, AC-05 | Memeriksa notifikasi tambah dan hapus siswa | Notifikasi hanya muncul satu kali | PASS |

## 5. Automated Feature Testing — PHPUnit

File pengujian:

`tests/Feature/ManajemenDataSiswaTest.php`

Perintah pengujian:

`php artisan test --filter=ManajemenDataSiswaTest`

Cakupan pengujian:

- POST: 4 test cases.
- GET: 2 test cases.
- PUT: 2 test cases.
- PATCH: 3 test cases.
- DELETE: 1 test case.
- Authentication dan Authorization: 2 test cases.

| Keterangan | Hasil |
|---|---|
| Total test cases | 14 |
| Passed | 14 |
| Failed | 0 |
| Assertions | 63 |
| Duration | 1.03 seconds |
| Status | PASS |

## 6. Automated Browser Testing — Laravel Dusk

File pengujian:

`tests/Browser/ManajemenDataSiswaBrowserTest.php`

Perintah pengujian:

`php artisan dusk --filter=ManajemenDataSiswaBrowserTest`

Tahapan pengujian:

1. Login sebagai admin dan membuka halaman manajemen siswa.
2. Menambahkan data siswa melalui form.
3. Melihat detail data siswa.
4. Memperbarui data siswa menggunakan PUT.
5. Memperbarui alamat siswa menggunakan PATCH.
6. Membatalkan konfirmasi penghapusan siswa.
7. Menyetujui konfirmasi penghapusan siswa.

### Hasil Pengujian

| Keterangan | Hasil |
|---|---|
| Total browser test | 1 |
| Tahapan pengujian | 7 |
| Passed | 1 |
| Failed | 0 |
| Assertions | 14 |
| Duration | 8.18 seconds |
| Status | PASS |

## 7. Perbaikan dan Temuan

- Penambahan halaman detail siswa.
- Implementasi pembaruan data menggunakan PUT.
- Implementasi pembaruan sebagian data menggunakan PATCH.
- Peningkatan validasi data siswa.
- Penerapan database transaction pada penghapusan siswa.
- Peningkatan pesan konfirmasi penghapusan.
- Penghapusan notifikasi ganda.
- Penambahan automated feature testing dan browser testing.
- Pemisahan database pengujian dari database lokal.
- Pengecualian file hasil pengujian melalui Git Ignore.

## 8. Kesimpulan

## 8. Kesimpulan

Berdasarkan hasil pengujian manual, automated feature testing menggunakan PHPUnit, dan automated browser testing menggunakan Laravel Dusk, seluruh fungsi utama manajemen data siswa berhasil dijalankan sesuai Acceptance Criteria BA-10.

Pengujian otomatis menghasilkan 15 passed, 0 failed, dan total 77 assertions. Persetujuan UAT oleh pengguna dan peer code review masih diperlukan sebelum penyelesaian akhir PBI.

## 9. UAT Sign-Off

| Role | Nama | Status |
|---|---|---|
| Developer | Tiara Nurul Islami | Developer testing completed |
| Peer Reviewer | Pending | Pending review |
| User / Product Owner | Pending | Pending approval |