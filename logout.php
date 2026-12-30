<?php
// auth/logout.php
require_once __DIR__ . '/../config/database.php';

ensureSession();

/**
 * Helper opsional untuk merender tombol Logout coklat di sidebar/layout.
 * Panggil renderLogoutForm(); di bagian bawah sidebar (bukan saat file ini diakses langsung).
 */
if (!function_exists('renderLogoutForm')) {
    function renderLogoutForm(): void
    {
        $action = e(BASE_URL) . 'auth/logout.php';
        $csrf   = !empty($_SESSION['csrf_token'])
            ? '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">'
            : '';

        echo <<<HTML
<form method="POST" action="{$action}" class="mt-3">
    {$csrf}
    <button type="submit"
        class="flex w-full items-center justify-center gap-2 rounded-xl border border-[#755544] bg-[#453026] px-4 py-2.5 text-sm font-semibold text-[#fdf7df] transition hover:bg-[#5d4234] focus:outline-none focus:ring-2 focus:ring-[#755544]/50">
        <svg class="h-4 w-4 text-[#f3d782]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1" />
        </svg>
        <span>Logout</span>
    </button>
</form>
HTML;
    }
}

// Jika file ini dipanggil langsung (bukan di-include untuk render tombol), jalankan proses logout
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $postedToken  = $_POST['csrf_token'] ?? '';
        if ($sessionToken !== '' && $postedToken !== '' && !hash_equals($sessionToken, $postedToken)) {
            header('Location: ' . BASE_URL . 'index.php');
            exit;
        }
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?: '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]
        );
    }

    session_destroy();

    session_start();
    session_regenerate_id(true);
    $_SESSION['logout_info'] = 'Anda telah keluar dari sesi.';

    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

    header('Location: login.php');
    exit;
}