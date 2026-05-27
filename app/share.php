<?php
/**
 * share.php
 * ডাইনামিক ওপেন গ্রাফ (Open Graph) পেজ।
 * ব্যবহারকারী রেজাল্ট ইমেজ ও মেটা শেয়ার করে।
 */

// Set error reporting to avoid showing errors
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/../includes/config.php';

// Try to load DB, but don't fail if it's unavailable (for Facebook crawler)
$dbAvailable = false;
try {
    require_once __DIR__ . '/../includes/db.php';
    $dbAvailable = true;
} catch (Exception $e) {
    error_log('DB load error in share.php: ' . $e->getMessage());
}

// ---------- ভাষা সনাক্তকরণ ----------
function getUserLang(): string {
    $header = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    $langs = explode(',', $header);
    foreach ($langs as $lang) {
        $code = substr(trim($lang), 0, 2);
        if (preg_match('/^[a-z]{2}$/i', $code)) {
            return strtolower($code);
        }
    }
    return 'bn'; // ডিফল্ট বাংলা
}

$userLang = getUserLang();

$resId = isset($_GET['res']) ? intval($_GET['res']) : null;
$img = '';
$debugMode = isset($_GET['debug']) && in_array(strtolower($_GET['debug']), ['1', 'true', 'yes'], true);
$debugInfo = [];
$title = SITE_NAME;
$description = ($userLang === 'bn')
    ? "আমার ঈদুল আযহার পার্সোনালিটি টেস্টের রেজাল্ট দেখুন! আপনিও খেলুন!"
    : "Check out my Eid-ul-Adha personality result! Play too!";

