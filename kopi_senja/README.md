# ☕ Kopi Senja POS — PHP + MySQL (Laragon)

## Cara Menjalankan (5 menit)
1. **Ekstrak** ZIP, lalu pindahkan folder `kopi_senja` ke  `C:\laragon\www\`
   (hasilnya: `C:\laragon\www\kopi_senja\index.php`)
2. Buka **Laragon** → klik **Start All** (Apache & MySQL harus hijau).
3. **Import database:**
   - Klik kanan Laragon → **Database → HeidiSQL** (atau buka `http://localhost/phpmyadmin`)
   - Buka sesi MySQL (user `root`, password kosong)
   - HeidiSQL: menu **File → Run SQL file...** → pilih `database.sql` → Open
     (phpMyAdmin: tab **Import** → pilih `database.sql` → Go)
4. Buka browser: **http://localhost/kopi_senja** (atau http://kopi_senja.test jika auto virtual host aktif)
5. Login:
   | Role  | Username | Password |
   |-------|----------|----------|
   | Admin | `admin`  | `password` |
   | Kasir | `kasir`  | `password` |

> Kalau MySQL kamu memakai password / nama database berbeda, ubah di `config/koneksi.php`.

## Cara Membuat File Backup / Export SQL (wajib untuk UAS)
HeidiSQL → klik kanan database **kopi_senja** → **Export database as SQL** →
centang *Drop*, *Create*, dan *Data* → pilih lokasi file → **Export**.
(phpMyAdmin: pilih database → tab **Export** → Go.)
Simpan hasilnya di flashdisk + email sebagai cadangan. File `database.sql` bawaan ini juga sudah bisa dipakai.

## Fitur
| Fitur UAS | Ada di |
|---|---|
| Login & autentikasi (password di-hash bcrypt) | `login.php` |
| Hak akses Admin / Kasir | `includes/auth.php` |
| CRUD lengkap | Menu, Kategori, Pengguna (+ batalkan transaksi) |
| Master data | Menu, Kategori, Pengguna |
| Transaksi utama | `transaksi.php`, `transaksi_simpan.php`, `struk.php` |
| Validasi input | sisi browser (HTML/JS) + sisi server (PHP) |
| Dashboard + grafik | `dashboard.php` |
| Laporan + grafik + CSV | `laporan.php` |

## Struktur Folder
```
kopi_senja/
├── database.sql          → struktur tabel + data awal (import ini)
├── config/koneksi.php    → koneksi database (PDO)
├── includes/             → auth.php (sesi, hak akses, CSRF), header.php, footer.php
├── assets/               → css, js (app.js, chart.umd.js — grafik jalan OFFLINE)
├── login.php  logout.php  index.php
├── dashboard.php         → ringkasan + grafik 7 hari
├── transaksi.php         → halaman kasir (tab kategori, cari, keranjang)
├── transaksi_simpan.php  → simpan transaksi (pakai DB transaction)
├── struk.php             → struk / cetak
├── riwayat.php           → riwayat + filter + batalkan (admin)
├── menu.php              → CRUD menu (admin), tampil per kategori
├── kategori.php          → CRUD kategori (admin)
├── users.php             → CRUD pengguna (admin)
└── laporan.php           → laporan periodik (admin)
```

## ERD (Relasi Tabel)
```
 users 1 ────< transaksi 1 ────< detail_transaksi >──── 1 menu >──── 1 kategori
 (kasir)       (nota)            (item di nota)           (produk)     (Minuman/Makanan/Camilan)
```
Mermaid (bisa ditempel ke https://mermaid.live untuk dijadikan gambar ERD):
```mermaid
erDiagram
    users ||--o{ transaksi : "melayani"
    transaksi ||--|{ detail_transaksi : "berisi"
    menu ||--o{ detail_transaksi : "dipesan"
    kategori ||--o{ menu : "mengelompokkan"
    users { int id PK
            string nama
            string username UK
            string password
            enum role }
    kategori { int id PK
               string nama UK
               string ikon }
    menu { int id PK
           int kategori_id FK
           string nama
           int harga
           enum status }
    transaksi { int id PK
                string kode UK
                int user_id FK
                datetime tanggal
                enum metode
                int total
                int bayar
                int kembalian
                enum status }
    detail_transaksi { int id PK
                       int transaksi_id FK
                       int menu_id FK
                       string nama_menu
                       int harga
                       int qty
                       int subtotal }
```

## Jika Ada Masalah
| Masalah | Solusi |
|---|---|
| "Gagal terhubung ke database" | Laragon belum **Start All**, atau `database.sql` belum di-import |
| Halaman 404 | Folder harus `C:\laragon\www\kopi_senja` (bukan folder di dalam folder) |
| Emoji jadi aneh (ðŸ...) | Import ulang `database.sql` (sudah memakai `SET NAMES utf8mb4`) |
| Lupa password | Edit user lewat menu Pengguna (admin), atau import ulang `database.sql` |
