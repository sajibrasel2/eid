<?php
/**
 * facebook_share_proxy.php
 * 
 * এটি Facebook crawler এর জন্য optimized share page
 * 
 * ব্যবহার: 
 * https://techandclick.site/eid-quiz/facebook_share_proxy.php?img=XXXXX
 * 
 * সরাসরি lightweight HTML দেয় Facebook crawler এর জন্য
 * Database dependency ছাড়াই কাজ করে
 */

// Disable all error display
error_reporting(0);
ini_set('display_errors', 0);

// Get configuration
require_once __DIR__ . '/../includes/config.php';

// Detect if this is a crawler
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isFacebookBot = strpos($userAgent, 'facebookexternalhit') !== false || 
                 strpos($userAgent, 'Facebot') !== false ||
                 strpos($userAgent, 'OG') !== false ||
                 strpos($userAgent, 'curl') !== false;

// Get image parameter
$img = isset($_GET['img']) ? basename($_GET['img']) : '';
$res = isset($_GET['res']) ? intval($_GET['res']) : null;

// Default values
$title = SITE_NAME;
$description = "আমার ঈদুল আযহার পার্সোনালিটি টেস্টের রেজাল্ট দেখুন! আপনিও খেলুন!";
$imageUrl = rtrim(SITE_URL, '/') . '/assets/images/template.jpg';

// Try to load the image if provided
if (!empty($img)) {
    $uploadDir = __DIR__ . '/../uploads/';
    
    // Check for OG version first
    if (file_exists($uploadDir . 'og_' . $img)) {
        $imageUrl = rtrim(SITE_URL, '/') . '/uploads/og_' . $img;
    } elseif (file_exists($uploadDir . $img)) {
        $imageUrl = rtrim(SITE_URL, '/') . '/uploads/' . $img;
    }
}

// If res ID provided, try to get title from file cache or database
if ($res !== null && !empty($img)) {
    // Try to use database if available (non-blocking)
    try {
        @require_once __DIR__ . '/../includes/db.php';
        if (function_exists('getPDO')) {
            $pdo = @getPDO();
            if ($pdo) {
                $stmt = @$pdo->prepare('SELECT title, description FROM results WHERE id = ? LIMIT 1');
                if ($stmt && @$stmt->execute([$res])) {
                    $row = @$stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $title = $row['title'];
                        $description = $row['description'];
                    }
                }
            }
        }
    } catch (Exception $e) {
        // Silently fail - use defaults
    }
}

// For crawlers, send simplified HTML
if ($isFacebookBot || (isset($_GET['crawler']) && $_GET['crawler'] === '1')) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: public, max-age=3600');
    
    // Build current request URL for og:url so crawlers use the proxy URL (with query)
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? '');
    $req = $_SERVER['REQUEST_URI'] ?? '';
    $currentUrl = $scheme . '://' . $host . $req;

    // Send minimal but complete HTML for crawler
        // Output minimal HTML for crawlers with full OG + Twitter tags (no fb:app_id required)
        echo '<!DOCTYPE html>' . "\n" .
            '<html>' . "\n" .
            '<head>' . "\n" .
            '<meta charset="UTF-8">' . "\n" .
            '<meta property="fb:app_id" content="1630000961394263">' . "\n" .
            '<meta property="og:title" content="' . htmlspecialchars($title, ENT_QUOTES) . '">' . "\n" .
            '<meta property="og:description" content="' . htmlspecialchars($description, ENT_QUOTES) . '">' . "\n" .
            '<meta property="og:type" content="website">' . "\n" .
            '<meta property="og:url" content="' . htmlspecialchars($currentUrl, ENT_QUOTES) . '">' . "\n" .
            '<meta property="og:image" content="' . htmlspecialchars($imageUrl, ENT_QUOTES) . '">' . "\n" .
            '<meta property="og:image:secure_url" content="' . htmlspecialchars($imageUrl, ENT_QUOTES) . '">' . "\n" .
            '<meta property="og:image:type" content="image/jpeg">' . "\n" .
            '<meta property="og:image:width" content="1200">' . "\n" .
            '<meta property="og:image:height" content="630">' . "\n" .
            '<meta property="og:image:alt" content="' . htmlspecialchars($title, ENT_QUOTES) . '">' . "\n" .
            '<meta name="twitter:card" content="summary_large_image">' . "\n" .
            '<meta name="twitter:image" content="' . htmlspecialchars($imageUrl, ENT_QUOTES) . '">' . "\n" .
            '<meta name="twitter:description" content="' . htmlspecialchars($description, ENT_QUOTES) . '">' . "\n" .
            '<title>' . htmlspecialchars($title, ENT_QUOTES) . '</title>' . "\n" .
            '</head><body></body></html>' . "\n";
    exit;
}

// For regular visitors, redirect to main page
header('Location: ' . rtrim(SITE_URL, '/'));
exit;
