
# MinIO Configuration

Folder ini berisi contoh konfigurasi environment yang digunakan untuk menjalankan MinIO Object Storage pada VPS 3.

## File

### minio.example.env

File ini merupakan contoh konfigurasi environment MinIO yang disusun berdasarkan konfigurasi aktual pada server.

Variabel yang digunakan:

| Variabel | Fungsi |
|---|---|
| `MINIO_ROOT_USER` | Username administrator MinIO |
| `MINIO_ROOT_PASSWORD` | Password administrator MinIO |
| `MINIO_VOLUMES` | Direktori penyimpanan data MinIO |
| `MINIO_OPTS` | Opsi tambahan untuk menjalankan MinIO |

## Penggunaan

Pada VPS 3, konfigurasi environment MinIO disimpan di:

```bash
/etc/default/minio
```

File `minio.example.env` hanya digunakan sebagai referensi konfigurasi dan tidak menggantikan file environment yang digunakan langsung oleh server.

Apabila ingin menerapkan konfigurasi pada server, sesuaikan nilai variabel dengan kebutuhan dan lingkungan server.

## Keamanan

- Jangan menyimpan username dan password asli MinIO di repository publik.
- Gunakan credential yang kuat untuk administrator MinIO.
- Jangan membagikan file `/etc/default/minio` karena dapat berisi informasi rahasia.
- File konfigurasi contoh menggunakan placeholder sebagai pengganti credential asli.

## Catatan

Konfigurasi MinIO dijalankan melalui systemd service yang tersedia pada folder `systemd/`.

