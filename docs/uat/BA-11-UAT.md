# User Acceptance Testing (UAT)

## BA-11 - PBI-02 Manajemen Profil Pengajar

### 1. Identitas Pengujian

| Informasi | Keterangan |
|---|---|
| Project | BelajarYuk |
| Jira Issue | BA-11 |
| Product Backlog Item | PBI-02 |
| Fitur | Manajemen Profil Pengajar |
| Sprint | Sprint 1 |
| PIC | Tiara Nurul Islami |
| Penguji | Tiara Nurul Islami |
| Aktor | Admin |
| Tanggal Pengujian | 11-12 Desember 2026 |
| Branch | BA-11-profil-pengajar |
| Metode | Manual Testing, Automated Feature Testing, Regression Testing |
| Environment | Local Development |
| Database Pengujian | SQLite |

### 2. Tujuan Pengujian

Pengujian dilakukan untuk memastikan bahwa fitur Manajemen Profil Pengajar pada aplikasi BelajarYuk telah memenuhi Acceptance Criteria yang ditetapkan pada PBI-02 / BA-11.

Pengujian mencakup:

- Penambahan profil pengajar menggunakan POST.
- Penampilan daftar dan detail pengajar menggunakan GET.
- Pembaruan seluruh profil pengajar menggunakan PUT.
- Pembaruan sebagian profil pengajar menggunakan PATCH.
- Penghapusan profil pengajar menggunakan DELETE.
- Validasi data wajib, email, dan NIDN.
- Validasi hak akses pengguna.
- Perlindungan penghapusan pengajar yang masih mengelola kelas aktif.
- Perlindungan integritas data dan riwayat kelas.

### 3. Kriteria Penerimaan

| ID | Acceptance Criteria | Status |
|---|---|---|
| AC-01 | Admin dapat menambahkan profil pengajar dengan mengisi nama, NIDN, email, dan biografi melalui POST. | PASS |
| AC-02 | Admin dapat melihat daftar dan detail profil pengajar melalui GET. | PASS |
| AC-03 | Admin dapat memperbarui seluruh informasi profil pengajar melalui PUT. | PASS |
| AC-04 | Admin dapat memperbarui sebagian informasi profil pengajar melalui PATCH. | PASS |
| AC-05 | Admin dapat menghapus profil pengajar setelah konfirmasi dan sistem menolak penghapusan apabila pengajar masih mengelola kelas aktif. | PASS |

### 4. Skenario UAT

