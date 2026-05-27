<?php
/**
 * ইমেজ প্রক্সি স্ক্রিপ্ট
 * 
 * Facebook থেকে প্রোফাইল পিকচার ফেচ করে CORS হেডার সহ সার্ভ করে।
 * কারণ graph.facebook.com থেকে সরাসরি Canvas-এ ইমেজ লোড করলে
 * CORS এরর হয় (tainted canvas)।
 * 
 * ইউজেজ: <img src="proxy.php?url=ENCODED_URL" />
 */

// শুধুমাত্র GET রিকোয়েস্ট অ্যালাউ করুন
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit;
}

// URL প্যারামিটার চেক করুন
if (!isset($_GET['url']) || empty($_GET['url'])) {
    http_response_code(400);
    exit('No URL provided');
}

$url = urldecode($_GET['url']);

// শুধুমাত্র Facebook এর URL অনুমোদিত (সিকিউরিটি)
$allowedDomains = [
    'graph.facebook.com',
    'graph-video.facebook.com',
    'platform-lookaside.fbsbx.com',
    'scontent.xx.fbcdn.net',
    'scontent.f',
    'lookaside.fbsbx.com'
];

$isAllowed = false;
$parsed = parse_url($url);
$host = $parsed['host'] ?? '';

foreach ($allowedDomains as $domain) {
    if (strpos($host, $domain) !== false) {
        $isAllowed = true;
        break;
    }
}

if (!$isAllowed) {
    http_response_code(403);
    exit('Domain not allowed');
}

// URL থেকে ইমেজ ফেচ করুন
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
    CURLOPT_SSL_VERIFYPEER => true,
]);

$imageData = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

if ($httpCode !== 200 || $imageData === false) {
    http_response_code(502);
    exit('Failed to fetch image');
}

// CORS হেডার সেট করুন (Canvas-এর জন্য অত্যাবশ্যক)
header('Access-Control-Allow-Origin: *');
header('Content-Type: ' . ($contentType ?: 'image/jpeg'));
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . strlen($imageData));

echo $imageData;
