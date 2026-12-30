<?php
require_once __DIR__ . '/../config/database.php';
ensureSession();
cekLogin();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '{}', true);
$csrf = $payload['csrf_token'] ?? ($_POST['csrf_token'] ?? null);

if (!verifyCsrf($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'CSRF token tidak valid']);
    exit;
}

$judulInput = trim((string) ($payload['judul'] ?? ''));
if (mb_strlen($judulInput) < 6) {
    echo json_encode([
        'ok'      => true,
        'matches' => [],
        'summary' => 'Ketik minimal 6 karakter untuk mengecek kemiripan judul.',
    ]);
    exit;
}

function normalizeTitle(string $text): string
{
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? $text;
    $stopwords = [
        'dan', 'atau', 'yang', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan',
        'sistem', 'informasi', 'aplikasi', 'berbasis', 'web', 'mobile', 'analisis',
        'perancangan', 'rancang', 'bangun', 'studi', 'kasus', 'menggunakan', 'penerapan',
    ];
    $parts = preg_split('/\s+/u', trim($text)) ?: [];
    $filtered = [];
    foreach ($parts as $p) {
        if ($p === '' || mb_strlen($p) < 2 || in_array($p, $stopwords, true)) {
            continue;
        }
        $filtered[] = $p;
    }
    return implode(' ', $filtered);
}

$normInput = normalizeTitle($judulInput);
$tokensInput = array_values(array_unique(array_filter(explode(' ', $normInput))));

$res = mysqli_query(
    $conn,
    'SELECT ta.id, ta.no_tugas_akhir, ta.judul, ta.tahun, m.nama AS mahasiswa_nama
     FROM tugas_akhir ta
     LEFT JOIN mahasiswa m ON m.id = ta.mahasiswa_id
     ORDER BY ta.id DESC
     LIMIT 300'
);

$matches = [];
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $judulDb = (string) $row['judul'];
        $normDb  = normalizeTitle($judulDb);
        $tokensDb = array_values(array_unique(array_filter(explode(' ', $normDb))));

        similar_text(
            $normInput !== '' ? $normInput : mb_strtolower($judulInput, 'UTF-8'),
            $normDb !== '' ? $normDb : mb_strtolower($judulDb, 'UTF-8'),
            $pct
        );

        $overlap = 0;
        if (!empty($tokensInput) && !empty($tokensDb)) {
            $inter = array_intersect($tokensInput, $tokensDb);
            $overlap = (count($inter) / max(count($tokensInput), 1)) * 100;
        }

        $score = round(($pct * 0.55) + ($overlap * 0.45), 1);
        if ($score >= 35) {
            $matches[] = [
                'id'             => (int) $row['id'],
                'no_tugas_akhir' => (string) $row['no_tugas_akhir'],
                'judul'          => $judulDb,
                'tahun'          => (int) $row['tahun'],
                'mahasiswa'      => (string) ($row['mahasiswa_nama'] ?? '-'),
                'score'          => $score,
                'alasan'         => $score >= 70
                    ? 'Sangat mirip dengan judul yang sudah terdaftar.'
                    : 'Ada irisan topik/kata kunci dengan tugas akhir sebelumnya.',
            ];
        }
    }
}

usort($matches, static fn($a, $b) => $b['score'] <=> $a['score']);
$matches = array_slice($matches, 0, 5);

if (empty($matches)) {
    $summary = 'Aman — belum ditemukan judul yang mirip di tabel tugas_akhir.';
} elseif ($matches[0]['score'] >= 70) {
    $summary = 'Peringatan — ditemukan judul dengan kemiripan tinggi (' . $matches[0]['score'] . '%).';
} else {
    $summary = 'Catatan — ada beberapa judul terkait di database; pastikan pembeda/metodenya jelas.';
}

echo json_encode([
    'ok'      => true,
    'summary' => $summary,
    'matches' => $matches,
]);