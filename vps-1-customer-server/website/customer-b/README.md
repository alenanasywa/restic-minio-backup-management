
# Customer B - InnovaTech Solutions

## Deskripsi

InnovaTech Solutions merupakan website simulasi perusahaan yang bergerak di bidang teknologi informasi dan pengembangan infrastruktur digital.

Website ini digunakan sebagai salah satu lingkungan pelanggan dalam implementasi sistem manajemen backup dan restore menggunakan Restic dan MinIO Object Storage.

## Informasi Pelanggan

| Komponen | Keterangan |
|---|---|
| Nama Pelanggan | InnovaTech Solutions |
| Customer ID | 2 |
| Customer Tag | `customer-b` |
| Database | `customer_b_db` |
| Database User | `customer_b` |
| Tabel | `services` |
| Server | VPS 1 - Customer Server |

## Fitur Website

- Menampilkan informasi perusahaan.
- Menampilkan daftar layanan perusahaan dari database.
- Menggunakan PHP dan MariaDB/MySQL.
- Menggunakan HTML dan CSS untuk tampilan website.

## Struktur File

```text
customer-b/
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
3. Pastikan database `customer_b_db` sudah tersedia.
4. Pastikan tabel `services` sudah dibuat dan berisi data layanan.
5. Akses website melalui web server.

## Integrasi Backup

Direktori website Customer B termasuk dalam cakupan pencadangan menggunakan Restic.

Backup diidentifikasi menggunakan tag:

`customer-b`

Hasil backup disimpan pada repository Restic yang menggunakan MinIO Object Storage sebagai media penyimpanan.

## Keamanan

- Kredensial database tidak disimpan dalam repository publik.
- `config.example.php` hanya berisi nilai placeholder.
- File konfigurasi asli `config.php` tidak diunggah ke GitHub.
