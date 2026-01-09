# تعليمات تشغيل المشروع

## المتطلبات الأساسية
- PHP 8.1 أو أحدث
- Composer
- MySQL أو أي قاعدة بيانات مدعومة من Laravel

## خطوات التشغيل

### 1. تثبيت المكتبات
```bash
composer install
```

### 2. إنشاء ملف .env
```bash
cp .env.example .env
```

### 3. توليد مفتاح التطبيق
```bash
php artisan key:generate
```

### 4. تكوين قاعدة البيانات
افتح ملف `.env` وقم بتعديل إعدادات قاعدة البيانات:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=clinics_management
DB_USERNAME=root
DB_PASSWORD=
```

### 5. تشغيل Migrations
```bash
php artisan migrate
```

### 6. إنشاء رابط Storage (لرفع الملفات)
```bash
php artisan storage:link
```

### 7. تشغيل السيرفر
```bash
php artisan serve
```

الآن يمكنك الوصول للمشروع على: `http://localhost:8000`

## ملاحظات مهمة

### قاعدة البيانات
بعد تشغيل migrations، سيتم إنشاء الجداول التالية:
- `users` - المستخدمين (أطباء ومرضى)
- `doctors` - معلومات الأطباء
- `patients` - معلومات المرضى
- `doctor_patient` - العلاقة بين الأطباء والمرضى
- `available_times` - الأوقات المتاحة للأطباء
- `appointments` - المواعيد
- `heart_disease_predictions` - تنبؤات أمراض القلب

### API Endpoints
جميع الـ API endpoints موجودة في ملف `routes/api.php`
يمكنك الاطلاع على التوثيق الكامل في ملف `README_API.md`

### Authentication
المشروع يستخدم Laravel Sanctum للـ authentication
جميع الـ endpoints (عدا register و login) تتطلب Bearer Token

### نموذج الذكاء الاصطناعي
يمكن لنموذج الذكاء الاصطناعي استخدام endpoint التالي لتحديث نتيجة التنبؤ:
```
PUT /api/heart-disease-prediction/{id}/result
```

### رفع الملفات
الصور المرفوعة (صورة الهوية النقابية وصورة الشهادة) يتم حفظها في:
```
storage/app/public/doctors/syndicate_ids/
storage/app/public/doctors/certificates/
```

**تأكد من تشغيل `php artisan storage:link` لربط مجلد storage مع public**

## اختبار API
يمكنك استخدام Postman أو أي أداة أخرى لاختبار الـ API endpoints.

### مثال: تسجيل مستخدم جديد
```bash
POST http://localhost:8000/api/register
Content-Type: application/json

{
    "name": "دكتور أحمد",
    "email": "doctor@example.com",
    "password": "password",
    "password_confirmation": "password",
    "type": "doctor"
}
```

### مثال: تسجيل الدخول
```bash
POST http://localhost:8000/api/login
Content-Type: application/json

{
    "email": "doctor@example.com",
    "password": "password"
}
```

**استخدم الـ token المستلم في جميع الطلبات التالية:**
```
Authorization: Bearer {your_token_here}
```
