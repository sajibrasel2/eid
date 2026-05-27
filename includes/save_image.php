<?php
/**
 * save_image.php
 * 
 * Canvas থেকে জেনারেট করা ইমেজ সার্ভারে সেভ করে URL রিটার্ন করে।
 * ডুয়েল সাপোর্ট: FormData (blob) + JSON (base64)
 * 
 * FormData: POST (multipart) → $_FILES['image']
 *   অথবা
 * JSON:    POST → { "image": "data:image/jpeg;base64,..." }
 * 
 * রিটার্ন: { "url": "http://.../uploads/share_xxx.jpg" }
 */

header('Content-Type: application/json');
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$imageData = null;
$ext = 'jpg';

// ফরম্যাট ১: FormData (multipart) — blob আপলোড
if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $imageData = file_get_contents($_FILES['image']['tmp_name']);
}
// ফরম্যাট ২: JSON (base64) — canvas.toDataURL
else {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!empty($input['image'])) {
        // JPEG বা PNG base64 পার্স
        $ext = strpos($input['image'], 'image/png') !== false ? 'png' : 'jpg';
        $imageData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $input['image']));
    }
}

if (!$imageData || strlen($imageData) < 100) {
    http_response_code(400);
    echo json_encode(['error' => 'No valid image data']);
    exit;
}

// ইউনিক ফাইলনেম
$filename = 'share_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$uploadDir = __DIR__ . '/../uploads/';
$filepath = $uploadDir . $filename;

// Create uploads directory if it doesn't exist
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

// Save the original image
if (!file_put_contents($filepath, $imageData)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save original image']);
    exit;
}

// Generate OG image (1200x630) using GD (if available)
$ogFilename = 'og_' . $filename;
$ogFilepath = $uploadDir . $ogFilename;
$ogGenerated = false;
$ogGenerationError = '';

if (function_exists('imagecreatetruecolor')) {
    try {
        // Load source image - get MIME type safely
        $srcMime = 'image/jpeg'; // default
        if (function_exists('mime_content_type')) {
            $srcMime = @mime_content_type($filepath) ?: 'image/jpeg';
        } else {
            // fallback: check file extension
            $srcExt = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));
            if ($srcExt === 'png') $srcMime = 'image/png';
        }
        
        // Load source image
        $src = false;
        if ($srcMime === 'image/png') {
            $src = @imagecreatefrompng($filepath);
        } else {
            $src = @imagecreatefromjpeg($filepath);
        }
        
        if (!$src) {
            $ogGenerationError = 'Failed to load image from file (MIME: ' . $srcMime . ')';
        } else {
            $dstW = 1200; $dstH = 630;
            $dst = imagecreatetruecolor($dstW, $dstH);
            
            if (!$dst) {
                $ogGenerationError = 'Failed to create destination image (1200x630)';
                imagedestroy($src);
            } else {
                // Fill with white background
                $white = imagecolorallocate($dst, 255, 255, 255);
                imagefill($dst, 0, 0, $white);

                $srcW = imagesx($src);
                $srcH = imagesy($src);

                // Cover resize: scale and center-crop
                $scale = max($dstW / $srcW, $dstH / $srcH);
                $newW = (int)($srcW * $scale);
                $newH = (int)($srcH * $scale);
                $tmpImg = imagecreatetruecolor($newW, $newH);
                
                if (!$tmpImg) {
                    $ogGenerationError = 'Failed to create temporary image (' . $newW . 'x' . $newH . ')';
                    imagedestroy($dst);
                    imagedestroy($src);
                } else {
                    // preserve PNG transparency if needed
                    if ($srcMime === 'image/png') {
                        imagealphablending($tmpImg, false);
                        imagesavealpha($tmpImg, true);
                        $transparent = imagecolorallocatealpha($tmpImg, 0, 0, 0, 127);
                        imagefilledrectangle($tmpImg, 0, 0, $newW, $newH, $transparent);
                    }
                    
                    $copySuccess = @imagecopyresampled($tmpImg, $src, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);
                    if (!$copySuccess) {
                        $ogGenerationError = 'Failed to copy resampled image';
                    } else {
                        // center crop to dst
                        $srcX = (int)(($newW - $dstW) / 2);
                        $srcY = (int)(($newH - $dstH) / 2);
                        $cropSuccess = @imagecopy($dst, $tmpImg, 0, 0, $srcX, $srcY, $dstW, $dstH);
                        if (!$cropSuccess) {
                            $ogGenerationError = 'Failed to center crop image';
                        } else {
                            // Save as JPEG
                            $saveSuccess = @imagejpeg($dst, $ogFilepath, 85);
                            if (!$saveSuccess) {
                                $ogGenerationError = 'Failed to save JPEG to ' . $ogFilepath;
                                // Check permissions
                                if (!is_writable($uploadDir)) {
                                    $ogGenerationError .= ' (uploads directory not writable)';
                                }
                            } else if (file_exists($ogFilepath)) {
                                $ogGenerated = true;
                            } else {
                                $ogGenerationError = 'JPEG save reported success but file not found';
                            }
                        }
                    }

                    imagedestroy($tmpImg);
                    imagedestroy($dst);
                    imagedestroy($src);
                }
            }
        }
    } catch (Exception $e) {
        // log error for debugging but continue
        $ogGenerationError = 'Exception: ' . $e->getMessage();
        error_log('OG image generation error: ' . $ogGenerationError);
    }
} else {
    $ogGenerationError = 'GD library functions not available';
}

// If OG generation failed, log it
if (!$ogGenerated && !empty($ogGenerationError)) {
    error_log('OG generation failed for ' . $filename . ': ' . $ogGenerationError);
}

echo json_encode([
    'url'      => rtrim(SITE_URL, '/') . '/uploads/' . $filename,
    'filename' => $filename,
    'og_url'   => $ogGenerated && file_exists($ogFilepath) ? (rtrim(SITE_URL, '/') . '/uploads/' . $ogFilename) : (rtrim(SITE_URL, '/') . '/uploads/' . $filename),
    'og_generated' => $ogGenerated,
    'og_generation_error' => $ogGenerationError,
    'size'     => strlen($imageData),
    'gd_available' => function_exists('imagecreatetruecolor'),
    'uploads_writable' => is_writable($uploadDir)
]);
