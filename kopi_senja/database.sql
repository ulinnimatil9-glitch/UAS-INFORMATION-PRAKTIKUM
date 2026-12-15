-- ============================================================
--  Database: kopi_senja  (Sistem Informasi Kasir Kafe)
--  Cara import: HeidiSQL / phpMyAdmin -> Import file ini
-- ============================================================
SET NAMES utf8mb4;   -- penting: supaya emoji tersimpan benar
CREATE DATABASE IF NOT EXISTS kopi_senja CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kopi_senja;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detail_transaksi;
DROP TABLE IF EXISTS transaksi;
DROP TABLE IF EXISTS menu;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Pengguna (login & hak akses) -----------------------------
CREATE TABLE users (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama       VARCHAR(100) NOT NULL,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,                 -- hash bcrypt
    role       ENUM('admin','kasir') NOT NULL DEFAULT 'kasir',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Kategori menu (Minuman / Makanan / Camilan) ---------------
CREATE TABLE kategori (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(50) NOT NULL UNIQUE,
    ikon VARCHAR(10) NOT NULL DEFAULT '📦'
) ENGINE=InnoDB;

-- 3. Menu (master data utama) ----------------------------------
CREATE TABLE menu (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT UNSIGNED NOT NULL,
    nama        VARCHAR(100) NOT NULL,
    harga       INT UNSIGNED NOT NULL,
    status      ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_menu_kategori FOREIGN KEY (kategori_id)
        REFERENCES kategori(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 4. Transaksi (header nota) -----------------------------------
CREATE TABLE transaksi (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode      VARCHAR(30) NOT NULL UNIQUE,
    user_id   INT UNSIGNED NOT NULL,                  -- kasir yang melayani
    tanggal   DATETIME NOT NULL,
    metode    ENUM('Tunai','QRIS','Transfer') NOT NULL DEFAULT 'Tunai',
    total     INT UNSIGNED NOT NULL,
    bayar     INT UNSIGNED NOT NULL,
    kembalian INT UNSIGNED NOT NULL,
    status    ENUM('lunas','batal') NOT NULL DEFAULT 'lunas',
    INDEX idx_tanggal (tanggal),
    CONSTRAINT fk_trx_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. Detail transaksi (item pada nota) -------------------------
--    nama_menu & harga disimpan sebagai arsip, jadi riwayat tetap utuh
--    walau menu kelak diubah / dihapus.
CREATE TABLE detail_transaksi (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT UNSIGNED NOT NULL,
    menu_id      INT UNSIGNED NULL,
    nama_menu    VARCHAR(100) NOT NULL,
    harga        INT UNSIGNED NOT NULL,
    qty          INT UNSIGNED NOT NULL,
    subtotal     INT UNSIGNED NOT NULL,
    CONSTRAINT fk_det_trx  FOREIGN KEY (transaksi_id)
        REFERENCES transaksi(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_det_menu FOREIGN KEY (menu_id)
        REFERENCES menu(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ===================== DATA AWAL ===============================
-- Password kedua akun: password
INSERT INTO users (nama, username, password, role) VALUES
('Owner Kopi Senja', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Kasir Shift Pagi', 'kasir', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir');

INSERT INTO kategori (nama, ikon) VALUES
('Minuman', '🥤'), ('Makanan', '🍽️'), ('Camilan', '🍟');

INSERT INTO menu (kategori_id, nama, harga) VALUES
(1, 'Es Kopi Susu Senja', 18000),
(1, 'Americano', 15000),
(1, 'Matcha Latte', 22000),
(1, 'Signature Chocolate', 20000),
(2, 'Nasi Goreng Spesial', 25000),
(2, 'Mie Goreng Telur', 20000),
(3, 'Roti Bakar Cokelat Keju', 16000),
(3, 'Kentang Goreng', 15000);
