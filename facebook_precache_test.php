<?php
/**
 * facebook_precache_test.php
 * 
 * আপনার ফেসবুক প্রি-ক্যাশিং সিস্টেম কাজ করছে কিনা চেক করুন।
 * 
 * ব্যবহার: http://আপনার_সাইট.com/facebook_precache_test.php
 */

header('Content-Type: text/html; charset=utf-8');

// ডিরেক্টরি চেক করুন
$basePath = __DIR__;
$includesPath = $basePath . '/eid-quiz/includes';

echo "<!DOCTYPE html><html><head><meta charset='utf-8'><style>";
echo "body { font-family: 'Segoe UI', 'Nirmala UI'; margin: 20px; background: #f5f5f5; }";
echo ".check { margin: 10px 0; padding: 10px; border-left: 4px solid #ddd; }";
echo ".ok { background: #e8f5e9; border-color: #4caf50; }";
echo ".error { background: #ffebee; border-color: #f44336; }";
echo ".warning { background: #fff3e0; border-color: #ff9800; }";
echo "h1 { color: #333; }";
echo ".status { font-weight: bold; }";
echo "code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; }";
echo "</style></head><body>";

echo "<h1>🔍 ফেসবুক প্রি-ক্যাশিং সিস্টেম টেস্ট</h1>";

// ========== চেক 1: ফাইলস এক্সিস্ট করে কিনা ==========
echo "<h2>1️⃣ ফাইলস চেক</h2>";

$filesToCheck = [
    'eid-quiz/includes/facebook_precache.php' => 'নতুন প্রি-ক্যাশিং ফাইল',
    'eid-quiz/includes/save_result.php' => 'মডিফাইড সেভ রেজাল্ট ফাইল',
    'eid-quiz/assets/js/generate.js' => 'মডিফাইড জেনারেট ফাইল',
    'eid-quiz/app/share.php' => 'শেয়ার পেজ',
    'eid-quiz/includes/config.php' => 'কনফিগারেশন ফাইল',
];

$allFilesPresent = true;
foreach ($filesToCheck as $file => $desc) {
    $fullPath = $basePath . '/' . $file;
    $exists = file_exists($fullPath);
    if (!$exists) $allFilesPresent = false;
    
    echo "<div class='check " . ($exists ? 'ok' : 'error') . "'>";
    echo "<span class='status'>" . ($exists ? '✅' : '❌') . "</span> ";
    echo "<code>$file</code> - $desc";
    echo "</div>";
}

// ========== চেক 2: কনফিগারেশন ==========
echo "<h2>2️⃣ কনফিগারেশন চেক</h2>";

$configFile = $basePath . '/eid-quiz/includes/config.php';
if (file_exists($configFile)) {
    $configContent = file_get_contents($configFile);
    
    // FB_APP_ID চেক
    if (preg_match("/define\('FB_APP_ID',\s*'([^']+)'\)/", $configContent, $matches)) {
        $appId = $matches[1];
        $appIdSet = !empty($appId);
        echo "<div class='check " . ($appIdSet ? 'ok' : 'error') . "'>";
        echo "<span class='status'>" . ($appIdSet ? '✅' : '❌') . "</span> ";
        echo "FB_APP_ID: <code>" . substr($appId, 0, 10) . "...</code>";
        echo "</div>";
    }
    
    // FB_APP_SECRET চেক (গুরুত্বপূর্ণ!)
    if (preg_match("/define\('FB_APP_SECRET',\s*'([^']+)'\)/", $configContent, $matches)) {
        $secret = $matches[1];
        $secretSet = !empty($secret) && $secret !== 'YOUR_FACEBOOK_APP_SECRET_HERE';
        
        echo "<div class='check " . ($secretSet ? 'ok' : 'error') . "'>";
        echo "<span class='status'>" . ($secretSet ? '✅' : '❌') . "</span> ";
        
        if ($secretSet) {
            echo "FB_APP_SECRET: <code>" . substr($secret, 0, 15) . "...</code>";
        } else {
            echo "<strong>❌ FB_APP_SECRET এখনও সেট করা হয়নি!</strong>";
            echo "<br><em>config.php এ FB_APP_SECRET আপডেট করুন।</em>";
        }
        echo "</div>";
    }
    
    // SITE_URL চেক
    if (preg_match("/define\('SITE_URL',\s*'([^']+)'\)/", $configContent, $matches)) {
        $siteUrl = $matches[1];
        $siteUrlSet = !empty($siteUrl);
        echo "<div class='check " . ($siteUrlSet ? 'ok' : 'warning') . "'>";
        echo "<span class='status'>" . ($siteUrlSet ? '✅' : '⚠️') . "</span> ";
        echo "SITE_URL: <code>$siteUrl</code>";
        echo "</div>";
    }
} else {
    echo "<div class='check error'><span class='status'>❌</span> config.php খুঁজে পাওয়া যায়নি</div>";
}

