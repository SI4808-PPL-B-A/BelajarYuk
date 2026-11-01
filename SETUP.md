# SETUP — BelajarYuk

Cara menjalankan proyek ini di komputer sendiri. Ikuti bagian A dan B sekali di awal, lalu bagian
D setiap kali ada anggota lain yang menggabungkan migration atau seeder baru ke `main`.

Prasyarat: **PHP 8.3** (perluas `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`), **Composer 2**,
dan **Git**. Node.js hanya diperlukan kalau memakai Vite; tema tampilan utama ada di
`public/css/app.css` sehingga proyek tetap jalan tanpa `npm run build`.

---

## A. Instalasi

```bash
git clone https://github.com/SI4808-PPL-B-A/BelajarYuk.git
cd BelajarYuk
git checkout main

composer install
copy .env.example .env          # Linux/macOS: cp .env.example .env
php artisan key:generate

# siapkan basis data kosong (SQLite)
type NUL > database\database.sqlite   # Linux/macOS: touch database/database.sqlite

php artisan migrate:fresh --seed
php artisan serve
```

Buka <http://127.0.0.1:8000>, lalu masuk dari halaman **Masuk** (`/masuk`).

Pastikan `APP_LOCALE=id` pada `.env`. Kalau masih `en`, pesan validasi formulir muncul dalam
bahasa Inggris ("The NIDN field must be 12 digits.") dan uji `PanjangIdentitasTest` gagal.

Kalau port 8000 sudah dipakai proses lain, jalankan di port berbeda:

```bash
php artisan serve --port=8025
```

---

## B. Akun demo hasil seeder

Semua akun memakai kata sandi `password`.

| Peran | Email | Nama |
| :--- | :--- | :--- |
| Admin | `admin@belajaryuk.test` | Admin Pusat |
| Pengajar | `sari@belajaryuk.test` | Sari Wulandari |
| Pengajar | `bimo@belajaryuk.test` | Bimo Prasetyo |
| Siswa | `nadia@belajaryuk.test` | Nadia Rahmawati |
| Siswa | `rizky@belajaryuk.test` | Rizky Ananda |
| Siswa | `tiara@belajaryuk.test` | Tiara Kusuma |
| Siswa | `fajar@belajaryuk.test` | Fajar Nugroho |
| Siswa | `maya@belajaryuk.test` | Maya Anggraini |

Seeder juga mengisi jenjang SD/SMP/SMA, mata pelajaran, kelas beserta anggotanya, materi, bab
dan topik, bank soal beserta kunci, tugas dan pengumpulannya, kuis beserta jawaban, nilai,
kehadiran, catatan perkembangan, forum beserta balasan, percakapan pribadi beserta pesan,
permintaan bimbingan, pengumuman, program beasiswa, testimoni, notifikasi, dan log audit.
Slot bimbingan sengaja tidak diisi; pengajar membukanya dari menu Bimbingan.
Isinya ada di `database/seeders/DatabaseSeeder.php`.

---

## C. Struktur dan konvensi basis data

- 37 migration di `database/migrations/`, disusun mengikuti ERD pada proposal. Nama tabel dan
  kolom memakai bahasa Indonesia (`pengguna`, `siswa`, `id_siswa`, `dibuat_pada`).
- Berkas basis data `database/database.sqlite` dan hasil unggahan `public/uploads/` ada di
  `.gitignore`. **Jangan dipaksa masuk commit** (`git add -f`), karena tiap anggota punya isinya
  sendiri.
- **Migration yang sudah ada di `main` tidak boleh diedit.** Kalau tabel perlu berubah, buat
  migration baru:
  ```bash
  php artisan make:migration tambah_kolom_catatan_ke_tugas
  ```
  Kalau struktur tabel master berubah total dan data lama tidak perlu dipertahankan, tambahkan
  `--seed` saat menjalankan dan umumkan perubahan database di channel `#dev` (README bagian 10).
- Berkas unggahan disimpan di `public/uploads/<modul>/` dan kolomnya menyimpan nilai berawalan
  `uploads/`.
- `SESSION_DRIVER=database`, jadi tabel `sessions` wajib ada. Kalau muncul error
  `no such table: sessions`, jalankan `php artisan migrate`. Pada pengujian, `phpunit.xml`
  menimpa driver ini menjadi `array` sehingga tidak menyentuh basis data produksi.
- Zona waktu diatur `APP_TIMEZONE=Asia/Jakarta`; tampilan tanggal dan jam memakai gaya Indonesia
  24 jam melalui `App\Support\Tampilan::tanggal()`.

### Modul CRUD generik

Sebagian besar PBI dilayani satu controller (`ResourceController`) yang dikonfigurasi di
`config/resources.php`. Setiap entri mendefinisikan kolom, aturan validasi, dan hak akses per
peran. Menambah fitur biasanya berarti menambah entri konfigurasi, bukan controller baru.

---

## D. Setelah ada perubahan dari `main`

```bash
git checkout main
git pull origin main
git merge main                    # jalankan di branch pribadi masing-masing
composer install
php artisan migrate:fresh --seed
php artisan config:clear
```

---

## E. Menjalankan pengujian

```bash
php artisan test
```

Uji fitur ada di `tests/Feature` (`SemuaPbiTest`, `ProfilTest`, `NotifikasiTest`,
`PerbaikanTampilanTest`, `PanjangIdentitasTest`). Uji memakai `RefreshDatabase` dengan SQLite
inline, jadi tidak menimpa `database/database.sqlite` milik sendiri.

Sesuai TR-19 pada proposal, pengujian memakai PHPUnit untuk uji unit dan fitur, ditambah
pengujian manual pada alur penting.

---

## F. Berpindah ke MySQL (TR-05)

Pengembangan memakai SQLite agar tidak perlu server lokal, sedangkan target rilis proposal adalah
MySQL 8.x. Kalau tim pindah ke MySQL, ubah `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=belajaryuk
DB_USERNAME=root
DB_PASSWORD=
```

lalu jalankan `php artisan migrate:fresh --seed` ulang. Migration ditulis netral supaya jalan di
keduanya; hindari perintah khusus SQLite di dalam migration.
