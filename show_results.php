<?php
/**
 * ডাটাবেস থেকে ৫টি রেজাল্ট প্রদর্শন করার স্ক্রিপ্ট
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/geo.php';
require_once __DIR__ . '/includes/db.php';

try {
    $pdo = getPDO();
    $country = detectCountry();

    // ডাটাবেসে মোট রেজাল্ট সংখ্যা নির্ণয় করুন
    $countQuery = "SELECT COUNT(*) as total FROM results WHERE country_code = ? OR country_code = 'GLOBAL'";
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute([$country]);
    $totalResults = $countStmt->fetch()['total'];
    
    // র্যান্ডম ৫টি রেজাল্ট নির্বাচন করুন
    $query = "SELECT id, min_point, max_point, title, description, hashtag, image_file, country_code FROM results WHERE country_code = ? OR country_code = 'GLOBAL' ORDER BY RAND() LIMIT 5";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$country]);
    $results = $stmt->fetchAll();
    
    // HTML ফরম্যাটে ফলাফল প্রদর্শন করুন
    ?>
    <!DOCTYPE html>
    <html lang="bn">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>ডাটাবেস রেজাল্ট</title>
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
            .stats {
                color: rgba(255,255,255,0.9);
                font-size: 1.1em;
            }
            .results-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
                gap: 20px;
                margin-bottom: 20px;
            }
            .result-card {
                background: white;
                border-radius: 10px;
                padding: 20px;
                box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
                transition: transform 0.3s ease, box-shadow 0.3s ease;
            }
            .result-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 12px 24px rgba(0, 0, 0, 0.3);
            }
            .result-id {
                display: inline-block;
                background: #667eea;
                color: white;
                padding: 5px 15px;
                border-radius: 20px;
                font-size: 0.9em;
                margin-bottom: 10px;
                font-weight: bold;
            }
            .result-card h3 {
                color: #333;
                margin: 10px 0;
                font-size: 1.3em;
            }
            .point-range {
                background: #f0f0f0;
                padding: 8px 12px;
                border-radius: 5px;
                margin: 10px 0;
                font-size: 0.95em;
                color: #666;
            }
            .description {
                color: #555;
                line-height: 1.6;
                margin: 10px 0;
                font-size: 0.95em;
            }
            .hashtag {
                color: #667eea;
                font-weight: bold;
                margin-top: 10px;
                font-size: 0.95em;
            }
            .image-file {
                color: #888;
                font-size: 0.85em;
                margin-top: 8px;
                padding-top: 8px;
                border-top: 1px solid #eee;
            }
            .footer {
                text-align: center;
                color: white;
                margin-top: 30px;
                font-size: 0.9em;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🎯 রেজাল্ট ডিসপ্লে</h1>
                <div class="stats">
                    মোট রেজাল্ট: <strong><?php echo number_format($totalResults); ?></strong> | 
                    প্রদর্শিত: <strong><?php echo count($results); ?></strong>
                </div>
            </div>
            
            <div class="results-grid">
                <?php if (!empty($results)): ?>
                    <?php foreach ($results as $result): ?>
                        <div class="result-card">
                            <div class="result-id">#<?php echo htmlspecialchars($result['id']); ?></div>
                            <h3><?php echo htmlspecialchars($result['title']); ?></h3>
                            
                            <div class="point-range">
                                📊 পয়েন্ট: <?php echo htmlspecialchars($result['min_point']); ?> - <?php echo htmlspecialchars($result['max_point']); ?>
                            </div>
                            
                            <p class="description">
                                <?php echo htmlspecialchars($result['description']); ?>
                            </p>
                            
                            <div class="hashtag">
                                <?php echo htmlspecialchars($result['hashtag']); ?>
                            </div>
                            
                            <div class="image-file">
                                📷 ইমেজ: <em><?php echo htmlspecialchars($result['image_file']); ?></em>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: white;">কোনো রেজাল্ট পাওয়া যায়নি।</p>
                <?php endif; ?>
            </div>
            
            <div class="footer">
                <p>✨ ডাটাবেস থেকে র্যান্ডমলি নির্বাচিত রেজাল্ট</p>
            </div>
        </div>
    </body>
    </html>
    <?php
    
} catch (Exception $e) {
    echo "❌ ত্রুটি: " . htmlspecialchars($e->getMessage());
}
?>
