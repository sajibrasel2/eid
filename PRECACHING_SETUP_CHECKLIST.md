# ✅ ফেসবুক প্রি-ক্যাশিং সেটআপ চেকলিস্ট

## 1️⃣ Facebook App Setup

### যা করতে হবে:

- [ ] [Facebook Developers Dashboard](https://developers.facebook.com/apps) এ লগইন করুন
- [ ] আপনার App সিলেক্ট করুন (অথবা নতুন তৈরি করুন)
- [ ] **Settings → Basic** এ যান
- [ ] **App ID** নোট করুন (এটি ইতিমধ্যে config.php এ আছে)
- [ ] **App Secret** দেখান এবং নোট করুন
- [ ] **App Domains** যোগ করুন (আপনার সাইটের ডোমেইন)
  - উদাহরণ: `example.com`
- [ ] **Website URL** সেট করুন
  - উদাহরণ: `https://example.com/`

---

## 2️⃣ কোড কনফিগারেশন

### `includes/config.php` এ এডিট করুন:

```php
// ⬇️ এই লাইনটি খুঁজে পান:
define('FB_APP_SECRET', 'YOUR_FACEBOOK_APP_SECRET_HERE');

// ⬆️ এটি এভাবে পরিবর্তন করুন (আপনার Secret দিয়ে):
define('FB_APP_SECRET', 'a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6');
```

---

## 3️⃣ সার্ভার চেক করুন

### cURL এনাবল আছে কিনা চেক করুন:

```bash
# Terminal/Command Prompt এ চালান:
php -m | grep curl

# বা এই PHP ফাইল তৈরি করুন এবং ব্রাউজারে ভিজিট করুন:
```

**test_curl.php:**
```php
<?php
if (extension_loaded('curl')) {
    echo "✅ cURL is enabled!";
} else {
    echo "❌ cURL is NOT enabled. Contact your hosting provider.";
}
?>
```

---

## 4️⃣ ট্যাগ চেক করুন

### Open Graph Tags আছে কিনা যাচাই করুন:

**File: `app/share.php`**

খোঁজ করুন এই মেটা ট্যাগগুলো:
```html
<meta property="og:title" content="...">
<meta property="og:description" content="...">
<meta property="og:image" content="...">
<meta property="og:url" content="...">
```

যদি নেই, তাহলে অন্য কোনো সমস্যা আছে। আমাদের কাছে ফিরিয়ে লিখুন।

---

## 5️⃣ টেস্ট করুন

### Option 1: Facebook Sharing Debugger

1. [Facebook Sharing Debugger](https://developers.facebook.com/tools/debug/sharing/) এ যান
2. এই URL পেস্ট করুন (আপনার ডোমেইন দিয়ে প্রতিস্থাপন করুন):
   ```
   https://YOUR_DOMAIN.com/app/share.php?res=1
   ```
3. "Fetch new sharing information" ক্লিক করুন
4. দেখুন:
   - ✅ Title দেখা যায়?
   - ✅ Description দেখা যায়?
   - ✅ Image থাম্বনেইল দেখা যায়?

### Option 2: Manual Test

1. একটি কুইজ খেলুন এবং রেজাল্ট তৈরি করুন
2. Facebook এ শেয়ার করুন
3. দেখুন Preview-এ ছবি থাকে কিনা

---

## 6️⃣ Debugging (যদি সমস্যা হয়)

### Log ফাইল চেক করুন:

**Linux/Mac:**
```bash
tail -f /var/log/apache2/error.log    # Apache
tail -f /var/log/php.log              # PHP
```

**Windows:**
```
C:\xampp\apache\logs\error.log
C:\xampp\php\logs\php_errors.log
```

### PHP Error Display এনাবল করুন:

**একটি debug page তৈরি করুন:**
```php
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/config.php';

echo "<h2>Debug Info</h2>";
echo "Site URL: " . SITE_URL . "<br>";
echo "FB App ID: " . FB_APP_ID . "<br>";
echo "FB App Secret: " . (empty(FB_APP_SECRET) || FB_APP_SECRET === 'YOUR_FACEBOOK_APP_SECRET_HERE' ? '❌ NOT SET' : '✅ SET') . "<br>";
echo "cURL Enabled: " . (extension_loaded('curl') ? '✅ YES' : '❌ NO') . "<br>";
?>
```

---

## 7️⃣ সমস্যা সমাধান

| সমস্যা | সমাধান |
|--------|--------|
| "App Secret not configured" | config.php এ FB_APP_SECRET সেট করুন |
| "cURL error" | হোস্টিং প্রোভাইডারকে cURL এনাবল করতে বলুন |
| "HTTP 401 unauthorized" | App Secret ভুল হয়েছে |
| "HTTP 400 bad request" | URL ভুল হয়েছে অথবা Share Page এ OG ট্যাগ নেই |
| Image এখনও blank দেখায় | Sharing Debugger থেকে manually "Scrape again" ক্লিক করুন |
| কিছুই কাজ করছে না | Browser console (F12) এবং server logs চেক করুন |

---

## 8️⃣ নিশ্চিত করুন

- [ ] App Secret config.php এ সেট করা হয়েছে
- [ ] সার্ভারে cURL এনাবল আছে
- [ ] `app/share.php` এ OG ট্যাগ আছে
- [ ] Facebook Sharing Debugger এ ছবি দেখা যায়
- [ ] একটি রেজাল্ট তৈরি করুন এবং শেয়ার করুন টেস্ট করার জন্য

---

## সফল কনফিগারেশনের চিহ্ন ✅

যখন সবকিছু সঠিকভাবে সেটআপ হবে:

1. ইউজার কুইজ শেষ করে
2. ব্যাকগ্রাউন্ডে ছবি আপলোড হয়
3. Server-side এবং Client-side উভয়ই প্রি-ক্যাশিং ট্রিগার হয়
4. ইউজার শেয়ার বাটনে ক্লিক করে
5. Facebook থেকে **সাথে সাথেই** রিচ preview লোড হয় ছবি সহ! 🎉

---

## হেল্প চাইলে

এই সব চেক করুন:
1. Error messages দেখুন (Browser + Server logs)
2. Facebook Sharing Debugger ব্যবহার করুন
3. এই guide আবার পড়ুন (মিস করেছেন কোনো কিছু?)
