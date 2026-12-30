<?php
$pageTitle = 'Tambah Tugas Akhir';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

cekLogin();

$tahunOtomatis = (int) date('Y');

function generateNoTugasAkhir(mysqli $conn, int $tahun): string
{
    $prefix = 'TA-' . $tahun . '-';
    $like   = $prefix . '%';
    $next   = 1;

    $stmt = mysqli_prepare(
        $conn,
        'SELECT no_tugas_akhir FROM tugas_akhir WHERE no_tugas_akhir LIKE ? ORDER BY id DESC LIMIT 1'
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $like);
        mysqli_stmt_execute($stmt);
        $lastNo = '';
        mysqli_stmt_bind_result($stmt, $lastNo);
        if (mysqli_stmt_fetch($stmt) && preg_match('/(\d+)$/', (string) $lastNo, $m)) {
            $next = ((int) $m[1]) + 1;
        }
        mysqli_stmt_close($stmt);
    }

    return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

function recordExists(mysqli $conn, string $table, int $id): bool
{
    if ($id <= 0 || !in_array($table, ['mahasiswa', 'dosen'], true)) {
        return false;
    }

    $sql  = "SELECT id FROM {$table} WHERE id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $exists = mysqli_stmt_num_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    return $exists;
}

$noTAOtomatis = generateNoTugasAkhir($conn, $tahunOtomatis);

// Ambil list mahasiswa & dosen
$mahasiswaRows = [];
$resMhs = mysqli_query($conn, 'SELECT id, nim, nama, program_studi FROM mahasiswa ORDER BY nama ASC');
if ($resMhs) {
    while ($r = mysqli_fetch_assoc($resMhs)) {
        $mahasiswaRows[] = $r;
    }
}

$dosenRows = [];
$resDsn = mysqli_query($conn, 'SELECT id, nidn, nama FROM dosen ORDER BY nama ASC');
if ($resDsn) {
    while ($r = mysqli_fetch_assoc($resDsn)) {
        $dosenRows[] = $r;
    }
}

