# SI4808-PPL-B-A
# BelajarYuk


Platform Pembelajaran Terpadu untuk Siswa, Pengajar, dan Pengelola Bimbingan Belajar —
proyek PPL SI4808, Kelompok D (org `SI4808-PPL-B-A`).

Dokumen di repositori ini:

| Berkas | Isi |
| :--- | :--- |
| `README.md` | Panduan kerja tim: commit, branch, pull request, Jira, dan laporan |
| `SETUP.md` | Instalasi proyek, basis data, akun demo, dan aturan migrasi |
| `Daily_Report/` | Laporan harian tiap anggota (`Daily_Report/<NAMA>.md`) |
| `.gitmessage` | Template pesan commit |

Stack yang dipakai: PHP 8.3 + Laravel 12, Blade, Eloquent, SQLite untuk pengembangan
(MySQL 8.x sesuai TR-05 pada rilis), PHPUnit (TR-19), dan `public/css/app.css` tulis tangan
tanpa build Vite.

---

# Panduan Kerja Tim – BelajarYuk

Panduan ini berlaku untuk seluruh anggota Kelompok D (SI4808-PPL-B-A). Tujuannya agar riwayat
commit mudah dibaca, setiap perubahan dapat ditelusuri ke PBI di proposal dan Jira, dan dosen
dapat melihat kontribusi tiap anggota langsung dari riwayat commit (proposal bagian 5).

