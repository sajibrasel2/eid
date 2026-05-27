<?php
/**
 * test_og_generation.php
 * 
 * এই ফাইল OG ইমেজ জেনারেশন প্রসেস পরীক্ষা করে
 * একটি নতুন ইমেজ তৈরি করে এবং OG ইমেজ জেনারেশন পরীক্ষা করে
 */

header('Content-Type: application/json');

require_once __DIR__ . '/includes/config.php';

// Check GD library
$gdAvailable = function_exists('imagecreatetruecolor');

$result = [
    'gd_available' => $gdAvailable,
    'php_version' => phpversion(),
    'site_url' => SITE_URL,
    'upload_dir' => __DIR__ . '/uploads/',
    'uploads_writable' => is_writable(__DIR__ . '/uploads/'),
];

if (!$gdAvailable) {
    $result['error'] = 'GD library not available';
    echo json_encode($result, JSON_PRETTY_PRINT);
    exit;
}

// Create a test image using the same method as generate.js does
try {
    // Create a 600x600 test image (same as canvas in generate.js)
    $srcW = 600;
    $srcH = 600;
    $src = imagecreatetruecolor($srcW, $srcH);
    
    if (!$src) {
        $result['test_create_source'] = 'FAILED - Could not create source image';
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }
    
    // Fill with a test color
    $blue = imagecolorallocate($src, 0, 102, 204);
    imagefill($src, 0, 0, $blue);
    
    // Add some text
    $white = imagecolorallocate($src, 255, 255, 255);
    imagestring($src, 5, 250, 290, 'OG Test', $white);
    
    // Save as JPEG first
    $testFilename = 'test_og_' . time() . '.jpg';
    $testFilepath = __DIR__ . '/uploads/' . $testFilename;
    $uploadSuccess = @imagejpeg($src, $testFilepath, 85);
    
    if (!$uploadSuccess) {
        $result['test_save_original'] = 'FAILED - Could not save original test image';
        imagedestroy($src);
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }
    
    $result['test_save_original'] = 'SUCCESS - Saved ' . $testFilename;
    
    // Now test OG generation (1200x630)
    $dstW = 1200;
    $dstH = 630;
    $dst = imagecreatetruecolor($dstW, $dstH);
    
    if (!$dst) {
        $result['test_create_og'] = 'FAILED - Could not create OG destination image';
        imagedestroy($src);
        @unlink($testFilepath);
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }
    
    // Fill with white background
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefill($dst, 0, 0, $white);
    
    // Cover resize: scale and center-crop
    $scale = max($dstW / $srcW, $dstH / $srcH);
    $newW = (int)($srcW * $scale);
    $newH = (int)($srcH * $scale);
    $tmpImg = imagecreatetruecolor($newW, $newH);
    
    if (!$tmpImg) {
        $result['test_create_tmp'] = 'FAILED - Could not create temp image (' . $newW . 'x' . $newH . ')';
        imagedestroy($src);
        imagedestroy($dst);
        @unlink($testFilepath);
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }
    
    // Copy resampled
    $copySuccess = @imagecopyresampled($tmpImg, $src, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);
    if (!$copySuccess) {
        $result['test_copy_resampled'] = 'FAILED';
        imagedestroy($src);
        imagedestroy($dst);
        imagedestroy($tmpImg);
        @unlink($testFilepath);
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }
    
    // center crop to dst
    $srcX = (int)(($newW - $dstW) / 2);
    $srcY = (int)(($newH - $dstH) / 2);
    $cropSuccess = @imagecopy($dst, $tmpImg, 0, 0, $srcX, $srcY, $dstW, $dstH);
    if (!$cropSuccess) {
        $result['test_center_crop'] = 'FAILED';
        imagedestroy($src);
        imagedestroy($dst);
        imagedestroy($tmpImg);
        @unlink($testFilepath);
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }
    
    // Save as JPEG
    $ogFilename = 'og_' . $testFilename;
    $ogFilepath = __DIR__ . '/uploads/' . $ogFilename;
    $saveSuccess = @imagejpeg($dst, $ogFilepath, 85);
    
    if (!$saveSuccess) {
        $result['test_save_og'] = 'FAILED - Could not save OG JPEG';
        imagedestroy($src);
        imagedestroy($dst);
        imagedestroy($tmpImg);
        @unlink($testFilepath);
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }
    
    if (!file_exists($ogFilepath)) {
        $result['test_save_og'] = 'FAILED - File not found after save';
        imagedestroy($src);
        imagedestroy($dst);
        imagedestroy($tmpImg);
        @unlink($testFilepath);
        echo json_encode($result, JSON_PRETTY_PRINT);
        exit;
    }
    
    $result['test_save_og'] = 'SUCCESS - Saved ' . $ogFilename;
    $result['og_file_size'] = filesize($ogFilepath);
    $result['og_file_url'] = SITE_URL . '/uploads/' . $ogFilename;
    
    // Clean up
    imagedestroy($src);
    imagedestroy($dst);
    imagedestroy($tmpImg);
    @unlink($testFilepath);
    @unlink($ogFilepath);
    
    $result['overall'] = 'SUCCESS - OG generation is working!';

} catch (Exception $e) {
    $result['error'] = $e->getMessage();
}

echo json_encode($result, JSON_PRETTY_PRINT);
