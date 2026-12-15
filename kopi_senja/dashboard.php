<?php
require 'includes/auth.php';
wajib_login();
$judul = 'Dashboard';

// Kartu ringkasan hari ini
$hariIni = $pdo->query("SELECT COALESCE(SUM(total),0) AS omzet, COUNT(*) AS jml
                        FROM transaksi WHERE DATE(tanggal) = CURDATE() AND status = 'lunas'")->fetch();
$menuAktif = $pdo->query("SELECT COUNT(*) FROM menu WHERE status = 'aktif'")->fetchColumn();

// Omzet 7 hari terakhir (untuk grafik)
$rows = $pdo->query("SELECT DATE(tanggal) AS hari, SUM(total) AS omzet
                     FROM transaksi
                     WHERE status = 'lunas' AND tanggal >= CURDATE() - INTERVAL 6 DAY
                     GROUP BY DATE(tanggal)")->fetchAll(PDO::FETCH_KEY_PAIR);
$labels = []; $data = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $labels[] = date('d/m', strtotime($d));
    $data[]   = (int)($rows[$d] ?? 0);
}

// 6 transaksi terbaru
$terbaru = $pdo->query("SELECT t.*, u.nama AS kasir FROM transaksi t
                        JOIN users u ON u.id = t.user_id
                        ORDER BY t.tanggal DESC, t.id DESC LIMIT 6")->fetchAll();

include 'includes/header.php';
?>
<h3 style="margin-top:0;">Selamat Datang, <?= e($_SESSION['user']['nama']) ?> (<?= strtoupper(e($_SESSION['user']['role'])) ?>)</h3>

<div class="grid-3">
    <div class="stat-card"><h4>Omzet Hari Ini</h4><p><?= rupiah($hariIni['omzet']) ?></p></div>
    <div class="stat-card"><h4>Transaksi Lunas Hari Ini</h4><p><?= (int)$hariIni['jml'] ?> Transaksi</p></div>
    <div class="stat-card"><h4>Menu Aktif Tersedia</h4><p><?= (int)$menuAktif ?> Item</p></div>
</div>

<div class="card">
    <h3>Omzet 7 Hari Terakhir</h3>
    <div style="height:280px;"><canvas id="chartOmzet"></canvas></div>
</div>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h3 style="margin:0;">Transaksi Terbaru</h3>
        <a href="transaksi.php" class="btn btn-primary">+ Buat Transaksi</a>
    </div>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Kode</th><th>Waktu</th><th>Kasir</th><th>Metode</th><th class="right">Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (!$terbaru): ?>
            <tr><td colspan="7" class="empty-note">Belum ada transaksi.</td></tr>
        <?php endif; ?>
        <?php foreach ($terbaru as $t): ?>
            <tr>
                <td><b><?= e($t['kode']) ?></b></td>
                <td><?= e($t['tanggal']) ?></td>
                <td><?= e($t['kasir']) ?></td>
                <td><?= e($t['metode']) ?></td>
                <td class="right"><?= rupiah($t['total']) ?></td>
                <td><span class="badge badge-<?= e($t['status']) ?>"><?= strtoupper(e($t['status'])) ?></span></td>
                <td><a class="btn btn-secondary btn-sm" href="struk.php?kode=<?= urlencode($t['kode']) ?>">Struk</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<script src="assets/js/chart.umd.js"></script>
<script>
new Chart(document.getElementById('chartOmzet'), {
    type: 'bar',
    data: { labels: <?= json_encode($labels) ?>,
            datasets: [{ label: 'Omzet (Rp)', data: <?= json_encode($data) ?>, backgroundColor: '#6f4e37', borderRadius: 6 }] },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false },
        tooltip: { callbacks: { label: c => 'Rp ' + c.parsed.y.toLocaleString('id-ID') } } },
        scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rp ' + v.toLocaleString('id-ID') } } } }
});
</script>
<?php include 'includes/footer.php'; ?>
