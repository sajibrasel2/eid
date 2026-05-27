<?php
/**
 * Debug Page - Check Image Upload and OG Generation Status
 * 
 * এই পেজ দেখায়:
 * 1. Upload ফোল্ডারে কী কী ফাইল আছে
 * 2. সবচেয়ে নতুন ছবিগুলো
 * 3. OG ছবি জেনারেশন স্ট্যাটাস
 */

require_once __DIR__ . '/includes/config.php';

$uploadDir = __DIR__ . '/uploads/';
$files = [];

if (is_dir($uploadDir)) {
    $allFiles = array_diff(scandir($uploadDir, SCANDIR_SORT_DESCENDING), ['.', '..']);
    $files = array_slice($allFiles, 0, 20); // Get latest 20
}

$siteUrl = rtrim(SITE_URL, '/');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Image Debug - Eid Quiz</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; }
        .status-good { color: #28a745; font-weight: bold; }
        .status-bad { color: #dc3545; font-weight: bold; }
        .file-list { margin: 20px 0; }
        .file-item { 
            display: flex; 
            align-items: center; 
            padding: 10px; 
            margin: 5px 0; 
            background: #f9f9f9; 
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .file-type-og { background: #d4edda; }
        .file-type-regular { background: #fff3cd; }
        .file-preview { width: 50px; height: 50px; margin-right: 15px; object-fit: cover; border-radius: 4px; }
        .file-info { flex: 1; }
        .file-name { font-family: monospace; font-size: 12px; }
        .file-size { font-size: 12px; color: #666; }
        .test-link { color: #0066cc; text-decoration: none; margin-left: 10px; }
        .test-link:hover { text-decoration: underline; }
        .info-box { 
            padding: 15px; 
            margin: 15px 0; 
            border-radius: 4px; 
            background: #e7f3ff;
            border-left: 4px solid #0066cc;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🖼️ Image Upload Debug Panel</h1>
        
        <div class="info-box">
            <strong>Site URL:</strong> <?php echo htmlspecialchars($siteUrl); ?><br>
            <strong>Upload Dir:</strong> <?php echo htmlspecialchars($uploadDir); ?><br>
            <strong>Total Files:</strong> <?php echo count($files); ?><br>
            <strong>GD Library:</strong> <span class="<?php echo function_exists('imagecreatetruecolor') ? 'status-good' : 'status-bad'; ?>">
                <?php echo function_exists('imagecreatetruecolor') ? '✓ Available' : '✗ NOT Available'; ?>
            </span>
        </div>

        <?php if (empty($files)): ?>
            <p style="color: #dc3545;">❌ No uploaded images found in uploads folder.</p>
        <?php else: ?>
            <h2>📋 Latest 20 Uploaded Images</h2>
            <div class="file-list">
                <?php foreach ($files as $file): ?>
                    <?php 
                    $filePath = $uploadDir . $file;
                    $isOg = strpos($file, 'og_') === 0;
                    $fileSize = filesize($filePath);
                    $fileSizeKb = round($fileSize / 1024, 2);
                    $imageUrl = $siteUrl . '/uploads/' . $file;
                    ?>
                    <div class="file-item <?php echo $isOg ? 'file-type-og' : 'file-type-regular'; ?>">
                        <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="" class="file-preview">
                        <div class="file-info">
                            <div class="file-name">📄 <?php echo htmlspecialchars($file); ?></div>
                            <div class="file-size">
                                Size: <?php echo $fileSizeKb; ?> KB
                                <?php if ($isOg): ?>
                                    | <span class="status-good">OG Image (1200x630)</span>
                                <?php else: ?>
                                    | <span class="status-bad">Regular Image</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <a href="share.php?img=<?php echo htmlspecialchars($file); ?>" class="test-link" target="_blank">
                            View in Share Page →
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="info-box" style="background: #fff3cd; border-left-color: #ffc107;">
                <strong>ℹ️ Note:</strong> 
                <ul style="margin: 10px 0;">
                    <li>Green = OG images (optimized for Facebook sharing)</li>
                    <li>Yellow = Regular uploaded images</li>
                    <li>If you see mostly yellow images, OG generation may be failing on the server</li>
                </ul>
            </div>

            <h2>🧪 Test Share Page</h2>
            <?php 
            $testFile = $files[0] ?? null;
            if ($testFile):
            ?>
                <p>Test the latest image:</p>
                <a href="share.php?img=<?php echo htmlspecialchars($testFile); ?>" target="_blank" class="test-link">
                    Open Latest Image in Share Page
                </a>
                <p style="font-size: 12px; color: #666; margin-top: 10px;">
                    This page shows how Facebook will see your image when shared.
                </p>
            <?php endif; ?>

        <?php endif; ?>

        <div class="info-box" style="background: #f0f0f0; border-left-color: #666;">
            <strong>🔍 Troubleshooting:</strong>
            <ul style="margin: 10px 0;">
                <li>If no OG images are created, GD library might not be available</li>
                <li>Check file permissions: uploads folder should be writable (chmod 755)</li>
                <li>Upload folder path: <code style="background: #eee; padding: 2px 4px;"><?php echo htmlspecialchars($uploadDir); ?></code></li>
                <li>Test by uploading a new image in the quiz</li>
            </ul>
        </div>
    </div>
</body>
</html>
