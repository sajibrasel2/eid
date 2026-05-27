<?php
/**
 * save_result.php
 * Accepts POST with generated image filename and result metadata,
 * inserts into `results` table and returns the new `id`.
 * 
 * 🚀 ফেসবুক প্রি-ক্যাশিং ফিচার:
 * রেজাল্ট সেভ হওয়ার পরে, স্বয়ংক্রিয়ভাবে ফেসবুকের ক্রলারকে
 * OG ট্যাগ ক্যাশ করার জন্য ব্যাকগ্রাউন্ডে রিকোয়েস্ট পাঠায়।
 */

header('Content-Type: application/json');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

/**
 * ব্যাকগ্রাউন্ডে ফেসবুক প্রি-ক্যাশিং ট্রিগার করুন।
 * 
 * এটি মেইন রেসপন্সকে ব্লক করে না। রেজাল্ট সেভ হওয়ার সাথে সাথে,
 * একটি async HTTP রিকোয়েস্ট পাঠায় facebook_precache.php-এ।
 * 
 * @param int $resultId সেভ করা রেজাল্টের DB ID
 * @return void
 */
function triggerFacebookPrecacheAsync($resultId) {
    if (!$resultId || $resultId <= 0) {
        return;
    }

    // ব্যাকগ্রাউন্ডে অ্যাসিংক কল করুন (main response ব্লক না করে)
    try {
        // cURL ব্যবহার করে non-blocking রিকোয়েস্ট পাঠান
        $precacheUrl = rtrim(SITE_URL, '/') . '/includes/facebook_precache.php';
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $precacheUrl,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['result_id' => $resultId]),
            CURLOPT_RETURNTRANSFER => false,  // রেসপন্স প্রয়োজন নেই
            CURLOPT_TIMEOUT_MS => 1000,  // ১ সেকেন্ড টাইমআউট (দ্রুত ফিরিয়ে দেওয়ার জন্য)
            CURLOPT_USERAGENT => 'EID-Quiz-Precache/1.0',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_FRESH_CONNECT => true,
            CURLOPT_FORBID_REUSE => true,
        ]);

        // কল করুন (ব্যর্থ হলে ইগনোর করুন)
        @curl_exec($ch);
        curl_close($ch);
    } catch (Exception $e) {
        // লগিং (optional) - এখানে ফেইল হলেও মেইন ফ্লো ব্লক হয় না
        error_log('Facebook Precache trigger error: ' . $e->getMessage());
    }
}

$input = $_POST;
// Also accept JSON body
$raw = file_get_contents('php://input');
if (empty($input) && $raw) {
    $json = json_decode($raw, true);
    if (is_array($json)) $input = array_merge($input, $json);
}

$filename = isset($input['filename']) ? trim($input['filename']) : '';
$title = isset($input['title']) ? trim($input['title']) : (isset($input['result_title']) ? trim($input['result_title']) : (SITE_NAME . ' Result'));
$description = isset($input['description']) ? trim($input['description']) : (isset($input['result_desc']) ? trim($input['result_desc']) : '');
$hashtag = isset($input['hashtag']) ? trim($input['hashtag']) : '';
$country = isset($input['country']) ? trim($input['country']) : 'GLOBAL';

if ($filename === '') {
    http_response_code(400);
    echo json_encode(['error' => 'filename required']);
    exit;
}

$uploadPath = __DIR__ . '/../uploads/' . $filename;
// Accept a "force" flag to allow saving a DB row even if the file
// is not (yet) present on disk. This is useful when client wants
// to record the result immediately and the upload step may lag.
$force = false;
if (isset($input['force']) && ($input['force'] === true || $input['force'] === '1' || $input['force'] === 'true')) {
    $force = true;
}

if (!file_exists($uploadPath)) {
    // Try OG prefixed
    if (file_exists(__DIR__ . '/../uploads/og_' . $filename)) {
        $filename = 'og_' . $filename;
        $uploadPath = __DIR__ . '/../uploads/' . $filename;
    } else if (!$force) {
        http_response_code(400);
        echo json_encode(['error' => 'file not found']);
        exit;
    }
}

try {
    $pdo = getPDO();
    $stmt = $pdo->prepare('INSERT INTO results (min_point, max_point, title, description, hashtag, image_file, country_code) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([0, 0, $title, $description, $hashtag, $filename, $country]);
    $id = $pdo->lastInsertId();
    
    // 🚀 ব্যাকগ্রাউন্ডে ফেসবুক প্রি-ক্যাশিং শুরু করুন
    // এটি মেইন রেসপন্সকে বিলম্বিত করবে না
    triggerFacebookPrecacheAsync((int)$id);
    
    echo json_encode(['id' => (int)$id, 'filename' => $filename]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}