// ========== চেক 3: cURL এনাবল ==========
echo "<h2>3️⃣ সার্ভার এক্সটেনশন চেক</h2>";

$curlEnabled = extension_loaded('curl');
echo "<div class='check " . ($curlEnabled ? 'ok' : 'error') . "'>";
echo "<span class='status'>" . ($curlEnabled ? '✅' : '❌') . "</span> ";
echo "cURL এক্সটেনশন: " . ($curlEnabled ? 'এনাবল' : 'ডিসেবল - প্রোভাইডারকে এনাবল করতে বলুন');
echo "</div>";

$phpVersion = phpversion();
echo "<div class='check ok'>";
echo "<span class='status'>ℹ️</span> PHP ভার্সন: <code>$phpVersion</code>";
echo "</div>";

// ========== চেক 4: ফেসবুক প্রি-ক্যাশ ফাংশন টেস্ট ==========
echo "<h2>4️⃣ প্রি-ক্যাশ ফাংশন টেস্ট</h2>";

$precacheFile = $basePath . '/eid-quiz/includes/facebook_precache.php';
if (file_exists($precacheFile)) {
    echo "<div class='check ok'>";
    echo "<span class='status'>✅</span> facebook_precache.php অ্যাক্সেসযোগ্য";
    echo "</div>";
    
    // পড়ুন কন্টেন্ট এবং চেক করুন ফাংশন আছে কিনা
    $content = file_get_contents($precacheFile);
    
    $functionsToCheck = [
        'facebookPrecacheUrl' => 'Facebook Graph API কল',
        'getFacebookAppAccessToken' => 'App Access Token জেনারেশন',
        'precacheResultById' => 'Result ID থেকে প্রি-ক্যাশ',
    ];
    
    foreach ($functionsToCheck as $func => $desc) {
        $exists = strpos($content, 'function ' . $func) !== false;
        echo "<div class='check " . ($exists ? 'ok' : 'error') . "'>";
        echo "<span class='status'>" . ($exists ? '✅' : '❌') . "</span> ";
        echo "<code>$func()</code> - $desc";
        echo "</div>";
    }
}

// ========== চেক 5: save_result.php মডিফিকেশন ==========
echo "<h2>5️⃣ save_result.php মডিফিকেশন চেক</h2>";

$saveResultFile = $basePath . '/eid-quiz/includes/save_result.php';
if (file_exists($saveResultFile)) {
    $content = file_get_contents($saveResultFile);
    
    $hasAsync = strpos($content, 'triggerFacebookPrecacheAsync') !== false;
    $hasPrecache = strpos($content, 'facebook_precache') !== false;
    
    echo "<div class='check " . ($hasAsync ? 'ok' : 'error') . "'>";
    echo "<span class='status'>" . ($hasAsync ? '✅' : '❌') . "</span> ";
    echo "Async প্রি-ক্যাশ ফাংশন যোগ করা হয়েছে";
    echo "</div>";
    
    if ($hasAsync && $hasPrecache) {
        echo "<div class='check ok'>";
        echo "<span class='status'>✅</span> Result সেভ করার পর প্রি-ক্যাশ ট্রিগার করবে";
        echo "</div>";
    }
}

// ========== চেক 6: generate.js মডিফিকেশন ==========
echo "<h2>6️⃣ generate.js মডিফিকেশন চেক</h2>";

$generateFile = $basePath . '/eid-quiz/assets/js/generate.js';
if (file_exists($generateFile)) {
    $content = file_get_contents($generateFile);
    
    $hasClientPrecache = strpos($content, 'triggerFacebookPrecaching') !== false;
    
    echo "<div class='check " . ($hasClientPrecache ? 'ok' : 'error') . "'>";
    echo "<span class='status'>" . ($hasClientPrecache ? '✅' : '❌') . "</span> ";
    echo "ক্লায়েন্ট-সাইড প্রি-ক্যাশ মেথড যোগ করা হয়েছে";
    echo "</div>";
}

// ========== চেক 7: Open Graph ট্যাগস ==========
echo "<h2>7️⃣ Open Graph ট্যাগস চেক</h2>";

