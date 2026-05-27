<?php
/**
 * জিও-টার্গেটিং মডিউল
 * 
 * ইউজারের দেশ ডিটেক্ট করে। নিচের অর্ডারে চেক করে:
 * 1. Cloudflare HTTP_CF_IPCOUNTRY হেডার
 * 2. PHP সেশনে ক্যাশ করা মান
 * 3. ip-api.com ফ্রি API (ফলব্যাক)
 */

function detectCountry(): string {
    // ডেভেলপমেন্ট ওভাররাইড: URL এ ?country=BD দিলে সেটি ব্যবহার হবে
    // উদাহরণ: http://localhost/site/?country=BD → বাংলা কন্টেন্ট দেখাবে
    if (isset($_GET['country']) && preg_match('/^[A-Z]{2}$/i', $_GET['country'])) {
        $country = strtoupper(trim($_GET['country']));
        $_SESSION['user_country'] = $country;
        return $country;
    }

    // স্টেপ ১: সেশন থেকে চেক করুন (প্রতি ভিজিটে API কল এড়াতে)
    if (isset($_SESSION['user_country'])) {
        return $_SESSION['user_country'];
    }

    $country = '';

    // স্টেপ ২: Cloudflare হেডার চেক করুন
    if (isset($_SERVER['HTTP_CF_IPCOUNTRY']) && !empty($_SERVER['HTTP_CF_IPCOUNTRY'])) {
        $country = strtoupper(trim($_SERVER['HTTP_CF_IPCOUNTRY']));
        // Cloudflare "XX" রিটার্ন করলে তা উপেক্ষা করুন (অজানা দেশ)
        if ($country === 'XX') {
            $country = '';
        }
    }

    // স্টেপ ৩: IP ডিটেকশন আগে চেষ্টা করুন, কারণ ব্রাউজারের ভাষা সবসময় যথার্থ নাও হতে পারে
    if (empty($country)) {
        $country = detectCountryByIPAPI();
    }

    // স্টেপ ৪: IP ডিটেকশন না দিলে ব্রাউজারের Accept-Language ব্যবহার করুন
    if (empty($country)) {
        $country = detectCountryFromAcceptLanguage();
    }

    // স্টেপ ৫: কোনো তথ্য না পেলে ডিফল্ট 'BD' সেট করুন
    if (empty($country)) {
        $country = 'BD';
    }

    // স্টেপ ৫: সেশনে ক্যাশ করে রাখুন (পরবর্তী রিকোয়েস্টের জন্য)
    $_SESSION['user_country'] = $country;

    return $country;
}

/**
 * ip-api.com ফ্রি API কল করে দেশের কোড রিটার্ন করে
 * ফ্রি ভার্সনে每分钟 45টি রিকোয়েস্টের লিমিট আছে
 */
function detectCountryByIPAPI(): string {
    $ip = getUserIP();
    
    // লোকালহোস্ট বা প্রাইভেট IP চেক করুন
    if (isPrivateIP($ip)) {
        return ''; // ডিফল্ট ব্যবহার করবে
    }

    $url = "http://ip-api.com/json/{$ip}?fields=countryCode";
    
    $response = false;

    // cURL ব্যবহার করুন (শেয়ার্ড হোস্টিংয়ে allow_url_fopen বন্ধ থাকলেও এটি কাজ করে)
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        curl_setopt($ch, CURLOPT_USERAGENT, 'ViralQuiz/1.0');
        $response = curl_exec($ch);
        curl_close($ch);
    } else {
        // ফলব্যাক: file_get_contents
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 3,
                'user_agent' => 'ViralQuiz/1.0'
            ]
        ]);
        $response = @file_get_contents($url, false, $context);
    }

    if ($response !== false) {
        $data = json_decode($response, true);
        if (isset($data['countryCode']) && !empty($data['countryCode'])) {
            return strtoupper($data['countryCode']);
        }
    }

    return '';
}

/**
 * ব্রাউজারের Accept-Language হেডার থেকে সম্ভাব্য দেশ নির্ণয় করুন
 *
 * এই ফাংশনটি শুধু লোকালহোস্ট/শেয়ার্ড হোস্টিং-এ IP ডিটেকশন ব্যর্থ হলে
 * ব্যবহার করা হবে।
 */
function detectCountryFromAcceptLanguage(): string {
    $header = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    if (empty($header)) {
        return '';
    }

    $parts = explode(',', $header);
    foreach ($parts as $part) {
        $lang = strtolower(trim($part));
        if (strpos($lang, 'pk') !== false) {
            return 'PK';
        }
        if (strpos($lang, 'ur') === 0) {
            return 'PK';
        }
        if (strpos($lang, 'bn') === 0) {
            return 'BD';
        }
        if (strpos($lang, 'hi') === 0 || strpos($lang, 'in') !== false) {
            return 'IN';
        }
        if (strpos($lang, 'sa') !== false) {
            return 'SA';
        }
        if (strpos($lang, 'us') !== false || strpos($lang, 'en-us') !== false) {
            return 'US';
        }
    }

    return '';
}

/**
 * ইউজারের রিয়েল IP অ্যাড্রেস বের করে
 * প্রাধান্য: Cloudflare → Forwarded → Remote Addr
 */