| ID | AC | Skenario | Langkah Pengujian | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|
| UAT-01 | AC-01 | Menambahkan profil pengajar | Admin membuka formulir tambah pengajar, mengisi data yang valid, kemudian menyimpan data. | Profil pengajar berhasil disimpan. | Profil Andini Putri S.Pd. berhasil dibuat dan ditampilkan pada halaman detail. | PASS |
| UAT-02 | AC-02 | Melihat daftar pengajar | Admin membuka menu Profil Pengajar. | Sistem menampilkan daftar pengajar yang tersimpan. | Daftar pengajar berhasil ditampilkan. | PASS |
| UAT-03 | AC-02 | Melihat detail pengajar | Admin memilih salah satu pengajar pada daftar. | Sistem menampilkan informasi profil pengajar. | Nama, NIDN, email, pendidikan terakhir, dan biografi berhasil ditampilkan. | PASS |
| UAT-04 | AC-03 | Memperbarui seluruh profil | Admin membuka formulir edit, mengubah nama, email, NIDN, pendidikan terakhir, dan biografi. | Seluruh perubahan berhasil disimpan. | Profil Andini Putri berhasil diperbarui dan sistem menampilkan notifikasi keberhasilan. | PASS |
| UAT-05 | AC-04 | Memperbarui biografi saja | Admin mengubah biografi melalui formulir pembaruan sebagian. | Biografi berubah tanpa mengubah informasi lainnya. | Biografi berhasil diperbarui dan informasi lainnya tetap sama. | PASS |
| UAT-06 | AC-01 | Validasi email duplikat | Admin menambahkan pengajar menggunakan email yang sudah terdaftar. | Sistem menolak penyimpanan email duplikat. | Sistem menampilkan pesan validasi email. | PASS |
| UAT-07 | AC-01 | Validasi NIDN duplikat | Admin menambahkan pengajar menggunakan NIDN yang sudah terdaftar. | Sistem menolak penyimpanan NIDN duplikat. | Sistem menampilkan pesan validasi NIDN. | PASS |
| UAT-08 | AC-01 | Validasi kolom wajib | Mengirim permintaan POST tanpa nama, email, dan NIDN. | Sistem menolak permintaan dan menampilkan pesan validasi. | Validasi berhasil menolak data wajib yang kosong melalui PHPUnit. | PASS |
| UAT-09 | AC-05 | Konfirmasi penghapusan | Admin menekan tombol hapus pada profil pengajar. | Sistem menampilkan dialog konfirmasi. | Dialog konfirmasi penghapusan berhasil ditampilkan. | PASS |
| UAT-10 | AC-05 | Menghapus pengajar tanpa kelas | Admin mengonfirmasi penghapusan pengajar yang tidak memiliki kelas. | Profil pengajar berhasil dihapus. | Profil Andini Putri berhasil dihapus dan sistem menampilkan notifikasi keberhasilan. | PASS |
| UAT-11 | AC-05 | Menghapus pengajar dengan kelas aktif | Admin mencoba menghapus profil Ramdani Bagaskara S.Pd. | Sistem menolak penghapusan dan mempertahankan data pengajar. | Sistem menampilkan pesan bahwa pengajar masih mengelola kelas aktif. | PASS |
| UAT-12 | AC-05 | Perlindungan riwayat kelas nonaktif | Mengirim permintaan DELETE terhadap pengajar yang masih memiliki riwayat kelas nonaktif. | Sistem menolak penghapusan untuk menjaga integritas data. | Penghapusan ditolak dan data kelas tetap tersimpan melalui PHPUnit. | PASS |
| UAT-13 | AC-01 | Pembatasan akses siswa | Siswa mengirim permintaan POST untuk menambahkan pengajar. | Sistem menolak akses dengan HTTP 403. | Permintaan berhasil ditolak melalui PHPUnit. | PASS |
| UAT-14 | AC-01 | Pembatasan akses pengajar | Pengajar mengirim permintaan POST untuk menambahkan pengajar. | Sistem menolak akses dengan HTTP 403. | Permintaan berhasil ditolak melalui PHPUnit. | PASS |
| UAT-15 | AC-01 | Validasi panjang NIDN | Mengirim permintaan pembaruan dengan NIDN kurang dari 12 digit. | Sistem menolak NIDN yang tidak sesuai ketentuan. | Sistem menampilkan pesan validasi NIDN melalui PHPUnit. | PASS |
| UAT-16 | AC-03 | Validasi NIDN yang sah | Memperbarui profil menggunakan NIDN unik dengan panjang 12 digit. | NIDN berhasil diperbarui. | NIDN yang valid berhasil disimpan melalui PHPUnit. | PASS |
| UAT-17 | AC-02 | Pembatasan visibilitas NIDN | Mengakses daftar dan detail pengajar menggunakan akun admin, pengajar, dan siswa. | NIDN hanya dapat dilihat oleh admin dan pengajar. | Pembatasan visibilitas NIDN berhasil diverifikasi melalui PHPUnit. | PASS |

### 5. Automated Testing

#### 5.1 Automated Feature Testing - PHPUnit

File pengujian:

`tests/Feature/Pbi02ProfilPengajarTest.php`

Perintah pengujian:

`php artisan test --filter=Pbi02ProfilPengajarTest`

| Parameter | Hasil |
|---|---|
| Total Test Cases | 13 |
| Passed | 13 |
| Failed | 0 |
| Assertions | 58 |
| Duration | 2.01 seconds |
| Status | PASS |

Skenario automated feature testing:

