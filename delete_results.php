<?php
/**
 * ডাটাবেস থেকে সব রেজাল্ট ডিলিট করার স্ক্রিপ্ট
 * সতর্কতা: এটি সব রেজাল্ট মুছে ফেলবে!
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$deleted = false;
$message = '';

// যদি ফর্ম সাবমিট হয়
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['confirm_delete']) && $_POST['confirm_delete'] === 'YES_DELETE_ALL') {
        try {
            $pdo = getPDO();
            
            // ডিলিট করার আগে মোট সংখ্যা নির্ণয় করুন
            $countQuery = "SELECT COUNT(*) as total FROM results";
            $countStmt = $pdo->query($countQuery);
            $totalBefore = $countStmt->fetch()['total'];
            
            // সব রেজাল্ট ডিলিট করুন
            $deleteQuery = "DELETE FROM results";
            $pdo->exec($deleteQuery);
            
            $deleted = true;
            $message = "✅ সফলভাবে {$totalBefore}টি রেজাল্ট ডিলিট করা হয়েছে!";
            
        } catch (Exception $e) {
            $message = "❌ ত্রুটি: " . htmlspecialchars($e->getMessage());
        }
    }
}

// বর্তমান রেজাল্ট সংখ্যা নির্ণয় করুন
$totalResults = 0;
try {
    $pdo = getPDO();
    $countQuery = "SELECT COUNT(*) as total FROM results";
    $countStmt = $pdo->query($countQuery);
    $totalResults = $countStmt->fetch()['total'];
} catch (Exception $e) {
    // ডিবি অ্যাক্সেস ত্রুটি
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>রেজাল্ট ডিলিট করুন</title>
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
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #333;
            font-size: 2em;
            margin-bottom: 10px;
        }
        .warning-icon {
            font-size: 3em;
            margin-bottom: 10px;
        }
        .stats {
            text-align: center;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .stats p {
            font-size: 1.1em;
            color: #666;
            margin: 10px 0;
        }
        .stats strong {
            color: #d32f2f;
            font-size: 1.5em;
        }
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .success {
            background: #c8e6c9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }
        .error {
            background: #ffcdd2;
            color: #c62828;
            border-left: 4px solid #c62828;
        }
        .alert {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #856404;
        }
        .alert-title {
            font-weight: bold;
            margin-bottom: 8px;
        }
        .alert-text {
            font-size: 0.95em;
            line-height: 1.6;
        }
        form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .form-group {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-top: 15px;
        }
        .form-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        .form-group label {
            cursor: pointer;
            user-select: none;
            font-size: 0.95em;
            color: #666;
        }
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        button {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-delete {
            background: #d32f2f;
            color: white;
        }
        .btn-delete:hover:not(:disabled) {
            background: #b71c1c;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(211, 47, 47, 0.4);
        }
        .btn-delete:disabled {
            background: #ccc;
            cursor: not-allowed;
            opacity: 0.6;
        }
        .btn-cancel {
            background: #757575;
            color: white;
        }
        .btn-cancel:hover {
            background: #616161;
            transform: translateY(-2px);
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 0.85em;
            color: #999;
        }
        .input-confirm {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 1em;
            margin-top: 10px;
        }
        .input-confirm:focus {
            outline: none;
            border-color: #667eea;
        }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
        }
        .empty-state p {
            color: #666;
            font-size: 1.1em;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <?php if ($deleted): ?>
                <!-- ডিলিট সফল হয়েছে -->
                <div class="empty-state">
                    <div style="font-size: 3em; margin-bottom: 20px;">✅</div>
                    <div class="message success"><?php echo $message; ?></div>
                    <p style="color: #666; margin-top: 20px;">সব রেজাল্ট সফলভাবে মুছে ফেলা হয়েছে।</p>
                    <a href="show_results.php" style="display: inline-block; margin-top: 20px; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 6px;">রেজাল্ট দেখুন</a>
                </div>
            <?php elseif ($totalResults === 0): ?>
                <!-- কোনো রেজাল্ট নেই -->
                <div class="empty-state">
                    <div style="font-size: 3em; margin-bottom: 20px;">📭</div>
                    <p>ডাটাবেসে কোনো রেজাল্ট নেই।</p>
                    <a href="show_results.php" style="display: inline-block; margin-top: 20px; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 6px;">ফিরে যান</a>
                </div>
            <?php else: ?>
                <!-- ডিলিট কনফার্মেশন ফর্ম -->
                <div class="header">
                    <div class="warning-icon">⚠️</div>
                    <h1>সতর্কতা!</h1>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="message error"><?php echo $message; ?></div>
                <?php endif; ?>

                <div class="stats">
                    <p>আপনি মুছতে চলেছেন:</p>
                    <p><strong><?php echo number_format($totalResults); ?></strong> টি রেজাল্ট</p>
                </div>

                <div class="alert">
                    <div class="alert-title">⚠️ এই অ্যাকশনটি পূর্ববর্তী নয়!</div>
                    <div class="alert-text">
                        একবার ডিলিট করলে সব তথ্য স্থায়ীভাবে হারিয়ে যাবে। এটি রিকভার করা যাবে না।
                    </div>
                </div>

                <form method="POST">
                    <div class="form-group">
                        <input type="checkbox" id="confirm_checkbox" onchange="toggleDeleteButton()">
                        <label for="confirm_checkbox">আমি বুঝি যে এটি স্থায়ী হবে এবং এগিয়ে যেতে চাই</label>
                    </div>

                    <input 
                        type="text" 
                        class="input-confirm" 
                        placeholder="'YES_DELETE_ALL' টাইপ করুন"
                        id="confirm_input"
                        onkeyup="toggleDeleteButton()"
                    >

                    <div class="button-group">
                        <button type="reset" class="btn-cancel" onclick="window.history.back()">বাতিল করুন</button>
                        <button type="submit" class="btn-delete" id="delete_button" disabled>সব ডিলিট করুন</button>
                    </div>
                </form>

                <div class="footer">
                    <p>🔒 এই অ্যাকশনটি সম্পূর্ণ নিরাপদ এবং আপনার ডাটাবেসের অন্য কিছু প্রভাবিত করবে না।</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleDeleteButton() {
            const checkbox = document.getElementById('confirm_checkbox');
            const input = document.getElementById('confirm_input');
            const button = document.getElementById('delete_button');
            
            if (checkbox && input && button) {
                button.disabled = !(checkbox.checked && input.value === 'YES_DELETE_ALL');
            }
        }

        // পেজ লোড হলে আপডেট করুন
        document.addEventListener('DOMContentLoaded', toggleDeleteButton);
    </script>
</body>
</html>
