# BelajarYuk - Modul Penugasan dan Evaluasi

Dokumentasi implementasi fitur **Penugasan dan Evaluasi** pada aplikasi **BelajarYuk**.

- **Nama Pengembang:** Bayu Samudera
  **NIM:** 102022400251
- **Branch:** `BAYU`

---

##  Daftar Product Backlog Item (PBI)

| Kode PBI | Nama PBI | Deskripsi Ringkas | Status |
|---|---|---|---|
| **PBI-10** | **Membuat dan Mengelola Tugas** | Pengajar membuat, mengedit, menutup/membuka, memperpanjang, mengunggah berkas lampiran, dan menghapus tugas. Siswa dapat membaca daftar tugas dan mengunduh berkas materi. | **70% (Tinggal Edit UI)** |
| **PBI-11** | **Pengumpulan Jawaban Tugas** | Siswa mengirim berkas atau teks jawaban dengan stempel waktu; pengajar memeriksa dan menilai jawaban. | ⏳ *Roadmap (Sprint Berikutnya)* |
| **PBI-12** | **Kuis dan Ujian** | Pembuatan kuis dari bank soal, ujian daring dengan batas waktu, serta rekap penilaian otomatis dan manual. | ⏳ *Roadmap (Sprint Berikutnya)* |

---

##  Fitur Unggulan PBI-10 (Tugas)

### 1. Pembuatan Tugas (Create Assignment)
- Pengajar dapat membuat tugas baru dengan data:
  - **Judul Tugas**
  - **Kelas Penerima:** Pilihan lengkap jenjang SMP (`7A`, `7B`, `7C`, `8A`, `8B`, `8C`, `9A`, `9B`, `9C`)
  - **Batas Waktu (Deadline):** Tanggal dan jam penutupan
  - **Deskripsi / Petunjuk Pengerjaan**
  - **Lampiran Dokumen:** Upload file materi/lembar soal (PDF, Word, Excel, PowerPoint, Gambar PNG/JPG, ZIP) hingga 10MB
- Menyimpan tugas otomatis memicu notifikasi kepada seluruh siswa di kelas terkait.

### 2. Pengelolaan Tugas (Manage Assignment)
- **Ubah Informasi Tugas:** Mengedit judul, kelas penerima, deskripsi, serta mengganti berkas lampiran tugas.
- **Buka / Tutup Status Tugas:** Mengubah status tugas secara instan antara `Aktif` dan `Ditutup`.
- **Perpanjang Batas Waktu:** Menyesuaikan tenggat waktu baru. Tugas yang sebelumnya ditutup akan otomatis diaktifkan kembali.
- **Proteksi Penghapusan Tugas (Business Rule):**
  - Jika **belum ada pengumpulan siswa**, tugas akan dihapus secara permanen beserta berkas lampirannya.
  - Jika **sudah ada pengumpulan siswa**, sistem **menolak penghapusan** dan secara otomatis mengalihkan status tugas menjadi **Ditutup** untuk menjaga integritas data riwayat belajar siswa.

### 3. Tampilan Siswa (Student View)
- Siswa membaca daftar tugas yang ditugaskan kepada kelasnya.
- Siswa dapat melihat tenggat waktu, status aktif/selesai, serta mengunduh dokumen lampiran tugas.

---

## Akun Uji Coba (Test Users)

Semua akun berikut dapat langsung digunakan untuk menguji fungsionalitas sistem:

| Peran (Role) | Nama Pengguna | Email | Kata Sandi (Password) | Hak Akses |
|---|---|---|---|---|
| **Pengajar** | Bayu Samudera | `bayusamudera403@gmail.com` | `password123` | Akses penuh CRUD PBI-10 Tugas & dashboard pengajar |
| **Pengajar** | Guru BelajarYuk | `guru@belajaryuk.id` | `password123` | Akses penuh CRUD PBI-10 Tugas & dashboard pengajar |
| **Siswa** | Siswa A (Kelas 8A) | `siswa@belajaryuk.id` | `password123` | Membaca daftar tugas & unduh lampiran |
| **Admin** | Admin Ganteng | `adminganteng123@gmail.com` | `admin123` | Akses panel administrasi |


> **Catatan Autentikasi:** Sistem juga mendukung **Google OAuth (Single Sign-On)** menggunakan akun Google yang terdaftar.

---

## Panduan Instalasi & Menjalankan Proyek

### 1. Kloning Repositori & Masuk ke Branch
```bash
git clone https://github.com/SI4808-PPL-B-A/BelajarYuk.git
cd BelajarYuk
git checkout BAYU
```

### 2. Install Dependensi PHP
```bash
composer install
```

### 3. Salin Environment & Generate App Key
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Jalankan Migrasi Database & Seeder
```bash
php artisan migrate
php artisan db:seed --class=UserSeeder
php artisan db:seed --class=TugasSeeder
php artisan storage:link
```

### 5. Jalankan Server Lokal
```bash
php artisan serve
```
Akses aplikasi melalui browser di: [http://localhost:8000](http://localhost:8000)

---

## Pengujian Otomatis (Automated Testing)

Fitur PBI-10 telah dilengkapi dengan *Automated Feature Tests* menggunakan PHPUnit:

```bash
php artisan test --filter=Pbi10TugasTest
```

### Skenario Pengujian yang Lulus (100% Green):
- `✓ pengajar bisa melihat daftar tugas yang dibuatnya`
- `✓ pengajar bisa membuat tugas baru`
- `✓ pengajar bisa mengubah informasi tugas`
- `✓ pengajar bisa memperpanjang batas waktu`
- `✓ pengajar bisa membuka dan menutup tugas`
- `✓ tugas tidak dihapus jika sudah ada pengumpulan melainkan ditutup`
- `✓ tugas terhapus jika belum ada pengumpulan`
- `✓ siswa bisa membaca daftar tugas`

---

## Struktur Berkas Terkait Modul Penugasan

```text
BelajarYuk/
├── app/
│   ├── Http/Controllers/
│   │   ├── Auth/
│   │   │   ├── LoginController.php     # Autentikasi session 3 role
│   │   │   └── GoogleController.php    # Autentikasi Google OAuth stateless
│   │   └── TugasController.php         # Controller CRUD PBI-10 Tugas
│   └── Models/
│       ├── User.php                    # Model Pengguna & relasi tugas
│       ├── Tugas.php                   # Model Tugas & relasi pengumpulan
│       └── PengumpulanTugas.php        # Model Pengumpulan Tugas
├── database/
│   ├── migrations/
│   │   ├── ..._create_tugas_and_pengumpulan_tables.php
│   │   └── ..._add_lampiran_to_tugas_table.php
│   └── seeders/
│       ├── UserSeeder.php              # Seeder 4 user uji coba
│       └── TugasSeeder.php             # Seeder contoh data tugas PBI-10
├── resources/views/
│   └── dashboard/
│       ├── pengajar.blade.php          # Dashboard Pengajar & UI PBI-10 Tugas
│       └── siswa.blade.php             # Dashboard Siswa baca tugas
└── tests/Feature/
    └── Pbi10TugasTest.php              # Automated test suite PBI-10
```

---
*BelajarYuk © 2026 - Tim PPL B-A*
