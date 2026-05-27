<?php
// share_record.php
// API to record share events and return aggregated counts

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

header('Content-Type: application/json');

// allow both POST (record) and GET (read counts)
$method = $_SERVER['REQUEST_METHOD'];
$pdo = getPDO();

if ($method === 'GET') {
    $resId = isset($_GET['res_id']) ? trim($_GET['res_id']) : '';
    if ($resId === '') { echo json_encode(['error' => 'res_id required']); exit; }
    $stmt = $pdo->prepare('SELECT total_shares, unique_shares FROM share_counts WHERE res_id = ?');
    $stmt->execute([$resId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) $row = ['total_shares' => 0, 'unique_shares' => 0];
    echo json_encode($row);
    exit;
}

if ($method === 'POST') {
    // accept form-encoded or JSON
    $resId = isset($_POST['res_id']) ? trim($_POST['res_id']) : '';
    if ($resId === '') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!empty($input['res_id'])) $resId = trim($input['res_id']);
    }
    if ($resId === '') { echo json_encode(['error' => 'res_id required']); exit; }

    // visitor identifier: prefer cookie, else session id
    if (!empty($_COOKIE['share_uid'])) {
        $visitor = $_COOKIE['share_uid'];
    } else {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $visitor = session_id() ?: bin2hex(random_bytes(12));
        setcookie('share_uid', $visitor, time() + (86400 * 365), '/', '', false, true);
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

    // dedupe window: 30 days for unique count
    $dedupeWindow = '30 DAY';

    try {
        $pdo->beginTransaction();

        // ensure share_counts row exists
        $stmt = $pdo->prepare('INSERT IGNORE INTO share_counts (res_id, total_shares, unique_shares) VALUES (?, 0, 0)');
        $stmt->execute([$resId]);

        // check if visitor already has a recent unique share for this res
        $check = $pdo->prepare("SELECT COUNT(*) FROM share_events WHERE res_id = ? AND visitor_id = ? AND created_at >= (NOW() - INTERVAL $dedupeWindow)");
        $check->execute([$resId, $visitor]);
        $already = (int)$check->fetchColumn();

        // insert event log
        $ins = $pdo->prepare('INSERT INTO share_events (res_id, visitor_id, ip, ua) VALUES (?, ?, ?, ?)');
        $ins->execute([$resId, $visitor, $ip, $ua]);

        if ($already === 0) {
            // new unique share
            $upd = $pdo->prepare('UPDATE share_counts SET total_shares = total_shares + 1, unique_shares = unique_shares + 1 WHERE res_id = ?');
            $upd->execute([$resId]);
        } else {
            // repeat share from same visitor within window — count as hit only
            $upd = $pdo->prepare('UPDATE share_counts SET total_shares = total_shares + 1 WHERE res_id = ?');
            $upd->execute([$resId]);
        }

        $pdo->commit();

        // return current counts
        $stmt = $pdo->prepare('SELECT total_shares, unique_shares FROM share_counts WHERE res_id = ?');
        $stmt->execute([$resId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($row ?: ['total_shares' => 0, 'unique_shares' => 0]);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
