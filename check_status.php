<?php
/**
 * ডাটাবেসে রেজাল্ট আছে কিনা চেক করার স্ক্রিপ্ট
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

try {
    $pdo = getPDO();
    
    // মোট রেজাল্ট সংখ্যা নির্ণয় করুন
    $countQuery = "SELECT COUNT(*) as total FROM results";
    $countStmt = $pdo->query($countQuery);
    $totalResults = $countStmt->fetch()['total'];
    
    // প্রথম এবং শেষ কয়েকটি রেজাল্ট
    $sampleQuery = "SELECT id, title FROM results LIMIT 3";
    $sampleStmt = $pdo->query($sampleQuery);
    $samples = $sampleStmt->fetchAll();
    
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ডাটাবেস স্ট্যাটাস</title>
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
            max-width: 600px;
            width: 100%;
        }
        .card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            text-align: center;
        }
        .status-icon {
            font-size: 4em;
            margin-bottom: 20px;
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            font-size: 2em;
        }
        .status-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .status-label {
            font-size: 0.9em;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        .status-number {
            font-size: 3em;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .status-text {
            font-size: 1.1em;
            opacity: 0.95;
        }
        .info-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: left;
        }
        .info-title {
            color: #333;
            font-weight: bold;
            margin-bottom: 10px;
            font-size: 1.05em;
        }
        .info-item {
            color: #666;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .info-item:last-child {
            border-bottom: none;
        }
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        button, a {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        .btn-view {
            background: #667eea;
            color: white;
        }
        .btn-view:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }
        .btn-delete {
            background: #f44336;
            color: white;
        }
        .btn-delete:hover {
            background: #da190b;
            transform: translateY(-2px);
        }
        .btn-back {
            background: #757575;
            color: white;
        }
        .btn-back:hover {
            background: #616161;
            transform: translateY(-2px);
        }
        .empty-state {
            padding: 20px;
        }
        .empty-state p {
            font-size: 1.1em;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <?php if ($totalResults > 0): ?>
                <!-- রেজাল্ট আছে -->
                <div class="status-icon">✅</div>
                <h1>ডাটাবেস স্ট্যাটাস</h1>
                
                <div class="status-box">
                    <div class="status-label">মোট রেজাল্ট সংখ্যা</div>
                    <div class="status-number"><?php echo number_format($totalResults); ?></div>
                    <div class="status-text">রেজাল্ট পাওয়া গেছে</div>
                </div>
                
                <?php if (!empty($samples)): ?>
                    <div class="info-box">
                        <div class="info-title">📋 নমুনা রেজাল্ট:</div>
                        <?php foreach ($samples as $sample): ?>
                            <div class="info-item">
                                <strong>#<?php echo htmlspecialchars($sample['id']); ?></strong> - 
                                <?php echo htmlspecialchars(substr($sample['title'], 0, 50)); ?>...
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <div class="button-group">
                    <a href="show_results.php" class="btn-view">রেজাল্ট দেখুন</a>
                    <a href="delete_results.php" class="btn-delete">সব ডিলিট করুন</a>
                </div>
                
            <?php else: ?>
                <!-- রেজাল্ট নেই -->
                <div class="status-icon">📭</div>
                <h1>ডাটাবেস খালি</h1>
                
                <div class="empty-state">
                    <p style="font-size: 1.2em; color: #f44336; margin: 20px 0;">ডাটাবেসে কোনো রেজাল্ট নেই</p>
                    <p style="color: #999;">সব রেজাল্ট ডিলিট করা হয়েছে বা কখনও যোগ করা হয়নি।</p>
                </div>
                
                <div class="button-group">
                    <a href="index.php" class="btn-back">হোম এ ফিরুন</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php
    
} catch (Exception $e) {
    ?>
    <!DOCTYPE html>
    <html lang="bn">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>ত্রুটি</title>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .error-card {
                background: white;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
                max-width: 500px;
                text-align: center;
            }
            .error-icon {
                font-size: 4em;
                margin-bottom: 20px;
            }
            h1 {
                color: #c62828;
                margin-bottom: 20px;
            }
            p {
                color: #666;
                line-height: 1.6;
            }
        </style>
    </head>
    <body>
        <div class="error-card">
            <div class="error-icon">❌</div>
            <h1>ডাটাবেস ত্রুটি</h1>
            <p><?php echo htmlspecialchars($e->getMessage()); ?></p>
        </div>
    </body>
    </html>
    <?php
}
?>
