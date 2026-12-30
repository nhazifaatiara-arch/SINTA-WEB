<?php
// index.php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

cekLogin();

function fetchTotalCount(mysqli $conn, string $table): int
{
    if (!in_array($table, ['mahasiswa', 'dosen', 'tugas_akhir'], true)) {
        return 0;
    }

    $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM {$table}");
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        return (int) ($row['total'] ?? 0);
    }

    return 0;
}

$totalMhs   = fetchTotalCount($conn, 'mahasiswa');
$totalDosen = fetchTotalCount($conn, 'dosen');
$totalTA    = fetchTotalCount($conn, 'tugas_akhir');

// Cek apakah kolom dosen2_id & created_at tersedia agar kompatibel lintas migrasi
$hasDosen2 = false;
$colDosen2 = mysqli_query($conn, "SHOW COLUMNS FROM tugas_akhir LIKE 'dosen2_id'");
if ($colDosen2 && mysqli_num_rows($colDosen2) > 0) {
    $hasDosen2 = true;
}

$hasCreatedAt = false;
$colCreated = mysqli_query($conn, "SHOW COLUMNS FROM tugas_akhir LIKE 'created_at'");
if ($colCreated && mysqli_num_rows($colCreated) > 0) {
    $hasCreatedAt = true;
}

$dosen2Select = $hasDosen2 ? 'd2.nama AS dosen2_nama' : 'NULL AS dosen2_nama';
$dosen2Join   = $hasDosen2 ? 'LEFT JOIN dosen d2 ON ta.dosen2_id = d2.id' : '';
$orderBy      = $hasCreatedAt ? 'ta.created_at DESC, ta.id DESC' : 'ta.id DESC';

$recentRows = [];
$recentTA = mysqli_query(
    $conn,
    "SELECT
        ta.id,
        ta.no_tugas_akhir,
        ta.judul,
        ta.tahun,
        m.nama AS mahasiswa,
        m.nim AS mahasiswa_nim,
        d1.nama AS dosen1_nama,
        {$dosen2Select}
    FROM tugas_akhir ta
    LEFT JOIN mahasiswa m ON ta.mahasiswa_id = m.id
    LEFT JOIN dosen d1 ON ta.dosen_id = d1.id
    {$dosen2Join}
    ORDER BY {$orderBy}
    LIMIT 5"
);

if ($recentTA) {
    while ($r = mysqli_fetch_assoc($recentTA)) {
        $recentRows[] = $r;
    }
}

$adminNama = (string) ($_SESSION['admin_nama'] ?? 'Administrator');
?>
<main class="flex-1 p-6 md:p-8 w-full bg-butter-50 text-cocoa-950">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-cocoa-950">Dashboard</h1>
            <p class="text-sm text-cocoa-700">Selamat datang, <?= e($adminNama) ?></p>
        </div>
        <a href="<?= e(url('tugas_akhir/create.php')) ?>"
           class="inline-flex items-center justify-center rounded-xl bg-cocoa-900 hover:bg-cocoa-800 text-butter-50 px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-cocoa-800/25">
            + Tambah Tugas Akhir
        </a>
    </div>

    <?php showFlash(); ?>

    <!-- Stat Cards (Butter Yellow & Cocoa) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <div class="bg-butter-100/80 border border-butter-300 rounded-2xl shadow-sm p-5 border-l-4 border-l-cocoa-700">
            <div class="text-sm font-medium text-cocoa-700">Total Mahasiswa</div>
            <div class="text-3xl font-bold text-cocoa-950 mt-1"><?= $totalMhs ?></div>
        </div>
        <div class="bg-butter-100/80 border border-butter-300 rounded-2xl shadow-sm p-5 border-l-4 border-l-cocoa-800">
            <div class="text-sm font-medium text-cocoa-700">Total Dosen</div>
            <div class="text-3xl font-bold text-cocoa-950 mt-1"><?= $totalDosen ?></div>
        </div>
        <div class="bg-butter-100/80 border border-butter-300 rounded-2xl shadow-sm p-5 border-l-4 border-l-cocoa-950">
            <div class="text-sm font-medium text-cocoa-700">Total Tugas Akhir</div>
            <div class="text-3xl font-bold text-cocoa-950 mt-1"><?= $totalTA ?></div>
        </div>
    </div>

    <!-- Tabel TA Terbaru -->
    <div class="bg-butter-100/80 border border-butter-300 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-butter-300 flex items-center justify-between">
            <h2 class="font-semibold text-cocoa-950">Tugas Akhir Terbaru</h2>
            <a href="<?= e(url('tugas_akhir/index.php')) ?>" class="text-xs font-semibold text-cocoa-800 hover:text-cocoa-600 transition">
                Lihat semua &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-butter-200/80 text-cocoa-900 text-left border-b border-butter-300">
                    <tr>
                        <th class="px-5 py-3 font-semibold">No TA</th>
                        <th class="px-5 py-3 font-semibold">Judul</th>
                        <th class="px-5 py-3 font-semibold">Mahasiswa</th>
                        <th class="px-5 py-3 font-semibold">Pembimbing 1</th>
                        <th class="px-5 py-3 font-semibold">Pembimbing 2</th>
                        <th class="px-5 py-3 font-semibold">Tahun</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-butter-200">
                    <?php if (!empty($recentRows)): ?>
                        <?php foreach ($recentRows as $row): ?>
                            <tr class="hover:bg-butter-200/40 transition align-top">
                                <td class="px-5 py-3 font-semibold text-cocoa-950 whitespace-nowrap"><?= e($row['no_tugas_akhir']) ?></td>
                                <td class="px-5 py-3 text-cocoa-950 max-w-md"><?= e($row['judul']) ?></td>
                                <td class="px-5 py-3 text-cocoa-950">
                                    <div class="font-medium"><?= e($row['mahasiswa'] ?? '-') ?></div>
                                    <?php if (!empty($row['mahasiswa_nim'])): ?>
                                        <div class="text-xs text-cocoa-600"><?= e($row['mahasiswa_nim']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-3 text-cocoa-800"><?= e($row['dosen1_nama'] ?? '-') ?></td>
                                <td class="px-5 py-3 text-cocoa-800"><?= e($row['dosen2_nama'] ?? '-') ?></td>
                                <td class="px-5 py-3 text-cocoa-700 whitespace-nowrap"><?= (int) $row['tahun'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-cocoa-500">Belum ada data tugas akhir</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>