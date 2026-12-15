<?php
require 'includes/auth.php';
wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('transaksi.php');
csrf_check();

$qty    = $_POST['qty'] ?? [];
$metode = $_POST['metode'] ?? 'Tunai';
$bayar  = (int)($_POST['bayar'] ?? 0);

if (!in_array($metode, ['Tunai', 'QRIS', 'Transfer'], true)) $metode = 'Tunai';

// Ambil hanya item dengan qty > 0
$pilih = [];
foreach ($qty as $id => $q) {
    $id = (int)$id; $q = (int)$q;
    if ($id > 0 && $q > 0) $pilih[$id] = min($q, 99);
}
if (!$pilih) { flash('error', 'Pilih minimal 1 menu dengan jumlah lebih dari 0.'); redirect('transaksi.php'); }

// Harga SELALU diambil dari database (bukan dari browser) supaya tidak bisa dimanipulasi
$in = implode(',', array_fill(0, count($pilih), '?'));
$stmt = $pdo->prepare("SELECT id, nama, harga FROM menu WHERE status = 'aktif' AND id IN ($in)");
$stmt->execute(array_keys($pilih));
$menuDb = $stmt->fetchAll();

$items = []; $total = 0;
foreach ($menuDb as $m) {
    $q = $pilih[$m['id']];
    $sub = $q * (int)$m['harga'];
    $total += $sub;
    $items[] = ['id' => $m['id'], 'nama' => $m['nama'], 'harga' => $m['harga'], 'qty' => $q, 'sub' => $sub];
}
if (!$items) { flash('error', 'Menu yang dipilih tidak tersedia.'); redirect('transaksi.php'); }
if ($bayar < $total) {
    flash('error', 'Jumlah bayar (' . rupiah($bayar) . ') kurang dari total tagihan (' . rupiah($total) . ').');
    redirect('transaksi.php');
}

$kode = 'TRX-' . date('YmdHis') . '-' . random_int(100, 999);

try {
    $pdo->beginTransaction();   // semua berhasil, atau semua dibatalkan
    $pdo->prepare("INSERT INTO transaksi (kode, user_id, tanggal, metode, total, bayar, kembalian, status)
                   VALUES (?, ?, NOW(), ?, ?, ?, ?, 'lunas')")
        ->execute([$kode, $_SESSION['user']['id'], $metode, $total, $bayar, $bayar - $total]);
    $trxId = $pdo->lastInsertId();

    $det = $pdo->prepare("INSERT INTO detail_transaksi (transaksi_id, menu_id, nama_menu, harga, qty, subtotal)
                          VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($items as $it) {
        $det->execute([$trxId, $it['id'], $it['nama'], $it['harga'], $it['qty'], $it['sub']]);
    }
    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', 'Transaksi gagal disimpan. Coba lagi.');
    redirect('transaksi.php');
}

flash('success', 'Transaksi berhasil disimpan!');
redirect('struk.php?kode=' . urlencode($kode));
