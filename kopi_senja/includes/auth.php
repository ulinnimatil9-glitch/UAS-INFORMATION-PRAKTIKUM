<?php
// ============================================================
//  Sesi, hak akses, dan fungsi bantu yang dipakai semua halaman
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/koneksi.php';

/** Amankan output HTML (cegah XSS) */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

function redirect($url) { header('Location: ' . $url); exit; }

/** Pesan sekali tampil (sukses / error) */
function flash($type = null, $msg = null) {
    if ($msg !== null) { $_SESSION['flash'] = [$type, $msg]; return null; }
    if (isset($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}

/** Token CSRF untuk setiap form POST */
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die('Sesi form tidak valid. Silakan kembali dan coba lagi.');
    }
}

function wajib_login() {
    if (empty($_SESSION['user'])) redirect('login.php');
}
function wajib_admin() {
    wajib_login();
    if ($_SESSION['user']['role'] !== 'admin') {
        flash('error', '403 Forbidden: halaman ini khusus Admin/Pemilik Kafe.');
        redirect('dashboard.php');
    }
}
function is_admin() { return ($_SESSION['user']['role'] ?? '') === 'admin'; }
