# حل مشكلة Composer Cache و Timeout

## المشكلة الحالية:
1. **خطأ Cache:** ملفات مؤقتة مقفلة في مجلد Composer cache
2. **خطأ Timeout:** انتهاء الوقت عند تنزيل بعض المكتبات (خاصة fakerphp/faker)

## الحلول الموصى بها:

### الحل 1: تجاهل مشكلة Cache (الأسهل)

مشكلة cache ليست مشكلة كبيرة - يمكن المتابعة بدونها.

**الخطوات:**
1. **توقف عن عملية composer install الحالية:**
   - اضغط `Ctrl + C` في Terminal

2. **احذف composer.lock و vendor:**
   ```powershell
   Remove-Item composer.lock -ErrorAction SilentlyContinue
   Remove-Item vendor -Recurse -Force -ErrorAction SilentlyContinue
   ```

3. **قم بالتثبيت بدون استخدام cache:**
   ```powershell
   composer install --no-cache --no-interaction
   ```

### الحل 2: تثبيت بدون Dev Dependencies (أسرع)

إذا كنت تريد فقط تشغيل المشروع وليس تطويره:

```powershell
# احذف الملفات القديمة
Remove-Item composer.lock -ErrorAction SilentlyContinue
Remove-Item vendor -Recurse -Force -ErrorAction SilentlyContinue

# ثبت المكتبات الأساسية فقط
composer install --no-dev --no-cache --no-interaction
```

### الحل 3: إصلاح مشكلة Cache (إذا أردت)

1. **أغلق Antivirus مؤقتاً** (إذا كان لديك)

2. **أو غير إعدادات Composer:**
   ```powershell
   composer config cache-dir "C:\temp\composer-cache"
   ```

3. **أو استخدم cache مختلف:**
   ```powershell
   composer install --no-cache
   ```

### الحل 4: استخدام VPN أو تغيير DNS

إذا كانت المشكلة في الاتصال بالإنترنت:

1. **استخدم VPN** أو
2. **غير DNS إلى Google DNS:**
   - DNS: 8.8.8.8
   - DNS ثانوي: 8.8.4.4

### الحل 5: تثبيت المكتبات الأساسية فقط

إذا استمرت المشاكل، يمكن تثبيت المكتبات الأساسية يدوياً:

```powershell
composer require laravel/framework:^10.10 --no-interaction
composer require laravel/sanctum:^3.3 --no-interaction
composer require guzzlehttp/guzzle:^7.2 --no-interaction
```

---

## بعد التثبيت الناجح:

1. **توليد مفتاح التطبيق:**
   ```powershell
   php artisan key:generate
   ```

2. **إنشاء ملف .env:**
   ```powershell
   Copy-Item .env.example .env
   ```

3. **تشغيل Migrations:**
   ```powershell
   php artisan migrate
   ```

4. **إنشاء رابط Storage:**
   ```powershell
   php artisan storage:link
   ```

5. **تشغيل السيرفر:**
   ```powershell
   php artisan serve
   ```

---

## ملاحظات مهمة:

- ✅ **تم إزالة المكتبات المشكوك فيها** من composer.json:
  - fakerphp/faker
  - mockery/mockery
  - nunomaduro/collision
  - spatie/laravel-ignition

- ✅ **تم زيادة timeout** إلى 1200 ثانية

- ✅ **تم الاحتفاظ فقط بـ phpunit** في require-dev (للاختبارات)

---

## إذا استمرت المشاكل:

1. **تحقق من اتصال الإنترنت:**
   ```powershell
   ping github.com
   ```

2. **تحقق من إعدادات Firewall**

3. **جرب استخدام Hotspot من الهاتف** (لتغيير الشبكة)

4. **أو استخدم Composer من خلال Proxy:**
   ```powershell
   composer config http-proxy http://proxy.example.com:8080
   ```

---

**آخر تحديث:** 2024-01-01

