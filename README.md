$readme = @'
# BelajarYuk - Modul Interaksi dan Konsultasi

Dokumentasi implementasi fitur **Interaksi dan Konsultasi** pada aplikasi **BelajarYuk**.

- **Nama Pengembang:** Ahmad Dzakki Nafiis Naaaifah
- **NIM:** 102022400033
- **Branch:** `Dzakki_Branch`

---

## Daftar Product Backlog Item (PBI)

| Kode PBI | Jira Key | Nama PBI | Deskripsi Ringkas | Status |
|---|---|---|---|---|
| **PBI-16** | **BA-26** | **Forum Diskusi Publik Kelas** | Siswa dan pengajar membuat topik diskusi, mengirim balasan, mengubah/menutup topik, menghapus topik secara *cascade*, serta menandai satu Jawaban Utama terverifikasi per topik. | **100% Selesai (Backend, UI & PHPUnit Test)** |
| **PBI-17** | - | **Percakapan Pribadi Siswa-Pengajar** | Siswa mengirim pesan konsultasi pribadi satu-lawan-satu dengan pengajar terkait materi pelajaran. | ⏳ *Roadmap (Sprint 2)* |
| **PBI-18** | - | **Penjadwalan Bimbingan / Konsultasi** | Siswa mengajukan jadwal sesi bimbingan tatap muka atau daring dan pengajar menyetujui/menolak permohonan. | ⏳ *Roadmap (Sprint 2)* |

---

## Fitur Unggulan PBI-16 (Forum Diskusi Publik)

### 1. Pembuatan & Pencarian Topik Diskusi (`topik_diskusi`)
- Siswa dan pengajar dapat membuat topik diskusi baru dengan mengisi **Judul Topik** (maksimal 150 karakter) dan **Isi Pertanyaan**.
- Dilengkapi fitur pencarian kata kunci berdasarkan judul/isi serta filter status diskusi (`Terbuka` / `Ditutup`).

### 2. Balasan Diskusi & Verifikasi Jawaban Utama (`balasan_diskusi`)
- Siswa dan pengajar dapat mengirim balasan pada topik diskusi yang berstatus `Terbuka`.
- **Verifikasi Jawaban Utama (Business Rule):** Pengajar atau pembuat topik dapat menandai satu balasan paling tepat sebagai **Jawaban Utama Terverifikasi** (`diterima_sebagai_jawaban_utama = true`). Sistem otomatis memastikan hanya ada maksimal satu jawaban utama pada setiap topik diskusi.

### 3. Pengelolaan Status & Penghapusan Terintegrasi (*Cascade Delete*)
- Pembuat topik, pengajar, atau admin dapat menutup/membuka kembali diskusi serta memperbarui isi topik.
- Menghapus topik diskusi secara otomatis menghapus seluruh balasan terkait (*cascade delete*) untuk menjaga integritas basis data.

---

## Pengujian Otomatis (Automated Testing)

Fitur PBI-16 telah dilengkapi dengan *Automated Feature Tests* menggunakan PHPUnit:

```bash
php artisan test --filter=Pbi16ForumDiskusiTest
```

## Skenario Pengujian yang Lulus (100% Green - 6 Passed, 14 Assertions):
- `✓ siswa dan pengajar bisa melihat daftar topik diskusi

- `✓ siswa bisa membuat topik diskusi baru

- `✓ pembuat bisa mengubah informasi topik diskusi

- `✓ siswa dan pengajar bisa mengirim balasan pada topik terbuka

- `✓ pengajar bisa menandai satu jawaban utama per topik

- `✓ menghapus topik otomatis menghapus seluruh balasannya

---

## Struktur Berkas Terkait Modul Interaksi & Konsultasi (PBI-16)
```text
BelajarYuk/
├── app/
│   ├── Http/Controllers/
│   │   └── ForumDiskusiController.php                  # Controller CRUD PBI-16 Forum Diskusi & Balasan
│   └── Models/
│       ├── TopikDiskusi.php                            # Model Topik Diskusi & relasi Eloquent
│       └── BalasanDiskusi.php                          # Model Balasan Diskusi & casting boolean
├── database/
│   └── migrations/
│       ├── 2026_11_07_043202_create_topik_diskusi_table.php
│       └── 2026_11_07_043215_create_balasan_diskusi_table.php
├── resources/views/
│   └── forum/
│       ├── index.blade.php                             # Halaman daftar topik, filter & modal buat topik
│       └── show.blade.php                              # Halaman detail topik, balasan & verifikasi jawaban utama
└── tests/Feature/
    └── Pbi16ForumDiskusiTest.php                       # Automated test suite PBI-16 (6 passed)
```

---

    BelajarYuk © 2026 - Tim PPL B-A