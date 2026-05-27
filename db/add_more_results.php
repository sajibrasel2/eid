<?php
// add_more_results.php – inserts an additional 500 result records into the `results` table.
// Usage: php add_more_results.php (run from project root or any directory with access to the config and DB connection).

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$pdo = getPDO();

// Determine current max id to continue sequence
$stmt = $pdo->query('SELECT MAX(id) AS max_id FROM results');
$maxId = (int)($stmt->fetch(PDO::FETCH_ASSOC)['max_id'] ?? 0);

// Determine next point range based on existing max point values
$stmt = $pdo->query('SELECT MAX(max_point) AS max_point FROM results');
$lastMaxPoint = (int)($stmt->fetch(PDO::FETCH_ASSOC)['max_point'] ?? 0);
$minP = $lastMaxPoint + 1;
$maxP = $minP + 3; // keep same width (4 points per bucket)

$start = $maxId + 1;
$end   = $maxId + 500;

$pdo->beginTransaction();
try {
    $insert = $pdo->prepare('INSERT INTO results (min_point, max_point, title, description, hashtag, image_file, country_code) VALUES (?, ?, ?, ?, ?, ?, ?)');
    for ($i = $start; $i <= $end; $i++) {
        $title = "Result #{$i} – হাসি ও মজা";
        $description = "আপনি এই রেজাল্টটি পেয়েছেন কারণ আপনার পয়েন্ট {$minP}-{$maxP}. আপনার হাসি অন্যদের তুলনায় আলাদা!";
        $hashtag = "#Result{$i}";
        $imageFile = "result_{$i}.jpg";
        $insert->execute([$minP, $maxP, $title, $description, $hashtag, $imageFile, 'GLOBAL']);
        // advance point range for next set
        $minP += 4;
        $maxP += 4;
    }
    $pdo->commit();
    echo "Inserted " . ($end - $start + 1) . " new results (IDs {$start}-{$end}).\n";
} catch (Exception $e) {
    $pdo->rollBack();
    echo "Failed to insert additional results: " . $e->getMessage() . "\n";
    exit(1);
}
?>
