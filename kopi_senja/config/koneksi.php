<?php
// ============================================================
//  Koneksi database (PDO). Default Laragon: user root, password kosong.
//  Kalau MySQL kamu pakai password / nama database lain, ubah di sini.
// ============================================================
date_default_timezone_set('Asia/Jakarta');

$DB_HOST = getenv('KS_DB_HOST') ?: 'localhost';
$DB_PORT = getenv('KS_DB_PORT') ?: '3306';
$DB_NAME = 'kopi_senja';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    $pdo->exec("SET time_zone = '+07:00'"); // samakan jam MySQL dengan WIB
} catch (PDOException $e) {
    die('<h3>Gagal terhubung ke database.</h3>
         <p>Pastikan Laragon sudah <b>Start All</b> dan database <code>kopi_senja</code> sudah di-import.</p>
         <small>' . htmlspecialchars($e->getMessage()) . '</small>');
}
