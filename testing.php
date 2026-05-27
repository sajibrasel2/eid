<?php
/**
 * 🎯 LOCAL TESTING GUIDE - Eid Quiz
 * 
 * এই পেজটি সব টেস্টিং ফিচার একসাথে দেখায়
 */
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eid Quiz - টেস্টিং গাইড</title>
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
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            color: white;
            margin-bottom: 40px;
        }
        .header h1 {
            font-size: 3em;
            margin-bottom: 10px;
        }
        .header p {
            font-size: 1.1em;
            opacity: 0.9;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.3);
        }
        .card-icon {
            font-size: 3em;
            margin-bottom: 10px;
        }
        .card-title {
            color: #333;
            font-size: 1.3em;
            font-weight: bold;
            margin-bottom: 15px;
        }
        .card-description {
            color: #666;
            font-size: 0.95em;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        .card-status {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 8px 12px;
            border-radius: 5px;
            font-size: 0.85em;
            margin-bottom: 15px;
            font-weight: 600;
        }
        .card-status.warning {
            background: #fff3cd;
            color: #856404;
        }
        .button-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        a, button {
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            font-size: 0.95em;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5568d3;
            transform: translateX(2px);
        }
        .btn-danger {
            background: #f44336;
            color: white;
        }
        .btn-danger:hover {
            background: #da190b;
            transform: translateX(2px);
        }
        .btn-success {
            background: #4caf50;
            color: white;
        }
        .btn-success:hover {
            background: #45a049;
            transform: translateX(2px);
        }
        .btn-info {
            background: #2196f3;
            color: white;
        }
        .btn-info:hover {
            background: #0b7dda;
            transform: translateX(2px);
        }
        .checklist {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .checklist-item {
            display: flex;
            align-items: center;
            padding: 8px 0;
            color: #666;
        }
        .checklist-item::before {
            content: '✓';
            display: inline-block;
            width: 24px;
            height: 24px;
            background: #4caf50;
            color: white;
            border-radius: 50%;
            text-align: center;
            line-height: 24px;
            margin-right: 10px;
            font-weight: bold;
            font-size: 0.9em;
        }
        .section-title {
            color: white;
            font-size: 2em;
            margin-top: 50px;
            margin-bottom: 25px;
            text-align: center;
            border-bottom: 3px solid rgba(255,255,255,0.3);
            padding-bottom: 15px;
        }
        .code-block {
            background: #222;
            color: #0f0;
            padding: 15px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
            overflow-x: auto;
            margin: 15px 0;
        }
        .stats-box {
            background: rgba(255,255,255,0.1);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #fff;
        }
        .stats-box strong {
            color: #ffd700;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <h1>🕌 Eid Quiz - লোকাল টেস্টিং</h1>
            <p>আপনার প্রজেক্ট পরীক্ষা করার জন্য সব টুলস এক জায়গায়</p>
        </div>

        <!-- MAIN FEATURES -->
        <div class="section-title">📋 প্রধান ফিচার</div>
        <div class="grid">
            <!-- 1. MAIN QUIZ -->
            <div class="card">
                <div class="card-icon">🎮</div>
                <div class="card-title">কুইজ খেলুন</div>
                <div class="card-description">
                    মূল কুইজ অ্যাপ্লিকেশন চেক করুন। জিও-টার্গেটিং এবং ফলাফল সিস্টেম পরীক্ষা করুন।
                </div>
                <div class="card-status">✅ লাইভ</div>
                <div class="button-group">
                    <a href="index.php" class="btn-primary">কুইজ খেলুন</a>
                    <a href="index.php?country=BD" class="btn-info">বাংলা টেস্ট</a>
                </div>
            </div>

            <!-- 2. SHOW RESULTS -->
            <div class="card">
                <div class="card-icon">👁️</div>
                <div class="card-title">রেজাল্ট দেখুন</div>
                <div class="card-description">
                    ডাটাবেসে কি কি রেজাল্ট আছে দেখুন। র্যান্ডম ৫টি রেজাল্ট প্রতিবার লোড হবে।
                </div>
                <div class="card-status">✅ লাইভ</div>
                <div class="button-group">
                    <a href="show_results.php" class="btn-primary">রেজাল্ট দেখুন</a>
                </div>
            </div>

            <!-- 3. CHECK STATUS -->
            <div class="card">
                <div class="card-icon">📊</div>
                <div class="card-title">ডাটাবেস স্ট্যাটাস</div>
                <div class="card-description">
                    মোট রেজাল্ট সংখ্যা এবং নমুনা রেজাল্ট দেখুন।
                </div>
                <div class="card-status">✅ লাইভ</div>
                <div class="button-group">
                    <a href="check_status.php" class="btn-primary">স্ট্যাটাস চেক করুন</a>
                </div>
            </div>

            <!-- 4. GENERATE RESULTS -->
            <div class="card">
                <div class="card-icon">🎉</div>
                <div class="card-title">মজাদার রেজাল্ট তৈরি করুন</div>
                <div class="card-description">
                    ১২০টি মজাদার ঈদ রেজাল্ট ডাটাবেসে যোগ করুন। ১২টি ক্যাটাগরিতে বিভক্ত।
                </div>
                <div class="card-status warning">⚠️ শুধু একবার চালান</div>
                <div class="button-group">
                    <a href="generate_funny_results.php" class="btn-success">রেজাল্ট জেনারেট করুন</a>
                </div>
            </div>

            <!-- 5. DELETE RESULTS -->
            <div class="card">
                <div class="card-icon">🗑️</div>
                <div class="card-title">রেজাল্ট ডিলিট করুন</div>
                <div class="card-description">
                    সব রেজাল্ট নিরাপদে ডিলিট করুন। দ্বি-পদক্ষেপ কনফার্মেশন আছে।
                </div>
                <div class="card-status">✅ লাইভ</div>
                <div class="button-group">
                    <a href="delete_results.php" class="btn-danger">রেজাল্ট ডিলিট করুন</a>
                    <a href="auto_delete.php" class="btn-danger">সরাসরি ডিলিট করুন</a>
                </div>
            </div>

            <!-- 6. AUTO DELETE -->
            <div class="card">
                <div class="card-icon">⚡</div>
                <div class="card-title">তাৎক্ষণিক ডিলিট</div>
                <div class="card-description">
                    কনফার্মেশন ছাড়াই সব রেজাল্ট এক ক্লিকে মুছে ফেলুন।
                </div>
                <div class="card-status warning">⚠️ সতর্ক থাকুন!</div>
                <div class="button-group">
                    <a href="auto_delete.php" class="btn-danger">এক ক্লিক ডিলিট</a>
                </div>
            </div>
        </div>

        <!-- TESTING WORKFLOW -->
        <div class="section-title">🧪 টেস্টিং ওয়ার্কফ্লো</div>
        <div class="stats-box">
            <h3>📝 সুপারিশকৃত পরীক্ষার ধাপ:</h3>
            <div class="checklist">
                <div class="checklist-item">প্রথমে "স্ট্যাটাস চেক করুন" - দেখুন কতটি রেজাল্ট আছে</div>
                <div class="checklist-item">"কুইজ খেলুন" - মূল ফিচার পরীক্ষা করুন</div>
                <div class="checklist-item">"রেজাল্ট দেখুন" - র্যান্ডম রেজাল্ট দেখুন</div>
                <div class="checklist-item">"মজাদার রেজাল্ট জেনারেট করুন" - নতুন রেজাল্ট যোগ করুন</div>
                <div class="checklist-item">আবার "রেজাল্ট দেখুন" - নতুন রেজাল্ট আছে কিনা চেক করুন</div>
                <div class="checklist-item">সব কিছু ঠিক থাকলে GitHub এ push করুন</div>
                <div class="checklist-item">cPanel এ deploy করুন</div>
            </div>
        </div>

        <!-- DATABASE INFO -->
        <div class="section-title">💾 ডাটাবেস তথ্য</div>
        <div class="stats-box">
            <h3>🔧 কানেকশন ডিটেইলস:</h3>
            <div class="code-block">
Host: <?php echo defined('DB_HOST') ? DB_HOST : 'localhost'; ?><br/>
Database: <?php echo defined('DB_NAME') ? DB_NAME : 'eid_quiz'; ?><br/>
User: <?php echo defined('DB_USER') ? DB_USER : 'root'; ?><br/>
Password: (খালি)<br/>
            </div>
        </div>

        <!-- FEATURES CHECKLIST -->
        <div class="section-title">✨ ফিচার চেকলিস্ট</div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
            <div class="stats-box">
                <h3>🌐 জিও-টার্গেটিং</h3>
                <div class="checklist">
                    <div class="checklist-item">Cloudflare IP ডিটেকশন</div>
                    <div class="checklist-item">IP-API ফলব্যাক</div>
                    <div class="checklist-item">URL পার্যামিটার ওভাররাইড (?country=BD)</div>
                </div>
            </div>
            <div class="stats-box">
                <h3>📋 কুইজ সিস্টেম</h3>
                <div class="checklist">
                    <div class="checklist-item">মাল্টি-কান্ট্রি সাপোর্ট</div>
                    <div class="checklist-item">ডায়নামিক কন্টেন্ট লোডিং</div>
                    <div class="checklist-item">পয়েন্ট-বেসড রেজাল্ট</div>
                </div>
            </div>
            <div class="stats-box">
                <h3>💾 ডাটাবেস অপারেশন</h3>
                <div class="checklist">
                    <div class="checklist-item">CRUD অপারেশন</div>
                    <div class="checklist-item">ট্রানজেকশন সাপোর্ট</div>
                    <div class="checklist-item">এরর হ্যান্ডলিং</div>
                </div>
            </div>
        </div>

        <!-- URLS REFERENCE -->
        <div class="section-title">🔗 সব URL এক নজরে</div>
        <div class="stats-box">
            <div class="code-block">
🎮 কুইজ: http://localhost/site/index.php<br/>
<br/>
📊 স্ট্যাটাস: http://localhost/site/check_status.php<br/>
👁️ রেজাল্ট: http://localhost/site/show_results.php<br/>
<br/>
🎉 জেনারেট: http://localhost/site/generate_funny_results.php<br/>
🗑️ ডিলিট: http://localhost/site/delete_results.php<br/>
⚡ অটো ডিলিট: http://localhost/site/auto_delete.php<br/>
            </div>
        </div>

        <!-- FOOTER -->
        <div style="text-align: center; color: white; margin-top: 50px; padding-top: 30px; border-top: 2px solid rgba(255,255,255,0.2);">
            <p>✅ সব টেস্ট সম্পন্ন হলে GitHub এ push করুন এবং cPanel এ deploy করুন</p>
            <p style="margin-top: 10px; opacity: 0.7; font-size: 0.9em;">Happy Testing! 🚀</p>
        </div>
    </div>
</body>
</html>
