<?php
require 'includes/auth.php';
if (!empty($_SESSION['user'])) redirect('dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int)$user['id'], 'nama' => $user['nama'],
                'username' => $user['username'], 'role' => $user['role'],
            ];
            redirect('dashboard.php');
        }
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Kopi Senja POS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-box">
    <h2 style="margin-top:0; text-align:center; color:#2c1e16;">☕ Kopi Senja POS</h2>
    <p style="text-align:center; color:#6b7280; font-size:14px;">Sistem Informasi Kasir Kafe</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <div class="field"><label>Username</label>
            <input type="text" name="username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus></div>
        <div class="field"><label>Password</label>
            <input type="password" name="password" required></div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Masuk ke Sistem</button>
    </form>
    <div class="demo-hint">
        <b>Akun Uji:</b><br>
        • Admin: <code>admin</code> / <code>password</code><br>
        • Kasir: <code>kasir</code> / <code>password</code>
    </div>
</div>
</body>
</html>
