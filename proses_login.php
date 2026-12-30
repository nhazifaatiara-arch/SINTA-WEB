<?php
// auth/proses_login.php
session_start();
require_once __DIR__ . '/../config/database.php';

$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : '/sinta/';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// Validasi CSRF token
$sessionToken = $_SESSION['csrf_token'] ?? '';
$postedToken  = $_POST['csrf_token'] ?? '';
if ($sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
    $_SESSION['error'] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    header('Location: login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$remember = !empty($_POST['remember']);

$_SESSION['old_username'] = $username;

if ($username === '' || $password === '') {
    $_SESSION['error'] = 'Username dan password wajib diisi.';
    header('Location: login.php');
    exit;
}

// Query aman dengan prepared statement
$stmt = mysqli_prepare($conn, 'SELECT id, nama, password FROM admin WHERE username = ? LIMIT 1');
if (!$stmt) {
    $_SESSION['error'] = 'Terjadi kesalahan pada server.';
    header('Location: login.php');
    exit;
}

mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$admin  = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if ($admin && password_verify($password, $admin['password'])) {
    session_regenerate_id(true);
    unset($_SESSION['csrf_token'], $_SESSION['old_username'], $_SESSION['error']);

    $_SESSION['admin_id']   = $admin['id'];
    $_SESSION['admin_nama'] = $admin['nama'];

    if ($remember) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            session_id(),
            [
                'expires'  => time() + (60 * 60 * 24 * 7),
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?: '',
                'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => true,
                'samesite' => 'Lax',
            ]
        );
    }

    header('Location: ' . $baseUrl . 'index.php');
    exit;
}

$_SESSION['error'] = 'Username atau password salah!';
header('Location: login.php');
exit;