| No. | Skenario Pengujian | Status |
|---|---|---|
| 1 | Admin dapat menambahkan pengajar. | PASS |
| 2 | Admin dapat melihat daftar pengajar. | PASS |
| 3 | Admin dapat melihat detail pengajar. | PASS |
| 4 | Admin dapat memperbarui seluruh profil. | PASS |
| 5 | Admin dapat memperbarui biografi saja. | PASS |
| 6 | Sistem menolak email duplikat. | PASS |
| 7 | Sistem menolak NIDN duplikat. | PASS |
| 8 | Sistem menolak data wajib kosong. | PASS |
| 9 | Admin dapat menghapus pengajar tanpa kelas. | PASS |
| 10 | Siswa tidak dapat menambahkan pengajar. | PASS |
| 11 | Pengajar tidak dapat menambahkan pengajar. | PASS |
| 12 | Sistem menolak penghapusan pengajar dengan kelas aktif. | PASS |
| 13 | Sistem melindungi riwayat kelas nonaktif. | PASS |

#### 5.2 Automated Identity Validation Testing

File pengujian:

`tests/Feature/PanjangIdentitasTest.php`

Perintah pengujian:

`php artisan test --filter=PanjangIdentitasTest`

| Parameter | Hasil |
|---|---|
| Total Test Cases | 5 |
| Passed | 5 |
| Failed | 0 |
| Assertions | 29 |
| Duration | 14.89 seconds |
| Status | PASS |


#### 5.3 Automated Browser Testing - Laravel Dusk

File pengujian:

`tests/Browser/ManajemenProfilPengajarBrowserTest.php`

Perintah pengujian:

`php artisan dusk --filter=ManajemenProfilPengajarBrowserTest`

| Parameter | Hasil |
|---|---|
| Framework | Laravel Dusk |
| Version | 8.9.0 |
| ChromeDriver | 158.0.8127.107 |
| Database | SQLite (dusk.sqlite) |
| Total Test Cases | 2 |
| Passed | 2 |
| Failed | 0 |
| Assertions | 20 |
| Duration | 16.68 seconds |
| Success Rate | 100% |
| Status | PASS |

Skenario automated browser testing:

| No. | Skenario Pengujian | Status |
|---|---|---|
| 1 | Autentikasi sebagai admin dan membuka halaman pengajar. | PASS |
| 2 | POST - Menambahkan profil pengajar. | PASS |
| 3 | GET - Melihat daftar pengajar. | PASS |
| 4 | GET - Melihat detail profil pengajar. | PASS |
| 5 | PUT - Memperbarui seluruh profil pengajar. | PASS |
| 6 | PATCH - Memperbarui biografi tanpa mengubah data lainnya. | PASS |
| 7 | DELETE - Membatalkan penghapusan melalui dialog konfirmasi. | PASS |
| 8 | DELETE - Menyetujui penghapusan profil pengajar. | PASS |
| 9 | DELETE - Menolak penghapusan pengajar dengan kelas aktif. | PASS |

Seluruh skenario browser testing berhasil dijalankan melalui Google Chrome menggunakan Laravel Dusk. Pengujian mencakup interaksi antarmuka, validasi hasil operasi, konfirmasi penghapusan, dan pemeriksaan konsistensi data pada database.

Hasil pengujian:

- Admin dapat mengelola profil pengajar: PASS (13.59 seconds).
- Pengajar dengan kelas aktif tidak dapat dihapus: PASS (2.27 seconds).

Total: 2 passed (20 assertions).
Duration: 16.68 seconds.

### 6. Temuan dan Perbaikan

