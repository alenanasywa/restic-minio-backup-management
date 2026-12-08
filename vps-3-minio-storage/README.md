
# VPS 3 – MinIO Object Storage

VPS 3 digunakan sebagai server MinIO Object Storage untuk menyimpan object backup yang dihasilkan oleh Restic dari VPS 2 (Backup Management Server).

MinIO berfungsi sebagai media penyimpanan terpusat yang digunakan dalam sistem manajemen backup dan restore pada Kilat VPS.

## Teknologi yang Digunakan

| Komponen | Keterangan |
|---|---|
| Operating System | Ubuntu Server |
| Object Storage | MinIO |
| Service Manager | systemd |
| Storage Directory | `/mnt/minio/data` |
| MinIO API Port | 9000 |
| MinIO Console Port | 9001 |
| TLS Certificate | `/etc/minio/certs/` |

## Struktur Repository

```text
vps-3-minio-storage/
├── config/
│   ├── minio.example.env
│   └── README.md
│
├── systemd/
│   └── minio.service
│
├── storage/
│   └── README.md
│
└── README.md
```

## Konfigurasi MinIO

MinIO dijalankan menggunakan binary yang berada di:

```bash
/usr/local/bin/minio
```

Direktori penyimpanan data:

```bash
/mnt/minio/data
```

Konfigurasi environment MinIO berada di:

```bash
/etc/default/minio
```

Contoh konfigurasi tanpa credential asli tersedia pada folder `config/`.

## Systemd Service

MinIO dijalankan sebagai service systemd menggunakan file:

```bash
/etc/systemd/system/minio.service
```

File konfigurasi service yang digunakan pada server tersedia di folder `systemd/`.

Service dikonfigurasi agar berjalan secara otomatis ketika server melakukan boot dan dapat dimulai ulang apabila mengalami kegagalan.

## Object Storage

MinIO menyediakan bucket dengan nama:

```text
restic-backup
```

Bucket tersebut digunakan untuk menyimpan repository backup Restic dari VPS 2.

Direktori penyimpanan object berada di `/mnt/minio/data` dan dikelola oleh user `minio-user`.

## Integrasi dengan Restic

VPS 2 menggunakan MinIO sebagai backend penyimpanan repository Restic melalui endpoint:

```text
https://minio.nasylena.my.id:9000
```

Repository yang digunakan:

```text
s3:https://minio.nasylena.my.id:9000/restic-backup
```

Dengan integrasi ini, hasil backup dari server pelanggan dapat disimpan pada MinIO Object Storage di VPS 3.

## Pemeriksaan Service

Untuk memeriksa status service MinIO:

```bash
sudo systemctl status minio
```

Untuk melihat versi MinIO:

```bash
sudo /usr/local/bin/minio --version
```

Untuk memeriksa penggunaan direktori penyimpanan:

```bash
sudo ls -lah /mnt/minio/
```

## Keamanan

- Credential administrator MinIO tidak disimpan dalam repository publik.
- Private key TLS tidak boleh dibagikan.
- Bucket `restic-backup` menggunakan akses private.
- Data object backup tetap disimpan di server dan tidak dimasukkan ke GitHub.
- File `/etc/default/minio` hanya digunakan pada server.

## Catatan

Repository ini hanya menyimpan dokumentasi dan contoh konfigurasi MinIO. Binary aplikasi, credential, sertifikat privat, serta data backup tetap berada di VPS 3.

