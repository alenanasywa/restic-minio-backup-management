
# Customer C - EduConnect Portal

## Deskripsi

EduConnect Portal merupakan website simulasi portal informasi dan kegiatan pendidikan yang digunakan untuk menampilkan berbagai pengumuman kepada pengguna.

Website ini menjadi salah satu lingkungan pelanggan dalam implementasi sistem manajemen backup dan restore menggunakan Restic dan MinIO Object Storage.

## Informasi Pelanggan

| Komponen | Keterangan |
|---|---|
| Nama Pelanggan | EduConnect Portal |
| Customer ID | 3 |
| Customer Tag | `customer-c` |
| Database | `customer_c_db` |
| Database User | `customer_c` |
| Tabel | `announcements` |
| Server | VPS 1 - Customer Server |

## Fitur Website

- Menampilkan daftar pengumuman pendidikan.
- Menampilkan judul dan isi pengumuman.
- Menampilkan tanggal publikasi.
- Mengurutkan pengumuman berdasarkan tanggal terbaru.
- Mengambil data secara dinamis dari database.

## Struktur File

```text
customer-c/
├── index.php
├── config.example.php
└── README.md
```

## Teknologi

- Ubuntu Server 24.04
- PHP
- MariaDB/MySQL
- HTML
- CSS

## Konfigurasi

1. Salin `config.example.php` menjadi `config.php`.
2. Sesuaikan konfigurasi database pada `config.php`.
3. Pastikan database `customer_c_db` sudah tersedia.
4. Pastikan tabel `announcements` sudah dibuat.
5. Pastikan tabel memiliki kolom `title`, `content`, dan `published_at`.
6. Akses website melalui web server.

## Integrasi Backup

Direktori website Customer C termasuk dalam cakupan pencadangan menggunakan Restic.

Backup diidentifikasi menggunakan tag:

`customer-c`

Hasil backup disimpan pada repository Restic yang menggunakan MinIO Object Storage sebagai media penyimpanan.

## Keamanan

- Kredensial database tidak disimpan dalam repository publik.
- `config.example.php` hanya berisi nilai placeholder.
- File konfigurasi asli `config.php` tidak diunggah ke GitHub.
