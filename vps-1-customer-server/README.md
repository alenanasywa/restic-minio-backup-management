
# VPS 1 - Customer Server

VPS 1 merupakan server yang digunakan untuk
menjalankan website dan menyimpan data simulasi
pelanggan sebagai sumber proses backup.

## Customer

| ID | Nama Customer | Direktori |
|---|---|---|
| 1 | Alena Store | customer-a |
| 2 | InnovaTech Solutions | customer-b |
| 3 | EduConnect | customer-c |

## Komponen

- Ubuntu Server 24.04
- WordPress
- MariaDB
- Website simulasi pelanggan

## Struktur Repository

- websites/: source code atau dokumentasi website
- database/: schema dan data simulasi
- scripts/: script pendukung
- config/: contoh konfigurasi

## Catatan Keamanan

Repository ini tidak menyimpan database asli,
data pelanggan, password, maupun konfigurasi
yang mengandung kredensial.
