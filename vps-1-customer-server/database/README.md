
# Database Customer Server

## Deskripsi

Direktori ini berisi struktur database dari tiga pelanggan simulasi yang berjalan pada VPS 1 Customer Server.

File SQL digunakan sebagai dokumentasi struktur tabel dan referensi pembuatan ulang database.

## Daftar Database

| No. | Database | Tabel |
|---|---|---|
| 1 | customer_a_db | products |
| 2 | customer_b_db | services |
| 3 | customer_c_db | announcements |

## Daftar File

- `customer_a_db.sql`: Struktur tabel produk Alena Store.
- `customer_b_db.sql`: Struktur tabel layanan InnovaTech Solutions.
- `customer_c_db.sql`: Struktur tabel pengumuman EduConnect Portal.

## Struktur Database

Setiap database memiliki tabel tersendiri sesuai kebutuhan website masing-masing pelanggan.

Seluruh tabel menggunakan InnoDB dan karakter utf8mb4.

## Keamanan

- File SQL hanya berisi struktur tabel.
- Data asli pelanggan tidak disertakan.
- Password database tidak disimpan dalam file SQL.
- Kredensial database dikelola secara terpisah pada server.
