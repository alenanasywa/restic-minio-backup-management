
# MinIO Object Storage

Folder ini berisi dokumentasi penyimpanan object backup menggunakan MinIO pada VPS 3.

## Direktori Penyimpanan

MinIO menggunakan direktori berikut sebagai lokasi penyimpanan data:

```bash
/mnt/minio/data
```

Direktori tersebut ditentukan melalui variabel `MINIO_VOLUMES` pada konfigurasi environment MinIO.

## Bucket Backup

MinIO menyediakan bucket bernama:

```text
restic-backup
```

Bucket tersebut digunakan sebagai lokasi penyimpanan repository backup Restic dari VPS 2.

Bucket dikonfigurasi sebagai private sehingga akses terhadap object di dalamnya tidak tersedia secara publik.

## Hubungan dengan Restic

Restic pada VPS 2 menggunakan MinIO sebagai object storage melalui repository berikut:

```text
s3:https://minio.nasylena.my.id:9000/restic-backup
```

Dengan konfigurasi tersebut, data backup yang dikelola oleh Restic disimpan pada bucket `restic-backup` di MinIO VPS 3.

## Pengelolaan Storage

MinIO dijalankan sebagai service systemd dengan konfigurasi penyimpanan pada direktori `/mnt/minio/data`.

Direktori penyimpanan dikelola oleh user dan group `minio-user` dengan permission yang membatasi akses langsung terhadap data.

## Keamanan Data

- Bucket `restic-backup` menggunakan akses private.
- Credential MinIO tidak disimpan dalam repository publik.
- Data object backup tidak dimasukkan ke GitHub.
- Private key TLS tidak boleh dibagikan.
- Direktori `/mnt/minio/data` tetap berada di server VPS 3.

## Catatan

Folder ini hanya berisi dokumentasi penyimpanan. File object backup dan isi repository Restic tetap disimpan pada server MinIO.

