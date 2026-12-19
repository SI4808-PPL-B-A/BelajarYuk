# User Acceptance Testing (UAT)

## BA-16 - PBI-21 Testimoni, Rating, dan Moderasi Umpan Balik

### 1. Identitas Pengujian

- Project: BelajarYuk
- Sprint: Sprint 2
- Jira Issue: BA-16
- PIC: M Zacky Dhaffary
- NIM: 102022430021
- Penguji: M Zacky Dhaffary (Developer & PM)
- Aktor: Admin, Pengajar, Siswa, dan Pengguna Tanpa Login (Guest)
- Tanggal Pengujian: 11 Desember 2026
- Metode: Automated Feature Testing (PHPUnit) & Functional Verification
- Environment: Local Development (Laravel 12 / PHP 8.2+)
- Database Pengujian: SQLite in-memory

### 2. Tujuan Pengujian

Memastikan fitur Testimoni dan Umpan Balik (PBI-21 / BA-16) berjalan sesuai Acceptance Criteria dan Definition of Done Sprint 2:
- Siswa dapat mengirimkan testimoni/ulasan beserta rating (1–5) yang otomatis masuk antrean moderasi (`menunggu`), serta mengubah atau menghapus ulasan miliknya sendiri.
- Admin dapat meninjau, memfilter (status & rating), menyetujui (`disetujui`), menolak (`ditolak`), atau menghapus testimoni yang tidak sesuai.
- Hanya testimoni berstatus `disetujui` yang ditampilkan pada galeri publik Siswa dan Pengajar.
- Proteksi kepemilikan ulasan dan otorisasi peran (RBAC) berjalan ketat tanpa celah lintas akun/peran.

### 3. Skenario UAT (Berdasarkan Acceptance Criteria)

| ID | AC | Skenario | Langkah Pengujian | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|
| UAT-01 | AC-01 | Siswa mengirim testimoni & rating | Login sebagai Siswa, buka `/siswa/testimoni`, pilih rating `5` dan isi ulasan minimal 10 karakter, lalu klik Kirim | Testimoni tersimpan di tabel `testimoni` dengan `status_moderasi = menunggu` dan `tayang_pada = null` | Data tersimpan dengan status `menunggu` dan `tayang_pada` kosong | PASS |
| UAT-02 | AC-01 | Validasi ulasan pendek & rating tidak valid | Submit ulasan kurang dari 10 karakter dan rating `6` | Sistem menolak penyimpanan dan menampilkan error validasi pada `ulasan` dan `rating` | Validasi menolak input dan tidak ada data tersimpan | PASS |
| UAT-03 | AC-02 | Hanya testimoni `disetujui` tampil publik | Buat 3 testimoni (`disetujui`, `menunggu`, `ditolak`), lalu buka `/siswa/testimoni` (dengan akun siswa lain) dan `/pengajar/testimoni` | Hanya testimoni `disetujui` yang muncul di galeri pengguna lain | Hanya testimoni `disetujui` yang tampil; `menunggu` dan `ditolak` tersembunyi | PASS |
| UAT-04 | AC-03 | Siswa mengubah ulasan sendiri | Login sebagai pemilik ulasan, ubah isi ulasan & rating lalu simpan (`PUT /siswa/testimoni/{id}`) | Perubahan tersimpan dan status kembali `menunggu` agar dimoderasi ulang admin | Perubahan tersimpan, `status_moderasi` kembali `menunggu`, `tayang_pada` dikosongkan | PASS |
| UAT-05 | AC-03 | Siswa menghapus ulasan sendiri | Login sebagai pemilik ulasan dan klik Hapus (`DELETE /siswa/testimoni/{id}`) | Testimoni terhapus dari database | Data berhasil dihapus dari tabel `testimoni` | PASS |
| UAT-06 | Security | Proteksi kepemilikan antar-siswa | Login sebagai Siswa B dan kirim `PUT` / `DELETE` ke ID testimoni milik Siswa A | Sistem menolak dengan `403 Forbidden` dan data Siswa A tetap aman | Kedua permintaan mengembalikan `403 Forbidden` dan data tetap utuh | PASS |
| UAT-07 | AC-04 | Admin melihat & memfilter testimoni | Login sebagai Admin, buka `/admin/testimoni`, uji filter `status=menunggu` dan `rating=5` | Tabel hanya menampilkan baris yang cocok dengan filter status/rating | Filter status dan rating menyaring data dengan akurat | PASS |
| UAT-08 | AC-04 | Admin menyetujui testimoni (`PATCH`) | Klik Setujui pada testimoni berstatus `menunggu` | `status_moderasi` berubah menjadi `disetujui` dan `tayang_pada` otomatis terisi waktu persetujuan | Status menjadi `disetujui` dan `tayang_pada` terisi | PASS |
| UAT-09 | AC-04 | Admin menolak testimoni (`PATCH`) | Klik Tolak pada testimoni | `status_moderasi` menjadi `ditolak` dan `tayang_pada` menjadi `null` | Status menjadi `ditolak` dan `tayang_pada` kosong | PASS |
| UAT-10 | AC-04 | Admin menghapus testimoni (`DELETE`) | Klik Hapus Permanen pada testimoni | Testimoni terhapus permanen dari database | Data terhapus permanen | PASS |
| UAT-11 | Security | Akses tanpa login (Guest) | Akses `/admin/testimoni`, `/siswa/testimoni`, dan `/pengajar/testimoni` tanpa login | Seluruh rute mengarahkan guest ke `/login` | Ketiga rute mengarahkan guest ke `/login` | PASS |
| UAT-12 | Security | Pembatasan akses rute Admin (RBAC) | Login sebagai Siswa atau Pengajar lalu coba akses `GET/PATCH/DELETE` rute `/admin/testimoni` | Sistem menolak dengan `403 Forbidden` | Seluruh percobaan lintas peran ditolak dengan `403 Forbidden` | PASS |

### 4. Automated Testing (PHPUnit)

- Framework: PHPUnit 11 / Laravel Feature Testing
- File Pengujian: `tests/Feature/Pbi21TestimoniTest.php`
- Database: SQLite in-memory (`RefreshDatabase`)
- Perintah Pengujian:

```bash
php artisan test --filter=Pbi21TestimoniTest
```

Hasil pengujian:

| Indikator | Hasil |
|---|---|
| Total Tests | 12 |
| Passed | 12 |
| Failed | 0 |
| Assertions | 54 |
| Success Rate | 100% |
| Duration | 3.43s |
| Status | PASS |

### 5. Catatan Implementasi

- Foreign key `testimoni.id_pengguna -> pengguna.id_pengguna` disinkronkan secara otomatis melalui `TestimoniController::resolvePenggunaId()` sehingga akun yang mendaftar melalui tabel `users` tetap aman mengirim testimoni tanpa kendala constraint.
- Setiap perubahan ulasan oleh siswa otomatis mengembalikan `status_moderasi` menjadi `menunggu` untuk menjaga kualitas konten sebelum tayang ulang.

### 6. Kesimpulan

Seluruh 12 skenario UAT dan 12 automated feature tests (54 assertions) pada fitur **BA-16 / PBI-21 Testimoni dan Umpan Balik** telah lulus 100% (`PASS`). Fitur siap diajukan melalui Pull Request untuk dilakukan *peer code review* sebelum di-merge ke *branch* `main`.
