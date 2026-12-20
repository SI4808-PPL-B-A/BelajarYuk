## Ringkasan

<!-- Apa yang diubah? Sebutkan PBI dan key Jira, misalnya "PBI-07 / BA-7". -->

## Kriteria penerimaan

<!-- Salin acceptance criteria dari proposal, lalu centang yang sudah terpenuhi. -->

- [ ] POST
- [ ] GET
- [ ] PUT
- [ ] PATCH
- [ ] DELETE

Peran yang berhak memakai tiap operasi: <!-- misal "hanya admin" -->

## Cara testing

1. Login sebagai `admin@belajaryuk.test` (kata sandi `password`)
2. Buka menu ...
3. Hasil yang diharapkan ...

## Database

- [ ] Ada migration/seeder baru
- [ ] Tidak menyentuh tabel master (`siswa`, `pengajar`, `jenjang_pendidikan`, `mata_pelajaran`, `kelas`)

Kalau ada migration baru, umumkan di `#dev` setelah PR di-merge agar anggota lain menjalankan
`php artisan migrate:fresh --seed`.

## Screenshot

<!-- Tempel tangkapan layar bila ada perubahan tampilan. -->
