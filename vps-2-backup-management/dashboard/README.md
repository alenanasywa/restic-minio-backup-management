# Dashboard Manajemen Backup dan Restore

Folder ini berisi source code aplikasi Dashboard Manajemen Backup dan Restore yang digunakan untuk mengelola proses pencadangan dan pemulihan data pelanggan pada Kilat VPS.

Dashboard dikembangkan menggunakan PHP dan MySQL/MariaDB serta terintegrasi dengan Restic dan MinIO Object Storage.

## Struktur Direktori

```text
dashboard/
├── app/
│   ├── config/
│   │   └── database.example.php
│   ├── includes/
│   │   ├── footer.php
│   │   ├── header.php
│   │   └── import-backup-results.php
│   └── pages/
│
├── public/
│   ├── assets/
│   │   ├── css/
│   │   │   └── style.css
│   │   └── js/
│   │       └── script.js
│   │
│   ├── backup.php
│   ├── backups.php
│   ├── customers.php
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── logs.php
│   ├── restore.php
│   ├── schedule-action.php
│   ├── schedule-edit.php
│   └── schedules.php
│
└── README.md
```

## Komponen Direktori

### 1. app/

Berisi komponen pendukung aplikasi dashboard.

- `config/`: Menyimpan contoh konfigurasi koneksi database.
- `includes/`: Berisi file pendukung dan fungsi untuk mengimpor hasil backup ke database.
- `pages/`: Direktori halaman pendukung aplikasi.

### 2. public/

Berisi file aplikasi yang digunakan untuk mengakses dan menjalankan fitur dashboard.

- `assets/css/`: Menyimpan stylesheet untuk tampilan dashboard.
- `assets/js/`: Direktori file JavaScript.
- `backup.php`: Menangani proses backup.
- `backups.php`: Menampilkan informasi backup.
- `customers.php`: Mengelola informasi pelanggan.
- `index.php`: Halaman utama dashboard.
- `login.php`: Halaman autentikasi administrator.
- `logout.php`: Menangani proses logout.
- `logs.php`: Menampilkan catatan aktivitas.
- `restore.php`: Menangani proses restore.
- `schedule-action.php`: Menangani tindakan pengelolaan jadwal backup.
- `schedule-edit.php`: Menangani pengubahan jadwal backup.
- `schedules.php`: Menampilkan dan mengelola jadwal backup.

## Teknologi yang Digunakan

- PHP 8.3
- MySQL/MariaDB
- HTML
- CSS
- Restic
- MinIO Object Storage
- Cron

## Konfigurasi Database

File `app/config/database.example.php` merupakan contoh konfigurasi koneksi database.

Sebelum aplikasi dijalankan, sesuaikan konfigurasi database pada server dan gunakan kredensial yang sesuai dengan lingkungan instalasi.

File konfigurasi yang berisi kredensial asli tidak boleh dipublikasikan ke repository.

## Penempatan Aplikasi

Pada server VPS 2, aplikasi dashboard ditempatkan pada direktori:

```text
/var/www/backup-dashboard/
```

Direktori `public/` digunakan sebagai document root aplikasi web melalui konfigurasi Nginx.

## Catatan

Repository ini berisi source code dan contoh konfigurasi aplikasi dashboard. Informasi kredensial, password repository Restic, serta akses MinIO disimpan secara terpisah pada server dan tidak disertakan dalam repository publik.
