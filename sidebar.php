<?php
// includes/sidebar.php
ensureSession();

$current    = basename($_SERVER['PHP_SELF'] ?? '');
$currentDir = basename(dirname($_SERVER['PHP_SELF'] ?? ''));
$menu       = [
    ['label' => 'Dashboard',   'url' => url('index.php'),             'key' => 'root'],
    ['label' => 'Mahasiswa',   'url' => url('mahasiswa/index.php'),   'key' => 'mahasiswa'],
    ['label' => 'Dosen',       'url' => url('dosen/index.php'),       'key' => 'dosen'],
    ['label' => 'Tugas Akhir', 'url' => url('tugas_akhir/index.php'), 'key' => 'tugas_akhir'],
];
$adminNama = (string) ($_SESSION['admin_nama'] ?? 'Admin');
?>
<aside class="w-64 shrink-0 bg-cocoa-950 text-butter-50 min-h-screen fixed md:static inset-y-0 left-0 z-30 transform -translate-x-full md:translate-x-0 transition flex flex-col border-r border-cocoa-800">
    <div class="p-6 border-b border-cocoa-800">
        <h1 class="text-xl font-bold tracking-tight text-butter-200">SINTA</h1>
        <p class="text-xs text-cocoa-400">Sistem Informasi Tugas Akhir</p>
    </div>

    <nav class="p-4 space-y-1.5 flex-1">
        <?php foreach ($menu as $m):
            $active = ($m['key'] === 'root' && $current === 'index.php')
                || ($m['key'] !== 'root' && $currentDir === $m['key']);
        ?>
        <a href="<?= e($m['url']) ?>"
           class="block px-4 py-2.5 rounded-xl text-sm transition <?= $active ? 'bg-butter-300 text-cocoa-950 font-semibold shadow-sm' : 'text-butter-100 hover:bg-cocoa-800 hover:text-butter-50' ?>">
            <?= e($m['label']) ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="p-4 border-t border-cocoa-800 bg-cocoa-900/60">
        <div class="text-xs text-cocoa-400 mb-1">Login sebagai</div>
        <div class="font-semibold text-sm text-butter-100 mb-3 truncate"><?= e($adminNama) ?></div>
        <form method="POST" action="<?= e(url('auth/logout.php')) ?>">
            <?= csrfField() ?>
            <button type="submit"
                    class="w-full text-center bg-butter-200 hover:bg-butter-300 text-cocoa-950 font-semibold py-2 rounded-xl text-sm transition">
                Logout
            </button>
        </form>
    </div>
</aside>