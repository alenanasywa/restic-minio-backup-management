# PHP Environment

## Overview

PHP digunakan sebagai bahasa pemrograman utama untuk menjalankan Dashboard Manajemen Backup dan Restore pada VPS 2 (Backup Management Server).

PHP menangani proses aplikasi, pengelolaan data dashboard, komunikasi dengan database, serta integrasi dengan script backup dan restore.

## PHP Version

Berdasarkan hasil pengecekan pada VPS 2, lingkungan PHP yang digunakan adalah:

| Komponen | Versi |
|---|---|
| PHP CLI | 8.3.6 |
| Zend Engine | 4.3.6 |
| Zend OPcache | 8.3.6 |

## PHP Extensions

Ekstensi PHP yang terpasang pada VPS 2:

- `calendar`
- `ctype`
- `curl`
- `dom`
- `exif`
- `fileinfo`
- `filter`
- `gd`
- `gettext`
- `iconv`
- `json`
- `mbstring`
- `mysqli`
- `mysqlnd`
- `openssl`
- `PDO`
- `pdo_mysql`
- `Phar`
- `posix`
- `session`
- `SimpleXML`
- `sockets`
- `tokenizer`
- `xml`
- `xmlreader`
- `xmlwriter`
- `xsl`
- `Zend OPcache`
- `zip`
- `zlib`

Selain ekstensi tersebut, terdapat beberapa modul bawaan PHP lainnya yang juga aktif.

## PHP Environment Verification

Versi PHP dapat diperiksa menggunakan perintah:

```bash
php -v
```

Untuk melihat daftar ekstensi PHP yang aktif:

```bash
php -m
```

## Integration

PHP digunakan bersama Nginx untuk menjalankan aplikasi dashboard dan MySQL/MariaDB untuk pengelolaan data.

PHP juga digunakan untuk menjalankan script scheduler backup otomatis melalui Cron.

## Notes

Dokumentasi ini mencatat lingkungan PHP berdasarkan hasil pemeriksaan pada VPS 2. Versi dan ekstensi dapat berubah mengikuti pembaruan konfigurasi server.
