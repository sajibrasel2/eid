<?php
/**
 * index.php - Viral Facebook Personality Quiz (Main Entry)
 * 
 * এই ফাইলটি সবকিছু কন্ট্রোল করে:
 * 1. জিও-টার্গেটিং (দেশ ডিটেক্ট)
 * 2. কন্টেন্ট রাউটিং (প্রাসঙ্গিক JSON লোড)
 * 3. HTML লেআউট রেন্ডার
 * 4. Facebook JS SDK ইনিশিয়ালাইজ
 * 5. JavaScript কুইজ ডাটা পাস
 * 
 * ডেভেলপমেন্ট: লোকালহোস্ট (XAMPP)
 */

// প্রয়োজনীয় PHP ফাইল ইনক্লুড
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/geo.php';
require_once __DIR__ . '/../includes/db.php';

$requestedCountry = isset($_GET['country']) && preg_match('/^[A-Z]{2}$/i', $_GET['country']) ? strtoupper(trim($_GET['country'])) : null;

// দেশ ডিটেক্ট করুন এবং প্রাসঙ্গিক কুইজ ডাটা লোড করুন
$country = detectCountry();

// যদি ইউজার কোনো দেশ পরামিতি না দিয়ে এসেছে, তাহলে অটোমেটিক্যালি রিডিরেক্ট করুন
if ($requestedCountry === null && !empty($country)) {
    $redirectUrl = rtrim(SITE_URL, '/') . '/index.php?country=' . $country;
    header('Location: ' . $redirectUrl);
    exit;
}

$quizData = loadQuizData($country);

// ডাটাবেসে যদি দেশের বা গ্লোবাল রেজাল্ট থাকে, সেগুলোকে JSON রেজাল্টের উপর优先 ব্যবহার করুন
try {
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT min_point, max_point, title, description, hashtag, image_file FROM results WHERE country_code = ? ORDER BY id');
    $stmt->execute([$country]);
    $dbResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($dbResults)) {
        $quizData['results'] = array_map(function ($row) {
            return [
                'min' => (int)$row['min_point'], 
                'max' => (int)$row['max_point'], 
                'title' => $row['title'], 
                'description' => $row['description'], 
                'hashtag' => $row['hashtag'], 
                'image_file' => $row['image_file']
            ];
        }, $dbResults);
    }
} catch (Exception $e) {
    // ডাটাবেস অ্যাক্সেসে কোনো সমস্যা হলে JSON ফাইল ব্যবহার করেই চলবে
}

// JavaScript-এর জন্য কনফিগারেশন অ্যারে
$jsConfig = [
    'canvasWidth'    => CANVAS_WIDTH,
    'canvasHeight'   => CANVAS_HEIGHT,
    'profileX'       => PROFILE_X,
    'profileY'       => PROFILE_Y,
    'profileRadius'  => PROFILE_RADIUS,
    'nameX'          => NAME_X,
    'nameY'          => NAME_Y,
    'resultTitleX'   => RESULT_TITLE_X,
    'resultTitleY'   => RESULT_TITLE_Y,
    'resultDescX'    => RESULT_DESC_X,
    'resultDescY'    => RESULT_DESC_Y,
    'siteUrl'        => SITE_URL,
    'country'        => $country,
    'lang'           => $quizData['lang'] ?? 'en',
    'templateImage'  => 'assets/images/template.jpg',
];
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($quizData['lang'] ?? 'en'); ?>">
<head>
    <!-- ===== মেটা ট্যাগস ===== -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="description" content="<?php echo htmlspecialchars($quizData['quiz_title'] ?? 'Eid Personality Quiz'); ?>">

    <!-- ===== Facebook ওপেন গ্রাফ ===== -->
    <meta property="og:title" content="<?php echo htmlspecialchars($quizData['quiz_title'] ?? 'Personality Quiz'); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($quizData['subtitle'] ?? ''); ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo SITE_URL; ?>">
    <meta property="og:image" content="<?php echo SITE_URL; ?>/assets/images/template.jpg">
    <meta property="og:image:width" content="600">
    <meta property="og:image:height" content="600">

    <!-- ===== CSS ===== -->
    <link rel="stylesheet" href="assets/css/style.css">

    <title><?php echo htmlspecialchars($quizData['quiz_title'] ?? 'Personality Quiz'); ?></title>

        <!-- Facebook Pixel removed (not required when no FB App) -->

        <?php if(defined('GA_MEASUREMENT_ID') && GA_MEASUREMENT_ID): ?>
        <!-- Google Analytics (GA4) -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo GA_MEASUREMENT_ID; ?>"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);} gtag('js', new Date());
            gtag('config', '<?php echo GA_MEASUREMENT_ID; ?>');
        </script>
        <?php endif; ?>

    <!-- ============================================= -->
    <!-- 【মনিটাইজেশন】 Monetag Multitag (all-in-one)   -->
    <!-- নিজেই popunder, banner, push অপটিমাইজ করে     -->
    <!-- ============================================= -->
    <?php if ($_SERVER['HTTP_HOST'] !== 'localhost' && $_SERVER['HTTP_HOST'] !== '127.0.0.1'): ?>
    <script src="https://quge5.com/88/tag.min.js" data-zone="243077" async data-cfasync="false"></script>

    <!-- ============================================= -->
    <!-- 【মনিটাইজেশন】 Banner 728×90 (techndclick)      -->
    <!-- ============================================= -->
    <script>
    (function() {
        var at = document.createElement('script');
        at.text = 'atOptions = {"key":"ce02fc8561f342f8b66daf437a8b5d5c","format":"iframe","height":90,"width":728,"params":{}};';
        document.currentScript.parentNode.insertBefore(at, document.currentScript);
        var s = document.createElement('script');
        s.src = 'https://www.highperformanceformat.com/ce02fc8561f342f8b66daf437a8b5d5c/invoke.js';
        s.async = true;
        document.currentScript.parentNode.insertBefore(s, document.currentScript);
    })();
    </script>
    <?php endif; ?>
