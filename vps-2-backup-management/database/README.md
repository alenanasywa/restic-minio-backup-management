
# Database Documentation

## Overview

Database `backup_management` digunakan oleh Dashboard Manajemen Backup dan Restore pada VPS 2 (Backup Management Server).

Database ini menyimpan informasi administrator, pelanggan, riwayat backup, aktivitas sistem, serta jadwal dan riwayat eksekusi backup otomatis.

## Database Information

| Component | Description |
|---|---|
| Database Name | `backup_management` |
| Database Engine | InnoDB |
| Character Set | utf8mb4 |
| Collation | utf8mb4_general_ci |
| Database Server | MySQL/MariaDB |

## Database Tables

Database terdiri dari tujuh tabel utama:

| Table | Function |
|---|---|
| `admins` | Menyimpan akun administrator dan password hash. |
| `customers` | Menyimpan informasi pelanggan dan lokasi sumber data. |
| `backups` | Menyimpan riwayat proses backup dan snapshot Restic. |
| `logs` | Menyimpan catatan aktivitas sistem. |
| `schedules` | Menyimpan konfigurasi jadwal backup pelanggan. |
| `schedule_executions` | Menyimpan riwayat eksekusi jadwal backup otomatis. |
| `backup_import_events` | Mencatat event hasil backup yang telah diimpor untuk mencegah duplikasi. |

## Table Relationships

Relasi antartabel menggunakan foreign key sebagai berikut:

- `backups.customer_id` mengacu pada `customers.id`.
- `schedules.customer_id` mengacu pada `customers.id`.
- `schedule_executions.schedule_id` mengacu pada `schedules.id`.

Tabel `admins`, `logs`, dan `backup_import_events` tidak memiliki foreign key ke tabel lainnya.

## Database Schema

File `backup_management.sql` berisi struktur database tanpa data aktual.

Struktur tersebut mencakup:
- Definisi tabel dan kolom.
- Tipe data setiap kolom.
- Primary key dan unique key.
- Index.
- Foreign key dan aturan relasi.

## Database Import

Untuk instalasi baru, buat database terlebih dahulu:

```sql
CREATE DATABASE backup_management
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;
```

Kemudian impor file struktur database menggunakan perintah:

```bash
mysql -u USERNAME -p backup_management < backup_management.sql
```

Ganti `USERNAME` dengan akun database yang memiliki izin untuk membuat tabel.

## Security Notes

- File SQL hanya berisi struktur tabel, bukan data pelanggan.
- Password administrator disimpan dalam bentuk hash pada kolom `password_hash`.
- Kredensial database tidak disimpan dalam repository.
- Konfigurasi koneksi database menggunakan file konfigurasi terpisah dan tidak boleh memuat password asli di repository public.

## Notes

Dokumentasi dan struktur SQL ini dibuat berdasarkan database yang digunakan pada VPS 2. Penyesuaian skema di kemudian hari perlu diikuti dengan pembaruan dokumentasi.
