<?php
require 'includes/auth.php';
wajib_admin();
$judul = 'Laporan Penjualan';

$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari))   $dari = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) $sampai = date('Y-m-d');

// ---------- Ekspor CSV (bisa dibuka di Excel) ----------
if (($_GET['export'] ?? '') === 'csv') {
    $s = $pdo->prepare("SELECT t.kode, t.tanggal, u.nama AS kasir, t.metode, t.total, t.bayar, t.kembalian, t.status
                        FROM transaksi t JOIN users u ON u.id = t.user_id
                        WHERE DATE(t.tanggal) BETWEEN ? AND ? ORDER BY t.tanggal");
    $s->execute([$dari, $sampai]);
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=laporan_{$dari}_{$sampai}.csv");
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode', 'Tanggal', 'Kasir', 'Metode', 'Total', 'Bayar', 'Kembalian', 'Status']);
    while ($r = $s->fetch(PDO::FETCH_NUM)) fputcsv($out, $r);
    exit;
}

// Rekap harian
$s = $pdo->prepare("SELECT DATE(tanggal) AS hari, COUNT(*) AS jml, SUM(total) AS omzet
                    FROM transaksi WHERE status='lunas' AND DATE(tanggal) BETWEEN ? AND ?
                    GROUP BY DATE(tanggal) ORDER BY hari");
$s->execute([$dari, $sampai]);
$harian = $s->fetchAll();
$totalOmzet = array_sum(array_column($harian, 'omzet'));
$totalTrx   = array_sum(array_column($harian, 'jml'));

// Penjualan per kategori
$s = $pdo->prepare("SELECT COALESCE(k.ikon,'📦') AS ikon, COALESCE(k.nama,'Lainnya') AS nama,
                           SUM(d.qty) AS qty, SUM(d.subtotal) AS omzet
                    FROM detail_transaksi d
                    JOIN transaksi t ON t.id = d.transaksi_id
                    LEFT JOIN menu m ON m.id = d.menu_id
                    LEFT JOIN kategori k ON k.id = m.kategori_id
                    WHERE t.status='lunas' AND DATE(t.tanggal) BETWEEN ? AND ?
                    GROUP BY k.id, k.nama, k.ikon ORDER BY omzet DESC");
$s->execute([$dari, $sampai]);
$perKategori = $s->fetchAll();

// 5 menu terlaris
$s = $pdo->prepare("SELECT d.nama_menu, SUM(d.qty) AS qty, SUM(d.subtotal) AS omzet
                    FROM detail_transaksi d JOIN transaksi t ON t.id = d.transaksi_id
                    WHERE t.status='lunas' AND DATE(t.tanggal) BETWEEN ? AND ?
                    GROUP BY d.nama_menu ORDER BY qty DESC LIMIT 5");
$s->execute([$dari, $sampai]);
$terlaris = $s->fetchAll();

include 'includes/header.php';
?>
<div class="card">
    <h3>Laporan Penjualan Periodik</h3>
    <form method="get" class="form-grid" style="max-width:720px;">
        <div><label>Tanggal Mulai</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
        <div><label>Tanggal Akhir</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
        <div>
            <button class="btn btn-primary">Tampilkan</button>
            <a class="btn btn-success" href="laporan.php?dari=<?= e($dari) ?>&sampai=<?= e($sampai) ?>&export=csv">Unduh CSV</a>
        </div>
    </form>
</div>

<div class="grid-3">
    <div class="stat-card"><h4>Total Omzet Periode</h4><p><?= rupiah($totalOmzet) ?></p></div>
    <div class="stat-card"><h4>Total Transaksi Lunas</h4><p><?= (int)$totalTrx ?> Transaksi</p></div>
    <div class="stat-card"><h4>Rata-rata per Transaksi</h4><p><?= rupiah($totalTrx ? $totalOmzet / $totalTrx : 0) ?></p></div>
</div>

<div class="card">
    <h3>Grafik Omzet Harian</h3>
    <?php if (!$harian): ?><p class="empty-note">Tidak ada data penjualan pada periode ini.</p>
    <?php else: ?><div style="height:300px;"><canvas id="chartHarian"></canvas></div><?php endif; ?>
</div>

<div class="grid-3" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
    <div class="card">
        <h3>Penjualan per Kategori</h3>
        <?php if (!$perKategori): ?><p class="empty-note">-</p><?php else: ?>
        <div style="height:240px;"><canvas id="chartKategori"></canvas></div>
        <table>
            <thead><tr><th>Kategori</th><th class="right">Terjual</th><th class="right">Omzet</th></tr></thead>
            <tbody>
            <?php foreach ($perKategori as $k): ?>
                <tr><td><?= e($k['ikon']) ?> <?= e($k['nama']) ?></td><td class="right"><?= (int)$k['qty'] ?></td><td class="right"><?= rupiah($k['omzet']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <div class="card">
        <h3>5 Menu Terlaris</h3>
        <table>
            <thead><tr><th>#</th><th>Menu</th><th class="right">Terjual</th><th class="right">Omzet</th></tr></thead>
            <tbody>
            <?php if (!$terlaris): ?><tr><td colspan="4" class="empty-note">-</td></tr><?php endif; ?>
            <?php foreach ($terlaris as $i => $m): ?>
                <tr><td><?= $i + 1 ?></td><td><?= e($m['nama_menu']) ?></td><td class="right"><?= (int)$m['qty'] ?></td><td class="right"><?= rupiah($m['omzet']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h3>Rincian Rekapitulasi Harian</h3>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Tanggal</th><th>Jumlah Transaksi</th><th class="right">Total Omzet Harian</th></tr></thead>
        <tbody>
        <?php if (!$harian): ?><tr><td colspan="3" class="empty-note">Tidak ada data.</td></tr><?php endif; ?>
        <?php foreach (array_reverse($harian) as $h): ?>
            <tr><td><?= e($h['hari']) ?></td><td><?= (int)$h['jml'] ?> Transaksi</td><td class="right"><b><?= rupiah($h['omzet']) ?></b></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<script src="assets/js/chart.umd.js"></script>
<script>
const rp = v => 'Rp ' + Number(v).toLocaleString('id-ID');
<?php if ($harian): ?>
new Chart(document.getElementById('chartHarian'), {
    type: 'bar',
    data: { labels: <?= json_encode(array_map(fn($h) => date('d/m', strtotime($h['hari'])), $harian)) ?>,
            datasets: [{ data: <?= json_encode(array_map(fn($h) => (int)$h['omzet'], $harian)) ?>, backgroundColor: '#6f4e37', borderRadius: 6 }] },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => rp(c.parsed.y) } } },
               scales: { y: { beginAtZero: true, ticks: { callback: rp } } } }
});
<?php endif; ?>
<?php if ($perKategori): ?>
new Chart(document.getElementById('chartKategori'), {
    type: 'doughnut',
    data: { labels: <?= json_encode(array_column($perKategori, 'nama')) ?>,
            datasets: [{ data: <?= json_encode(array_map('intval', array_column($perKategori, 'omzet'))) ?>,
                         backgroundColor: ['#6f4e37', '#c08552', '#e0b589', '#8c5a3c', '#a47551'] }] },
    options: { maintainAspectRatio: false, plugins: { tooltip: { callbacks: { label: c => c.label + ': ' + rp(c.parsed) } } } }
});
<?php endif; ?>
</script>
<?php include 'includes/footer.php'; ?>
