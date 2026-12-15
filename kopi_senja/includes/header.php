<?php
$halaman = basename($_SERVER['SCRIPT_NAME']);
$u = $_SESSION['user'];
function nav_link($file, $label, $halaman) {
    return '<a href="' . $file . '" class="' . ($halaman === $file ? 'active' : '') . '">' . $label . '</a>';
}
$fl = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul ?? 'Kopi Senja POS') ?> — Kopi Senja POS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="navbar no-print">
    <div class="brand">☕ Kopi Senja POS</div>
    <nav>
        <?= nav_link('dashboard.php', 'Dashboard', $halaman) ?>
        <?= nav_link('transaksi.php', 'Transaksi Baru', $halaman) ?>
        <?= nav_link('riwayat.php', 'Riwayat', $halaman) ?>
        <?php if (is_admin()): ?>
            <?= nav_link('menu.php', 'Master Menu', $halaman) ?>
            <?= nav_link('kategori.php', 'Kategori', $halaman) ?>
            <?= nav_link('users.php', 'Pengguna', $halaman) ?>
            <?= nav_link('laporan.php', 'Laporan', $halaman) ?>
        <?php endif; ?>
        <a href="logout.php" class="logout">Logout (<?= e($u['username']) ?>)</a>
    </nav>
</div>
<div class="container">
<?php if ($fl): ?>
    <div class="alert alert-<?= $fl[0] === 'error' ? 'error' : 'success' ?> no-print"><?= e($fl[1]) ?></div>
<?php endif; ?>