$old = [
    'no_tugas_akhir' => $noTAOtomatis,
    'judul'          => '',
    'tahun'          => $tahunOtomatis,
    'mahasiswa_id'   => 0,
    'dosen_id'       => 0,
    'dosen2_id'      => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['judul']        = trim((string) ($_POST['judul'] ?? ''));
    $old['mahasiswa_id'] = (int) ($_POST['mahasiswa_id'] ?? 0);
    $old['dosen_id']     = (int) ($_POST['dosen_id'] ?? 0);
    $old['dosen2_id']    = (int) ($_POST['dosen2_id'] ?? 0);
    $tahunServer         = (int) date('Y');
    $old['tahun']        = $tahunServer;

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sesi formulir tidak valid. Silakan muat ulang halaman.');
        header('Location: ' . url('tugas_akhir/create.php'));
        exit;
    }

    if ($old['judul'] === '' || $old['mahasiswa_id'] <= 0 || $old['dosen_id'] <= 0 || $old['dosen2_id'] <= 0) {
        setFlash('error', 'Judul, Mahasiswa, Dosen Pembimbing 1, dan Dosen Pembimbing 2 wajib diisi.');
    } elseif ($old['dosen_id'] === $old['dosen2_id']) {
        setFlash('error', 'Dosen Pembimbing 1 dan Dosen Pembimbing 2 tidak boleh orang yang sama.');
    } elseif (
        !recordExists($conn, 'mahasiswa', $old['mahasiswa_id']) ||
        !recordExists($conn, 'dosen', $old['dosen_id']) ||
        !recordExists($conn, 'dosen', $old['dosen2_id'])
    ) {
        setFlash('error', 'Data mahasiswa atau dosen pembimbing tidak ditemukan.');
    } else {
        $saved = false;
        $noFinal = '';
        $lastErr = '';

        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO tugas_akhir (no_tugas_akhir, judul, tahun, mahasiswa_id, dosen_id, dosen2_id)
             VALUES (?, ?, ?, ?, ?, ?)'
        );

        if (!$stmt) {
            setFlash('error', 'Gagal menyiapkan query database.');
        } else {
            for ($attempt = 0; $attempt < 3; $attempt++) {
                $noFinal = generateNoTugasAkhir($conn, $tahunServer);
                $old['no_tugas_akhir'] = $noFinal;

                mysqli_stmt_bind_param(
                    $stmt,
                    'ssiiii',
                    $noFinal,
                    $old['judul'],
                    $tahunServer,
                    $old['mahasiswa_id'],
                    $old['dosen_id'],
                    $old['dosen2_id']
                );

                if (mysqli_stmt_execute($stmt)) {
                    $saved = true;
                    break;
                }

                $errno = mysqli_stmt_errno($stmt);
                $lastErr = mysqli_stmt_error($stmt);
                if ($errno !== 1062) {
                    break;
                }
            }

            mysqli_stmt_close($stmt);

            if ($saved) {
                setFlash('success', 'Data tugas akhir (' . $noFinal . ') berhasil ditambahkan.');
                header('Location: ' . url('tugas_akhir/index.php'));
                exit;
            }

            $errMsg = (defined('APP_ENV') && APP_ENV === 'production')
                ? 'Gagal menyimpan data tugas akhir.'
                : 'Gagal: ' . $lastErr;
            setFlash('error', $errMsg);
        }
    }
}
?>
<main class="flex-1 p-6 md:p-8 w-full bg-butter-50 text-cocoa-950">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-cocoa-950">Tambah Tugas Akhir</h1>
            <p class="text-sm text-cocoa-700">Nomor &amp; tahun otomatis, cek judul AI, serta 2 dosen pembimbing.</p>
        </div>
        <a href="<?= e(url('tugas_akhir/index.php')) ?>" class="text-sm font-semibold text-cocoa-800 hover:text-cocoa-600 transition">
            &larr; Kembali ke daftar
        </a>
    </div>

    <?php showFlash(); ?>

    <form method="POST"
          class="bg-butter-100/80 border border-butter-300 rounded-2xl shadow-sm p-6 max-w-3xl space-y-5">
        <?= csrfField() ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="no_tugas_akhir" class="block text-sm font-semibold text-cocoa-950 mb-1.5">No Tugas Akhir (Otomatis)</label>
                <input id="no_tugas_akhir" type="text" name="no_tugas_akhir" readonly
                       value="<?= e($old['no_tugas_akhir']) ?>"
                       class="w-full px-4 py-2.5 rounded-xl border border-butter-400 bg-butter-200/70 text-sm font-semibold text-cocoa-900 outline-none cursor-not-allowed">
            </div>

            <div>
                <label for="tahun" class="block text-sm font-semibold text-cocoa-950 mb-1.5">Tahun (Otomatis)</label>
                <input id="tahun" type="number" name="tahun" readonly
                       value="<?= (int) $old['tahun'] ?>"
                       class="w-full px-4 py-2.5 rounded-xl border border-butter-400 bg-butter-200/70 text-sm font-semibold text-cocoa-900 outline-none cursor-not-allowed">
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <label for="judul" class="block text-sm font-semibold text-cocoa-950">Judul Tugas Akhir *</label>
                <button type="button" id="btnCekJudul"
                        class="rounded-lg border border-butter-400 bg-butter-200 hover:bg-butter-300 px-3 py-1 text-xs font-semibold text-cocoa-950 transition">
                    Cek Judul dengan AI
                </button>
            </div>
            <textarea id="judul" name="judul" required rows="3"
                      placeholder="Masukkan judul tugas akhir..."
                      class="w-full px-4 py-2.5 rounded-xl border border-butter-400 bg-butter-50 text-sm text-cocoa-950 placeholder:text-cocoa-400 focus:bg-white focus:border-cocoa-800 focus:ring-4 focus:ring-cocoa-800/15 outline-none transition"><?= e($old['judul']) ?></textarea>

            <div id="aiResultBox" class="mt-2.5 hidden rounded-xl border border-butter-400 bg-butter-50 p-3.5 text-xs text-cocoa-900 space-y-2">
                <p id="aiSummary" class="font-semibold"></p>
                <ul id="aiMatches" class="space-y-1.5"></ul>
            </div>
        </div>

        <div class="space-y-1.5">
            <label for="searchMahasiswa" class="block text-sm font-semibold text-cocoa-950">Mahasiswa *</label>
            <input id="searchMahasiswa" type="text" placeholder="Cari NIM, Nama, atau Prodi mahasiswa..."
                   class="w-full px-3.5 py-2 rounded-xl border border-butter-400 bg-butter-50 text-xs text-cocoa-950 placeholder:text-cocoa-400 focus:bg-white focus:border-cocoa-800 outline-none transition">
            <select id="mahasiswa_id" name="mahasiswa_id" required
                    class="w-full px-4 py-2.5 rounded-xl border border-butter-400 bg-butter-50 text-sm text-cocoa-950 focus:bg-white focus:border-cocoa-800 focus:ring-4 focus:ring-cocoa-800/15 outline-none transition">
                <option value="">-- Pilih Mahasiswa --</option>
                <?php foreach ($mahasiswaRows as $m): ?>
                    <?php $labelMhs = $m['nim'] . ' - ' . $m['nama'] . (!empty($m['program_studi']) ? ' (' . $m['program_studi'] . ')' : ''); ?>
                    <option value="<?= (int) $m['id'] ?>"
                            data-search="<?= e(mb_strtolower($labelMhs, 'UTF-8')) ?>"
                            <?= (int) $old['mahasiswa_id'] === (int) $m['id'] ? 'selected' : '' ?>>
                        <?= e($labelMhs) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label for="searchDosen1" class="block text-sm font-semibold text-cocoa-950">Dosen Pembimbing 1 *</label>
                <input id="searchDosen1" type="text" placeholder="Cari NIDN atau Nama dosen 1..."
                       class="w-full px-3.5 py-2 rounded-xl border border-butter-400 bg-butter-50 text-xs text-cocoa-950 placeholder:text-cocoa-400 focus:bg-white focus:border-cocoa-800 outline-none transition">
                <select id="dosen_id" name="dosen_id" required
                        class="w-full px-4 py-2.5 rounded-xl border border-butter-400 bg-butter-50 text-sm text-cocoa-950 focus:bg-white focus:border-cocoa-800 focus:ring-4 focus:ring-cocoa-800/15 outline-none transition">
                    <option value="">-- Pilih Dosen Pembimbing 1 --</option>
                    <?php foreach ($dosenRows as $d): ?>
                        <?php $labelDsn = $d['nidn'] . ' - ' . $d['nama']; ?>
                        <option value="<?= (int) $d['id'] ?>"
                                data-search="<?= e(mb_strtolower($labelDsn, 'UTF-8')) ?>"
                                <?= (int) $old['dosen_id'] === (int) $d['id'] ? 'selected' : '' ?>>
                            <?= e($labelDsn) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="searchDosen2" class="block text-sm font-semibold text-cocoa-950">Dosen Pembimbing 2 *</label>
                <input id="searchDosen2" type="text" placeholder="Cari NIDN atau Nama dosen 2..."
                       class="w-full px-3.5 py-2 rounded-xl border border-butter-400 bg-butter-50 text-xs text-cocoa-950 placeholder:text-cocoa-400 focus:bg-white focus:border-cocoa-800 outline-none transition">
                <select id="dosen2_id" name="dosen2_id" required
                        class="w-full px-4 py-2.5 rounded-xl border border-butter-400 bg-butter-50 text-sm text-cocoa-950 focus:bg-white focus:border-cocoa-800 focus:ring-4 focus:ring-cocoa-800/15 outline-none transition">
                    <option value="">-- Pilih Dosen Pembimbing 2 --</option>
                    <?php foreach ($dosenRows as $d): ?>
                        <?php $labelDsn = $d['nidn'] . ' - ' . $d['nama']; ?>
                        <option value="<?= (int) $d['id'] ?>"
                                data-search="<?= e(mb_strtolower($labelDsn, 'UTF-8')) ?>"
                                <?= (int) $old['dosen2_id'] === (int) $d['id'] ? 'selected' : '' ?>>
                            <?= e($labelDsn) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit"
                    class="bg-cocoa-900 hover:bg-cocoa-800 text-butter-50 text-sm font-semibold px-5 py-2.5 rounded-xl transition focus:outline-none focus:ring-4 focus:ring-cocoa-800/25">
                Simpan
            </button>
            <a href="<?= e(url('tugas_akhir/index.php')) ?>"
               class="bg-butter-200 hover:bg-butter-300 text-cocoa-950 text-sm font-semibold px-5 py-2.5 rounded-xl transition">
                Batal
            </a>
        </div>
    </form>
