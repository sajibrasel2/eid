<?php
/**
 * get_random_result.php
 * Returns a random result row from `results` table for the given country (or GLOBAL fallback).
 * Response: JSON { id, title, description, hashtag, image_file, country_code }
 */
header('Content-Type: application/json');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

$country = isset($_GET['country']) && preg_match('/^[A-Z]{2}$/i', $_GET['country']) ? strtoupper($_GET['country']) : null;
try {
    $pdo = getPDO();
    if ($country) {
        // Prefer country-specific, then fallback to GLOBAL; use ORDER BY RAND() with LIMIT 1
        $stmt = $pdo->prepare("SELECT id, title, description, hashtag, image_file, country_code FROM results WHERE country_code = ? ORDER BY RAND() LIMIT 1");
        $stmt->execute([$country]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $stmt = $pdo->prepare("SELECT id, title, description, hashtag, image_file, country_code FROM results WHERE country_code = 'GLOBAL' ORDER BY RAND() LIMIT 1");
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } else {
        $stmt = $pdo->prepare("SELECT id, title, description, hashtag, image_file, country_code FROM results ORDER BY RAND() LIMIT 1");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'no_result']);
        exit;
    }

    // sanitize output
    $row['title'] = (string) $row['title'];
    $row['description'] = (string) $row['description'];
    $row['hashtag'] = (string) $row['hashtag'];
    $row['image_file'] = (string) $row['image_file'];

    echo json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}
