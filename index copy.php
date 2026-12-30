<?php
$pageTitle = 'Data Dosen';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$search = isset($_GET['q']) ? clean($conn, $_GET['q']) : '';
$sql = "SELECT * FROM dosen";
if ($search) $sql .= " WHERE nama LIKE '%$search%' OR nidn LIKE '%$search%'";
$sql .= " ORDER BY id DESC";
$data = mysqli_query($conn, $sql);
?>
<main class="flex-1 p-6 md:p-8 w-full">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Data Dosen</h1>
            <p class="text-gray-500 text-sm">Kelola data dosen</p>
        </div>
        <a href="create.php" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
            + Tambah Dosen
        </a>
    </div>

    <?php showFlash(); ?>

    <form method="GET" class="mb-4 flex gap-2">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari NIDN atau Nama..." 
            class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
        <button class="bg-gray-700 hover:bg-gray-800 text-white px-4 py-2 rounded-lg">Cari</button>
    </form>

    <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600 text-left">
                    <tr>
                        <th class="px-4 py-3">Foto</th>
                        <th class="px-4 py-3">NIDN</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php if (mysqli_num_rows($data) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($data)): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <?php if ($row['foto']): ?>
                                    <img src="<?= BASE_URL ?>uploads/dosen/<?= htmlspecialchars($row['foto']) ?>" class="w-10 h-10 rounded-full object-cover">
                                <?php else: ?>
                                    <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center text-gray-500 text-xs">N/A</div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 font-medium"><?= htmlspecialchars($row['nidn']) ?></td>
                            <td class="px-4 py-3"><?= htmlspecialchars($row['nama']) ?></td>
                            <td class="px-4 py-3"><?= htmlspecialchars($row['email']) ?></td>
                            <td class="px-4 py-3 text-center space-x-2 whitespace-nowrap">
                                <a href="edit.php?id=<?= $row['id'] ?>" class="text-blue-600 hover:underline text-xs font-medium">Edit</a>
                                <a href="delete.php?id=<?= $row['id'] ?>" onclick="return confirm('Yakin hapus data ini?')" class="text-red-600 hover:underline text-xs font-medium">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Tidak ada data</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>