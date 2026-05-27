<?php
/**
 * কনফিগারেশন ফাইল - Viral Facebook Personality Quiz
 * 
 * আপনার Facebook App ID এবং অন্যান্য সেটিংস এখানে কনফিগার করুন।
 * Facebook App তৈরি করুন: https://developers.facebook.com
 */

// ========== Facebook App Configuration ==========
// আপনার Facebook App ID নিচে সেট করুন (App Dashboard থেকে কপি করুন)
define('FB_APP_ID', '1630000961394263');

// Facebook App Secret (যদি প্রয়োজন হয়, বর্তমানে JS SDK এর জন্য শুধু App ID দরকার)
define('FB_APP_SECRET', 'b33b1a0fba49b5c1a64eb7ee151d8233');

// Facebook API ভার্সন
define('FB_API_VERSION', 'v18.0');

// ========== Site Configuration ==========
// আপনার সাইটের পুরো URL (প্রোটোকল সহ)
// ডেপ্লয়মেন্টের সময় বর্তমান হোস্ট ও স্ক্রিপ্ট পাথ থেকে স্বয়ংক্রিয়ভাবে তৈরি করা হয়।
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptPath = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
if (basename($scriptPath) === 'app') {
    $scriptPath = dirname($scriptPath);
}
$scriptPath = rtrim($scriptPath, '/\\');
if ($scriptPath === '' || $scriptPath === '.') {
    define('SITE_URL', $protocol . '://' . $host);
} else {
    define('SITE_URL', $protocol . '://' . $host . $scriptPath);
}

// MySQL DB credentials
if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1') {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'eid_quiz');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'techandc_eid_quiz');
    define('DB_USER', 'techandc_bot');
    define('DB_PASS', '12345Sajibs6@');
}

// সাইটের নাম
define('SITE_NAME', 'Eid Personality Quiz');

// ========== Canvas Configuration ==========
// টেমপ্লেট ইমেজের সাইজ (পিক্সেলে)
define('CANVAS_WIDTH', 600);
define('CANVAS_HEIGHT', 600);

// প্রোফাইল পিকচারের পজিশন (টেমপ্লেট ইমেজ অনুযায়ী অ্যাডজাস্ট করুন)
define('PROFILE_X', 300);  // সেন্টার X
define('PROFILE_Y', 160);  // Y পজিশন (উপরে সরানো হয়েছে লম্বা টেক্সটের জন্য)
define('PROFILE_RADIUS', 60); // সার্কেলের রেডিয়াস

// নামের পজিশন
define('NAME_X', 300);
define('NAME_Y', 245);

// রেজাল্ট টেক্সটের পজিশন
define('RESULT_TITLE_X', 300);
define('RESULT_TITLE_Y', 310);
define('RESULT_DESC_X', 300);
define('RESULT_DESC_Y', 365);

// ========== Session Configuration ==========
session_start();

// ========== Optional Analytics ==========
// Facebook Pixel ID (set to '' to disable)
define('FB_PIXEL_ID', '');
// Google Analytics Measurement ID (GA4) e.g. 'G-XXXXXXX' (set to '' to disable)
define('GA_MEASUREMENT_ID', '');
