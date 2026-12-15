# Contekan UAS — Kopi Senja POS
(Pelajari ini sebelum demo. Dosen menilai PEMAHAMAN, bukan cuma tampilan.)

## 1. Latar belakang & masalah (identifikasi masalah)
Kafe yang mencatat pesanan manual rawan salah hitung, nota hilang, dan pemilik sulit melihat omzet.
**Solusi:** sistem kasir berbasis web: pesanan tercatat otomatis, total & kembalian dihitung sistem,
riwayat tersimpan di database, laporan penjualan tersedia untuk pemilik.

## 2. Aktor & hak akses
- **Admin/Pemilik:** semua fitur (kelola menu, kategori, pengguna, laporan, batalkan transaksi).
- **Kasir:** dashboard, transaksi baru, riwayat. Mencoba buka halaman admin → ditolak (403).
Dijaga di `includes/auth.php` → fungsi `wajib_login()` dan `wajib_admin()` dipanggil di awal tiap halaman.

## 3. Alur Sistem (urutan kejadian saat transaksi)
1. Kasir login → sesi dibuat (`$_SESSION['user']`).
2. Di **Transaksi Baru**, kasir pilih kategori/menu dan jumlah (JavaScript menghitung total sementara).
3. Isi metode & jumlah bayar → klik Simpan → data dikirim (POST) ke `transaksi_simpan.php`.
4. Server **mengambil ulang harga dari database** (bukan percaya harga dari browser), menghitung total, cek bayar ≥ total.
5. Simpan ke tabel `transaksi` + `detail_transaksi` dalam **satu database transaction** (semua sukses atau semua dibatalkan).
6. Tampil **struk**; omzet otomatis masuk dashboard & laporan.

## 4. Database
5 tabel: `users`, `kategori`, `menu`, `transaksi`, `detail_transaksi`.
- `menu.kategori_id` → `kategori.id`  (satu kategori punya banyak menu) — **One-to-Many**
- `transaksi.user_id` → `users.id`    (satu kasir melayani banyak transaksi)
- `detail_transaksi.transaksi_id` → `transaksi.id` (satu nota berisi banyak item)
- `detail_transaksi.menu_id` → `menu.id`
Relasi menu–transaksi adalah **Many-to-Many** yang dipecah lewat tabel `detail_transaksi`.

**Kenapa `detail_transaksi` menyimpan `nama_menu` dan `harga` lagi?**
Sebagai arsip. Kalau harga/nama menu diubah atau menu dihapus, nota lama tetap benar (`menu_id` jadi NULL, tidak error).

**Aturan integritas (foreign key):**
- Kategori yang masih punya menu **tidak bisa dihapus** (RESTRICT).
- Pengguna yang sudah punya transaksi **tidak bisa dihapus**.
- Hapus transaksi → detailnya ikut terhapus (CASCADE).

## 4b. Query penting (hafalkan 1-2)
```sql
-- Omzet hari ini
SELECT SUM(total), COUNT(*) FROM transaksi WHERE DATE(tanggal)=CURDATE() AND status='lunas';

-- Penjualan per kategori (JOIN 3 tabel)
SELECT k.nama, SUM(d.qty), SUM(d.subtotal)
FROM detail_transaksi d
JOIN menu m ON m.id=d.menu_id JOIN kategori k ON k.id=m.kategori_id
GROUP BY k.nama;
```

## 5. Keamanan (poin plus, sebutkan!)
- **Password di-hash** (`password_hash` / `password_verify`, bcrypt) — tidak disimpan polos.
- **Prepared statement (PDO)** → mencegah SQL Injection.
- **htmlspecialchars** (fungsi `e()`) → mencegah XSS.
- **Token CSRF** di setiap form POST.
- **session_regenerate_id** saat login → mencegah session fixation.
- **Validasi di server** (bukan hanya di browser).

## 6. Validasi input (contoh)
Nama menu wajib; harga > 0; username 3-30 karakter & unik; password ≥ 6; jumlah bayar ≥ total; role harus admin/kasir.

## 7. Pengujian sistem (sebutkan skenarionya)
| Skenario | Hasil yang diharapkan |
|---|---|
| Login password salah | Ditolak, muncul pesan |
| Kasir buka halaman Master Menu | Ditolak (403) |
| Bayar kurang dari total | Transaksi ditolak |
| Tambah menu harga 0 | Ditolak, pesan validasi |
| Hapus kategori yang masih berisi menu | Ditolak |
| Hapus menu yang pernah terjual | Berhasil, struk lama tetap utuh |
| Username duplikat | Ditolak |
| Batalkan transaksi | Omzet laporan berkurang otomatis |

## 8. Perkiraan pertanyaan dosen
- *Mana kode yang menghubungkan ke database?* → `config/koneksi.php` (PDO).
- *Bagaimana cegah SQL injection?* → prepared statement `$pdo->prepare(...)->execute([...])`.
- *Bagaimana cara tahu user admin atau kasir?* → kolom `role`, disimpan di session saat login.
- *Kenapa pakai database transaction?* → agar `transaksi` dan `detail_transaksi` tersimpan bersamaan; bila gagal di tengah, di-rollback.
- *Kalau mau tambah kategori "Dessert"?* → menu **Kategori** → Tambah. Otomatis muncul di tab kasir & form menu.
- *Kenapa pakai grafik?* → memudahkan pemilik melihat tren omzet (Chart.js, data dari query `GROUP BY`).
