
# Alena Store

Alena Store merupakan website simulasi pelanggan
yang berjalan pada VPS 1 (Customer Server).

Website ini dikembangkan menggunakan PHP dan
terhubung dengan database MariaDB/MySQL untuk
menampilkan katalog produk.

## Informasi Customer

| Keterangan | Nilai |
|---|---|
| Customer Name | Alena Store |
| Customer ID | 1 |
| Customer Tag | customer-a |
| Database | customer_a_db |
| Tabel | products |
| Web Server | Nginx |
| Programming Language | PHP |

## Fitur Website

- Menampilkan halaman utama Alena Store.
- Menampilkan katalog produk.
- Menampilkan nama produk.
- Menampilkan deskripsi produk.
- Menampilkan harga produk.
- Mengambil data produk dari database.

## Teknologi

- Ubuntu Server 24.04
- Nginx
- PHP
- MariaDB/MySQL

## Struktur File

```text
customer-a/
├── index.php
├── config.example.php
└── README.md
```

## Konfigurasi Database

1. Salin config.example.php menjadi config.php.
2. Sesuaikan konfigurasi database.
3. Pastikan database dan tabel products tersedia.
4. Jalankan website melalui web server.

## Integrasi Backup

Direktori website dan dokumen Customer A
digunakan sebagai salah satu sumber data
dalam sistem backup dan restore menggunakan
Restic dan MinIO Object Storage.

## Keamanan

File konfigurasi yang berisi kredensial database
tidak disertakan dalam repository.

Data pelanggan dan file backup asli juga
tidak dipublikasikan.
