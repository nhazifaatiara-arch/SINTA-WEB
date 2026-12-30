<?php
require_once __DIR__ . '/../config/database.php';
ensureSession();
cekLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('error', 'Metode request tidak valid.');
    header('Location: ' . url('tugas_akhir/index.php'));
    exit;
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Sesi formulir tidak valid. Silakan muat ulang halaman.');
    header('Location: ' . url('tugas_akhir/index.php'));
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    setFlash('error', 'ID tugas akhir tidak valid.');
    header('Location: ' . url('tugas_akhir/index.php'));
    exit;
}

$cekStmt = mysqli_prepare($conn, 'SELECT id FROM tugas_akhir WHERE id = ? LIMIT 1');
$exists  = false;
if ($cekStmt) {
    mysqli_stmt_bind_param($cekStmt, 'i', $id);
    mysqli_stmt_execute($cekStmt);
    mysqli_stmt_store_result($cekStmt);
    $exists = mysqli_stmt_num_rows($cekStmt) > 0;
    mysqli_stmt_close($cekStmt);
}

if (!$exists) {
    setFlash('error', 'Data tugas akhir tidak ditemukan.');
    header('Location: ' . url('tugas_akhir/index.php'));
    exit;
}

$delStmt = mysqli_prepare($conn, 'DELETE FROM tugas_akhir WHERE id = ?');
if (!$delStmt) {
    setFlash('error', 'Gagal menyiapkan query hapus.');
    header('Location: ' . url('tugas_akhir/index.php'));
    exit;
}

mysqli_stmt_bind_param($delStmt, 'i', $id);
$ok  = mysqli_stmt_execute($delStmt);
$err = mysqli_stmt_error($delStmt);
mysqli_stmt_close($delStmt);

if ($ok) {
    setFlash('success', 'Data tugas akhir berhasil dihapus.');
} else {
    $msg = (defined('APP_ENV') && APP_ENV === 'production')
        ? 'Gagal menghapus data tugas akhir.'
        : 'Gagal: ' . $err;
    setFlash('error', $msg);
}

header('Location: ' . url('tugas_akhir/index.php'));
exit;