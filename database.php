<?php
// config/database.php
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'sinta_db';

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die('Koneksi gagal: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Base URL & Environment
if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://localhost:8080/sinta/');
}
if (!defined('APP_ENV')) {
    define('APP_ENV', 'local'); // Ubah ke 'production' saat rilis
}
if (!defined('GEMINI_API_KEY')) {
    define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
}

// Path upload
if (!defined('UPLOAD_MAHASISWA')) {
    define('UPLOAD_MAHASISWA', __DIR__ . '/../uploads/mahasiswa/');
}
if (!defined('UPLOAD_DOSEN')) {
    define('UPLOAD_DOSEN', __DIR__ . '/../uploads/dosen/');
}

// Helper: mulai session jika belum aktif
if (!function_exists('ensureSession')) {
    function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }
}

// Helper: URL relatif terhadap BASE_URL
if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
    }
}

// Helper: guard halaman terproteksi
if (!function_exists('cekLogin')) {
    function cekLogin(): void
    {
        ensureSession();
        if (empty($_SESSION['admin_id'])) {
            header('Location: ' . url('auth/login.php'));
            exit;
        }
    }
}

// Helper: CSRF token & validasi
if (!function_exists('csrfToken')) {
    function csrfToken(): string
    {
        ensureSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrfField')) {
    function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
    }
}

if (!function_exists('verifyCsrf')) {
    function verifyCsrf(?string $token): bool
    {
        ensureSession();
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if ($sessionToken === '' || $token === null || $token === '') {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }
}

// Helper: escape HTML (satu sumber kebenaran untuk seluruh project)
if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// Helper: sanitize string (pertahankan untuk kompatibilitas modul lama)
if (!function_exists('clean')) {
    function clean(mysqli $conn, ?string $data): string
    {
        return mysqli_real_escape_string($conn, trim((string) $data));
    }
}

// Helper: flash message
if (!function_exists('setFlash')) {
    function setFlash(string $type, string $msg): void
    {
        ensureSession();
        $_SESSION['flash'] = [
            'type' => $type === 'success' ? 'success' : 'error',
            'msg'  => $msg,
        ];
    }
}

if (!function_exists('showFlash')) {
    function showFlash(): void
    {
        ensureSession();
        if (empty($_SESSION['flash'])) {
            return;
        }

        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        $style = $flash['type'] === 'success'
            ? 'border-emerald-300 bg-emerald-50 text-emerald-900'
            : 'border-rose-300 bg-rose-50 text-rose-900';

        echo '<div role="alert" class="mb-4 rounded-xl border-l-4 px-4 py-3 text-sm font-medium ' . $style . '">'
            . e((string) $flash['msg'])
            . '</div>';
    }
}

// Helper: pastikan folder upload tersedia (aman untuk modul CRUD upload)
if (!function_exists('ensureUploadDir')) {
    function ensureUploadDir(string $dir): bool
    {
        if (is_dir($dir)) {
            return true;
        }
        return mkdir($dir, 0755, true);
    }
}