function getUserIP(): string {
    // Cloudflare IP
    if (isset($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        return $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    // সাধারণ ফরওয়ার্ডেড IP
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }
    if (isset($_SERVER['HTTP_X_REAL_IP'])) {
        return $_SERVER['HTTP_X_REAL_IP'];
    }
    if (isset($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    }

    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

/**
 * IP প্রাইভেট কিনা চেক করে
 */
function isPrivateIP(string $ip): bool {
    $private = [
        '127.0.0.0/8',
        '10.0.0.0/8',
        '172.16.0.0/12',
        '192.168.0.0/16',
        '::1/128',
        'fc00::/7'
    ];

    foreach ($private as $range) {
        if (ipInRange($ip, $range)) {
            return true;
        }
    }

    return false;
}

/**
 * IP রেঞ্জ চেক করার জন্য সহজ ফাংশন
 */
function ipInRange(string $ip, string $range): bool {
    if (strpos($range, '/') === false) {
        return $ip === $range;
    }

    list($subnet, $bits) = explode('/', $range);
    
    $isIpv6Ip = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6);
    $isIpv6Range = filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6);

    if ($isIpv6Ip !== $isIpv6Range) {
        return false;
    }

    if ($isIpv6Ip) {
        // IPv6
        return strpos($ip, $subnet) === 0;
    }

    // IPv4
    $ip = ip2long($ip);
    $subnet = ip2long($subnet);
    if ($ip === false || $subnet === false) {
        return false;
    }
    
    $mask = -1 << (32 - (int)$bits);
    $subnet &= $mask;

    return ($ip & $mask) === $subnet;
}

/**
 * কুইজ ডাটা লোড করে (দেশ অনুযায়ী)
 * 
 * লোডিং অর্ডার:
 * 1. data/countries/{COUNTRY_CODE}.json — নির্দিষ্ট দেশের কাস্টম কন্টেন্ট
 * 2. data/global_quiz.json — গ্লোবাল ফলব্যাক
 * 3. getDefaultQuizData() — হার্ডকোডেড ডিফল্ট
 * 
 * নতুন দেশ যোগ করতে: /data/countries/ ফোল্ডারে {COUNTRY_CODE}.json ফাইল তৈরি করুন।
 * উদাহরণ: ভারতের জন্য IN.json, পাকিস্তানের জন্য PK.json
 */
function loadQuizData(string $country): array {
    // স্টেপ ১: নির্দিষ্ট দেশের কাস্টম ফাইল চেক করুন
    $countryFile = __DIR__ . '/../data/countries/' . strtoupper($country) . '.json';
    if (file_exists($countryFile)) {
        $json = file_get_contents($countryFile);
        $data = json_decode($json, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $data;
        }
    }

    // স্টেপ ২: গ্লোবাল ফলব্যাক
    $globalFile = __DIR__ . '/../data/global_quiz.json';
    if (file_exists($globalFile)) {
        $json = file_get_contents($globalFile);
        $data = json_decode($json, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $data;
        }
    }

    // স্টেপ ৩: হার্ডকোডেড ডিফল্ট (সব ব্যর্থ হলে)
    return getDefaultQuizData();
}

/**
 * JSON ফাইল না থাকলে ডিফল্ট কুইজ ডাটা
 */
function getDefaultQuizData(): array {
    return [
        'lang' => 'en',
        'quiz_title' => 'Eid-ul-Adha Personality Test',
        'cta_start' => 'Start Quiz',
        'cta_login' => 'Continue with Facebook',
        'cta_share' => 'Share Result',
        'cta_download' => 'Download Image',
        'cta_retake' => 'Take Again',
        'sharing_text' => 'Check out my Eid Personality!',
        'questions' => [
            [
                'q' => 'What is your favorite Eid activity?',
                'options' => [
                    ['text' => 'Eating lots of meat', 'points' => 4],
                    ['text' => 'Meeting friends & family', 'points' => 3],
                    ['text' => 'Sleeping all day', 'points' => 1],
                    ['text' => 'Taking photos for Instagram', 'points' => 2]
                ]
            ],
            [
                'q' => 'What kind of Eid guest are you?',
                'options' => [
                    ['text' => 'Arrive early, leave late', 'points' => 3],
                    ['text' => 'Quick visit, many houses', 'points' => 4],
                    ['text' => 'Show up only for the food', 'points' => 2],
                    ['text' => 'Don\'t go out at all', 'points' => 1]
                ]
            ],
            [
                'q' => 'What do you do with the Eid meat?',
                'options' => [
                    ['text' => 'Grill everything immediately', 'points' => 3],
                    ['text' => 'Freeze for later', 'points' => 1],
                    ['text' => 'Share with all neighbors', 'points' => 4],
                    ['text' => 'Make a huge biryani', 'points' => 2]
                ]
            ],
            [
                'q' => 'Your Eid day mood in one word?',
                'options' => [
                    ['text' => 'HYPED! 🔥', 'points' => 4],
                    ['text' => 'Chill 😎', 'points' => 2],
                    ['text' => 'Sleepy 😴', 'points' => 1],
                    ['text' => 'Blessed 🙏', 'points' => 3]
                ]
            ]
        ],
        'results' => [
            [
                'min' => 4,
                'max' => 6,
                'title' => '😴 The Sleepy Guest',
                'description' => 'You come to Eid just to sleep on the sofa! Someone wakes you up only for the biryani.'
            ],
            [
                'min' => 7,
                'max' => 9,
                'title' => '📸 The Instagrammer',
                'description' => 'You take 50 photos of the meat before anyone can eat! Your story is full of Eid updates every 5 minutes.'
            ],
            [
                'min' => 10,
                'max' => 12,
                'title' => '🍖 The Meat Lover',
                'description' => 'You can identify which part of the animal each piece is from. Your plate is always 100% protein!'
            ],
            [
                'min' => 13,
                'max' => 16,
                'title' => '🤝 The Social Butterfly',
                'description' => 'You visit 30+ houses in one day! You need a GPS to track which houses you haven\'t visited yet.'
            ]
        ]
    ];
}
