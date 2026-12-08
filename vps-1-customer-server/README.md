
# VPS 1 - Customer Server

## Deskripsi

VPS 1 merupakan server yang digunakan sebagai lingkungan simulasi pelanggan dalam implementasi sistem manajemen backup dan restore menggunakan Restic dan MinIO Object Storage.

Server ini menjalankan tiga website pelanggan yang masing-masing memiliki direktori website dan database tersendiri.

## Spesifikasi Server

| Komponen | Keterangan |
|---|---|
| Fungsi | Customer Server |
| Sistem Operasi | Ubuntu Server 24.04 |
| Web Server | Apache/Nginx sesuai konfigurasi server |
| Bahasa Pemrograman | PHP |
| Database | MariaDB/MySQL |
| Peran | Menyediakan data pelanggan untuk proses backup dan restore |

## Daftar Pelanggan

| No. | Nama Pelanggan | Customer ID | Database | Tag Restic |
|---|---|---|---|---|
| 1 | Alena Store | 1 | customer_a_db | customer-a |
| 2 | InnovaTech Solutions | 2 | customer_b_db | customer-b |
| 3 | EduConnect Portal | 3 | customer_c_db | customer-c |

## Struktur Direktori

```text
/data/customers/
├── customer-a/
│   ├── website/
│   └── documents/
├── customer-b/
│   ├── website/
│   └── documents/
└── customer-c/
    ├── website/
    └── documents/
```

## Website Pelanggan

Setiap pelanggan memiliki website PHP tersendiri.

- **Customer A - Alena Store:** Website katalog produk elektronik.
- **Customer B - InnovaTech Solutions:** Website informasi perusahaan dan layanan teknologi.
- **Customer C - EduConnect Portal:** Website portal informasi dan pengumuman pendidikan.

Source code masing-masing website tersedia pada direktori `websites/`.

## Database

Setiap pelanggan menggunakan database terpisah untuk menyimpan data website.

Struktur database dan contoh konfigurasi disimpan secara terpisah dalam repository ini.

Kredensial database tidak disertakan dalam repository publik.

## Integrasi Backup

VPS 1 menjadi sumber data yang dicadangkan oleh sistem backup pada VPS 2.

Proses pencadangan menggunakan Restic dengan identifikasi pelanggan melalui tag:

- `customer-a`
- `customer-b`
- `customer-c`

Hasil pencadangan disimpan pada MinIO Object Storage yang berjalan pada VPS 3.

## Keamanan

- Setiap pelanggan memiliki direktori dan database tersendiri.
- Kredensial database tidak disimpan dalam repository publik.
- Data pelanggan asli tidak diunggah ke GitHub.
- File konfigurasi sensitif dikecualikan dari repository.

## Teknologi

- Ubuntu Server 24.04
- PHP
- MariaDB/MySQL
- Apache/Nginx
- Restic
- MinIO Object Storage
