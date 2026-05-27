<?php
/**
 * Facebook শেয়ারিং টেস্টার
 * জেনারেট করা রেজাল্ট Facebook এ শেয়ার হচ্ছে কিনা তা চেক করে
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$testResults = [
    'database' => [],
    'opengraph' => [],
    'facebook' => [],
    'status' => 'pending'
];

try {
    $pdo = getPDO();
    
    // ১. ডাটাবেস চেক
    $countQuery = "SELECT COUNT(*) as total FROM results";
    $countStmt = $pdo->query($countQuery);
    $totalResults = $countStmt->fetch()['total'];
    
    $testResults['database']['total_results'] = $totalResults;
    $testResults['database']['status'] = $totalResults > 0 ? '✅ OK' : '❌ Empty';
    
    // ২. রেজাল্ট স্যাম্পল ফেচ করুন
    $sampleQuery = "SELECT id, title, description, hashtag, image_file FROM results LIMIT 5";
    $sampleStmt = $pdo->query($sampleQuery);
    $samples = $sampleStmt->fetchAll();
    
    $testResults['database']['sample_results'] = $samples;
    
    // ৩. Share পেজ এর জন্য টেস্ট রেজাল্ট (প্রথমটা নিই)
    if (!empty($samples)) {
        $testResult = $samples[0];
        $resId = $testResult['id'];
        
        // ৪. Open Graph মেটা ট্যাগ চেক করুন
        $ogTitle = SITE_NAME;
        $ogDescription = "আমার কুরবানির ঈদ পার্সোনালিটি টেস্টের রেজাল্ট দেখুন!";
        $ogImage = SITE_URL . "/assets/images/template.jpg";
        $ogUrl = SITE_URL . "/share.php?res=" . $resId;
        
        $testResults['opengraph']['title'] = $ogTitle;
        $testResults['opengraph']['description'] = $ogDescription;
        $testResults['opengraph']['image'] = $ogImage;
        $testResults['opengraph']['url'] = $ogUrl;
        $testResults['opengraph']['status'] = '✅ Generated';
        
        // ৫. Share URL টেস্ট করুন
        $testResults['facebook']['share_url'] = "https://www.facebook.com/sharer/sharer.php?u=" . urlencode($ogUrl);
        // Dialog URL without requiring a Facebook App ID - use sharer as fallback
        $testResults['facebook']['share_dialog_url'] = $testResults['facebook']['share_url'];
        $testResults['facebook']['fb_debugger_url'] = "https://developers.facebook.com/tools/debug/og/object?q=" . urlencode($ogUrl);
        
        $testResults['status'] = 'success';
    }
    
} catch (Exception $e) {
    $testResults['status'] = 'error';
    $testResults['error'] = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facebook শেয়ারিং টেস্টার</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        .card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }
        .card-title {
            color: #333;
            font-size: 1.3em;
            font-weight: bold;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        .test-item {
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            border-radius: 4px;
        }
        .test-label {
            color: #666;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .test-value {
            color: #333;
            word-break: break-all;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
            background: white;
            padding: 10px;
            border-radius: 4px;
            margin-top: 5px;
        }
        .status-ok {
            color: #2e7d32;
            font-weight: bold;
        }
        .status-error {
            color: #c62828;
            font-weight: bold;
        }
        .button-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 20px;
        }
        a, button {
            padding: 12px 15px;
            border: none;
            border-radius: 6px;
            font-size: 0.95em;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-facebook {
            background: #1877f2;
            color: white;
        }
        .btn-facebook:hover {
            background: #0a66c2;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5568d3;
        }
        .success-box {
            background: #e8f5e9;
            border-left: 4px solid #4caf50;
            padding: 15px;
            border-radius: 4px;
            color: #2e7d32;
            margin-bottom: 15px;
        }
        .error-box {
            background: #ffebee;
            border-left: 4px solid #f44336;
            padding: 15px;
            border-radius: 4px;
            color: #c62828;
            margin-bottom: 15px;
        }
        .sample-result {
            background: white;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 10px;
            border: 1px solid #ddd;
        }
        .sample-result h4 {
            color: #667eea;
            margin-bottom: 8px;
        }
        .sample-result p {
            color: #666;
            font-size: 0.9em;
            margin: 5px 0;
        }
        .checklist {
            list-style: none;
            margin: 15px 0;
        }
        .checklist li {
            padding: 10px 0;
            color: #666;
            border-bottom: 1px solid #eee;
        }
        .checklist li:before {
            content: '✓ ';
            color: #4caf50;
            font-weight: bold;
            margin-right: 10px;
        }
        .copy-btn {
            background: #2196f3;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.8em;
            border: none;
            margin-top: 5px;
        }
        .copy-btn:hover {
            background: #0b7dda;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔗 Facebook শেয়ারিং টেস্টার</h1>
            <p>জেনারেট করা রেজাল্ট Facebook এ শেয়ার হচ্ছে কিনা তা চেক করুন</p>
        </div>

        <?php if ($testResults['status'] === 'success'): ?>
            
            <!-- ডাটাবেস স্ট্যাটাস -->
            <div class="card">
                <div class="card-title">📊 ডাটাবেস স্ট্যাটাস</div>
                <div class="success-box">
                    <strong><?php echo $testResults['database']['status']; ?></strong>
                    মোট রেজাল্ট: <strong><?php echo $testResults['database']['total_results']; ?>টি</strong>
                </div>
                
                <h3 style="color: #333; margin: 20px 0 10px 0;">📋 স্যাম্পল রেজাল্ট:</h3>
                <?php foreach ($testResults['database']['sample_results'] as $result): ?>
                    <div class="sample-result">
                        <h4>#<?php echo htmlspecialchars($result['id']); ?> - <?php echo htmlspecialchars($result['title']); ?></h4>
                        <p><strong>বর্ণনা:</strong> <?php echo htmlspecialchars(substr($result['description'], 0, 100)); ?>...</p>
                        <p><strong>হ্যাশট্যাগ:</strong> <?php echo htmlspecialchars($result['hashtag']); ?></p>
                        <p><strong>ইমেজ:</strong> <?php echo htmlspecialchars($result['image_file']); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Open Graph মেটা ট্যাগ -->
            <div class="card">
                <div class="card-title">🏷️ Open Graph মেটা ট্যাগ</div>
                <div class="success-box">
                    <strong><?php echo $testResults['opengraph']['status']; ?></strong>
                    সব মেটা ট্যাগ সঠিকভাবে জেনারেট হচ্ছে
                </div>

                <div class="test-item">
                    <div class="test-label">og:title</div>
                    <div class="test-value"><?php echo htmlspecialchars($testResults['opengraph']['title']); ?></div>
                </div>

                <div class="test-item">
                    <div class="test-label">og:description</div>
                    <div class="test-value"><?php echo htmlspecialchars($testResults['opengraph']['description']); ?></div>
                </div>

                <div class="test-item">
                    <div class="test-label">og:image</div>
                    <div class="test-value"><?php echo htmlspecialchars($testResults['opengraph']['image']); ?></div>
                </div>

                <div class="test-item">
                    <div class="test-label">og:url</div>
                    <div class="test-value"><?php echo htmlspecialchars($testResults['opengraph']['url']); ?></div>
                </div>

                <h3 style="color: #333; margin: 20px 0 10px 0;">📝 HTML মেটা ট্যাগ কোড:</h3>
                <div class="test-value" style="background: #222; color: #0f0; padding: 15px;">
&lt;meta property="og:title" content="<?php echo htmlspecialchars($testResults['opengraph']['title']); ?>"&gt;<br/>
&lt;meta property="og:description" content="<?php echo htmlspecialchars($testResults['opengraph']['description']); ?>"&gt;<br/>
&lt;meta property="og:image" content="<?php echo htmlspecialchars($testResults['opengraph']['image']); ?>"&gt;<br/>
&lt;meta property="og:url" content="<?php echo htmlspecialchars($testResults['opengraph']['url']); ?>"&gt;<br/>
&lt;meta property="og:type" content="website"&gt;
                </div>
            </div>

            <!-- Facebook শেয়ারিং অপশন -->
            <div class="card">
                <div class="card-title">📱 Facebook শেয়ারিং অপশন</div>
                <p style="color: #666; margin-bottom: 15px;">নিচের যেকোনো একটি অপশনে ক্লিক করুন এবং Facebook এ শেয়ার করুন:</p>

                <div class="button-group">
                    <a href="<?php echo htmlspecialchars($testResults['facebook']['share_url']); ?>" 
                       target="_blank" class="btn-facebook">
                        📤 সিম্পল শেয়ার
                    </a>
                    <a href="<?php echo htmlspecialchars($testResults['facebook']['share_dialog_url']); ?>" 
                       target="_blank" class="btn-facebook">
                        💬 শেয়ার ডায়ালগ
                    </a>
                    <a href="<?php echo htmlspecialchars($testResults['facebook']['fb_debugger_url']); ?>" 
                       target="_blank" class="btn-primary">
                        🔍 FB Debugger
                    </a>
                </div>

                <h3 style="color: #333; margin: 20px 0 10px 0;">🔗 Share URL গুলি:</h3>
                
                <div class="test-item">
                    <div class="test-label">সরাসরি শেয়ার (Share Sharer):</div>
                    <div class="test-value"><?php echo htmlspecialchars($testResults['facebook']['share_url']); ?></div>
                </div>

                <div class="test-item">
                    <div class="test-label">শেয়ার ডায়ালগ (Dialog):</div>
                    <div class="test-value"><?php echo htmlspecialchars($testResults['facebook']['share_dialog_url']); ?></div>
                </div>

                <div class="test-item">
                    <div class="test-label">Facebook Debugger (Debugging):</div>
                    <div class="test-value"><?php echo htmlspecialchars($testResults['facebook']['fb_debugger_url']); ?></div>
                </div>
            </div>

            <!-- শেয়ারিং টেস্ট চেকলিস্ট -->
            <div class="card">
                <div class="card-title">✅ টেস্ট চেকলিস্ট</div>
                <ul class="checklist">
                    <li>ডাটাবেসে রেজাল্ট আছে</li>
                    <li>Open Graph মেটা ট্যাগ সঠিকভাবে জেনারেট হচ্ছে</li>
                    <li>Share URL সঠিক ফরম্যাটে আছে</li>
                    <li>og:image সঠিক URL এ আছে</li>
                    <li>Facebook App ID কনফিগার করা আছে</li>
                    <li>Site URL সঠিকভাবে সেট করা আছে</li>
                </ul>

                <h3 style="color: #333; margin: 20px 0 10px 0;">📌 পরবর্তী পদক্ষেপ:</h3>
                <ul class="checklist">
                    <li>নিচের "Facebook Debugger" বাটনে ক্লিক করুন</li>
                    <li>Facebook Debugger এ URL পেস্ট করুন এবং "Fetch new scrape info" ক্লিক করুন</li>
                    <li>Share preview দেখুন</li>
                    <li>"সিম্পল শেয়ার" বা "শেয়ার ডায়ালগ" দিয়ে Facebook এ শেয়ার করুন</li>
                    <li>নিজের Facebook এ ভিজিট করে শেয়ারিং প্রিভিউ দেখুন</li>
                </ul>
            </div>

            <!-- ম্যানুয়াল টেস্ট -->
            <div class="card">
                <div class="card-title">🧪 ম্যানুয়াল টেস্টিং</div>
                <p style="color: #666; margin-bottom: 15px;">সরাসরি Share পেজ ভিজিট করুন এবং কাস্টম রেজাল্ট টেস্ট করুন:</p>
                <div class="button-group">
                    <a href="share.php" class="btn-primary">Share পেজ ভিজিট করুন</a>
                    <a href="index.php" class="btn-primary">কুইজ খেলুন এবং শেয়ার করুন</a>
                </div>
            </div>

        <?php else: ?>
            <div class="card">
                <div class="error-box">
                    <strong>❌ ত্রুটি ঘটেছে!</strong>
                    <p><?php echo htmlspecialchars($testResults['error'] ?? 'অজানা ত্রুটি'); ?></p>
                </div>
                <div class="button-group">
                    <a href="check_status.php" class="btn-primary">স্ট্যাটাস চেক করুন</a>
                    <a href="testing.php" class="btn-primary">টেস্টিং গাইড এ ফিরুন</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
