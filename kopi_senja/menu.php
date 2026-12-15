<?php
require 'includes/auth.php';
wajib_admin();
$judul = 'Master Menu';

$kategori = $pdo->query("SELECT * FROM kategori ORDER BY id")->fetchAll();
$katIds = array_map('intval', array_column($kategori, 'id'));
$errors = [];
$form = ['id' => '', 'nama' => '', 'kategori_id' => $katIds[0] ?? '', 'harga' => '', 'status' => 'aktif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($aksi === 'simpan') {
        $form = [
            'id' => $id ?: '', 'nama' => trim($_POST['nama'] ?? ''),
            'kategori_id' => (int)($_POST['kategori_id'] ?? 0),
            'harga' => (int)($_POST['harga'] ?? 0), 'status' => $_POST['status'] ?? 'aktif',
        ];
        // Validasi input
        if ($form['nama'] === '' || mb_strlen($form['nama']) > 100) $errors[] = 'Nama menu wajib diisi (maks. 100 karakter).';
        if (!in_array($form['kategori_id'], $katIds, true))            $errors[] = 'Kategori tidak valid.';
        if ($form['harga'] <= 0)                                       $errors[] = 'Harga harus lebih dari 0.';
        if (!in_array($form['status'], ['aktif', 'nonaktif'], true))   $errors[] = 'Status tidak valid.';

        if (!$errors) {
            if ($id) {
                $pdo->prepare("UPDATE menu SET nama=?, kategori_id=?, harga=?, status=? WHERE id=?")
                    ->execute([$form['nama'], $form['kategori_id'], $form['harga'], $form['status'], $id]);
                flash('success', 'Data menu berhasil diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO menu (nama, kategori_id, harga, status) VALUES (?, ?, ?, ?)")
                    ->execute([$form['nama'], $form['kategori_id'], $form['harga'], $form['status']]);
                flash('success', 'Menu baru berhasil ditambahkan.');
            }
            redirect('menu.php?tab=' . $form['kategori_id']);
        }
    } elseif ($aksi === 'toggle') {
        $pdo->prepare("UPDATE menu SET status = IF(status='aktif','nonaktif','aktif') WHERE id = ?")->execute([$id]);
        flash('success', 'Status ketersediaan menu diperbarui.');
        redirect('menu.php?tab=' . urlencode($_POST['tab'] ?? 'all'));
    } elseif ($aksi === 'hapus') {
        $pdo->prepare("DELETE FROM menu WHERE id = ?")->execute([$id]);
        flash('success', 'Menu dihapus. Riwayat transaksi lama tetap aman.');
        redirect('menu.php?tab=' . urlencode($_POST['tab'] ?? 'all'));
    }
}

// Mode edit
if (!$errors && isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM menu WHERE id = ?");
    $s->execute([(int)$_GET['edit']]);
    if ($row = $s->fetch()) $form = $row;
}

$tab = $_GET['tab'] ?? 'all';
$semua = $pdo->query("SELECT * FROM menu ORDER BY nama")->fetchAll();
$perKat = [];
foreach ($semua as $m) $perKat[$m['kategori_id']][] = $m;

include 'includes/header.php';
?>
<div class="card">
    <h3><?= $form['id'] ? 'Edit Data Menu' : 'Tambah Menu Baru' ?></h3>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= e($form['id']) ?>">
        <div><label>Nama Menu</label><input type="text" name="nama" value="<?= e($form['nama']) ?>" required placeholder="Contoh: Caramel Macchiato"></div>
        <div><label>Kategori</label>
            <select name="kategori_id">
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int)$k['id'] ?>" <?= (int)$form['kategori_id'] === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['ikon']) ?> <?= e($k['nama']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div><label>Harga (Rp)</label><input type="number" name="harga" min="500" step="500" value="<?= e($form['harga']) ?>" required></div>
        <div><label>Status</label>
            <select name="status">
                <option value="aktif" <?= $form['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $form['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select></div>
        <div>
            <button class="btn btn-primary"><?= $form['id'] ? 'Simpan' : 'Tambah' ?></button>
            <?php if ($form['id']): ?><a href="menu.php" class="btn btn-secondary">Batal</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h3>Daftar Master Menu</h3>
    <div class="tabs">
        <a class="tab <?= $tab === 'all' ? 'active' : '' ?>" href="menu.php?tab=all">📋 Semua<span class="count">(<?= count($semua) ?>)</span></a>
        <?php foreach ($kategori as $k): ?>
            <a class="tab <?= (string)$tab === (string)$k['id'] ? 'active' : '' ?>" href="menu.php?tab=<?= (int)$k['id'] ?>">
                <?= e($k['ikon']) ?> <?= e($k['nama']) ?><span class="count">(<?= count($perKat[$k['id']] ?? []) ?>)</span></a>
        <?php endforeach; ?>
    </div>

    <?php foreach ($kategori as $k):
        if ($tab !== 'all' && (string)$tab !== (string)$k['id']) continue;
        $items = $perKat[$k['id']] ?? []; ?>
        <h3 class="kat-title"><span><?= e($k['ikon']) ?> <?= e($k['nama']) ?></span><small><?= count($items) ?> menu</small></h3>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Nama Menu</th><th class="right">Harga</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (!$items): ?><tr><td colspan="4" class="empty-note">Belum ada menu di kategori ini.</td></tr><?php endif; ?>
            <?php foreach ($items as $m): ?>
                <tr>
                    <td><b><?= e($m['nama']) ?></b></td>
                    <td class="right"><?= rupiah($m['harga']) ?></td>
                    <td><span class="badge badge-<?= e($m['status']) ?>"><?= strtoupper(e($m['status'])) ?></span></td>
                    <td>
                        <a class="btn btn-secondary btn-sm" href="menu.php?edit=<?= (int)$m['id'] ?>&tab=<?= e($tab) ?>">Edit</a>
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="toggle">
                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="tab" value="<?= e($tab) ?>">
                            <button class="btn btn-sm <?= $m['status'] === 'aktif' ? 'btn-secondary' : 'btn-success' ?>"><?= $m['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                        <form method="post" class="inline-form" onsubmit="return confirm('Hapus menu &quot;<?= e($m['nama']) ?>&quot;?')">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="tab" value="<?= e($tab) ?>">
                            <button class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endforeach; ?>
</div>
<?php include 'includes/footer.php'; ?>
