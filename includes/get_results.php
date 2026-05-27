<?php
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

$pdo = getPDO();
$country = isset($_GET['country']) && preg_match('/^[A-Z]{2}$/i', $_GET['country']) ? strtoupper($_GET['country']) : null;

if ($country) {
    $stmt = $pdo->prepare('SELECT id, min_point, max_point, title, description, hashtag, image_file, country_code FROM results WHERE country_code = ? OR country_code = ? ORDER BY country_code = ? DESC, id');
    $stmt->execute([$country, 'GLOBAL', $country]);
} else {
    $stmt = $pdo->query('SELECT id, min_point, max_point, title, description, hashtag, image_file, country_code FROM results ORDER BY id');
}
$results = $stmt->fetchAll();

echo json_encode($results);
?>