</main>

<script>
(function () {
    function bindSelectSearch(inputId, selectId) {
        const input = document.getElementById(inputId);
        const select = document.getElementById(selectId);
        if (!input || !select) return;

        input.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            Array.from(select.options).forEach((opt, idx) => {
                if (idx === 0) {
                    opt.hidden = false;
                    return;
                }
                const haystack = (opt.dataset.search || opt.textContent || '').toLowerCase();
                opt.hidden = q !== '' && !haystack.includes(q);
            });
        });
    }

    bindSelectSearch('searchMahasiswa', 'mahasiswa_id');
    bindSelectSearch('searchDosen1', 'dosen_id');
    bindSelectSearch('searchDosen2', 'dosen2_id');

    const btnCek = document.getElementById('btnCekJudul');
    const judulEl = document.getElementById('judul');
    const box = document.getElementById('aiResultBox');
    const summaryEl = document.getElementById('aiSummary');
    const matchesEl = document.getElementById('aiMatches');
    const csrfInput = document.querySelector('input[name="csrf_token"]');

    async function cekJudulAI() {
        if (!judulEl || !box || !summaryEl || !matchesEl) return;
        const judul = judulEl.value.trim();
        if (judul.length < 6) {
            box.classList.remove('hidden');
            summaryEl.textContent = 'Ketik minimal 6 karakter judul terlebih dahulu.';
            matchesEl.innerHTML = '';
            return;
        }

        btnCek.disabled = true;
        btnCek.textContent = 'Mengecek...';

        try {
            const res = await fetch('<?= e(url('tugas_akhir/cek_judul.php')) ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    judul,
                    csrf_token: csrfInput ? csrfInput.value : ''
                })
            });
            const data = await res.json();
            box.classList.remove('hidden');
            summaryEl.textContent = data.summary || 'Selesai dicek.';
            matchesEl.innerHTML = '';

            if (Array.isArray(data.matches) && data.matches.length > 0) {
                data.matches.forEach((m) => {
                    const li = document.createElement('li');
                    li.className = 'rounded-lg bg-butter-100 border border-butter-300 px-3 py-2';
                    li.innerHTML =
                        '<div class="font-semibold text-cocoa-950">' +
                        escapeHtml(m.no_tugas_akhir) + ' — ' + escapeHtml(m.judul) +
                        ' <span class="text-cocoa-700">(' + escapeHtml(String(m.score)) + '%)</span></div>' +
                        '<div class="text-cocoa-700 mt-0.5">' + escapeHtml(m.alasan) +
                        ' · Mhs: ' + escapeHtml(m.mahasiswa) + ' (' + escapeHtml(String(m.tahun)) + ')</div>';
                    matchesEl.appendChild(li);
                });
            }
        } catch (err) {
            box.classList.remove('hidden');
            summaryEl.textContent = 'Gagal menghubungi pemeriksa judul.';
            matchesEl.innerHTML = '';
        } finally {
            btnCek.disabled = false;
            btnCek.textContent = 'Cek Judul dengan AI';
        }
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    if (btnCek) {
        btnCek.addEventListener('click', cekJudulAI);
    }

    let debounceTimer = null;
    if (judulEl) {
        judulEl.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            if (this.value.trim().length >= 12) {
                debounceTimer = setTimeout(cekJudulAI, 650);
            }
        });
    }
})();
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>