Format commit mengikuti [Conventional Commits](https://www.conventionalcommits.org/), ditambah
key issue Jira `BA-xx`.

Untuk instalasi proyek dan database lihat [SETUP.md](SETUP.md).

---

## 1. Format commit

```text
<type>(<scope>): BA-<nomor> <subjek>

<body - opsional>

<footer - opsional>
```

Contoh paling sederhana:

`feat(nilai): BA-13 tambah perhitungan auto-grading kuis`

> Proposal bagian 5 memberi contoh `feat(pbi-06): tambah validasi kuota kelas`. Kedua bentuk
> menunjuk pekerjaan yang sama: scope `kelas` = PBI-06 = `BA-6` (lihat tabel bagian 3).
> Key Jira boleh dikosongkan hanya untuk perubahan yang benar-benar tidak terkait issue,
> misalnya memperbarui `.gitignore`.

---

## 2. Type

| Type | Dipakai untuk | Contoh |
| :--- | :--- | :--- |
| **feat** | Fitur atau bagian fitur baru (termasuk migration dan model baru) | `feat(siswa): BA-1 tambah form pendaftaran siswa` |
| **fix** | Perbaikan bug | `fix(bimbingan): BA-18 perbaiki batas ubah jadwal bimbingan` |
| **test** | Menambah atau memperbaiki uji PHPUnit | `test(kuis): BA-12 tambah uji fitur pengerjaan kuis` |
| **refactor** | Merapikan kode tanpa mengubah perilaku | `refactor(nilai): BA-13 pindahkan validasi ke FormRequest` |
| **style** | Tampilan/format kode tanpa mengubah logika (CSS, indentasi) | `style(materi): BA-7 rapikan tata letak kartu materi` |
| **docs** | Dokumentasi (README, SETUP, komentar, panduan) | `docs: perbarui panduan instalasi` |
| **chore** | Pekerjaan pendukung: konfigurasi, dependensi, seeder | `chore(seeder): tambah data dummy jenjang dan mapel` |
| **perf** | Peningkatan performa | `perf(dashboard): kurangi query dengan eager loading` |
| **revert** | Membatalkan commit sebelumnya | `revert: feat(beasiswa): BA-20 tambah filter tenggat` |

---

## 3. Scope

Gunakan scope sesuai modul yang diubah. Satu commit sebaiknya hanya menyentuh satu scope.
Pembagian PBI, PIC, dan sprint mengikuti **Proposal Final V1** bagian 5.1 (Tabel Rencana Sprint)
dan 5.2 (Tim Pengembang).

| Scope | Issue Jira | PBI | PIC | Sprint |
| :--- | :--- | :--- | :--- | :---: |
| **siswa** | BA-1 | PBI-01 Manajemen Data Siswa | Tiara Nurul Islami | 1 |
| **pengajar** | BA-2 | PBI-02 Manajemen Profil Pengajar | Tiara Nurul Islami | 1 |
| **keahlian** | BA-3 | PBI-03 Manajemen Keahlian Pengajar | Tiara Nurul Islami | 2 |
| **jenjang** | BA-4 | PBI-04 Manajemen Jenjang Pendidikan | Ramdani Cahyo Bagaskara | 1 |
| **mapel** | BA-5 | PBI-05 Manajemen Mata Pelajaran | Ramdani Cahyo Bagaskara | 1 |
| **kelas** | BA-6 | PBI-06 Manajemen Kelas Pembelajaran | Ramdani Cahyo Bagaskara | 1 |
| **materi** | BA-7 | PBI-07 Manajemen Materi Belajar | Muhammad Manhal Syariffudin | 1 |
| **bab-topik** | BA-8 | PBI-08 Manajemen Bab dan Topik | Muhammad Manhal Syariffudin | 1 |
| **bank-soal** | BA-9 | PBI-09 Manajemen Bank Soal dan Kunci | Muhammad Manhal Syariffudin | 2 |
| **tugas** | BA-10 | PBI-10 Manajemen Tugas | Bayu Samudera | 1 |
| **pengumpulan** | BA-11 | PBI-11 Pengumpulan Jawaban Tugas | Bayu Samudera | 2 |
| **kuis** | BA-12 | PBI-12 Pengerjaan Kuis dan Ujian | Bayu Samudera | 2 |
| **nilai** | BA-13 | PBI-13 Manajemen Nilai Siswa | Hans Dhika Slamet | 2 |
| **absensi** | BA-14 | PBI-14 Pencatatan Kehadiran | Hans Dhika Slamet | 1 |
| **catatan** | BA-15 | PBI-15 Catatan Perkembangan Belajar | Hans Dhika Slamet | 2 |
| **forum** | BA-16 | PBI-16 Forum Diskusi Publik Antarsiswa | Ahmad Dzakki Nafiis Naaaifah | 1 |
| **pesan** | BA-17 | PBI-17 Percakapan Pribadi Siswa dengan Pengajar | Ahmad Dzakki Nafiis Naaaifah | 2 |
| **bimbingan** | BA-18 | PBI-18 Penjadwalan Bimbingan | Ahmad Dzakki Nafiis Naaaifah | 2 |
| **pengumuman** | BA-19 | PBI-19 Manajemen Pengumuman | M. Zacky Dhaffary | 1 |
| **beasiswa** | BA-20 | PBI-20 Informasi Beasiswa dan Program | M. Zacky Dhaffary | 2 |
| **testimoni** | BA-21 | PBI-21 Testimoni dan Umpan Balik | M. Zacky Dhaffary | 2 |

Dua item infrastruktur dari proposal (bukan PBI, tetapi masuk Sprint 1):

| Scope | Key Jira | Item | PIC | Sprint |
| :--- | :--- | :--- | :--- | :---: |
| **auth** | BA-29 | INF-01 Autentikasi dan Manajemen Sesi | M. Zacky Dhaffary | 1 |
| **roles** | BA-30 | INF-02 Tata Kelola Peran dan Hak Akses | Tiara Nurul Islami | 1 |

### Scope untuk pekerjaan bersama (non-PBI)

| Scope | Dipakai untuk | PIC |
| :--- | :--- | :--- |
| **notifikasi** | Notifikasi dalam aplikasi dan queue/scheduler (FR-25) | Bayu Samudera \* |
| **dashboard** | Dashboard statistik admin, pengajar, dan siswa (FR-26) | Hans Dhika Slamet \* |
| **layout** | Layout Blade, navigasi, komponen bersama | Ramdani Cahyo Bagaskara \* |
| **seeder** | Seeder dan factory data contoh | PIC modul terkait |
| **test** | Konfigurasi PHPUnit dan skema uji | Ahmad Dzakki Nafiis Naaaifah \* |
| **config** | File konfigurasi, `.env.example`, deployment | Tiara Nurul Islami (pengelola repositori) |

\* FR-25, FR-26, layout, dan pengujian tidak punya PBI di proposal, jadi PIC-nya usulan tim dan
belum tercatat di dokumen proposal.

---

## 4. Contoh commit yang baik dan kurang baik

| Kurang baik | Perbaiki menjadi |
| :--- | :--- |
| `fix bug` | `fix(absensi): BA-14 perbaiki umur bulan salah hitung saat akhir bulan` |
| `Menambahkan CRUD siswa.` | `feat(siswa): BA-1 tambah fitur ubah dan arsip siswa` |
| `feat: BA-12 tambah kuis dan perbaiki layout dashboard` | Pecah menjadi `feat(kuis): BA-12 ...` dan `style(dashboard): ...` |
| `wip` / `asdf` / `final fix 2` | Jangan di-commit ke branch bersama; rapikan dulu dengan `git commit --amend` atau `squash` |

---

## 5. Body dan footer (opsional)

Tulis body jika perubahan perlu penjelasan, terutama **mengapa** perubahan dibuat. Pisahkan dari
subjek dengan satu baris kosong dan batasi tiap baris sekitar 72 karakter.

```text
fix(absensi): BA-14 tolak presensi ganda pada pertemuan yang sama

Sebelumnya validasi hanya membandingkan ID kelas dan ID siswa, sehingga
pencatatan pada tanggal yang sama tetap bisa terkirim. Validasi sekarang
mengikuti kriteria penerimaan PBI-14 di proposal.
```

Gunakan footer untuk perubahan yang merusak kompatibilitas atau merujuk issue lain:

```text
feat(siswa): BA-1 ubah kolom status menjadi enum aktif/arsip

BREAKING CHANGE: jalankan ulang migrate:fresh --seed karena struktur
tabel siswa berubah.
Refs: BA-6
```

---

## 6. Integrasi dengan Jira

Setelah integrasi GitHub for Jira aktif, commit yang memuat key `BA-xx` otomatis muncul di panel
*Development* pada issue tersebut.

Jira juga mendukung **Smart Commits** untuk menambah komentar atau mencatat waktu langsung dari
commit. Syaratnya, email Git sama dengan email akun Jira.

```text
feat(bimbingan): BA-18 tambah aksi tanggapi bimbingan #comment siap direview
test(bimbingan): BA-18 tambah uji PHPUnit penolakan jadwal #time 2h
```

Atur email Git sesuai akun Jira:

```bash
git config user.email "email-akun-jira@contoh.com"
```

---

## 7. Penamaan branch

Setiap anggota bekerja di satu branch pribadi dengan format `<NamaPendek>_Branch`.

**Contoh:** `Tiara_Branch`, `Bayu_Branch`, `Hans_Branch`, `Ramdani_Branch`

Aturannya:

- `<NamaPendek>` adalah nama panggilan anggota, diawali huruf kapital, tanpa spasi. Nama yang
  sudah dipakai tidak diganti lagi.
- Buat branch pribadi dari `main`, lalu publish ke GitHub:

  ```bash
  git checkout main
  git pull origin main
  git checkout -b Tiara_Branch
  git push -u origin Tiara_Branch
  ```

- Hanya pemilik yang boleh push ke branch pribadinya. Jangan push ke branch milik anggota lain.
- `main` hanya berisi kode yang sudah lolos review. Perubahan masuk ke `main` hanya melalui
  **Pull Request** dari branch pribadi yang direview minimal satu anggota lain.
- Kerjakan satu PBI sampai selesai lalu buat PR sebelum memulai PBI berikutnya, agar satu PR
  berisi satu PBI.
- Sebelum mulai bekerja dan setiap kali ada PR lain yang di-merge, samakan kembali branch pribadi
  dengan `main`.

---

## 8. Checklist sebelum commit dan push

- [ ] Perubahan hanya berisi satu hal logis.
- [ ] Format `type(scope): BA-xx subjek` sudah benar.
- [ ] Tidak ada file sensitif (`.env`, kredensial) atau file sementara.
- [ ] Tidak ada `database/database.sqlite` atau isi `public/uploads/` yang ikut ter-commit.
- [ ] Kode sudah dijalankan secara lokal tanpa error (`php artisan serve`).
- [ ] Uji PHPUnit terkait sudah dijalankan dan lulus (`php artisan test`).
- [ ] Sudah `git pull` dari `main` dan konflik sudah diselesaikan.
- [ ] Tidak mengedit migration yang sudah ada di `main`; perubahan tabel dibuat dengan migration
      baru (lihat `SETUP.md` bagian C).

---

## 9. Template commit (opsional)

Berkas `.gitmessage` sudah tersedia di root proyek. Aktifkan sebagai template default:

```bash
git config commit.template .gitmessage
```

Setelah itu `git commit` (tanpa `-m`) membuka editor dengan template:

```text
# <type>(<scope>): BA-<nomor> <subjek, maks 72 karakter>
#
# type : feat | fix | test | refactor | style | docs | chore | perf | revert
# scope: siswa | pengajar | kelas | tugas | ... (lihat tabel README bagian 3)
#
# Body (opsional): jelaskan MENGAPA perubahan dibuat.
#
# Footer (opsional):
# BREAKING CHANGE: ...
# Refs: BA-xx
```

---

## 10. Pull request dan review

### Aturan push

- **Dilarang push langsung ke `main`** dan **dilarang `git push --force` ke `main`**. Force push
  hanya boleh di branch milik sendiri.
- Push minimal 1x sehari selama mengerjakan task agar progres terlihat di riwayat commit.

### Permintaan review PR

Di channel `#pull-request`, mention reviewer:

```text
🔍 Request Review
PR       : feat(kuis): BA-12 kelola kuis dan evaluasi
Link     : <link PR>
Reviewer : @nama
Database : ada migration baru (ya/tidak)
Catatan  : mohon dicek perhitungan auto-grading
```

Reviewer membalas di thread dengan ✅ jika approve, atau komentar jika perlu revisi.

### Isi badan PR

```markdown
## Ringkasan
<apa yang diubah, merujuk PBI di proposal>

## Cara testing
1. Login sebagai `admin@belajaryuk.test` (kata sandi `password`)
2. Buka menu ...
3. Hasil yang diharapkan ...

## Screenshot (jika ada perubahan tampilan)
```

### Pengumuman perubahan database

Di `#dev`, setiap kali migration atau seeder baru masuk ke `main`:

```text
📊 Perubahan Database
PR    : fix(pesan): BA-17 tambah kolom status_baca
Tabel : percakapan_pribadi
Aksi  : setelah git pull origin main, jalankan php artisan migrate:fresh --seed
```

### Laporan bug

Di `#dev`, setelah membuat issue Bug di Jira:

```text
🐛 Bug Report
Jira     : BA-xx
Akun     : nadia@belajaryuk.test
Halaman  : Detail Kuis
Langkah  : 1. Login 2. Buka detail kuis 3. ...
Expected : Nilai otomatis tampil
Actual   : Nilai kosong, error di console
```

### Review dan merge

1. Minimal **1 approval** dari anggota lain (bukan pembuat PR).
2. Reviewer menanggapi maksimal **1x24 jam** setelah diminta.
3. Merge dilakukan oleh **pembuat PR** setelah di-approve, menggunakan **Create a merge commit**
   (bukan squash), agar branch pribadi tetap dapat dipakai untuk PBI berikutnya tanpa konflik
   riwayat.
4. Jangan hapus branch pribadi setelah di-merge; samakan kembali dengan `main` (bagian 7).
5. Jika PR berisi migration atau seeder baru, umumkan di Slack (bagian 12) agar anggota lain
   menjalankan `php artisan migrate:fresh --seed` setelah `git pull origin main`.
6. Perubahan tabel master (`siswa`, `pengajar`, `jenjang_pendidikan`, `mata_pelajaran`, `kelas`)
   harus disepakati tim sebelum dikerjakan.

---

## 11. Ketentuan Jira

**Project key:** `BA` (proyek Jira `PPL-SI4808-B-A`). PBI-01 s.d. PBI-21 direncanakan menjadi
`BA-1` s.d. `BA-21`, INF-01 dan INF-02 menjadi `BA-29` dan `BA-30` (PIC per issue ada di bagian 3).

Nomor issue diberikan **otomatis** oleh Jira menurut urutan pembuatan, jadi angka di atas baru
terwujud kalau backlog dibuat berurutan. Kalau tidak, yang tetap akurat adalah kode PBI-nya: tulis
`PBI-07` pada judul atau deskripsi issue, lalu pakai nomor `BA-n` yang benar-benar tampil di Jira
saat menulis commit.

### Jenis issue

| Jenis | Dipakai untuk |
| :--- | :--- |
| **Epic** | Kelompok modul milik satu anggota pada proposal bagian 5.2 (lihat tabel Epic) |
| **Story** | PBI (`BA-1` s.d. `BA-21`) |
| **Task** | Item infrastruktur INF-01/INF-02 dan pekerjaan non-PBI: notifikasi (FR-25), dashboard (FR-26), layout, setup pengujian |
| **Sub-task** | Pecahan Story/Task: migration, model, controller, view, uji PHPUnit |
| **Bug** | Kesalahan yang ditemukan |

### Epic

Setiap Epic mewakili satu kelompok modul di proposal bagian 5.2. Key dan nama di bawah sama dengan
yang ada di Jira.

| Key Epic | Epic | Kebutuhan fungsional | Story di dalamnya | PIC |
| :--- | :--- | :--- | :--- | :--- |
| **BA-22** | Manajemen Pengguna | FR-02, FR-03, FR-04 | BA-1, BA-2, BA-3 | Tiara Nurul Islami |
| **BA-23** | Data Induk Akademik | FR-05, FR-06, FR-07, FR-08 | BA-4, BA-5, BA-6 | Ramdani Cahyo Bagaskara |
| **BA-24** | Konten Pembelajaran | FR-09, FR-10, FR-11 | BA-7, BA-8, BA-9 | Muhammad Manhal Syariffudin |
| **BA-25** | Penugasan dan Evaluasi | FR-12, FR-13, FR-14, FR-15 | BA-10, BA-11, BA-12 | Bayu Samudera |
| **BA-26** | Penilaian dan Pemantauan | FR-16, FR-17, FR-18 | BA-13, BA-14, BA-15 | Hans Dhika Slamet |
| **BA-27** | Interaksi dan Konsultasi | FR-19, FR-20, FR-21 | BA-16, BA-17, BA-18 | Ahmad Dzakki Nafiis Naaaifah |
| **BA-28** | Informasi Publik dan Umpan Balik | FR-22, FR-23, FR-24 | BA-19, BA-20, BA-21 | M. Zacky Dhaffary |

FR-01 (autentikasi dan sesi) dikerjakan sebagai Task `BA-29`/`BA-30` dan tidak masuk Epic modul.
Key Jira yang dipakai di commit adalah key Story atau Task, bukan key Epic.

### Penulisan issue

- **Judul Story** memakai format user story persis seperti proposal: `Sebagai <siswa/pengajar/admin>,
  saya ingin <tujuan> agar <manfaat>`.
- **Judul Task/Bug** singkat dan diawali kata kerja, misalnya `Pasang autentikasi dan middleware role`.
- **Deskripsi** wajib berisi penjelasan singkat dan **Acceptance Criteria**. Untuk Story, salin user
  story dan kriteria penerimaan (C/R/U/D, termasuk POST/GET/PUT/PATCH/DELETE) dari tabel PBI di
  proposal. Untuk Bug, tambahkan langkah reproduksi, hasil yang diharapkan, hasil aktual, akun yang
  dipakai, dan screenshot.

### Field wajib

- **Assignee**: sesuai PIC PBI/Task.
- **Story Points**: diisi saat Sprint Planning (Fibonacci: 1, 2, 3, 5, 8, 13); issue >13 SP harus
  dipecah.

### Status issue

| Status | Arti |
| :--- | :--- |
| **To Do** | Belum dikerjakan |
| **In Progress** | Saat mulai dikerjakan di branch pribadi |
| **In Review** | Saat PR dibuat dan menunggu review |
| **Done** | PR sudah di-merge ke `main`, Acceptance Criteria di proposal terpenuhi, **dan** uji PHPUnit (TR-19) lulus |

- Update status secara real-time, jangan menumpuk di akhir sprint.
- Maksimal 2 issue berstatus In Progress per orang.
- Jika terhambat, beri flag pada issue, tulis penyebabnya di komentar, lalu laporkan di Slack.
- Jangan memindahkan issue milik orang lain tanpa konfirmasi.

### Sprint

Jadwal sprint mengikuti proposal bagian 5.1 (Tabel Rentang Waktu):

| Sprint | Periode | Fokus | Isi |
| :--- | :--- | :--- | :--- |
| **Pra-sprint** | 26 - 27 Okt 2026 | Kerangka Laravel, pembagian backlog, skema basis data awal, konvensi commit | Setup repositori dan layout |
| **Sprint 1** | 26 Okt - 21 Nov 2026 | Fondasi: hak akses dan data master | INF-01, INF-02, PBI-01, 02, 04, 05, 06, 07, 08, 10, 14, 16, 19 (13 PBI) |
| **Sprint 2** | 23 Nov - 26 Des 2026 | Fitur inti dan fitur lintas modul | PBI-03, 09, 11, 12, 13, 15, 17, 18, 20, 21 (10 PBI) |
| **Penyangga & finalisasi** | 28 Des 2026 - 2 Jan 2027 | Perbaikan defect, pengujian penerimaan, laporan akhir | Notifikasi (FR-25), dashboard (FR-26) |

- **Sprint Planning**: pilih issue dari backlog dan beri story point.
- **Sprint Review**: demo hasil ke dosen.
- **Sprint Retrospective**: evaluasi hal yang sudah baik dan yang perlu diperbaiki.
- Issue yang belum selesai dipindah ke sprint berikutnya disertai alasannya.

---

## 12. Laporan harian dan sprint

### Laporan harian di repositori

Setiap anggota menulis laporan di `Daily_Report/<NAMA>.md` dengan nama berkas huruf besar,
misalnya `Daily_Report/TIARA.md`. Format tabelnya ada di `Daily_Report/README.md`.

Laporan di-commit ke branch pribadi **pada hari yang sama** agar riwayat commit dan laporan
sinkron, lalu di-push minimal sekali sehari selama mengerjakan task.

### Laporan harian di Slack (`#daily-standup`)

Paling lambat **pukul 21.00 WIB**. Cantumkan key Jira untuk setiap pekerjaan.

```text
📊 Daily Report - <Hari, DD/MM/YYYY>
👤 Nama: <nama>

✅ Sudah dikerjakan:
- BA-8 form input materi bab (selesai, PR dibuat)
- BA-9 halaman daftar bank soal (60%)

⏩ Rencana selanjutnya:
- BA-9 tanggapan bank soal oleh pengajar
- Review PR BA-14 milik Hans

⚠️ Kendala:
- BA-9 menunggu middleware role admin dari Tiara
```

### Channel Slack

| Channel | Fungsi |
| :--- | :--- |
| **#general** | Pengumuman umum dan sprint report |
| **#daily-standup** | Laporan harian setiap anggota |
| **#dev** | Diskusi teknis, bug, perubahan database |
| **#pull-request** | Permintaan review PR |

### Sprint report (oleh PM/Scrum Master)

Di `#general` setiap akhir sprint:

```text
📊 Sprint Report - Sprint <n> (<tgl mulai> - <tgl selesai>)
🎯 Sprint Goal      : <tujuan sprint>
✅ Selesai          : <jumlah> issue (<total> SP)
⏳ Belum selesai    : <jumlah> issue (dipindah ke sprint berikutnya)
🐛 Bug              : <jumlah>
Kendala            : ...
Rencana            : ...
```

### Etika komunikasi

1. Balas menggunakan thread.
2. `@channel` / `@here` hanya untuk hal penting.
3. Balas mention maksimal **1x24 jam**.
4. Pertanyaan teknis disertai key Jira, pesan error, dan screenshot.
5. Jangan membagikan password, token, atau isi `.env` di Slack.
6. Keputusan penting di Slack wajib dicatat di Jira (komentar issue).

---

## Ringkasan cepat

```text
feat(scope): BA-xx tambah ...      -> fitur baru
fix(scope): BA-xx perbaiki ...     -> perbaikan bug
test(scope): BA-xx tambah uji ...  -> uji PHPUnit
refactor(scope): BA-xx rapikan ... -> rapikan kode
chore(scope): ...                  -> konfigurasi, seeder, dependensi
docs: ...                          -> dokumentasi
```
