# Storage Directory

## Overview

Direktori `storage/` digunakan untuk mendokumentasikan kebutuhan penyimpanan runtime pada Dashboard Manajemen Backup dan Restore di VPS 2 (Backup Management Server).

Direktori ini berkaitan dengan penyimpanan file pendukung aplikasi, khususnya log aktivitas dan informasi operasional sistem.

## Directory Structure

```text
storage/
└── logs/
```

## Directory Description

### logs/

Direktori untuk kebutuhan penyimpanan log aplikasi yang berkaitan dengan aktivitas dashboard.

Log digunakan untuk membantu proses pemantauan dan pemeriksaan apabila terjadi kendala pada aplikasi.

## Runtime Storage

Selain direktori penyimpanan aplikasi, sistem juga menggunakan beberapa lokasi penyimpanan operasional pada server, antara lain:

| Location | Function |
|---|---|
| `/var/log/restic/` | Menyimpan log proses backup dan scheduler. |
| `/var/lib/backup-dashboard/` | Menyimpan file hasil backup dalam format JSONL untuk proses import ke database. |
| `/var/backups/restic-staging/` | Menyimpan staging data sementara sebelum diproses oleh Restic. |

## Notes

- File log aktual dan data runtime tidak disertakan dalam repository.
- Direktori penyimpanan digunakan untuk mendukung operasional sistem.
- File yang berisi informasi sensitif tidak boleh dipublikasikan ke repository public.
