# README - Muhammad Manhal Syariffudin (102022400285)

**Modul:** Konten Pembelajaran
**Sprint:** 1 (PBI-08 bab dan topik; PBI-07 materi belajar)

## PBI yang Dikerjakan

| PBI | Jira Key | Status |
| :--- | :--- | :--- |
| PBI-08 Manajemen Bab dan Topik | BA-21 | Backend selesai, tampilan Menyusul |
| PBI-07 Manajemen Materi Belajar | BA-20 | Backend selesai, tampilan Menyusul |

## PBI-08: Manajemen Bab dan Topik

User story: Sebagai pengajar, saya ingin mengatur bab dan topik dalam setiap mata pelajaran agar materi belajar tersusun secara berurutan dan mudah dipelajari siswa.

| Acceptance Criteria | Status |
| :--- | :--- |
| Pengajar dapat menambahkan bab atau topik pada mata pelajaran yang dikelolanya | Selesai (backend). Pembatasan mata pelajaran yang dikelolanya: Menyusul |
| Pengajar dapat melihat daftar bab dan topik dalam suatu mata pelajaran | Selesai (backend). Tampilan: Menyusul |
| Pengajar dapat mengubah judul dan urutan bab atau topik | Selesai (backend). Tampilan: Menyusul |
| Pengajar dapat menghapus bab atau topik yang tidak lagi digunakan sesuai ketentuan sistem | Selesai (backend) |

## PBI-07: Manajemen Materi Belajar

User story: Sebagai pengajar, saya ingin mengelola materi belajar dalam bentuk PDF, video, atau teks agar siswa dapat mengakses bahan pembelajaran sesuai mata pelajaran.

| Acceptance Criteria | Status |
| :--- | :--- |
| Pengajar dapat menambahkan materi dengan mengisi judul dan informasi yang diwajibkan | Selesai (backend). Tampilan: Menyusul |
| Pengajar dapat mengunggah file PDF atau menambahkan tautan video dan teks materi | Selesai (backend). Unggah PDF hingga 10 MB. Tampilan: Menyusul |
| Sistem menampilkan daftar materi berdasarkan mata pelajaran | Selesai (backend). Tampilan: Menyusul |
| Pengajar dapat mengubah informasi atau isi materi yang dikelolanya | Selesai (backend). Tampilan: Menyusul |
| Pengajar dapat menghapus materi yang tidak lagi digunakan | Selesai (backend) |

## Rancangan Basis Data

| Tabel | Atribut |
| :--- | :--- |
| `bab` | `id_bab` (PK), `id_mapel` (FK), `judul`, `urutan` |
| `topik` | `id_topik` (PK), `id_bab` (FK), `judul`, `urutan` |
| `materi` | `id_materi` (PK), `id_topik` (FK), `id_pengajar` (FK), `tipe`, `judul`, `isi_teks`, `tautan`, `path_berkas`, `unggah_pada` |

Foreign key `id_mapel` dan `id_pengajar`: Menyusul.

## Panduan Instalasi & Menjalankan Proyek

1. Kloning repositori:
   ```bash
   git clone https://github.com/SI4808-PPL-B-A/BelajarYuk.git
   cd BelajarYuk
   ```
2. Install dependensi vendor:
   ```bash
   composer install
   ```
3. Konfigurasi environment file:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Pastikan parameter berikut pada `.env` telah disesuaikan:
   ```env
   APP_URL=http://localhost:8000
   DB_CONNECTION=sqlite

   GOOGLE_CLIENT_ID=your-google-client-id
   GOOGLE_CLIENT_SECRET=your-google-client-secret
   GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
   ```
4. Jalankan migrasi database dan seeder:
   ```bash
   php artisan migrate
   php artisan db:seed --class=UserSeeder
   php artisan db:seed --class=TugasSeeder
   php artisan storage:link
   ```
5. Jalankan aplikasi:
   ```bash
   php artisan serve
   ```
   Buka peramban pada alamat http://localhost:8000.

## Yang Belum Dikerjakan

| Item | Status |
| :--- | :--- |
| Tampilan bab, topik, dan materi | Menyusul |
| Pembatasan hak akses pengajar | Menyusul |
| Foreign key `id_mapel` dan `id_pengajar` | Menyusul |
| Pengujian PHPUnit | Menyusul |
| PBI-09 Bank soal dan kunci jawaban (Sprint 2) | Menyusul |
