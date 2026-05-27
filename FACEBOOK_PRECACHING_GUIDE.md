# 🚀 ফেসবুক প্রি-ক্যাশিং মেকানিজম

## সমস্যা এবং সমাধান

### সমস্যা ছিল:
- ইউজার যখন প্রথমবার "Facebook-এ শেয়ার কর" বাটনে ক্লিক করে, Facebook ক্রলার তাৎক্ষণিক ছবিটি লোড করতে পারে না
- এর ফলে শেয়ার প্রিভিউতে সাদা স্ক্রিন বা খালি থাম্বনেইল দেখা যায়
- ছবিটি ক্যাশ করতে Facebook-এর কয়েক মিনিট সময় লাগে

### সমাধান:
আমরা একটি **প্রি-ক্যাশিং মেকানিজম** যোগ করেছি যা:
- রেজাল্ট জেনারেট হওয়ার সাথে সাথেই (ইউজার শেয়ারে ক্লিক করার আগেই) 
- ব্যাকগ্রাউন্ডে **Facebook Graph API** কল করে
- Facebook-কে Force Scrape করার জন্য বলে
- এর ফলে ইউজার শেয়ার বাটনে ক্লিক করলে, ছবিটি আগেই প্রি-ক্যাশড থাকে ✅

---

## প্রয়োজনীয় সেটআপ

### 1. Facebook App ID এবং Secret কনফিগার করুন

আপনার `includes/config.php` ফাইলে নিম্নলিখিত সেটিংস রয়েছে:

```php
define('FB_APP_ID', '1630000961394263');
define('FB_APP_SECRET', 'YOUR_FACEBOOK_APP_SECRET_HERE');
define('FB_API_VERSION', 'v18.0');
```

**গুরুত্বপূর্ণ**: আপনার Facebook App Secret দিয়ে `YOUR_FACEBOOK_APP_SECRET_HERE` প্রতিস্থাপন করুন।