| ID | Temuan | Tindakan Perbaikan | Status |
|---|---|---|---|
| F-01 | Informasi profil pengajar belum ditampilkan secara lengkap. | Menambahkan tampilan nama, email, NIDN, pendidikan terakhir, dan biografi. | Resolved |
| F-02 | Pembaruan profil belum mendukung seluruh informasi yang diperlukan. | Menyesuaikan implementasi PUT untuk pembaruan profil secara menyeluruh. | Resolved |
| F-03 | Pembaruan biografi secara terpisah belum tersedia pada halaman detail. | Menambahkan formulir PATCH khusus biografi. | Resolved |
| F-04 | Penghapusan pengajar berpotensi mengganggu data kelas. | Menambahkan pemeriksaan kelas aktif dan riwayat kelas nonaktif sebelum penghapusan. | Resolved |
| F-05 | Data akun dan profil pengajar perlu dijaga konsistensinya. | Menerapkan sinkronisasi data users, pengguna, dan pengajar menggunakan database transaction. | Resolved |
| F-06 | Validasi profil pengajar perlu diperkuat. | Menambahkan validasi email unik, NIDN unik, panjang NIDN, dan data wajib. | Resolved |
| F-07 | Pengujian lama menggunakan payload PUT yang berbeda dengan implementasi terbaru. | Menyesuaikan payload PanjangIdentitasTest tanpa menghapus skenario pengujian sebelumnya. | Resolved |
| F-08 | Terdapat dua kegagalan pada NotifikasiTest. | Melakukan baseline testing pada commit 652fd8d dan membuktikan bahwa kegagalan telah terjadi sebelum perubahan BA-11. | Existing Issue |

### 7. Regression Testing

Regression testing dilakukan untuk memastikan perubahan pada fitur Manajemen Profil Pengajar tidak menyebabkan kegagalan baru pada fitur lain yang tercakup dalam pengujian aplikasi BelajarYuk.

Perintah pengujian:

`php artisan test`

#### 7.1 Perbandingan Hasil Pengujian

| Pengujian | Sebelum Penyesuaian | Setelah Penyesuaian |
|---|---|---|
| Total Tests | 99 | 99 |
| Passed | 96 | 97 |
| Failed | 3 | 2 |
| Assertions | 513 | 516 |
| Duration | 11.40 seconds | 12.66 seconds |

#### 7.2 Hasil Regression Testing

| ID | Modul Pengujian | Status |
|---|---|---|
| RT-01 | AkademikDashboardTest | PASS |
| RT-02 | AttendancePageTest | PASS |
| RT-03 | JenjangPendidikanTest | PASS |
| RT-04 | KelasTest | PASS |
| RT-05 | MataPelajaranTest | PASS |
| RT-06 | NotifikasiTest | EXISTING FAILURE |
| RT-07 | PanjangIdentitasTest | PASS |
| RT-08 | Pbi02ProfilPengajarTest | PASS |
| RT-09 | Pbi10TugasTest | PASS |
| RT-10 | Pbi16ForumDiskusiTest | PASS |
| RT-11 | PerbaikanTampilanTest | PASS |
| RT-12 | ProfilTest | PASS |
| RT-13 | SemuaPbiTest | PASS |
| RT-14 | Sprint1PengumumanAndAuthTest | PASS |
| RT-15 | Unit dan Feature ExampleTest | PASS |

#### 7.3 Baseline Testing

Baseline commit:

`652fd8d`

| Pengujian | Baseline | BA-11 Final |
|---|---|---|
| NotifikasiTest | 2 Failed | 2 Failed |
| PanjangIdentitasTest | 5 Passed | 5 Passed |
| Pbi02ProfilPengajarTest | Not Available | 13 Passed |

Dua kegagalan pada NotifikasiTest merupakan kegagalan yang telah terjadi pada versi awal proyek. Oleh karena itu, kegagalan tersebut tidak dikategorikan sebagai regression failure akibat implementasi BA-11.

Tidak ditemukan kegagalan baru pada rangkaian regression testing setelah penyesuaian pengujian.

### 8. Dokumentasi dan Catatan Pengujian


#### 8.1 Dokumentasi Implementasi

