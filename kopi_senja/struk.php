<?php
require 'includes/auth.php';
wajib_login();
$judul = 'Struk';

$stmt = $pdo->prepare("SELECT t.*, u.nama AS kasir FROM transaksi t JOIN users u ON u.id = t.user_id WHERE t.kode = ?");
$stmt->execute([$_GET['kode'] ?? '']);
$t = $stmt->fetch();
if (!$t) { flash('error', 'Transaksi tidak ditemukan.'); redirect('riwayat.php'); }

$det = $pdo->prepare("SELECT * FROM detail_transaksi WHERE transaksi_id = ? ORDER BY id");
$det->execute([$t['id']]);
$items = $det->fetchAll();

include 'includes/header.php';
?>
<div class="struk-box">
    <h3 style="text-align:center; margin:0;">KOPI SENJA</h3>
    <p style="text-align:center; font-size:12px; margin:4px 0 10px;">Jl. Veteran Malang • Bukti Pembayaran</p>
    <hr>
    Kode : <?= e($t['kode']) ?><br>
    Tgl  : <?= e($t['tanggal']) ?><br>
    Kasir: <?= e($t['kasir']) ?><br>
    <?php if ($t['status'] === 'batal'): ?><b>*** TRANSAKSI DIBATALKAN ***</b><br><?php endif; ?>
    <hr>
    <?php foreach ($items as $it): ?>
        <div class="struk-row"><span><?= e($it['nama_menu']) ?> (<?= (int)$it['qty'] ?>x)</span><span><?= rupiah($it['subtotal']) ?></span></div>
    <?php endforeach; ?>
    <hr>
    <div class="struk-row"><b>TOTAL</b><b><?= rupiah($t['total']) ?></b></div>
    <div class="struk-row"><span>Bayar (<?= e($t['metode']) ?>)</span><span><?= rupiah($t['bayar']) ?></span></div>
    <div class="struk-row"><span>Kembalian</span><span><?= rupiah($t['kembalian']) ?></span></div>
    <hr>
    <p style="text-align:center; font-size:12px; margin-bottom:0;">Terima kasih atas kunjungan Anda!</p>
</div>
<div class="no-print" style="text-align:center; margin-top:16px; display:flex; gap:8px; justify-content:center;">
    <button class="btn btn-primary" onclick="window.print()">Cetak Struk</button>
    <a class="btn btn-secondary" href="transaksi.php">Transaksi Baru</a>
    <a class="btn btn-secondary" href="riwayat.php">Riwayat</a>
</div>
<?php include 'includes/footer.php'; ?>
