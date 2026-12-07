
# User Acceptance Testing (UAT)

## BA-12 – PBI-03 Manajemen Bidang Keahlian Pengajar

### 1. Identitas Pengujian

- Project: BelajarYuk
- Sprint: Sprint 2
- Jira Issue: BA-12
- PIC: Tiara Nurul Islami
- NIM: 102022400230
- Aktor: Admin
- Metode: Manual UAT dan Automated Feature Testing

### 2. Tujuan Pengujian

Memastikan fitur manajemen bidang keahlian pengajar
berfungsi sesuai acceptance criteria, termasuk penambahan,
penautan, pencarian, perubahan, pelepasan tautan, dan
penghapusan data keahlian.

### 3. Skenario UAT

| ID | AC | Skenario | Langkah Pengujian | Expected Result | Status |
|---|---|---|---|---|---|
| UAT-01 | AC-01 | Menambahkan keahlian | Isi kode, nama bidang, dan deskripsi, lalu simpan | Data keahlian berhasil ditambahkan | Not Tested |
| UAT-02 | AC-01 | Validasi kode duplikat | Tambahkan keahlian dengan kode yang sudah tersedia | Sistem menolak kode duplikat | Not Tested |
| UAT-03 | AC-01 | Validasi data kosong | Simpan tanpa mengisi kode dan nama bidang | Sistem menampilkan pesan validasi | Not Tested |
| UAT-04 | AC-02 | Menautkan beberapa keahlian | Pilih pengajar dan lebih dari satu keahlian, lalu simpan | Seluruh keahlian terhubung dengan pengajar | Not Tested |
| UAT-05 | AC-03 | Melihat daftar keahlian | Buka halaman manajemen keahlian | Daftar keahlian dan jumlah pengajar ditampilkan | Not Tested |
| UAT-06 | AC-03 | Filter pengajar | Pilih salah satu bidang keahlian | Hanya pengajar dengan keahlian terkait yang ditampilkan | Not Tested |
| UAT-07 | AC-04 | Mengubah keahlian | Ubah nama bidang atau deskripsi | Perubahan berhasil disimpan | Not Tested |
| UAT-08 | AC-04 | Melepas tautan | Lepaskan keahlian dari pengajar tanpa dependensi aktif | Tautan berhasil dilepas | Not Tested |
| UAT-09 | AC-05 | Menghapus keahlian | Hapus keahlian yang tidak digunakan | Data berhasil dihapus | Not Tested |
| UAT-10 | AC-05 | Validasi kelas aktif | Hapus keahlian yang terhubung dengan pengajar yang memiliki kelas aktif | Sistem menolak penghapusan | Not Tested |
| UAT-11 | AC-05 | Validasi bimbingan | Hapus keahlian yang terhubung dengan pengajar yang memiliki bimbingan aktif | Sistem menolak penghapusan | Not Tested |
| UAT-12 | AC-04, AC-05 | Validasi pelepasan tautan | Lepaskan keahlian dari pengajar yang memiliki kelas atau bimbingan aktif | Sistem menolak pelepasan tautan | Not Tested |
| UAT-13 | Security | Akses tanpa login | Buka halaman manajemen keahlian tanpa login | Sistem mengarahkan pengguna ke halaman login | Not Tested |
| UAT-14 | Security | Akses sebagai siswa | Login sebagai siswa dan buka halaman manajemen keahlian | Sistem menolak akses | Not Tested |


### 4. Automated Testing

- Framework: PHPUnit / Laravel Feature Testing
- File pengujian: tests/Feature/KeahlianPengajarTest.php
- Perintah pengujian: `php artisan test --filter=KeahlianPengajarTest`
- Tanggal pengujian: 7 Desember 2026

Hasil pengujian:

| Indikator | Hasil |
|---|---|
| Total Tests | 16 |
| Passed | 16 |
| Failed | 0 |
| Assertions | 44 |
| Success Rate | 100% |
| Duration | 1.61 seconds |
| Status | PASS |

Seluruh automated testing berhasil dijalankan, mencakup
AC-01 hingga AC-05, validasi dependensi kelas aktif,
validasi dependensi bimbingan aktif, serta pengujian
hak akses pengguna.

### 5. Catatan Implementasi

Validasi dependensi dilakukan melalui relasi pengajar
karena tabel kelas dan bimbingan belum memiliki relasi
langsung dengan bidang keahlian.

Penghapusan dan pelepasan tautan dibatasi apabila pengajar
terkait masih memiliki kelas aktif atau bimbingan dengan
status menunggu atau disetujui.

### 6. Hasil Akhir UAT

- Total Skenario: 14
- Passed: 0
- Failed: 0
- Not Tested: 14
- Penguji: Belum ditentukan
- Tanggal UAT: Belum dilaksanakan
- Status UAT: Pending

Status UAT akan diperbarui setelah pengujian manual
dilaksanakan dan hasil aktual diverifikasi.
