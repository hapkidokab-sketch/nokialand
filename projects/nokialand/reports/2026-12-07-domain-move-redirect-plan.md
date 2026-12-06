# نقشه‌ی انتقال nokialand.net → nokialand.com (2026-12-07)

## وضعیت فعلی (GSC nokialand.net، Chrome کاربر)
- Crawl stats ۹۰ روز: DNS error ۴۸٪، robots.txt not available ۴۵٪، 200 فقط ۲٪، **۰ ریدایرکت**.
- Change of Address ثبت نشده. حساب حالا روی هر دو property «delegated owner» است (2026-12-07).

## بررسی مسیرها
همه‌ی ۱۶۱ مسیر .net که در ۱۶ ماه کلیک داشته‌اند روی nokialand.com تست شد (fetch از خود دامنه):
- **۱۵۱ مسیر دقیقاً با همان آدرس روی .com 200 و index هستند** → یک ریدایرکت کلی «همان مسیر» کافی است.
- استثناها (کم‌اهمیت):

| کلیک ۱۶ ماه | مسیر قدیم | روی .com |
|---|---|---|
| 30 | /login-signup/ | → /panel-dashboard/ (noindex، صفحه‌ی ورود؛ اشکال ندارد) |
| 5 | /order-tracking-2/ | 200 noindex |
| 4 | /peyk-submit/ | 200 noindex |
| 3 | /plus | → /plus/ |
| 0 | /compare/ ، /wishlist/ ، /cf7jb-result/ | 200 noindex |
| 0 | /product/nokia-1280-mobile-battery/ | 404 → پیشنهاد: دسته‌ی لوازم جانبی |
| 0 | /product/nokia-2660-4g/ | 404 → پیشنهاد: /product/mobile-nokia-2660-4g/ |

## قانون ریدایرکت (یکی از این‌ها، بسته به جایی که DNS دامنه‌ی .net وصل می‌شود)

**cPanel → Redirects:** Type = Permanent (301)، دامنه = nokialand.net، آدرس = `https://nokialand.com/`،
گزینه‌ی «Redirect with or without www» و **«Wild Card Redirect»** روشن (تا مسیر حفظ شود).

**.htaccess (هاستی که .net روی آن پارک/Alias است، بالای فایل):**
```apache
RewriteEngine On
RewriteCond %{HTTP_HOST} ^(www\.)?nokialand\.net$ [NC]
RewriteRule ^(.*)$ https://nokialand.com/$1 [R=301,L]
```

**nginx:**
```nginx
server {
    listen 80; listen 443 ssl;
    server_name nokialand.net www.nokialand.net;
    # ssl_certificate ... (گواهی برای nokialand.net لازم است تا https قدیمی هم ریدایرکت شود)
    return 301 https://nokialand.com$request_uri;
}
```

**Cloudflare (اگر DNS .net آنجاست):** Rules → Redirect Rules → hostname در (nokialand.net, www.nokialand.net)
→ Dynamic: `concat("https://nokialand.com", http.request.uri.path)`، 301، Preserve query string.

پرهیز: «Domain forwarding» پنل ثبت دامنه معمولاً 302 یا فریم است و مسیر را نگه نمی‌دارد.

## بعد از اجرا
1. تست ۲۰ آدرس پرکلیک (http/https، با و بی www) → هر کدام یک 301 به همان مسیر روی .com.
2. Search Console → nokialand.net → Settings → Change of address → nokialand.com → Validate & Update.
3. دامنه‌ی .net حداقل ۱ سال (بهتر همیشه) تمدید و ریدایرکت فعال بماند.
4. پایش هفتگی ۳ ماه: Crawl stats .net (301 غالب)، کلیک .com.
