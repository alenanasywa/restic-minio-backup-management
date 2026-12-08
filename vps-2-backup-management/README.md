# VPS 2 - Backup Management Server

## Overview

VPS 2 merupakan **Backup Management Server** yang berfungsi sebagai pusat pengelolaan proses backup dan restore dalam sistem manajemen backup menggunakan Restic dan MinIO Object Storage.

Server ini menjalankan aplikasi dashboard berbasis PHP yang digunakan untuk mengelola pelanggan, memantau riwayat backup, menjalankan proses backup dan restore, serta mengatur jadwal backup otomatis.

VPS 2 juga bertanggung jawab untuk menjalankan script backup dan scheduler yang terintegrasi dengan Restic serta MinIO Object Storage.

## Main Components

Komponen utama yang digunakan pada VPS 2:

| Component | Function |
|---|---|
| Ubuntu Server 24.04 LTS | Sistem operasi server. |
| PHP 8.3.6 | Menjalankan aplikasi dashboard dan scheduler. |
| Nginx | Web server untuk mengakses dashboard. |
| MySQL/MariaDB | Menyimpan data dan konfigurasi dashboard. |
| Restic 0.16.4 | Menjalankan proses backup dan restore. |
| MinIO Object Storage | Menjadi media penyimpanan repository backup. |
| Cron | Menjalankan scheduler backup otomatis. |
| Python 3.12.3 | Mendukung proses pencatatan hasil backup. |

## Directory Structure

Struktur direktori repository VPS 2:

```text
vps-2-backup-management/
├── dashboard/
│   ├── app/
│   │   ├── config/
│   │   ├── includes/
│   │   └── pages/
│   ├── public/
│   │   └── assets/
│   │       ├── css/
│   │       └── js/
│   └── README.md
│
├── scripts/
│   ├── backup-customers.sh
│   ├── record-backup-result.py
│   ├── restore-customer.sh
│   └── run-backup-schedules.php
│
├── runners/
│   ├── backup-dashboard-runner
│   └── restore-dashboard-runner
│
├── config/
│   ├── restic.example.conf
│   └── repository-password.example
│
├── nginx/
│   └── default
│
├── php/
│   └── README.md
│
├── cron/
│   └── backup-scheduler
│
├── database/
│   ├── backup_management.sql
│   └── README.md
│
├── storage/
│   └── README.md
│
└── README.md
```

## Directory Description

### 1. dashboard/

Berisi source code aplikasi Dashboard Manajemen Backup dan Restore berbasis PHP.

Dashboard digunakan untuk:
- Menampilkan informasi dan status backup.
- Mengelola data pelanggan.
- Melihat riwayat backup.
- Menjalankan backup dan restore.
- Mengelola jadwal backup otomatis.
- Menampilkan catatan aktivitas sistem.

### 2. scripts/

Berisi script utama untuk menjalankan proses backup, restore, pencatatan hasil backup, dan scheduler.

| File | Function |
|---|---|
| `backup-customers.sh` | Menjalankan proses backup pelanggan menggunakan Restic. |
| `record-backup-result.py` | Mendukung pencatatan hasil proses backup. |
| `restore-customer.sh` | Menjalankan proses restore data pelanggan. |
| `run-backup-schedules.php` | Memeriksa dan menjalankan jadwal backup otomatis. |

### 3. runners/

Berisi script runner yang digunakan dashboard untuk menjalankan proses backup dan restore dengan hak akses yang telah diatur.

- `backup-dashboard-runner`
- `restore-dashboard-runner`

### 4. config/

Berisi contoh konfigurasi Restic dan contoh file password repository.

File konfigurasi menggunakan placeholder. Credential asli disimpan secara terpisah pada server dan tidak disertakan dalam repository.

### 5. nginx/

Berisi konfigurasi Nginx yang digunakan untuk menjalankan aplikasi dashboard melalui web server.

### 6. php/

Berisi dokumentasi lingkungan PHP, termasuk versi PHP dan ekstensi yang terpasang pada server.

### 7. cron/

Berisi dokumentasi konfigurasi Cron untuk menjalankan scheduler backup otomatis.

Scheduler dijadwalkan berjalan setiap hari pukul 02.00 WIB.

### 8. database/

Berisi struktur database `backup_management` dan dokumentasi tabel serta relasinya.

Database digunakan untuk menyimpan informasi administrator, pelanggan, riwayat backup, aktivitas sistem, jadwal, dan riwayat eksekusi scheduler.

### 9. storage/

Berisi dokumentasi direktori penyimpanan runtime yang berkaitan dengan kebutuhan aplikasi dan operasional backup.

## Backup and Restore Workflow

### Backup Process

1. Administrator mengakses Dashboard Manajemen Backup dan Restore.
2. Administrator memilih pelanggan atau menjalankan proses backup sesuai jadwal.
3. Dashboard menjalankan script backup melalui runner.
4. Script backup menyiapkan data pelanggan pada direktori staging.
5. Restic memproses data dan membuat snapshot backup.
6. Snapshot disimpan pada repository MinIO Object Storage.
7. Hasil backup dicatat dalam file JSONL.
8. Hasil proses diimpor ke database dan ditampilkan pada dashboard.

### Restore Process

1. Administrator memilih pelanggan dan snapshot backup yang akan dipulihkan.
2. Dashboard meneruskan permintaan restore melalui runner.
3. Script restore melakukan validasi pelanggan dan snapshot.
4. Restic menjalankan proses pemulihan data.
5. Hasil proses restore dicatat dalam sistem.

### Automated Backup Process

1. Cron menjalankan scheduler setiap hari pukul 02.00 WIB.
2. Scheduler membaca jadwal backup yang aktif dari database.
3. Scheduler memeriksa jadwal yang perlu dijalankan.
4. Script backup dipanggil untuk pelanggan terkait.
5. Hasil eksekusi dicatat ke database dan log sistem.

## Database

Nama database yang digunakan:

`backup_management`

Database memiliki tujuh tabel utama:

- `admins`
- `customers`
- `backups`
- `logs`
- `schedules`
- `schedule_executions`
- `backup_import_events`

Informasi struktur database tersedia pada direktori `database/`.

## Deployment Information

Aplikasi dashboard pada server dijalankan menggunakan direktori:

```text
/var/www/backup-dashboard
```

Document root Nginx diarahkan ke:

```text
/var/www/backup-dashboard/public
```

Konfigurasi database, Restic, dan kredensial lainnya disimpan secara terpisah pada server.

## Security Notes

- Credential database tidak disertakan dalam repository.
- Password repository Restic tidak dipublikasikan.
- Access key MinIO dan secret key tidak disertakan dalam repository.
- File konfigurasi contoh menggunakan placeholder.
- File backup, log operasional, dan data pelanggan tidak disertakan dalam repository public.
- Hak akses eksekusi backup dan restore dibatasi menggunakan runner dan konfigurasi sudo.

## Notes

Repository ini berisi dokumentasi dan source code komponen VPS 2 yang digunakan dalam pengembangan sistem Dashboard Manajemen Backup dan Restore Menggunakan Restic dan MinIO Object Storage pada Kilat VPS.

Konfigurasi aktual dapat berbeda apabila dilakukan perubahan atau pembaruan pada server.
