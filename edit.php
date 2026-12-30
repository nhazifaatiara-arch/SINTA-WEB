<?php
$pageTitle = 'Edit Tugas Akhir';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$res = mysqli_query($conn, "SELECT * FROM tugas_akhir WHERE id=$id");
if (mysqli_num_rows($res) === 0) { header("Location: index.php"); exit; }
$data = mysqli_fetch_assoc($res);

$mahasiswaList = mysqli_query($conn, "SELECT id, nim, nama FROM mahasiswa ORDER BY nama");
$dosenList     = mysqli_query($conn, "SELECT id, nidn, nama FROM dosen ORDER BY nama");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $noTA    = clean($conn, $_POST['no_tugas_akhir']);
    $judul   = clean($conn, $_POST['judul']);
    $tahun   = (int)$_POST['tahun'];
    $mhsId   = (int)$_POST['mahasiswa_id'];
    $dosenId = (int)$_POST['dosen_id'];

    $sql = "UPDATE tugas_akhir SET no_tugas_akhir='$noTA', judul='$judul', tahun=$tahun, 
            mahasiswa_id=$mhsId, dosen_id=$dosenId WHERE id=$id";
    if (mysqli_query($conn, $sql)) {
        setFlash('success', 'Data tugas akhir berhasil diperbarui.');
        header("Location: index.php"); exit;
    } else {
        setFlash('error', 'Gagal: ' . mysqli_error($conn));
    }
}
?>
<main class="flex-1 p-6 md:p-8 w-full">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">Edit Tugas Akhir</h1>
    <?php showFlash(); ?>
    <form method="POST" class="bg-white rounded-xl shadow p-6 max-w-2xl space-y-4">
        <div>
            <label class="block text-sm font-medium mb-1">No Tugas Akhir *</label>
            <input type="text" name="no_tugas_akhir" required value="<?= htmlspecialchars($data['no_tugas_akhir']) ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Judul *</label>
            <textarea name="judul" required rows="3" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none"><?= htmlspecialchars($data['judul']) ?></textarea>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Tahun *</label>
            <input type="number" name="tahun" required min="2000" max="<?= date('Y')+1 ?>" value="<?= $data['tahun'] ?>" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Mahasiswa *</label>
            <select name="mahasiswa_id" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
                <?php while ($m = mysqli_fetch_assoc($mahasiswaList)): ?>
                <option value="<?= $m['id'] ?>" <?= $m['id'] == $data['mahasiswa_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['nim'].' - '.$m['nama']) ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Dosen Pembimbing *</label>
            <select name="dosen_id" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
                <?php while ($d = mysqli_fetch_assoc($dosenList)): ?>
                <option value="<?= $d['id'] ?>" <?= $d['id'] == $data['dosen_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($d['nidn'].' - '.$d['nama']) ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2 rounded-lg">Update</button>
            <a href="index.php" class="bg-gray-200 hover:bg-gray-300 px-5 py-2 rounded-lg">Batal</a>
        </div>
    </form>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>