// Try to fetch result from database if available
if ($resId !== null && $dbAvailable) {
    try {
        $pdo = getPDO();
        $debugInfo['db_connected'] = true;
        if ($pdo) {
            $stmt = $pdo->prepare('SELECT title, description, image_file, hashtag FROM results WHERE id = ?');
            if ($stmt) {
                $stmt->execute([$resId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $debugInfo['query_executed'] = true;
                $debugInfo['row_found'] = (bool) $row;
                if ($row) {
                    $title = $row['title'];
                    $description = $row['description'];
                    $imgFile = $row['image_file'];
                    $hashtag = $row['hashtag'];
                    $debugInfo['image_file'] = $imgFile;
                    if (!empty($imgFile)) {
                        $debugInfo['file_exists'] = file_exists(__DIR__ . '/../uploads/' . $imgFile);
                    }
                    if (!empty($imgFile) && file_exists(__DIR__ . '/../uploads/' . $imgFile)) {
                        $img = $imgFile;
                    }
                }
            }
        }
    } catch (Exception $e) {
        $debugInfo['db_error'] = $e->getMessage();
        error_log('DB query error in share.php: ' . $e->getMessage());
    }
}
?>
<?php
// Fallback to img param if no result or img not found
if (empty($img) && isset($_GET['img'])) {
    $img = basename($_GET['img']);
    // Check if file actually exists
    $debugInfo['img_param'] = $img;
    if (!file_exists(__DIR__ . '/../uploads/' . $img)) {
        $debugInfo['img_param_exists'] = false;
        $img = '';
    } else {
        $debugInfo['img_param_exists'] = true;
    }
}

$baseUrl = rtrim(SITE_URL, '/');
$imageUrl = $baseUrl . '/assets/images/template.jpg';

if (!empty($img)) {
    // Prefer og_ prefixed image if generated
    $ogPath = __DIR__ . '/../uploads/og_' . $img;
    $regularPath = __DIR__ . '/../uploads/' . $img;
    
    if (file_exists($ogPath)) {
        // Use OG image (1200x630 optimized for Facebook)
        $imageUrl = $baseUrl . '/uploads/og_' . $img;
    } elseif (file_exists($regularPath)) {
        // Fallback to original uploaded image
        $imageUrl = $baseUrl . '/uploads/' . $img;
    }
    // if neither exists, fall back to default template
}
?>
<?php
// Determine if we should show a list of recent results
$topRows = [];
if ($resId === null && $dbAvailable) {
    // Fetch top 5 recent results (only if DB is available)
    try {
        @$pdo = getPDO();
        if ($pdo) {
            $stmtTop = @$pdo->prepare('SELECT id, image_file, hashtag FROM results ORDER BY id DESC LIMIT 5');
            if ($stmtTop) {
                @$stmtTop->execute();
                $topRows = @$stmtTop->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }
    } catch (Exception $e) {
        // Silently ignore DB errors
        error_log('DB top results error: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($userLang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Open Graph Tags for Facebook -->
    <meta property="og:title" content="<?php echo htmlspecialchars($title); ?>">
    <meta property="fb:app_id" content="1630000961394263">
    <meta property="og:description" content="<?php echo htmlspecialchars($description); ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/share.php?' . ($resId !== null ? 'res=' . $resId : ($img ? 'img=' . htmlspecialchars($img) : ''))); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($imageUrl); ?>">
    <meta property="og:image:secure_url" content="<?php echo htmlspecialchars($imageUrl); ?>">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?php echo htmlspecialchars($title); ?>">
    <!-- Fallback image for Twitter and other social platforms -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($imageUrl); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($description); ?>">
    <title><?php echo htmlspecialchars($title); ?></title>
    <style>
        body {font-family: Arial, sans-serif; margin: 20px;}
        .result-grid {display: flex; flex-wrap: wrap; gap: 15px;}
        .result-item {border: 1px solid #ccc; border-radius: 8px; overflow: hidden; width: 180px; text-align: center;}
        .result-item img {width: 100%; height: auto;}
        .result-item a {display: block; padding: 8px; color: #0066cc; text-decoration: none;}
    </style>
</head>
<body>
<?php if ($resId !== null || !empty($img)): ?>
    <script>
        // ভিজিটর ক্লিক করলে মেইন পেজে পাঠিয়ে দেবে
        window.location.href = "<?php echo SITE_URL; ?>";
    </script>
    <?php if ($debugMode): ?>
        <div style="background:#fff3cd;color:#856404;padding:16px;border:1px solid #ffeeba;border-radius:8px;margin:20px;">
            <h2 style="margin-top:0;">Debug Info</h2>
            <pre style="white-space:pre-wrap;word-break:break-word;">ID: <?php echo htmlspecialchars($resId); ?>
DB available: <?php echo $dbAvailable ? 'yes' : 'no'; ?>
Image file: <?php echo htmlspecialchars($imgFile ?? ''); ?>
Resolved image: <?php echo htmlspecialchars($img); ?>
File exists: <?php echo isset($debugInfo['file_exists']) ? ($debugInfo['file_exists'] ? 'yes' : 'no') : 'unknown'; ?>
OG path exists: <?php echo (!empty($imgFile) && file_exists(__DIR__ . '/../uploads/og_' . $imgFile)) ? 'yes' : 'no'; ?>
Debug info: <?php echo htmlspecialchars(json_encode($debugInfo, JSON_UNESCAPED_UNICODE)); ?>
            </pre>
        </div>
    <?php endif; ?>
    <noscript>
        <p>
            <?php echo htmlspecialchars($userLang === 'bn' ? 'আপনি যদি স্বয়ংক্রিয়ভাবে সামনে না যেতে পারেন, তাহলে এখানে ক্লিক করুন:' : 'If you are not redirected automatically, please click:'); ?>
            <a href="<?php echo SITE_URL; ?>"><?php echo htmlspecialchars($userLang === 'bn' ? 'কুইজে ফিরে যান' : 'Go to the quiz'); ?></a>
        </p>
    </noscript>
<?php else: ?>
    <h2><?php echo htmlspecialchars($userLang === 'bn' ? 'সর্বশেষ ৫টি রেজাল্ট' : 'Latest 5 Results'); ?></h2>
    <div class="result-grid">
    <?php foreach ($topRows as $row): ?>
        <?php
            $thumb = $row['image_file'];
            $thumbUrl = $thumb && file_exists(__DIR__ . '/uploads/' . $thumb) ? (rtrim(SITE_URL, '/') . '/uploads/' . $thumb) : (rtrim(SITE_URL, '/') . '/assets/images/template.jpg');
        ?>
        <div class="result-item">
            <a href="share.php?res=<?php echo $row['id']; ?>">
                <img src="<?php echo $thumbUrl; ?>" alt="<?php echo htmlspecialchars($userLang === 'bn' ? 'রেজাল্ট ' : 'Result ') . $row['id']; ?>">
                <?php if (!empty($row['hashtag'])): ?>
                    <div><?php echo htmlspecialchars($row['hashtag']); ?></div>
                <?php endif; ?>
            </a>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
</body>
</html>
