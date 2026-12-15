<?php
require 'includes/auth.php';
wajib_login();
$judul = 'Riwayat Transaksi';

// Admin dapat membatalkan transaksi (status berubah jadi "batal", data tetap tersimpan)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    wajib_admin();
    $pdo->prepare("UPDATE transaksi SET status = 'batal' WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
    flash('success', 'Transaksi dibatalkan. Omzet laporan otomatis menyesuaikan.');
    redirect('riwayat.php');
}

$kode   = trim($_GET['kode'] ?? '');
$dari   = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';

$sql = "SELECT t.*, u.nama AS kasir FROM transaksi t JOIN users u ON u.id = t.user_id WHERE 1=1";
$par = [];
if ($kode !== '')   { $sql .= " AND t.kode LIKE ?";        $par[] = "%$kode%"; }
if ($dari !== '')   { $sql .= " AND DATE(t.tanggal) >= ?"; $par[] = $dari; }
if ($sampai !== '') { $sql .= " AND DATE(t.tanggal) <= ?"; $par[] = $sampai; }
$sql .= " ORDER BY t.tanggal DESC, t.id DESC LIMIT 300";
$stmt = $pdo->prepare($sql);
$stmt->execute($par);
$rows = $stmt->fetchAll();

include 'includes/header.php';
?>
<div class="card">
    <h3>Riwayat Transaksi</h3>
    <form method="get" class="form-grid">
        <div><label>Cari Kode</label><input type="text" name="kode" value="<?= e($kode) ?>" placeholder="TRX-..."></div>
        <div><label>Dari Tanggal</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
        <div><label>Sampai Tanggal</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
        <div><button class="btn btn-primary">Filter</button> <a href="riwayat.php" class="btn btn-secondary">Reset</a></div>
    </form>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Kode</th><th>Waktu</th><th>Kasir</th><th>Metode</th><th class="right">Total</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" class="empty-note">Data transaksi tidak ditemukan.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><b><?= e($r['kode']) ?></b></td>
                <td><?= e($r['tanggal']) ?></td>
                <td><?= e($r['kasir']) ?></td>
                <td><?= e($r['metode']) ?></td>
                <td class="right"><?= rupiah($r['total']) ?></td>
                <td><span class="badge badge-<?= e($r['status']) ?>"><?= strtoupper(e($r['status'])) ?></span></td>
                <td>
                    <a class="btn btn-secondary btn-sm" href="struk.php?kode=<?= urlencode($r['kode']) ?>">Struk</a>
                    <?php if (is_admin() && $r['status'] === 'lunas'): ?>
                    <form method="post" class="inline-form" onsubmit="return confirm('Batalkan transaksi ini?')">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-danger btn-sm">Batalkan</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
