<?php
/**
 * সরাসরি ডাটাবেস থেকে সব রেজাল্ট ডিলিট করার স্ক্রিপ্ট
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

try {
    $pdo = getPDO();
    
    // ডিলিট করার আগে সংখ্যা নির্ণয় করুন
    $countQuery = "SELECT COUNT(*) as total FROM results";
    $countStmt = $pdo->query($countQuery);
    $totalBefore = $countStmt->fetch()['total'];
    
    // সব রেজাল্ট ডিলিট করুন
    $deleteQuery = "DELETE FROM results";
    $pdo->exec($deleteQuery);
    
    // ডিলিটের পরে সংখ্যা যাচাই করুন
    $countStmt = $pdo->query($countQuery);
    $totalAfter = $countStmt->fetch()['total'];
    
    $success = true;
    
} catch (Exception $e) {
    $success = false;
    $errorMsg = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ডিলিট সম্পন্ন</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            max-width: 500px;
            width: 100%;
        }
        .card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            text-align: center;
        }
        .icon {
            font-size: 4em;
            margin-bottom: 20px;
        }
        h1 {
            color: #333;
            margin-bottom: 20px;
            font-size: 2em;
        }
        .info-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: left;
        }
        .info-item {
            padding: 10px 0;
            color: #666;
            border-bottom: 1px solid #eee;
        }
        .info-item:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: bold;
            color: #333;
        }
        .deleted-count {
            font-size: 1.5em;
            color: #d32f2f;
            font-weight: bold;
        }
        .success-message {
            color: #2e7d32;
            font-size: 1.1em;
            margin: 20px 0;
        }
        .error-message {
            color: #c62828;
            font-size: 1em;
            margin: 20px 0;
            padding: 15px;
            background: #ffcdd2;
            border-radius: 8px;
        }
        button {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            cursor: pointer;
            font-weight: 600;
            margin-top: 20px;
            transition: all 0.3s ease;
        }
        .btn-home {
            background: #667eea;
            color: white;
        }
        .btn-home:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <?php if ($success): ?>
                <div class="icon">✅</div>
                <h1>ডিলিট সম্পন্ন!</h1>
                
                <div class="success-message">
                    সফলভাবে সব রেজাল্ট মুছে ফেলা হয়েছে
                </div>
                
                <div class="info-box">
                    <div class="info-item">
                        <span class="info-label">ডিলিট করা রেজাল্ট:</span>
                        <div class="deleted-count"><?php echo number_format($totalBefore); ?> টি</div>
                    </div>
                    <div class="info-item">
                        <span class="info-label">বর্তমান রেজাল্ট:</span>
                        <span style="color: #2e7d32; font-weight: bold;"><?php echo number_format($totalAfter); ?> টি</span>
                    </div>
                </div>
                
            <?php else: ?>
                <div class="icon">❌</div>
                <h1>ত্রুটি ঘটেছে</h1>
                
                <div class="error-message">
                    <?php echo htmlspecialchars($errorMsg); ?>
                </div>
                
            <?php endif; ?>
            
            <button class="btn-home" onclick="window.location.href='index.php'">হোম এ ফিরুন</button>
        </div>
    </div>
</body>
</html>
