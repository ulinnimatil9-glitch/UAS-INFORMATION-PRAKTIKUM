<?php
require 'includes/auth.php';
wajib_login();
$judul = 'Transaksi Baru';

$kategori = $pdo->query("SELECT * FROM kategori ORDER BY id")->fetchAll();
$menus = $pdo->query("SELECT * FROM menu WHERE status = 'aktif' ORDER BY nama")->fetchAll();
$perKategori = [];
foreach ($menus as $m) $perKategori[$m['kategori_id']][] = $m;

include 'includes/header.php';
?>
<div class="pos-layout">
    <div class="pos-menu">
        <div class="card">
            <h3>Pilih Menu Pesanan</h3>
            <div class="tabs" id="tabs">
                <button type="button" class="tab active" data-kat="all">📋 Semua<span class="count">(<?= count($menus) ?>)</span></button>
                <?php foreach ($kategori as $k): ?>
                    <button type="button" class="tab" data-kat="<?= (int)$k['id'] ?>">
                        <?= e($k['ikon']) ?> <?= e($k['nama']) ?><span class="count">(<?= count($perKategori[$k['id']] ?? []) ?>)</span>
                    </button>
                <?php endforeach; ?>
            </div>
            <input type="text" id="cari" placeholder="🔍 Cari nama menu...">

            <div id="daftarMenu">
            <?php foreach ($kategori as $k): $items = $perKategori[$k['id']] ?? []; if (!$items) continue; ?>
                <section class="kat-section" data-kat="<?= (int)$k['id'] ?>">
                    <h3 class="kat-title"><span><?= e($k['ikon']) ?> <?= e($k['nama']) ?></span><small><?= count($items) ?> menu</small></h3>
                    <div class="menu-grid">
                    <?php foreach ($items as $m): ?>
                        <div class="menu-card" data-nama="<?= e(mb_strtolower($m['nama'])) ?>">
                            <div class="nama"><?= e($m['nama']) ?></div>
                            <div class="harga"><?= rupiah($m['harga']) ?></div>
                            <div class="qty-ctl">
                                <button type="button" class="btn-min">−</button>
                                <input type="number" class="qty" name="qty[<?= (int)$m['id'] ?>]" form="formTrx"
                                       min="0" max="99" value="0"
                                       data-harga="<?= (int)$m['harga'] ?>" data-nama="<?= e($m['nama']) ?>">
                                <button type="button" class="btn-plus">+</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
            <p id="kosong" class="empty-note hidden">Menu tidak ditemukan.</p>
            </div>
        </div>
    </div>

    <aside class="pos-bayar card">
        <h3>Pesanan</h3>
        <div id="ringkasan"><div class="empty-note" style="padding:10px 0;">Belum ada item dipilih.</div></div>
        <form id="formTrx" method="post" action="transaksi_simpan.php">
            <?= csrf_field() ?>
            <div class="total-text">Total: <span id="total">Rp 0</span></div>
            <div class="field"><label>Metode Pembayaran</label>
                <select name="metode"><option>Tunai</option><option>QRIS</option><option>Transfer</option></select></div>
            <div class="field"><label>Jumlah Bayar (Rp)</label>
                <input type="number" name="bayar" id="bayar" min="0" step="500" placeholder="Masukkan nominal">
                <div class="cepat">
                    <button type="button" class="btn btn-secondary btn-sm" data-cepat="pas">Uang Pas</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-cepat="20000">20rb</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-cepat="50000">50rb</button>
                    <button type="button" class="btn btn-secondary btn-sm" data-cepat="100000">100rb</button>
                </div></div>
            <div style="margin-bottom:14px;">Kembalian: <b id="kembalian">Rp 0</b></div>
            <button type="submit" class="btn btn-primary" id="btnSimpan" style="width:100%;" disabled>Simpan &amp; Cetak Struk</button>
        </form>
    </aside>
</div>
<script src="assets/js/app.js"></script>
<?php include 'includes/footer.php'; ?>
