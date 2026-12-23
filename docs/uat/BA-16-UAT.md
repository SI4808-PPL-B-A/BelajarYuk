# User Acceptance Testing (UAT) — BA-16 (PBI-21 Testimoni & Umpan Balik)

- **Kode Jira**: `BA-16`
- **Modul**: PBI-21 Testimoni, Rating, & Moderasi Umpan Balik
- **Penanggung Jawab**: M Zacky Dhaffary (`102022430021`)
- **Desain UI**: Stitch Design System + Dukungan Dark Mode (`data-theme="dark"`)

## Ringkasan Skenario Pengujian

| ID | Aktor | Skenario | Hasil yang Diharapkan | Status |
|---|---|---|---|---|
| UAT-21-01 | Siswa | Mengirim testimoni dan rating 1–5 (POST) | Tersimpan dengan status awal `menunggu` moderasi | PASS |
| UAT-21-02 | Siswa | Input ulasan kosong / <10 karakter / >1000 karakter / rating di luar 1–5 | Ditolak validasi dengan pesan error bahasa Indonesia | PASS |
| UAT-21-03 | Siswa & Pengajar | Membuka galeri publik & ringkasan distribusi bintang 1–5 | Hanya testimoni `disetujui` yang tampil beserta grafik distribusi rating | PASS |
| UAT-21-04 | Siswa & Pengajar | Filter rating & pencarian kata kunci (termasuk karakter `%`) di galeri | Ulasan terfilter akurat tanpa SQL wildcard bypass | PASS |
| UAT-21-05 | Siswa | Mengubah testimoni miliknya sendiri (PUT) | Ulasan diperbarui dan status kembali `menunggu` moderasi | PASS |
| UAT-21-06 | Siswa | Menghapus testimoni miliknya sendiri (DELETE) | Ulasan terhapus permanen setelah konfirmasi | PASS |
| UAT-21-07 | Siswa | Mencoba ubah/hapus testimoni milik siswa lain | Diblokir dengan HTTP `403 Forbidden` | PASS |
| UAT-21-08 | Admin | Membuka `/admin/testimoni` beserta 5 KPI & filter status/rating/pencarian | Semua data dan statistik tampil akurat | PASS |
| UAT-21-09 | Admin | Menyetujui testimoni (PATCH `disetujui`) | Status menjadi `disetujui`, `tayang_pada` terisi, tampil di galeri publik | PASS |
| UAT-21-10 | Admin | Menolak testimoni (PATCH `ditolak`) atau menghapus permanen (DELETE) | Status menjadi `ditolak` (`tayang_pada` dikosongkan) atau data terhapus | PASS |
| UAT-21-11 | Guest / Siswa / Pengajar | Guest akses portal & non-admin akses rute moderasi admin | Guest ke `/login`, non-admin mendapat `403 Forbidden` | PASS |
| UAT-21-12 | Semua Peran | Mengaktifkan Dark Mode (`#btn-toggle-tema`) di halaman Testimoni | Tema gelap aktif dengan kontras kartu, grafik distribusi, dan tabel terjaga | PASS |

## Pengujian Otomatis

- **Unit Test**: `php artisan test --filter=TestimoniServiceTest`
- **Feature Test**: `php artisan test --filter="Pbi21TestimoniTest|Pbi21TestimoniEdgeCaseTest"`
- **Laravel Dusk E2E**: `php artisan dusk --filter=Pbi21TestimoniTest`
- **Code Smell Check**: `TestimoniController`, `TestimoniService`, `SaveTestimoniRequest`, `Testimoni` → **risk 0, dup 0.0%**