$shareFile = $basePath . '/eid-quiz/app/share.php';
if (file_exists($shareFile)) {
    $content = file_get_contents($shareFile);
    
    $ogTags = [
        'og:title' => 'টাইটেল',
        'og:description' => 'ডেসক্রিপশন',
        'og:image' => 'ইমেজ',
        'og:url' => 'URL',
    ];
    
    foreach ($ogTags as $tag => $desc) {
        $exists = strpos($content, $tag) !== false;
        echo "<div class='check " . ($exists ? 'ok' : 'warning') . "'>";
        echo "<span class='status'>" . ($exists ? '✅' : '⚠️') . "</span> ";
        echo "<code>$tag</code> - $desc";
        echo "</div>";
    }
} else {
    echo "<div class='check error'><span class='status'>❌</span> share.php খুঁজে পাওয়া যায়নি</div>";
}

// ========== চেক 8: ডকুমেন্টেশন ==========
echo "<h2>8️⃣ ডকুমেন্টেশন চেক</h2>";

$docs = [
    'eid-quiz/FACEBOOK_PRECACHING_GUIDE.md' => 'সম্পূর্ণ গাইড',
    'eid-quiz/PRECACHING_SETUP_CHECKLIST.md' => 'সেটআপ চেকলিস্ট',
    'eid-quiz/IMPLEMENTATION_COMPLETE.md' => 'ইমপ্লিমেন্টেশন সংক্ষিপ্ত',
];

foreach ($docs as $doc => $desc) {
    $exists = file_exists($basePath . '/' . $doc);
    echo "<div class='check " . ($exists ? 'ok' : 'warning') . "'>";
    echo "<span class='status'>" . ($exists ? '✅' : '⚠️') . "</span> ";
    echo "$desc - <code>" . basename($doc) . "</code>";
    echo "</div>";
}

// ========== চূড়ান্ত ফলাফল ==========
echo "<h2>📊 চূড়ান্ত ফলাফল</h2>";

if ($allFilesPresent && $curlEnabled) {
    $configFile = $basePath . '/eid-quiz/includes/config.php';
    if (file_exists($configFile)) {
        $configContent = file_get_contents($configFile);
        if (preg_match("/define\('FB_APP_SECRET',\s*'([^']+)'\)/", $configContent, $matches)) {
            $secret = $matches[1];
            if (!empty($secret) && $secret !== 'YOUR_FACEBOOK_APP_SECRET_HERE') {
                echo "<div class='check ok' style='font-size: 16px; padding: 15px;'>";
                echo "<span class='status'>🎉</span> <strong>সবকিছু সঠিক দেখাচ্ছে!</strong>";
                echo "<br><em>এখন একটি কুইজ খেলুন এবং Facebook-এ শেয়ার করে পরীক্ষা করুন।</em>";
                echo "</div>";
            } else {
                echo "<div class='check error' style='font-size: 16px; padding: 15px;'>";
                echo "<span class='status'>⚠️</span> <strong>FB_APP_SECRET সেট করা দরকার!</strong>";
                echo "<br><em>config.php এ যান এবং আপনার Facebook App Secret দিয়ে প্রতিস্থাপন করুন।</em>";
                echo "</div>";
            }
        }
    }
} else {
    echo "<div class='check error' style='font-size: 16px; padding: 15px;'>";
    echo "<span class='status'>❌</span> <strong>কিছু সমস্যা আছে:</strong>";
    if (!$allFilesPresent) {
        echo "<br>- কিছু ফাইল খুঁজে পাওয়া যায়নি";
    }
    if (!$curlEnabled) {
        echo "<br>- cURL এনাবল নেই (প্রোভাইডারকে এনাবল করতে বলুন)";
    }
    echo "</div>";
}

// ========== পরবর্তী ধাপ ==========
echo "<h2>📝 পরবর্তী ধাপগুলো</h2>";

echo "<ol>";
echo "<li><strong>config.php আপডেট করুন</strong>: FB_APP_SECRET সেট করুন</li>";
echo "<li><strong>একটি কুইজ খেলুন</strong>: রেজাল্ট তৈরি করুন</li>";
echo "<li><strong>Facebook-এ শেয়ার করুন</strong>: রিচ প্রিভিউ দেখুন</li>";
echo "<li><strong>টেস্ট করুন</strong>: <a href='https://developers.facebook.com/tools/debug/sharing/' target='_blank'>Facebook Sharing Debugger</a> ব্যবহার করুন</li>";
echo "</ol>";

echo "</body></html>";
?>
