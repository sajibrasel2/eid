<?php
/**
 * upload_diagnostic.php
 * 
 * Complete diagnostic for image upload issues
 * Checks permissions, directory existence, PHP configuration, etc.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=UTF-8');

$diagnostics = [];

// 1. Check if uploads directory exists
$uploadsDir = __DIR__ . '/../uploads';
$diagnostics['uploads_dir_exists'] = [
    'test' => 'Uploads directory exists',
    'result' => is_dir($uploadsDir),
    'value' => $uploadsDir
];

// 2. Check if readable
$diagnostics['uploads_dir_readable'] = [
    'test' => 'Uploads directory is readable',
    'result' => is_readable($uploadsDir),
];

// 3. Check if writable
$diagnostics['uploads_dir_writable'] = [
    'test' => 'Uploads directory is writable',
    'result' => is_writable($uploadsDir),
];

// 4. Get directory permissions
if (is_dir($uploadsDir)) {
    $perms = substr(sprintf('%o', fileperms($uploadsDir)), -4);
    $diagnostics['uploads_dir_perms'] = [
        'test' => 'Directory permissions',
        'result' => $perms,
        'octal' => decoct(fileperms($uploadsDir))
    ];
    
    // 5. List files in directory
    if (is_readable($uploadsDir)) {
        $files = array_diff(scandir($uploadsDir), ['.', '..']);
        $diagnostics['files_count'] = [
            'test' => 'Number of files in uploads',
            'result' => count($files),
            'recent_files' => array_slice($files, 0, 5)
        ];
    }
}

// 6. Check PHP configuration
$diagnostics['php_config'] = [
    'test' => 'PHP configuration',
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_file_uploads' => ini_get('max_file_uploads'),
    'file_uploads_enabled' => ini_get('file_uploads') ? 'Yes' : 'No',
];

// 7. Check GD library
$diagnostics['gd_library'] = [
    'test' => 'GD Library for image processing',
    'available' => extension_loaded('gd'),
    'imagecreatetruecolor' => function_exists('imagecreatetruecolor'),
    'imagejpeg' => function_exists('imagejpeg'),
];

// 8. Try to create a test file
if (is_writable($uploadsDir)) {
    $testFile = $uploadsDir . '/test_' . time() . '.txt';
    $writeSuccess = @file_put_contents($testFile, 'test');
    
    $diagnostics['write_test'] = [
        'test' => 'Can write files to uploads',
        'result' => $writeSuccess !== false,
        'test_file' => basename($testFile)
    ];
    
    // Clean up test file
    if (file_exists($testFile)) {
        @unlink($testFile);
    }
} else {
    $diagnostics['write_test'] = [
        'test' => 'Can write files to uploads',
        'result' => false,
        'reason' => 'Directory not writable'
    ];
}

// 9. Test actual image creation and save
if (function_exists('imagecreatetruecolor')) {
    $testImagePath = $uploadsDir . '/test_image_' . time() . '.jpg';
    
    $img = @imagecreatetruecolor(100, 100);
    if ($img) {
        $white = imagecolorallocate($img, 255, 255, 255);
        imagefill($img, 0, 0, $white);
        
        $saveSuccess = @imagejpeg($img, $testImagePath, 85);
        
        $diagnostics['gd_write_test'] = [
            'test' => 'Can create and save images with GD',
            'result' => $saveSuccess,
            'file_created' => file_exists($testImagePath),
            'test_image' => basename($testImagePath)
        ];
        
        // Clean up
        imagedestroy($img);
        if (file_exists($testImagePath)) {
            @unlink($testImagePath);
        }
    } else {
        $diagnostics['gd_write_test'] = [
            'test' => 'Can create and save images with GD',
            'result' => false,
            'reason' => 'Could not create image resource'
        ];
    }
}

// 10. Check database connection
require_once __DIR__ . '/../includes/config.php';
try {
    require_once __DIR__ . '/../includes/db.php';
    $pdo = getPDO();
    if ($pdo) {
        $stmt = $pdo->query('SELECT COUNT(*) as count FROM results');
        $row = $stmt->fetch();
        $diagnostics['database'] = [
            'test' => 'Database connection',
            'result' => true,
            'results_count' => $row ? $row['count'] : 'unknown'
        ];
    }
} catch (Exception $e) {
    $diagnostics['database'] = [
        'test' => 'Database connection',
        'result' => false,
        'error' => $e->getMessage()
    ];
}

// 11. Check current user/process owner
if (function_exists('posix_getuid')) {
    $uid = posix_getuid();
    $pwinfo = posix_getpwuid($uid);
    $diagnostics['process_owner'] = [
        'test' => 'PHP process owner',
        'uid' => $uid,
        'user' => $pwinfo ? $pwinfo['name'] : 'unknown'
    ];
}

// Return comprehensive JSON
echo json_encode($diagnostics, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