| Komponen | Lokasi File |
|---|---|
| Resource Controller | app/Http/Controllers/ResourceController.php |
| Pengguna Controller | app/Http/Controllers/PenggunaController.php |
| Form Profil Pengajar | resources/views/resource/form.blade.php |
| Detail Profil Pengajar | resources/views/resource/show.blade.php |
| Automated Feature Test | tests/Feature/Pbi02ProfilPengajarTest.php |
| Identity Validation Test | tests/Feature/PanjangIdentitasTest.php |
| Automated Browser Test | tests/Browser/ManajemenProfilPengajarBrowserTest.php |
| Dusk Configuration | tests/DuskTestCase.php |
| Dokumentasi UAT | docs/uat/BA-11-UAT.md |

#### 8.2 Riwayat Commit

| Commit | Deskripsi |
|---|---|
| 0d553a4 | feat(BA-11): complete teacher profile management and automated tests |
| cd1235f | BA-11 chore: install Laravel Dusk for browser testing |

#### 8.3 Bukti Pengujian

Bukti pengujian yang telah diperoleh:

- Tampilan daftar profil pengajar.
- Tampilan detail profil pengajar.
- Keberhasilan penambahan profil pengajar.
- Keberhasilan pembaruan seluruh profil pengajar.
- Keberhasilan pembaruan sebagian profil pengajar.
- Validasi email dan NIDN duplikat.
- Dialog konfirmasi penghapusan pengajar.
- Keberhasilan penghapusan pengajar tanpa kelas.
- Penolakan penghapusan pengajar dengan kelas aktif.
- Hasil automated feature testing.
- Hasil identity validation testing.
- Hasil baseline testing.
- Hasil regression testing.
- Hasil automated browser testing menggunakan Laravel Dusk.

Bukti pengujian akan dilampirkan pada Jira Issue BA-11.

#### 8.4 Catatan dan Keterbatasan

- Mekanisme aktivasi akun pengajar baru belum tersedia.
- Jalur penghapusan alternatif melalui halaman admin pengguna belum diuji secara khusus.
- Payload PUT profil pengajar menggunakan nama dan email sebagai data wajib.
- Penghapusan pengajar yang memiliki riwayat kelas nonaktif dibatasi untuk menjaga integritas data.
- Terdapat dua kegagalan NotifikasiTest yang telah terjadi sebelum implementasi BA-11.
- Composer melaporkan security advisories dan peringatan PSR-4 yang masih memerlukan pemeriksaan lebih lanjut.
- Peer code review dan persetujuan pengguna akhir belum dilakukan.


### 9. Hasil Akhir Pengujian

| Parameter | Hasil |
|---|---|
| Acceptance Criteria | 5/5 Terpenuhi |
| Automated Feature Testing | 13/13 PASS |
| Automated Feature Assertions | 58 |
| Identity Validation Testing | 5/5 PASS |
| Automated Browser Testing | 2/2 PASS |
| Browser Testing Stages | 9/9 PASS |
| Browser Testing Assertions | 20 |
| Browser Testing Duration | 16.68 seconds |
| Browser Testing Success Rate | 100% |
| Regression Testing | 97/99 PASS |
| Regression Assertions | 516 |
| Regression Success Rate | 97.98% |
| Existing Failures | 2 |
| New Regression Failures | 0 |
| Functional Testing | PASS |
| Laravel Dusk Testing | PASS |
| Peer Code Review | PENDING |
| End-User Acceptance | PENDING |


### 10. Kesimpulan

Berdasarkan hasil manual testing, automated feature testing, automated browser testing, identity validation testing, dan regression testing, fitur Manajemen Profil Pengajar pada PBI-02 / BA-11 telah memenuhi seluruh Acceptance Criteria utama.

Seluruh operasi POST, GET, PUT, PATCH, dan DELETE berhasil dijalankan sesuai kebutuhan fungsional. Sistem juga berhasil menerapkan validasi data, pembatasan hak akses, konfirmasi penghapusan, dan perlindungan pengajar yang masih memiliki kelas aktif.

Automated feature testing menghasilkan 13 pengujian berhasil dengan 58 assertions. Automated browser testing menggunakan Laravel Dusk menghasilkan 2 pengujian berhasil dengan 20 assertions dalam waktu 16.68 detik.

