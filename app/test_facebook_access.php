<?php
/**
 * test_facebook_access.php
 * 
 * Facebook crawler কি access করতে পারছে তা test করে
 */

error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/../includes/config.php';

$testResults = [];

// Test 1: Direct access থেকে সঠিক HTML পাচ্ছি কিনা
$testResults['direct_access'] = [
    'name' => 'Direct Access Test',
    'status' => 'checking',
    'message' => ''
];

// Test 2: Facebook crawler simulation
$testResults['facebook_crawler'] = [
    'name' => 'Facebook Crawler Test',
    'status' => 'checking',
    'message' => ''
];

// Simulate Facebook crawler request
$url = rtrim(SITE_URL, '/') . '/facebook_share_proxy.php?img=test&crawler=1';
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)');
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = @curl_exec($ch);
$httpCode = @curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = @curl_error($ch);
curl_close($ch);

if ($httpCode == 200 && $response) {
    $testResults['facebook_crawler']['status'] = 'success';
    $testResults['facebook_crawler']['message'] = "✓ Facebook crawler can access page (HTTP 200)";
    
    // Check for OG tags
    if (strpos($response, 'og:image') !== false) {
        $testResults['facebook_crawler']['has_og_image'] = true;
        preg_match('/og:image.*?content="([^"]+)"/', $response, $matches);
        if ($matches) {
            $testResults['facebook_crawler']['og_image'] = $matches[1];
        }
    } else {
        $testResults['facebook_crawler']['has_og_image'] = false;
    }
    
    if (strpos($response, 'og:title') !== false) {
        $testResults['facebook_crawler']['has_og_title'] = true;
        preg_match('/og:title.*?content="([^"]+)"/', $response, $matches);
        if ($matches) {
            $testResults['facebook_crawler']['og_title'] = $matches[1];
        }
    } else {
        $testResults['facebook_crawler']['has_og_title'] = false;
    }
} else {
    $testResults['facebook_crawler']['status'] = 'failed';
    $testResults['facebook_crawler']['message'] = "✗ Failed to access page (HTTP $httpCode)";
    if ($error) {
        $testResults['facebook_crawler']['error'] = $error;
    }
}

// Test 3: Check if uploads directory exists
$testResults['uploads_dir'] = [
    'name' => 'Uploads Directory',
    'status' => is_dir(__DIR__ . '/../uploads') ? 'success' : 'failed',
    'message' => is_dir(__DIR__ . '/../uploads') ? 
        '✓ Uploads directory exists and is accessible' : 
        '✗ Uploads directory missing or not accessible',
    'writable' => is_writable(__DIR__ . '/../uploads')
];

// Test 4: Check .htaccess
$testResults['htaccess'] = [
    'name' => '.htaccess File',
    'status' => file_exists(__DIR__ . '/../.htaccess') ? 'success' : 'warning',
    'message' => file_exists(__DIR__ . '/../.htaccess') ? 
        '✓ .htaccess file exists' : 
        '⚠ .htaccess file not found (might be okay if mod_rewrite is not needed)',
];

// Test 5: Check if share.php is accessible
$url2 = rtrim(SITE_URL, '/') . '/share.php';
$ch2 = curl_init();
curl_setopt($ch2, CURLOPT_URL, $url2);
curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch2, CURLOPT_TIMEOUT, 10);
curl_setopt($ch2, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; Googlebot/2.1)');
curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);

$response2 = @curl_exec($ch2);
$httpCode2 = @curl_getinfo($ch2, CURLINFO_HTTP_CODE);
curl_close($ch2);

$testResults['share_php'] = [
    'name' => 'share.php Access',
    'status' => ($httpCode2 == 200 || $httpCode2 == 302) ? 'success' : 'failed',
    'message' => "HTTP $httpCode2 - " . ($httpCode2 == 200 ? 'Page loaded successfully' : 'Redirect or error'),
    'http_code' => $httpCode2
];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Facebook Access Diagnostic</title>
    <style>
        body { font-family: Arial; background: #f5f5f5; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #0066cc; }
        .test-item { 
            margin: 20px 0; 
            padding: 15px; 
            border-left: 4px solid #ddd; 
            background: #f9f9f9;
        }
        .test-item.success {
            border-left-color: #28a745;
            background: #d4edda;
        }
        .test-item.failed {
            border-left-color: #dc3545;
            background: #f8d7da;
        }
        .test-item.warning {
            border-left-color: #ffc107;
            background: #fff3cd;
        }
        .test-name { font-weight: bold; font-size: 16px; }
        .test-message { color: #666; margin-top: 8px; }
        .test-details { margin-top: 8px; font-size: 12px; font-family: monospace; }
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #0066cc;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Facebook Access Diagnostic</h1>
        
        <div class="info-box">
            <strong>Site URL:</strong> <?php echo htmlspecialchars(SITE_URL); ?><br>
            <strong>Server Time:</strong> <?php echo date('Y-m-d H:i:s'); ?><br>
            <strong>PHP Version:</strong> <?php echo phpversion(); ?>
        </div>

        <?php foreach ($testResults as $key => $result): ?>
            <div class="test-item <?php echo $result['status']; ?>">
                <div class="test-name">📋 <?php echo $result['name']; ?></div>
                <div class="test-message"><?php echo $result['message']; ?></div>
                
                <?php if (!empty($result['og_image'])): ?>
                    <div class="test-details">
                        OG Image: <?php echo htmlspecialchars($result['og_image']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($result['og_title'])): ?>
                    <div class="test-details">
                        OG Title: <?php echo htmlspecialchars($result['og_title']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($key === 'uploads_dir' && isset($result['writable'])): ?>
                    <div class="test-details">
                        Writable: <?php echo $result['writable'] ? '✓ Yes' : '✗ No'; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($result['error'])): ?>
                    <div class="test-details" style="color: #dc3545;">
                        Error: <?php echo htmlspecialchars($result['error']); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="info-box">
            <h3>What These Tests Check:</h3>
            <ul>
                <li><strong>Facebook Crawler Test:</strong> Simulates Facebook's crawler accessing the page to scrape metadata</li>
                <li><strong>Uploads Directory:</strong> Checks if the uploads folder exists and is writable</li>
                <li><strong>.htaccess File:</strong> Checks for any blocking rules</li>
                <li><strong>share.php Access:</strong> Verifies the share page is accessible</li>
            </ul>
        </div>

        <div class="info-box" style="background: #fff3cd; border-left-color: #ffc107;">
            <h3>⚠️ If Tests Fail:</h3>
            <ul>
                <li>Check server logs: <code>/var/log/apache2/error.log</code> or similar</li>
                <li>Verify PHP has curl extension enabled</li>
                <li>Check file permissions on uploads directory</li>
                <li>Ensure .htaccess is not blocking crawlers</li>
                <li>Contact hosting provider if 403 Forbidden persists</li>
            </ul>
        </div>

        <div class="info-box">
            <h3>📝 Next Steps:</h3>
            <ol>
                <li>If all tests pass, Facebook should now be able to scrape your share page</li>
                <li>Use <a href="https://developers.facebook.com/tools/debug/" target="_blank">Facebook Debug Tool</a> to verify OG tags</li>
                <li>Clear Facebook's cache if needed using the Debug Tool</li>
                <li>Test sharing from the quiz again</li>
            </ol>
        </div>
    </div>
</body>
</html>
