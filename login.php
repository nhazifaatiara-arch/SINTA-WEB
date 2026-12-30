<?php
// auth/login.php
session_start();
require_once __DIR__ . '/../config/database.php';

$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : '/sinta/';

// Redirect jika sudah login
if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . $baseUrl . 'index.php');
    exit;
}

// CSRF token untuk validasi di proses_login.php
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Flash message & retensi username saat gagal login
$errorMessage = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

$oldUsername = $_SESSION['old_username'] ?? '';
unset($_SESSION['old_username']);

$appName     = 'SINTA';
$appSubtitle = 'Sistem Informasi Tugas Akhir';
$isProd      = defined('APP_ENV') && APP_ENV === 'production';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — <?= e($appName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        butter: {
                            50:  '#fffdf5',
                            100: '#fdf7df',
                            200: '#faeab8',
                            300: '#f3d782',
                            400: '#e6c567',
                        },
                        cocoa: {
                            950: '#1f1510',
                            900: '#2e2019',
                            800: '#453026',
                            700: '#5d4234',
                            600: '#755544',
                            400: '#b39582',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-butter-50 text-cocoa-900 antialiased">
    <div class="min-h-screen grid lg:grid-cols-12">
        <!-- Panel Brand (Desktop) -->
        <aside class="hidden lg:flex lg:col-span-6 xl:col-span-7 relative flex-col justify-between overflow-hidden bg-cocoa-950 p-12 text-butter-50">
            <div class="pointer-events-none absolute -top-28 -left-24 h-96 w-96 rounded-full bg-butter-300/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 right-0 h-[28rem] w-[28rem] rounded-full bg-cocoa-600/35 blur-3xl"></div>
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(rgba(250,234,184,0.09)_1px,transparent_1px)] [background-size:24px_24px]"></div>

            <div class="relative z-10 flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-butter-200/15 ring-1 ring-butter-300/30">
                    <svg class="h-6 w-6 text-butter-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <div>
                    <span class="block text-sm font-bold tracking-wider uppercase text-butter-50"><?= e($appName) ?></span>
                    <span class="block text-xs text-butter-200/70">Academic Portal</span>
                </div>
            </div>

            <div class="relative z-10 max-w-xl my-auto py-12">
                <span class="inline-flex items-center gap-2 rounded-full border border-butter-300/25 bg-butter-200/10 px-3.5 py-1.5 text-xs font-medium text-butter-200 mb-6">
                    <span class="h-1.5 w-1.5 rounded-full bg-butter-300"></span>
                    Portal Administrasi Tugas Akhir
                </span>
                <h2 class="text-4xl xl:text-5xl font-bold leading-[1.15] tracking-tight text-butter-50">
                    Kelola pengajuan, bimbingan, dan arsip lebih rapi.
                </h2>
                <p class="mt-5 text-base leading-relaxed text-butter-100/80">
                    Pantau status mahasiswa, jadwal sidang, dan dokumen akhir dalam satu dashboard terpusat.
                </p>

                <dl class="mt-10 grid grid-cols-3 gap-4 border-t border-butter-200/15 pt-8">
                    <div>
                        <dt class="text-sm font-semibold text-butter-200">Terstruktur</dt>
                        <dd class="mt-1 text-xs text-cocoa-400">Alur revisi &amp; validasi jelas</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-semibold text-butter-200">Terlindungi</dt>
                        <dd class="mt-1 text-xs text-cocoa-400">Sesi &amp; CSRF terverifikasi</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-semibold text-butter-200">Responsif</dt>
                        <dd class="mt-1 text-xs text-cocoa-400">Nyaman di desktop &amp; mobile</dd>
                    </div>
                </dl>
            </div>

            <div class="relative z-10 flex items-center justify-between text-xs text-cocoa-400">
                <span>&copy; <?= date('Y') ?> <?= e($appName) ?></span>
                <span><?= e($appSubtitle) ?></span>
            </div>
        </aside>

        <!-- Panel Form Login -->
        <main class="lg:col-span-6 xl:col-span-5 flex items-center justify-center p-6 sm:p-10">
            <div class="w-full max-w-md">
                <!-- Header Mobile -->
                <div class="lg:hidden flex items-center gap-3 mb-8">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-cocoa-900 text-butter-200">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-base font-bold text-cocoa-950"><?= e($appName) ?></p>
                        <p class="text-xs text-cocoa-700"><?= e($appSubtitle) ?></p>
                    </div>
                </div>

                <!-- Card Form -->
                <section class="rounded-3xl border border-butter-300 bg-butter-100/80 p-7 sm:p-9 shadow-[0_24px_60px_-28px_rgba(31,21,16,0.3)]">
                    <div class="mb-7">
                        <h1 class="text-2xl font-bold tracking-tight text-cocoa-950">Masuk ke Akun</h1>
                        <p class="mt-1.5 text-sm text-cocoa-700">Gunakan kredensial administrator untuk mengakses sistem.</p>
                    </div>

                    <?php if ($errorMessage !== null): ?>
                        <div role="alert" class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-700">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" />
                            </svg>
                            <span><?= e($errorMessage) ?></span>
                        </div>
                    <?php endif; ?>

                    <form id="loginForm" method="POST" action="proses_login.php" class="space-y-5" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                        <div>
                            <label for="username" class="block text-sm font-semibold text-cocoa-950 mb-2">Username</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-cocoa-600">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </span>
                                <input
                                    id="username"
                                    type="text"
                                    name="username"
                                    value="<?= e($oldUsername) ?>"
                                    autocomplete="username"
                                    required
                                    autofocus
                                    placeholder="Masukkan username"
                                    class="w-full rounded-xl border border-butter-400 bg-butter-50 pl-10 pr-4 py-3 text-sm text-cocoa-950 placeholder:text-cocoa-400 outline-none transition focus:border-cocoa-800 focus:bg-white focus:ring-4 focus:ring-cocoa-800/15"
                                >
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label for="password" class="block text-sm font-semibold text-cocoa-950">Password</label>
                                <button
                                    type="button"
                                    id="togglePassword"
                                    class="text-xs font-semibold text-cocoa-800 hover:text-cocoa-600 transition"
                                >
                                    Tampilkan
                                </button>
                            </div>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-cocoa-600">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </span>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    autocomplete="current-password"
                                    required
                                    placeholder="Masukkan password"
                                    class="w-full rounded-xl border border-butter-400 bg-butter-50 pl-10 pr-4 py-3 text-sm text-cocoa-950 placeholder:text-cocoa-400 outline-none transition focus:border-cocoa-800 focus:bg-white focus:ring-4 focus:ring-cocoa-800/15"
                                >
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-sm text-cocoa-800">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                    class="h-4 w-4 rounded border-butter-400 text-cocoa-900 focus:ring-cocoa-800"
                                >
                                <span>Ingat perangkat ini</span>
                            </label>
                        </div>

                        <button
                            id="submitBtn"
                            type="submit"
                            class="group w-full flex items-center justify-center gap-2 rounded-xl bg-cocoa-900 px-5 py-3 text-sm font-semibold text-butter-50 shadow-sm transition hover:bg-cocoa-800 focus:outline-none focus:ring-4 focus:ring-cocoa-800/25 active:scale-[0.99] disabled:opacity-70"
                        >
                            <span id="submitText">Masuk</span>
                            <svg id="submitArrow" class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </button>
                    </form>

                    <?php if (!$isProd): ?>
                        <div class="mt-6 flex items-center justify-between rounded-xl border border-dashed border-butter-400 bg-butter-50/90 px-3.5 py-2.5 text-xs text-cocoa-700">
                            <span>Kredensial bawaan</span>
                            <span class="font-mono font-semibold text-cocoa-950">admin / admin123</span>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>

    <script>
        const form = document.getElementById('loginForm');
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const submitBtn = document.getElementById('submitBtn');
        const submitText = document.getElementById('submitText');
        const submitArrow = document.getElementById('submitArrow');

        toggleBtn?.addEventListener('click', () => {
            const show = passwordInput.type === 'password';
            passwordInput.type = show ? 'text' : 'password';
            toggleBtn.textContent = show ? 'Sembunyikan' : 'Tampilkan';
        });

        form?.addEventListener('submit', (e) => {
            if (!form.checkValidity()) {
                e.preventDefault();
                form.reportValidity();
                return;
            }
            submitBtn.disabled = true;
            submitText.textContent = 'Memverifikasi...';
            submitArrow?.classList.add('hidden');
        });
    </script>
</body>
</html>