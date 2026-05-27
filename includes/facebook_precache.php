<?php
/**
 * facebook_precache.php
 * 
 * ফেসবুকের ক্রলারকে প্রি-ক্যাশ করার জন্য স্ক্রিপ্ট।
 * রেজাল্ট সেভ হওয়ার পরে, শেয়ার পেজের OG ট্যাগ স্বয়ংক্রিয়ভাবে ক্যাশ করে।
 * 
 * এটি ব্যাকগ্রাউন্ডে কল হওয়া উচিত (যাতে মেইন রিকোয়েস্ট ব্লক না হয়)।
 */

header('Content-Type: application/json');

require_once __DIR__ . '/config.php';

/**
 * Facebook Graph API ব্যবহার করে URL স্ক্র্যাপ করান।
 * 
 * @param string $url স্ক্র্যাপ করার URL
 * @param string $accessToken Facebook App Access Token (অ্যাপ্লিকেশন টোকেন)
 * @return array ['success' => bool, 'message' => string]
 */
function facebookPrecacheUrl($url, $accessToken) {
    if (empty($url) || empty($accessToken)) {
        return [
            'success' => false,
            'message' => 'Invalid URL or access token'
        ];
    }

    // Facebook Graph API endpoint যা OG ট্যাগ রিস্ক্র্যাপ করে
    $fbGraphUrl = 'https://graph.facebook.com/';
    
    // API এ পাঠানো ডেটা
    $postData = http_build_query([
        'id' => $url,
        'scrape' => 'true',  // Force scrape করতে বলুন
        'access_token' => $accessToken,
    ]);

    // cURL ব্যবহার করে API কল করুন
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $fbGraphUrl,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postData,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,  // ১০ সেকেন্ড টাইমআউট
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; Facebook Precache)',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        error_log('Facebook Precache cURL Error: ' . $curlError);
        return [
            'success' => false,
            'message' => 'cURL error: ' . $curlError
        ];
    }

    if ($httpCode !== 200) {
        error_log('Facebook Precache HTTP Error: ' . $httpCode . ' - ' . $response);
        return [
            'success' => false,
            'message' => 'HTTP ' . $httpCode,
            'response' => $response
        ];
    }

    return [
        'success' => true,
        'message' => 'Precache request sent to Facebook',
        'http_code' => $httpCode
    ];
}

/**
 * ফেসবুক App Access Token পান।
 * 
 * দুই ধরনের টোকেন আছে:
 * 1. User Access Token - ইউজার লগইন করে পায়
 * 2. App Access Token - ডাইরেক্ট API কল করতে দরকার (এটি ব্যবহার করা ভালো)
 * 
 * Format: {APP_ID}|{APP_SECRET}
 * 
 * @return string|null
 */
function getFacebookAppAccessToken() {
    $appId = FB_APP_ID;
    $appSecret = FB_APP_SECRET;
    
    if (empty($appId) || empty($appSecret) || $appSecret === 'YOUR_FACEBOOK_APP_SECRET_HERE') {
        error_log('Facebook App Secret not configured in config.php');
        return null;
    }

    // App Access Token হল সরলভাবে APP_ID|APP_SECRET
    // এটি server-side কল থেকে সরাসরি ব্যবহার করা যায়
    return $appId . '|' . $appSecret;
}

/**
 * রেজাল্ট ID দেওয়া হলে, সেই রেজাল্টের শেয়ার পেজ প্রি-ক্যাশ করুন।
 * 
 * @param int $resultId
 * @return array ['success' => bool, 'message' => string]
 */
function precacheResultById($resultId) {
    if (!is_numeric($resultId) || $resultId <= 0) {
        return [
            'success' => false,
            'message' => 'Invalid result ID'
        ];
    }

    // শেয়ার পেজের URL তৈরি করুন
    $siteUrl = rtrim(SITE_URL, '/');
    $shareUrl = $siteUrl . '/app/share.php?res=' . intval($resultId);

    // Facebook App Access Token পান
    $accessToken = getFacebookAppAccessToken();
    if (empty($accessToken)) {
        return [
            'success' => false,
            'message' => 'Facebook App credentials not configured'
        ];
    }

    // Facebook-কে স্ক্র্যাপ করতে বলুন
    $result = facebookPrecacheUrl($shareUrl, $accessToken);
    
    // লগিং
    if ($result['success']) {
        error_log('✅ Facebook Precache Success for Result ID: ' . $resultId . ' - URL: ' . $shareUrl);
    } else {
        error_log('❌ Facebook Precache Failed for Result ID: ' . $resultId . ' - Error: ' . $result['message']);
    }

    return $result;
}

// ---------- API এন্ডপয়েন্ট হিসাবে ব্যবহৃত হওয়ার জন্য ----------

// শুধু POST/GET রিকোয়েস্ট গ্রহণ করুন
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = $_GET;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = $_POST;
    // JSON বডি সাপোর্ট করুন
    $raw = file_get_contents('php://input');
    if (empty($input) && $raw) {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $input = array_merge($input, $json);
        }
    }
}

$resultId = isset($input['result_id']) ? intval($input['result_id']) : null;
$url = isset($input['url']) ? trim($input['url']) : null;

if ($resultId && $resultId > 0) {
    // রেজাল্ট ID দিয়ে প্রি-ক্যাশ করুন
    $response = precacheResultById($resultId);
    http_response_code($response['success'] ? 200 : 400);
    echo json_encode($response);
} elseif ($url) {
    // সরাসরি URL দিয়ে প্রি-ক্যাশ করুন
    $accessToken = getFacebookAppAccessToken();
    if (empty($accessToken)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Facebook App credentials not configured'
        ]);
    } else {
        $response = facebookPrecacheUrl($url, $accessToken);
        http_response_code($response['success'] ? 200 : 400);
        echo json_encode($response);
    }
} else {
    http_response_code(400);
    echo json_encode([
        'error' => 'result_id or url parameter required'
    ]);
}

exit;
