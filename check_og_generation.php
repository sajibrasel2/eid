<?php
/**
 * check_og_generation.php
 * 
 * একটি সাধারণ টেস্ট ফাইল যা দেখায় OG ইমেজ জেনারেশন কাজ করছে কিনা
 */

header('Content-Type: application/json');

// Check if GD is available
$gdAvailable = extension_loaded('gd') && function_exists('imagecreatetruecolor');

// Try to create a simple test image
$testResult = [
    'gd_available' => $gdAvailable,
    'functions' => [
        'imagecreatetruecolor' => function_exists('imagecreatetruecolor'),
        'imagecreatefrompng' => function_exists('imagecreatefrompng'),
        'imagecreatefromjpeg' => function_exists('imagecreatefromjpeg'),
        'imagejpeg' => function_exists('imagejpeg'),
        'imagecopy' => function_exists('imagecopy'),
        'imagecopyresampled' => function_exists('imagecopyresampled'),
        'mime_content_type' => function_exists('mime_content_type'),
    ],
    'php_version' => phpversion(),
    'uploads_writable' => is_writable(__DIR__ . '/../uploads'),
];

// Try to actually create an OG image if GD is available
if ($gdAvailable) {
    try {
        // Create a test 1200x630 image
        $img = imagecreatetruecolor(1200, 630);
        
        if ($img) {
            // Fill with color
            $blue = imagecolorallocate($img, 0, 102, 204);
            imagefill($img, 0, 0, $blue);
            
            // Test file path
            $testFile = __DIR__ . '/../uploads/test_og_' . time() . '.jpg';
            
            // Try to save
            if (imagejpeg($img, $testFile, 85)) {
                $testResult['og_generation_test'] = 'SUCCESS - Image created at ' . basename($testFile);
                // Clean up
                unlink($testFile);
            } else {
                $testResult['og_generation_test'] = 'FAILED - Could not save JPEG';
            }
            
            imagedestroy($img);
        } else {
            $testResult['og_generation_test'] = 'FAILED - Could not create image resource';
        }
    } catch (Exception $e) {
        $testResult['og_generation_test'] = 'FAILED - ' . $e->getMessage();
    }
} else {
    $testResult['og_generation_test'] = 'SKIPPED - GD not available';
}

echo json_encode($testResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