</head>
<body>

    <!-- ============================================= -->
    <!-- MAIN APP CONTAINER                           -->
    <!-- ============================================= -->
    <div class="container">

        <div class="card">

            <!-- ===== START SCREEN ===== -->
            <div id="startScreen" class="screen active">
                <div class="hero">
                    <span class="hero-icon">🕌</span>
                    <h1><?php echo htmlspecialchars($quizData['quiz_title'] ?? 'Eid Quiz'); ?></h1>
                    <p><?php echo htmlspecialchars($quizData['subtitle'] ?? ''); ?></p>
                </div>
                <button id="startBtn" class="btn btn-primary pulse" style="margin-top:8px;">
                    <?php echo htmlspecialchars($quizData['cta_start'] ?? 'Start Quiz'); ?>
                </button>
            </div>

            <!-- ===== QUIZ SCREEN ===== -->
            <div id="quizScreen" class="screen">
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill"></div>
                </div>
                <div id="questionContainer"></div>
            </div>

            <!-- ===== LOGIN SCREEN (Facebook optional) ===== -->
            <div id="loginScreen" class="screen">
                <div class="login-screen active" style="text-align:center;">
                    <div class="emoji-big" style="font-size:48px;">✍️</div>
                    <h2 style="font-size:18px;margin-bottom:8px;">
                        <?php echo htmlspecialchars($quizData['login_title'] ?? ($quizData['lang'] === 'bn' ? 'তোমার নামটা দাও' : 'Enter your name')); ?>
                    </h2>
                    <p style="font-size:14px;color:var(--text-light);margin-bottom:16px;">
                        <?php echo htmlspecialchars($quizData['login_subtitle'] ?? ($quizData['lang'] === 'bn' ? 'রেজাল্ট কাস্টমাইজ করতে তোমার নাম লিখো' : 'Enter your name to personalize your result')); ?>
                    </p>
                    <input type="text" id="userNameInput" placeholder="<?php echo htmlspecialchars($quizData['login_placeholder'] ?? ($quizData['lang'] === 'bn' ? 'তোমার নাম লিখো...' : 'Enter your name...')); ?>"
                           style="width:100%;padding:14px 16px;border:2px solid var(--border);border-radius:12px;font-size:16px;text-align:center;margin-bottom:12px;">
                    <button id="submitNameBtn" class="btn btn-primary" style="margin-bottom:10px;">
                        <?php echo htmlspecialchars($quizData['cta_name_submit'] ?? ($quizData['lang'] === 'bn' ? 'রেজাল্ট দেখি! 🚀' : 'Show my result! 🚀')); ?>
                    </button>
    <!-- Facebook login UI removed – not required -->
                </div>
            </div>

            <!-- ===== LOADING SCREEN ===== -->
            <div id="loadingScreen" class="screen">
                <div class="loading-screen active">
                    <div class="spinner"></div>
                    <p><?php echo htmlspecialchars($quizData['loading_text'] ?? 'Generating your result...'); ?></p>
                </div>
            </div>

            <!-- ===== RESULT SCREEN ===== -->
            <div id="resultScreen" class="screen">
                <div class="result-screen active">
                    <div class="canvas-wrapper">
                        <canvas id="resultCanvas" width="600" height="600"></canvas>
                    </div>

                    <!-- ইউজার ও রেজাল্ট তথ্য (Canvas-এর নিচে দেখানোর জন্য) -->
                    <div style="margin-bottom:16px;">
                        <h2 id="resultTitle" style="font-size:20px;margin-bottom:4px;"></h2>
                        <p id="resultDesc" style="font-size:14px;color:var(--text-light);"></p>
                        <p id="userDisplayName" style="font-size:13px;color:var(--text-light);margin-top:8px;"></p>
                            <p id="shareProof" style="font-size:14px;color:#333;margin-top:8px;display:flex;align-items:center;gap:10px;">
                                <span id="shareCounter" style="font-weight:700;color:#1976d2;">0</span>
                                <span style="color:#666;">
                                <?php echo htmlspecialchars($quizData['share_proof_text'] ?? ($quizData['lang'] === 'bn' ? 'জন শেয়ার করেছে' : 'people have shared')); ?>
                            </span>
                            </p>
                    </div>

                    <div class="result-actions">
                        <!-- শেয়ার বাটন (SmartLink + FB Share একসাথে) -->
                        <button id="shareResultBtn" class="btn btn-primary">
                            <?php echo htmlspecialchars($quizData['cta_share'] ?? 'Share on Facebook'); ?>
                        </button>

                        <!-- ডাউনলোড বাটন -->
                        <button id="downloadBtn" class="btn btn-outline">
                            <?php echo htmlspecialchars($quizData['cta_download'] ?? 'Download Image'); ?>
                        </button>

                        <!-- SmartLink বাটন (টেকন্ডক্লিক) -->
                        <a id="smartLinkBtn" href="https://www.effectivecpmnetwork.com/vwdu1fijw?key=748ec35ab784442a916fe4cd53191b85" target="_blank" rel="noopener" class="btn btn-outline" style="border-color:#ff9800;color:#ff9800;">
                            <?php echo htmlspecialchars($quizData['cta_sponsor'] ?? ($quizData['lang'] === 'bn' ? '🎁 স্পন্সর অফার' : '🎁 Sponsor Offer')); ?>
                        </a>

                        <!-- আবার খেলুন -->
                        <button id="retakeBtn" class="btn btn-outline" style="border-color:var(--border);color:var(--text-light);">
                            <?php echo htmlspecialchars($quizData['cta_retake'] ?? 'Play Again'); ?>
                        </button>
                    </div>
                </div>
            </div>

        </div><!-- /.card -->

        <!-- ফুটার / Meta Note -->
        <div class="meta-note">
            <?php echo htmlspecialchars($quizData['quiz_title'] ?? 'Personality Quiz'); ?>
            &middot; <?php echo htmlspecialchars($quizData['detected_label'] ?? ($quizData['lang'] === 'bn' ? 'নির্ধারিত দেশ' : 'Detected')); ?>: <?php echo htmlspecialchars($country); ?>
        </div>

    </div><!-- /.container -->


    <!-- ============================================= -->
    <!-- JAVASCRIPT: কনফিগারেশন ও কুইজ ডাটা এম্বেড  -->
    <!-- ============================================= -->

    <script>
        // PHP থেকে JavaScript-এ কনফিগারেশন পাস
        window.QUIZ_CONFIG = <?php echo json_encode($jsConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

        // PHP থেকে JavaScript-এ কুইজ ডাটা পাস
        window.QUIZ_DATA = <?php echo json_encode($quizData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    </script>


    <!-- Facebook SDK removed (not required) -->


    <!-- ============================================= -->
    <!-- MAIN APPLICATION JAVASCRIPT                   -->
    <!-- ============================================= -->
    <script src="assets/js/generate.js?v=<?php echo file_exists(__DIR__ . '/assets/js/generate.js') ? filemtime(__DIR__ . '/assets/js/generate.js') : time(); ?>" defer></script>


    <!-- ============================================= -->
    <!-- 【মনিটাইজেশন】 Social Bar (techndclick)          -->
    <!-- ============================================= -->
    <?php if ($_SERVER['HTTP_HOST'] !== 'localhost' && $_SERVER['HTTP_HOST'] !== '127.0.0.1'): ?>
    <script src="https://pl21870303.effectivecpmnetwork.com/72/c9/dd/72c9ddc173e93ad50cc86390ac4d0e3a.js" async></script>
    <?php endif; ?>

</body>
</html>
