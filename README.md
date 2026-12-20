#  BelajarYuk — Platform Pembelajaran Terpadu (Integrated Learning Platform)
Platform Pembelajaran Terpadu untuk Siswa, Pengajar, dan Pengelola Bimbingan Belajar —
proyek PPL SI4808, Kelompok D (org `SI4808-PPL-B-A`).
[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat&logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat&logo=php)](https://php.net)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![SDG](https://img.shields.io/badge/SDG%204-Quality%20Education-E5243B?style=flat)](https://sdgs.un.org/goals/goal4)

> **BelajarYuk** adalah platform sistem informasi pembelajaran berbasis web yang mengintegrasikan ekosistem kegiatan belajar-mengajar lembaga bimbingan belajar dan kelas pendamping. Platform ini menyatukan administrasi data akademik, diseminasi materi, bank soal, penugasan, kuis dengan penilaian otomatis, rekap presensi dan nilai, interaksi konsultasi dua arah, hingga informasi beasiswa dalam satu pintu (*single-window solution*).

---

##  Latar Belakang & Tujuan (SDG 4: Quality Education)

Dalam praktiknya, pengelolaan pembelajaran di lembaga bimbingan sering terpecah di berbagai kanal (WhatsApp untuk tugas, Google Drive untuk materi, Excel terpisah untuk nilai dan presensi). Hal ini membebani pengajar secara administratif dan memperlambat umpan balik (*feedback*) belajar siswa.

**BelajarYuk** hadir untuk:
1. **Memusatkan Pengelolaan Pembelajaran:** Mengintegrasikan seluruh siklus belajar-mengajar dalam satu platform terpadu.
2. **Mengurangi Beban Administratif Pengajar:** Otomasi penilaian kuis objektif (*auto-grading*), rekapitulasi nilai, dan presensi digital.
3. **Mendukung Pemantauan & Umpan Balik Cepat:** Siswa mengetahui pemahaman secara seketika dan riwayat perkembangan terdokumentasi terstruktur.
4. **Tata Kelola Aman Berbasis Peran:** Penerapan *Role-Based Access Control* (RBAC) untuk 3 aktor utama (Admin, Pengajar, Siswa).
5. **Memperluas Akses Peluang Belajar:** Menjembatani informasi beasiswa, program pendidikan lanjutan, serta kanal testimoni mutu layanan.

---

##  Tim Pengembang & Pembagian Modul (21 PBI)

| No | NIM | Nama Pengembang | Modul Tanggung Jawab | Product Backlog Items (PBI) |
|:---:|:---:|:---|:---|:---|
| 1 | **102022400230** | **Tiara Nurul Islami** | **Manajemen Pengguna** | • **PBI-01:** Data Siswa<br>• **PBI-02:** Profil Pengajar<br>• **PBI-03:** Bidang Keahlian Pengajar<br>• **INF-02:** Tata Kelola Peran & Hak Akses |
| 2 | **102022400319** | **Ramdani Cahyo Bagaskara** | **Data Induk Akademik** | • **PBI-04:** Jenjang Pendidikan (SD, SMP, SMA)<br>• **PBI-05:** Mata Pelajaran<br>• **PBI-06:** Kelas Pembelajaran & Anggota |
| 3 | **102022400285** | **Muhammad Manhal Syariffudin** | **Konten Pembelajaran** | • **PBI-07:** Materi Belajar (PDF, Video, Teks)<br>• **PBI-08:** Bab dan Topik<br>• **PBI-09:** Bank Soal & Kunci Jawaban |
| 4 | **102022400251** | **Bayu Samudera** | **Penugasan & Evaluasi** | • **PBI-10:** Membuat & Mengelola Tugas<br>• **PBI-11:** Pengumpulan Jawaban Tugas<br>• **PBI-12:** Kuis Daring & Ujian |
| 5 | **102022400280** | **Hans Dhika Slamet** | **Penilaian & Pemantauan** | • **PBI-13:** Nilai Siswa & Rekapitulasi<br>• **PBI-14:** Absensi & Presensi Pertemuan<br>• **PBI-15:** Catatan Perkembangan Belajar |
| 6 | **102022400033** | **Ahmad Dzakki Nafiis Naaaifah** | **Interaksi & Konsultasi** | • **PBI-16:** Forum Diskusi Publik Kelas<br>• **PBI-17:** Percakapan Pribadi Siswa-Pengajar<br>• **PBI-18:** Penjadwalan Bimbingan / Konsultasi |
| 7 | **102022430021** | **M Zacky Dhaffary** | **Informasi Publik & Evaluasi** | • **PBI-19:** Manajemen Pengumuman<br>• **PBI-20:** Informasi Beasiswa & Program<br>• **PBI-21:** Testimoni, Rating & Moderasi<br>• **INF-01:** Autentikasi, Sesi & Google OAuth |

---

##  Karakteristik Pengguna & Hak Akses

```
              ┌────────────────────────────────────────────────────────┐
              │                   Aplikasi BelajarYuk                  │
              └───────────────────────────┬────────────────────────────┘
                                          │
            ┌─────────────────────────────┼────────────────────────────┐
            ▼                             ▼                            ▼
      ┌───────────┐                 ┌───────────┐                ┌───────────┐
      │   ADMIN   │                 │  PENGAJAR │                │   SISWA   │
      └─────┬─────┘                 └─────┬─────┘                └─────┬─────┘
            │                             │                            │
   • Kelola Akun & Siswa          • Kelola Kelas & Anggota     • Akses Materi Belajar
   • Kelola Profil & Keahlian     • Unggah Materi & Bab/Topik  • Kerjakan Tugas & Kuis
   • Kelola Jenjang & Mapel       • Bank Soal & Kunci Jawaban  • Lihat Nilai & Presensi
   • Kelola Pengumuman            • Buat Tugas & Kuis Daring   • Forum Diskusi Kelas
   • Kelola Info Beasiswa         • Input Nilai & Absensi      • Chat Privat ke Pengajar
   • Moderasi Testimoni & Audit   • Balas Diskusi & Bimbingan  • Ajukan Jadwal Bimbingan
```

---

##  Arsitektur Sistem & Spesifikasi Teknis

BelajarYuk mengadopsi arsitektur **Monolithic MVC** dengan framework Laravel yang terbagi menjadi empat lapisan:

1. **User Layer (Client Browser):** Antarmuka responsif pada Desktop, Tablet, dan Smartphone.
2. **Presentation Layer:** Blade Template Engine + Tailwind CSS / Responsive CSS dengan Alpine.js untuk interaktivitas dinamis.
3. **Application Layer (Laravel Backend):**
   - **Autentikasi & Otorisasi:** Laravel Session, Policy/Gate (RBAC), dan Google OAuth (Socialite Stateless).
   - **Service Layer:** `AutoGradingService` untuk penilaian kuis otomatis, `NotificationService`, dan `SchedulerService`.
   - **Storage & Upload:** Laravel Filesystem untuk manajemen dokumen (PDF, Word, Gambar, ZIP) batas 10MB.
4. **Data Layer:** Relational Database Engine (MySQL 8.x / SQLite) yang mengelola 32 entitas basis data terstruktur.

### Alur Penilaian dan Pemantauan (PBI-13 s/d PBI-15)

- **PBI-13:** Nilai dapat dicari dan disaring menurut siswa, aktivitas, serta rentang skor; rekap mengikuti filter dan menggunakan paginasi. Pengajar dapat mengimpor nilai secara massal menggunakan template CSV dengan validasi semua-baris. Perubahan dan penghapusan menyimpan riwayat audit; nilai dan riwayat audit dapat diunduh sebagai laporan CSV terpisah.
- **PBI-14:** `/absensi` adalah sumber presensi utama berbasis kelas dan sesi pertemuan. Pengajar dapat membuat beberapa sesi bernama pada kelas dan tanggal yang sama, lalu mengisi atau memperbarui presensi seluruh kelas per sesi; data lama tanpa sesi tetap dapat dibaca sebagai arsip. Pengajar dibatasi ke kelas yang dikelola dan siswa harus terdaftar pada kelas. Rekap dapat difilter menurut kelas, sesi, tanggal, dan status lalu diunduh bersama nama sesi; arsip `/attendance` tetap tersedia hanya-baca karena tidak menyimpan relasi kelas.
- **PBI-15:** Catatan dapat disaring menurut siswa, pengajar, kata kunci, rentang tanggal, status, dan tenggat tindak lanjut; daftar memakai paginasi. Pengajar melihat ringkasan tindak lanjut yang menunggu, terlambat, dan jatuh tempo dalam tujuh hari, serta dapat menandai tindak lanjut selesai. Pengingat dalam aplikasi dikirim otomatis tujuh hari sebelum tenggat, pada hari tenggat, dan saat tenggat telah terlewat; pengiriman yang tertunda akibat scheduler mati akan dipulihkan saat scheduler berjalan kembali. Jadwalkan `php artisan schedule:run` setiap menit di server (pengingat dijadwalkan pukul 08.00 WIB). Riwayat audit menyimpan snapshot pembuatan, perubahan, penyelesaian, dan penghapusan, dapat difilter, dan dapat diekspor. Hanya pembuat catatan yang dapat mengubah atau menghapusnya.

---

##  Panduan Instalasi & Menjalankan Proyek

### Prasyarat Sistem
- **PHP:** Versi 8.2 atau lebih baru (ekstensi: `pdo_sqlite`, `pdo_mysql`, `mbstring`, `fileinfo`)
- **Composer:** Versi 2.x
- **Node.js & NPM:** Versi 18+ *(opsional bila mengompilasi aset)*
- **Web Server / DB:** Apache/Nginx, MySQL 8 / SQLite

### Langkah-Langkah Instalasi

1. **Kloning Repositori:**
   ```bash
   git clone https://github.com/SI4808-PPL-B-A/BelajarYuk.git
   cd BelajarYuk
   ```

2. **Install Dependensi Vendor:**
   ```bash
   composer install
   ```

3. **Konfigurasi Environment File:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *Pastikan parameter database dan Google OAuth pada `.env` telah disesuaikan:*
   ```env
   APP_URL=http://localhost:8000
   DB_CONNECTION=sqlite
   
   GOOGLE_CLIENT_ID=your-google-client-id
   GOOGLE_CLIENT_SECRET=your-google-client-secret
   GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
   ```

4. **Jalankan Migrasi Database & Seeder:**
   ```bash
   php artisan migrate
   php artisan db:seed --class=UserSeeder
   php artisan db:seed --class=TugasSeeder
   php artisan storage:link
   ```

5. **Jalankan Aplikasi:**
   ```bash
   php artisan serve
   ```
   Buka peramban pada alamat: [http://localhost:8000](http://localhost:8000)

---

##  Kredensial Uji Coba (Ready to Test)

Aplikasi telah dilengkapi seeder data awal untuk pengujian instan:

| Peran (Role) | Nama Pengguna | Alamat Email | Kata Sandi | Dashboard Default |
|:---|:---|:---|:---:|:---|
| **Pengajar** | Bayu Samudera | `bayusamudera403@gmail.com` | `password123` | `/dashboard/pengajar` |
| **Pengajar** | Guru BelajarYuk | `guru@belajaryuk.id` | `password123` | `/dashboard/pengajar` |
| **Siswa** | Siswa A (Kelas 8A) | `siswa@belajaryuk.id` | `password123` | `/dashboard/siswa` |
| **Admin** | Admin Ganteng | `adminganteng123@gmail.com` | `admin123` | `/dashboard/admin` |

*(Pengguna juga dapat masuk langsung menggunakan **Google OAuth / SSO**)*.

---

##  Pengujian Perangkat Lunak (Automated Testing)

Pengujian unit dan integrasi fitur dibangun menggunakan **PHPUnit**:

```bash
# Menjalankan seluruh test suite
php artisan test

# Menjalankan test modul penugasan (PBI-10)
php artisan test --filter=Pbi10TugasTest
```

---

##  Tautan Lampiran Resmi Proyek

-  **Prototipe & Mockup Desain (Figma):** [Figma BelajarYuk Mockup](https://www.figma.com/design/fjkC49nhOchVzngq1p0FqZ/BelajarYuk---Mockup?node-id=0-1&t=Lg9qWRVvJ6eyMBJx-1)
-  **Repositori Berkas & Dokumen (Google Drive):** [Google Drive Kelompok D](https://drive.google.com/drive/folders/12BE5LSzNAM_LUHQ7YwqCw0vXNBqG7ik2?usp=sharing)
-  **Video Presentasi Produk:** [YouTube Video Kelompok D](https://youtu.be/tmeJSj-dz4c)

---

<p align="center">
  <b>BelajarYuk © 2026</b><br>
  <i>Kelompok D — Mata Kuliah Proyek Perangkat Lunak (PPL)<br>Program Studi Sistem Informasi, Telkom University</i>
</p>
