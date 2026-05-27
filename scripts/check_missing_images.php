<?php
// scripts/check_missing_images.php
// Usage: run from site root (CLI) or via browser (with care).
// It lists `results` rows whose `image_file` is missing in uploads/.

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$pdo = getPDO();
$stmt = $pdo->query('SELECT id, image_file, title FROM results ORDER BY id DESC');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: text/plain; charset=utf-8');

$missing = 0;
foreach ($rows as $r) {
    $id = $r['id'];
    $file = $r['image_file'];
    $path = __DIR__ . '/../uploads/' . $file;
    if (empty($file) || !file_exists($path)) {
        $missing++;
        echo "MISSING: id={$id} file={$file}\n";
        // try to suggest candidates by filename base
        $base = pathinfo($file, PATHINFO_FILENAME);
        if ($base) {
            $cands = glob(__DIR__ . '/../uploads/*' . $base . '*');
            if (!empty($cands)) {
                echo "  Candidates:\n";
                foreach ($cands as $c) {
                    echo "    - " . basename($c) . "\n";
                }
            } else {
                // show latest share_* files as potential candidates
                $latest = glob(__DIR__ . '/../uploads/share_*.jpg');
                if (!empty($latest)) {
                    $latest = array_slice($latest, -5);
                    echo "  Recent uploads:\n";
                    foreach ($latest as $c) echo "    - " . basename($c) . "\n";
                }
            }
        }
    }
}

if ($missing === 0) {
    echo "OK: No missing image_file entries found.\n";
} else {
    echo "\nFound {$missing} missing image_file entries.\n";
    echo "To update a specific id with a known filename run (phpMyAdmin or SQL):\n";
    echo "  UPDATE results SET image_file='share_xxx.jpg' WHERE id=3027;\n";
}

?>