
# Customer Documents

## Deskripsi

Direktori ini mendokumentasikan lokasi penyimpanan dokumen masing-masing pelanggan pada VPS 1 Customer Server.

Setiap pelanggan memiliki direktori documents tersendiri yang digunakan untuk menyimpan file pendukung website dan menjadi bagian dari data yang dicadangkan menggunakan Restic.

## Struktur Direktori

```text
documents/
├── customer-a/
│   └── data.txt
├── customer-b/
│   └── data.txt
└── customer-c/
    └── data.txt
```

## Daftar Pelanggan

| No. | Pelanggan | Lokasi Direktori |
|---|---|---|
| 1 | Alena Store | customer-a/ |
| 2 | InnovaTech Solutions | customer-b/ |
| 3 | EduConnect Portal | customer-c/ |

## Integrasi Backup

Direktori dokumen pelanggan termasuk dalam cakupan pencadangan menggunakan Restic.

Setiap pelanggan memiliki identitas backup tersendiri melalui tag:

- `customer-a`
- `customer-b`
- `customer-c`

## Keamanan

- File dokumen asli tidak disertakan dalam repository publik.
- Data pelanggan hanya digunakan sebagai data simulasi pengujian.
- File yang berisi data aktual tidak diunggah ke GitHub.
