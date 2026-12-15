<?php
require 'includes/auth.php';
wajib_admin();
$judul = 'Pengguna';

$errors = [];
$form = ['id' => '', 'nama' => '', 'username' => '', 'role' => 'kasir'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($aksi === 'simpan') {
        $form = ['id' => $id ?: '', 'nama' => trim($_POST['nama'] ?? ''), 'username' => trim($_POST['username'] ?? ''),
                 'role' => $_POST['role'] ?? 'kasir'];
        $pass = $_POST['password'] ?? '';

        if ($form['nama'] === '')                                           $errors[] = 'Nama wajib diisi.';
        if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $form['username']))      $errors[] = 'Username 3-30 karakter (huruf, angka, _ atau .).';
        if (!in_array($form['role'], ['admin', 'kasir'], true))             $errors[] = 'Role tidak valid.';
        if (!$id && strlen($pass) < 6)                                      $errors[] = 'Password minimal 6 karakter.';
        if ($id && $pass !== '' && strlen($pass) < 6)                       $errors[] = 'Password baru minimal 6 karakter.';
        if ($id === (int)$_SESSION['user']['id'] && $form['role'] !== 'admin') $errors[] = 'Anda tidak bisa menurunkan role akun Anda sendiri.';

        if (!$errors) {
            try {
                if ($id) {
                    if ($pass !== '') {
                        $pdo->prepare("UPDATE users SET nama=?, username=?, role=?, password=? WHERE id=?")
                            ->execute([$form['nama'], $form['username'], $form['role'], password_hash($pass, PASSWORD_DEFAULT), $id]);
                    } else {
                        $pdo->prepare("UPDATE users SET nama=?, username=?, role=? WHERE id=?")
                            ->execute([$form['nama'], $form['username'], $form['role'], $id]);
                    }
                    flash('success', 'Data pengguna diperbarui.');
                } else {
                    $pdo->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)")
                        ->execute([$form['nama'], $form['username'], password_hash($pass, PASSWORD_DEFAULT), $form['role']]);
                    flash('success', 'Pengguna baru ditambahkan.');
                }
                redirect('users.php');
            } catch (PDOException $ex) {
                $errors[] = ($ex->getCode() == 23000) ? 'Username sudah dipakai.' : 'Gagal menyimpan pengguna.';
            }
        }
    } elseif ($aksi === 'hapus') {
        if ($id === (int)$_SESSION['user']['id']) {
            flash('error', 'Anda tidak bisa menghapus akun yang sedang dipakai.');
        } else {
            try {
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
                flash('success', 'Pengguna dihapus.');
            } catch (PDOException $ex) {
                flash('error', 'Pengguna tidak bisa dihapus karena sudah punya riwayat transaksi.');
            }
        }
        redirect('users.php');
    }
}

if (!$errors && isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT id, nama, username, role FROM users WHERE id = ?");
    $s->execute([(int)$_GET['edit']]);
    if ($row = $s->fetch()) $form = $row;
}
$list = $pdo->query("SELECT id, nama, username, role, created_at FROM users ORDER BY id")->fetchAll();

include 'includes/header.php';
?>
<div class="card">
    <h3><?= $form['id'] ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?></h3>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= e($form['id']) ?>">
        <div><label>Nama Lengkap</label><input type="text" name="nama" value="<?= e($form['nama']) ?>" required></div>
        <div><label>Username</label><input type="text" name="username" value="<?= e($form['username']) ?>" required></div>
        <div><label>Password <?= $form['id'] ? '(kosongkan jika tidak diganti)' : '' ?></label>
            <input type="password" name="password" <?= $form['id'] ? '' : 'required' ?> minlength="6"></div>
        <div><label>Role</label>
            <select name="role">
                <option value="kasir" <?= $form['role'] === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select></div>
        <div><button class="btn btn-primary"><?= $form['id'] ? 'Simpan' : 'Tambah' ?></button>
            <?php if ($form['id']): ?><a href="users.php" class="btn btn-secondary">Batal</a><?php endif; ?></div>
    </form>
</div>

<div class="card">
    <h3>Daftar Pengguna</h3>
    <table>
        <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($list as $u): ?>
            <tr>
                <td><b><?= e($u['nama']) ?></b></td>
                <td><?= e($u['username']) ?></td>
                <td><span class="badge badge-<?= e($u['role']) ?>"><?= strtoupper(e($u['role'])) ?></span></td>
                <td><?= e($u['created_at']) ?></td>
                <td>
                    <a class="btn btn-secondary btn-sm" href="users.php?edit=<?= (int)$u['id'] ?>">Edit</a>
                    <?php if ((int)$u['id'] !== (int)$_SESSION['user']['id']): ?>
                    <form method="post" class="inline-form" onsubmit="return confirm('Hapus pengguna ini?')">
                        <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <button class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                    <?php else: ?><small>(akun Anda)</small><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include 'includes/footer.php'; ?>