Regression testing menghasilkan 97 dari 99 pengujian berhasil. Dua kegagalan pada NotifikasiTest merupakan existing failures yang telah diverifikasi melalui baseline testing sebelum implementasi BA-11.

Dengan demikian, pengujian fungsional dan automated browser testing dinyatakan PASS. Fitur siap diajukan untuk peer code review dan persetujuan pengguna akhir.

### 11. UAT Sign-off

| Peran | Nama | Status | Tanggal |
|---|---|---|---|
| Developer / PIC | Tiara Nurul Islami | Functional Testing Completed | 12 Desember 2026 |
| Peer Reviewer | - | Pending | - |
| Product Owner / End User | - | Pending | - |

**Functional Testing Status: PASS**

**Final UAT Status: PENDING SIGN-OFF**

## Revalidasi Setelah Code Review

**Tanggal:** 12 Desember 2026  
**PBI:** PBI-02 – Manajemen Profil Pengajar  
**Jira Issue:** BA-11  
**Pull Request:** #24  
**Reviewer:** ikkidzakki

### Perbaikan Berdasarkan Code Review

| No. | Temuan Reviewer | Tindakan Perbaikan | Status |
|---|---|---|---|
| 1 | Validasi NIDN pada PenggunaController masih menggunakan max:20. | Menyesuaikan validasi menjadi digits:12 agar konsisten dengan ResourceController. | Resolved |
| 2 | Terdapat karakter mojibake pada ResourceController.php. | Memperbaiki karakter yang rusak menjadi karakter UTF-8 yang sesuai, termasuk pemisah pada method opsiSumber(). | Resolved |
| 3 | HomePage.php merupakan template Laravel Dusk yang tidak digunakan. | Menghapus file setelah memastikan tidak terdapat referensi penggunaannya pada browser test. | Resolved |

### Automated Testing Tambahan

Pengujian tambahan dilakukan melalui `tests/Feature/ValidasiNidnPengajarTest.php` untuk memastikan konsistensi validasi NIDN pada endpoint `POST /admin/pengguna/pengajar`.

| No. | Skenario Pengujian | Expected Result | Actual Result | Status |
|---|---|---|---|---|
| 1 | NIDN tepat 12 digit angka | Data diterima | Data berhasil disimpan | PASS |
| 2 | NIDN kurang dari 12 digit | Data ditolak | Validasi gagal | PASS |
| 3 | NIDN lebih dari 12 digit | Data ditolak | Validasi gagal | PASS |
| 4 | NIDN mengandung huruf | Data ditolak | Validasi gagal | PASS |

### Hasil Pengujian Ulang

| Test Suite | Passed | Failed | Assertions | Duration |
|---|---:|---:|---:|---:|
| Pbi02ProfilPengajarTest | 13 | 0 | 58 | 1.48s |
| ValidasiNidnPengajarTest | 4 | 0 | 17 | 6.27s |
| PanjangIdentitasTest | 5 | 0 | 29 | 1.31s |
| ManajemenProfilPengajarBrowserTest | 2 | 0 | 20 | 10.16s |
| Full Regression Testing | 101 | 2 | 533 | 8.11s |

### Catatan Regression Testing

Dua kegagalan pada full regression testing berasal dari NotifikasiTest.php pada baris 35 dan 58. Kegagalan tersebut sebelumnya telah ditemukan pada baseline main dengan commit 652fd8d.

Tidak ditemukan kegagalan pengujian baru setelah implementasi revisi BA-11. Perbaikan modul notifikasi tidak termasuk dalam ruang lingkup PBI-02.

### Kesimpulan Revalidasi

Seluruh temuan code review telah ditindaklanjuti. Pengujian khusus manajemen profil pengajar, validasi NIDN, validasi panjang identitas, dan automated browser testing berhasil tanpa kegagalan.

Implementasi BA-11 siap diajukan kembali untuk peer code review. Persetujuan reviewer dan UAT sign-off masih menunggu konfirmasi.