### কোথায় পাবেন:
1. [Facebook Developers Dashboard](https://developers.facebook.com/apps) তে যান
2. আপনার App সিলেক্ট করুন
3. **Settings → Basic** তে গিয়ে App Secret দেখবেন (Hide/Show বাটন দিয়ে)
4. সেটিটি কপি করে config.php-এ পেস্ট করুন

---

## কাজের প্রক্রিয়া (Workflow)

```
┌─────────────────────────────────────────────────────────────────┐
│                        ইউজার স্ক্রিন                            │
├─────────────────────────────────────────────────────────────────┤
│  ① কুইজ শেষ → নাম ইনপুট → রেজাল্ট জেনারেট                     │
│                           ↓                                      │
│                  (ব্যাকগ্রাউন্ডে)                               │
│  ② ইমেজ আপলোড (preUploadImage)                                 │
│  ③ ডাটাবেসে সেভ করুন (ensureResultSaved)                      │
│                           ↓                                      │
│           🚀 ফেসবুক প্রি-ক্যাশিং শুরু হয়                      │
│           (Server Side + Client Side)                           │
│                           ↓                                      │
│  ④ ইউজার শেয়ার বাটনে ক্লিক করে                               │
│                           ↓                                      │
│  ✅ Facebook preview সাথে সাথে লোড হয়! (ছবি প্রি-ক্যাশড)      │
└─────────────────────────────────────────────────────────────────┘
```

---

## ইমপ্লিমেন্টেশন ডিটেইলস

### সার্ভার-সাইড (PHP)

#### ফাইল: `includes/facebook_precache.php` ✨ (নতুন)

এই ফাইলটি করে:
- **`facebookPrecacheUrl($url, $accessToken)`**: Facebook Graph API-কে কল করে URL স্ক্র্যাপ করার জন্য
- **`getFacebookAppAccessToken()`**: App ID এবং App Secret থেকে Access Token তৈরি করে
- **`precacheResultById($resultId)`**: Result ID থেকে শেয়ার URL তৈরি করে এবং প্রি-ক্যাশ করে

**API এন্ডপয়েন্টস:**
```bash
# রেজাল্ট ID দিয়ে প্রি-ক্যাশ করুন
POST /includes/facebook_precache.php
Content-Type: application/json
{
    "result_id": 123
}

# বা সরাসরি URL দিয়ে
POST /includes/facebook_precache.php
{
    "url": "https://example.com/share.php?res=123"
}
```

#### ফাইল: `includes/save_result.php` (পরিবর্তিত)

নতুন ফাংশন যোগ হয়েছে:
- **`triggerFacebookPrecacheAsync($resultId)`**: ব্যাকগ্রাউন্ডে প্রি-ক্যাশিং রিকোয়েস্ট পাঠায়
  - এটি মেইন রেসপন্সকে ব্লক করে না
  - কম নির্ভরযোগ্য কানেকশনেও কাজ করে (১ সেকেন্ড টাইমআউট)

**ফ্লো:**
```php
// রেজাল্ট সেভ হওয়ার পর...
$id = $pdo->lastInsertId();

// 🚀 ব্যাকগ্রাউন্ডে প্রি-ক্যাশিং ট্রিগার করুন
triggerFacebookPrecacheAsync((int)$id);

// সাথে সাথে রেজাল্ট রিটার্ন করুন (ব্লক না হয়ে)
echo json_encode(['id' => (int)$id, 'filename' => $filename]);
```

### ক্লায়েন্ট-সাইড (JavaScript)

#### ফাইল: `assets/js/generate.js` (পরিবর্তিত)

নতুন মেথড যোগ হয়েছে:
- **`triggerFacebookPrecaching(resultId)`**: ক্লায়েন্ট সাইড থেকে প্রি-ক্যাশিং রিকোয়েস্ট পাঠায়
  - Extra insurance: সার্ভার-সাইড trigger ছাড়াও নিশ্চিত করে
  - এরর হলেও মেইন ফ্লো ব্লক হয় না

**ফ্লো:**
```javascript
// রেজাল্ট সেভ করার পর...
const srj = await sr.json();
if (srj && srj.id) {
    this.state.result.id = srj.id;
    
    // 🚀 ক্লায়েন্ট সাইড থেকেও ট্রিগার করুন
    this.triggerFacebookPrecaching(srj.id);
    
    return true;
}
```

---

## যেভাবে কাজ করে

### Step 1: App Access Token তৈরি
```php
$token = FB_APP_ID . '|' . FB_APP_SECRET;
// উদাহরণ: "1630000961394263|abc123xyz789..."
```

### Step 2: Share URL তৈরি
```php
$shareUrl = "https://example.com/app/share.php?res=123";
```

### Step 3: Facebook Graph API কল
```php
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://graph.facebook.com/',
    CURLOPT_POSTFIELDS => http_build_query([
        'id' => $shareUrl,           // স্ক্র্যাপ করতে চাই এমন URL
        'scrape' => 'true',          // Force scrape করতে বলুন
        'access_token' => $token     // Auth টোকেন
    ]),
    // ...
]);
```

### Step 4: Facebook এর সার্ভার
Facebook আপনার share.php পেজ ভিজিট করে এবং Open Graph ট্যাগ পড়ে:
```html
<meta property="og:title" content="রেজাল্ট টাইটেল" />
<meta property="og:description" content="রেজাল্ট ডেসক্রিপশন" />
<meta property="og:image" content="https://example.com/uploads/share_1234.jpg" />
```

এবং এই তথ্য সে ক্যাশ করে রাখে। এরপর যখন ইউজার শেয়ার করে, Facebook সরাসরি ক্যাশ থেকে তথ্য নেয় ✅

---

## টেস্টিং করুন

### Facebook Sharing Debugger দিয়ে টেস্ট করুন

1. [Facebook Sharing Debugger](https://developers.facebook.com/tools/debug/sharing/) এ যান
2. আপনার শেয়ার URL পেস্ট করুন:
   ```
   https://example.com/app/share.php?res=123
   ```
3. "Fetch new sharing information" বাটনে ক্লিক করুন
4. ফলাফল দেখুন:
   - **Before Precaching**: মেটা ট্যাগ সঠিক কিন্তু ইমেজ নেই/খালি
   - **After Precaching**: সব মেটা ট্যাগ এবং ছবি সঠিক দেখায় ✅

### লগ ফাইলে চেক করুন

আপনার PHP log ফাইলে দেখবেন:
```
✅ Facebook Precache Success for Result ID: 123 - URL: https://example.com/app/share.php?res=123
```

---

## ট্রাবলশুটিং

### সমস্যা 1: "Facebook App Secret not configured"

**কারণ**: `config.php`-এ `FB_APP_SECRET` সেট করা হয়নি

**সমাধান**:
```php
// config.php এ দেখুন:
define('FB_APP_SECRET', 'YOUR_FACEBOOK_APP_SECRET_HERE');

// এটি প্রতিস্থাপন করুন আপনার আসল Secret দিয়ে:
define('FB_APP_SECRET', 'a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6');
```

### সমস্যা 2: "cURL error"

**কারণ**: সার্ভারে CURL এনাবল নেই অথবা নেটওয়ার্ক ইস্যু

**সমাধান**:
- হোস্টিং প্রোভাইডারকে CURL এনাবল করতে বলুন
- বা হোস্ট পরিবর্তন করুন যেখানে CURL আছে

### সমস্যা 3: ছবি এখনও স্টেট দেখায় শেয়ারে

**কারণ**: Share Page-এ Open Graph ট্যাগ সঠিকভাবে সেট নেই

**সমাধান**:
- [Facebook Sharing Debugger](https://developers.facebook.com/tools/debug/sharing/) ব্যবহার করুন
- Check করুন যে `app/share.php`-এ সঠিক og:image URL আছে

---

## ফাইলস চেঞ্জ সামারি

| ফাইল | পরিবর্তন | উদ্দেশ্য |
|------|---------|--------|
| `includes/facebook_precache.php` | ✨ **নতুন** | Facebook Graph API কল করে প্রি-ক্যাশিং |
| `includes/save_result.php` | 🔄 পরিবর্তিত | সেভ করার পর প্রি-ক্যাশিং ট্রিগার করে |
| `assets/js/generate.js` | 🔄 পরিবর্তিত | ক্লায়েন্ট সাইড থেকেও ট্রিগার করে |
| `includes/config.php` | ✅ কোন পরিবর্তন নেই | শুধু FB_APP_SECRET সেট করুন |

---

## নোট

- **সার্ভার-সাইড প্রি-ক্যাশিং** (save_result.php): প্রধান ট্রিগার
- **ক্লায়েন্ট-সাইড প্রি-ক্যাশিং** (generate.js): Extra insurance
- উভয়ই fail হলেও, User manually refresh করলে ছবি লোড হয়ে যায়
- Pre-caching সাধারণত ১০-১৫ সেকেন্ডে কমপ্লিট হয়

---

## সিকিউরিটি নোট

✅ **নিরাপদ**:
- App Secret সার্ভার-সাইড রাখা হয়েছে (client-side expose নেই)
- Facebook Graph API call verify করা হয়
- Timeout সেট আছে (১০ সেকেন্ড)

⚠️ **কিছু মনে রাখবেন**:
- App Secret কখনও client-side expose করবেন না
- config.php ফাইল সবসময় secure রাখুন (.env এ রাখা ভালো)

---

## সাপোর্ট

যদি সমস্যা হয়:
1. Browser Console দেখুন (F12 → Console tab)
2. Server logs চেক করুন
3. Facebook Sharing Debugger ব্যবহার করুন
4. [Facebook Developer Docs](https://developers.facebook.com/docs/plugins/share-dialog/) দেখুন
