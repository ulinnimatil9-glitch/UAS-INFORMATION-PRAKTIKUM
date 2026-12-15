<?php
require 'includes/auth.php';
wajib_admin();
$judul = 'Kategori Menu';

$errors = [];
$form = ['id' => '', 'nama' => '', 'ikon' => '📦'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($aksi === 'simpan') {
        $form = ['id' => $id ?: '', 'nama' => trim($_POST['nama'] ?? ''), 'ikon' => trim($_POST['ikon'] ?? '') ?: '📦'];
        if ($form['nama'] === '' || mb_strlen($form['nama']) > 50) $errors[] = 'Nama kategori wajib diisi (maks. 50 karakter).';
        if (mb_strlen($form['ikon']) > 8) $errors[] = 'Ikon terlalu panjang (cukup 1 emoji).';
        if (!$errors) {
            try {
                if ($id) $pdo->prepare("UPDATE kategori SET nama=?, ikon=? WHERE id=?")->execute([$form['nama'], $form['ikon'], $id]);
                else     $pdo->prepare("INSERT INTO kategori (nama, ikon) VALUES (?, ?)")->execute([$form['nama'], $form['ikon']]);
                flash('success', $id ? 'Kategori diperbarui.' : 'Kategori ditambahkan.');
                redirect('kategori.php');
            } catch (PDOException $ex) {
                $errors[] = ($ex->getCode() == 23000) ? 'Nama kategori sudah ada.' : 'Gagal menyimpan kategori.';
            }
        }
    } elseif ($aksi === 'hapus') {
        $c = $pdo->prepare("SELECT COUNT(*) FROM menu WHERE kategori_id = ?");
        $c->execute([$id]);
        if ($c->fetchColumn() > 0) {
            flash('error', 'Kategori tidak bisa dihapus karena masih memiliki menu. Pindahkan / hapus menunya dulu.');
        } else {
            $pdo->prepare("DELETE FROM kategori WHERE id = ?")->execute([$id]);
            flash('success', 'Kategori dihapus.');
        }
        redirect('kategori.php');
    }
}

if (!$errors && isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM kategori WHERE id = ?");
    $s->execute([(int)$_GET['edit']]);
    if ($row = $s->fetch()) $form = $row;
}

$list = $pdo->query("SELECT k.*, COUNT(m.id) AS jml_menu FROM kategori k
                     LEFT JOIN menu m ON m.kategori_id = k.id GROUP BY k.id ORDER BY k.id")->fetchAll();

include 'includes/header.php';
?>
<div class="card">
    <h3><?= $form['id'] ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></h3>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= e($form['id']) ?>">
        <div><label>Nama Kategori</label><input type="text" name="nama" value="<?= e($form['nama']) ?>" required placeholder="Contoh: Dessert"></div>
        <div><label>Ikon (emoji)</label><input type="text" name="ikon" value="<?= e($form['ikon']) ?>" maxlength="8"></div>
        <div><button class="btn btn-primary"><?= $form['id'] ? 'Simpan' : 'Tambah' ?></button>
            <?php if ($form['id']): ?><a href="kategori.php" class="btn btn-secondary">Batal</a><?php endif; ?></div>
    </form>
</div>

<div class="card">
    <h3>Daftar Kategori</h3>
    <table>
        <thead><tr><th>Ikon</th><th>Nama</th><th>Jumlah Menu</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($list as $k): ?>
            <tr>
                <td style="font-size:22px;"><?= e($k['ikon']) ?></td>
                <td><b><?= e($k['nama']) ?></b></td>
                <td><?= (int)$k['jml_menu'] ?> menu</td>
                <td>
                    <a class="btn btn-secondary btn-sm" href="kategori.php?edit=<?= (int)$k['id'] ?>">Edit</a>
                    <form method="post" class="inline-form" onsubmit="return confirm('Hapus kategori ini?')">
                        <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                        <button class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include 'includes/footer.php'; ?>
