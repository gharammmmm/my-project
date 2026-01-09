# توثيق قاعدة البيانات - نظام إدارة العيادات

هذا الملف يوثق جميع الجداول التي تم بناؤها في نظام إدارة العيادات من البداية حتى النهاية.

---

## ترتيب الجداول حسب تاريخ الإنشاء

### 1. جدول المستخدمين (users)
**الملف:** `2014_10_12_000000_create_users_table.php`

**الوصف:** الجدول الأساسي لتخزين معلومات المستخدمين في النظام.

**الحقول:**
- `id` - المعرف الفريد
- `name` - اسم المستخدم
- `email` - البريد الإلكتروني (فريد)
- `email_verified_at` - تاريخ التحقق من البريد
- `password` - كلمة المرور
- `remember_token` - رمز التذكر
- `created_at` - تاريخ الإنشاء
- `updated_at` - تاريخ التحديث

---

### 2. إضافة نوع المستخدم (users - تعديل)
**الملف:** `2024_01_01_000001_add_type_to_users_table.php`

**الوصف:** إضافة عمود `type` لتحديد نوع المستخدم.

**الحقول المضافة:**
- `type` - نوع المستخدم (enum: 'doctor', 'patient') - القيمة الافتراضية: 'patient'

---

### 3. جدول الأطباء (doctors)
**الملف:** `2024_01_01_000002_create_doctors_table.php`

**الوصف:** جدول لتخزين المعلومات الإضافية للأطباء.

**الحقول:**
- `id` - المعرف الفريد
- `user_id` - المعرف الخارجي المرتبط بجدول users (مع cascade delete)
- `specialization` - الاختصاص الطبي
- `university` - الجامعة المتخرج منها
- `graduation_year` - سنة التخرج
- `years_of_experience` - عدد سنوات الخبرة
- `syndicate_id_photo` - صورة الهوية النقابية
- `certificate_photo` - صورة الشهادة
- `created_at` - تاريخ الإنشاء
- `updated_at` - تاريخ التحديث

**العلاقات:**
- علاقة many-to-one مع جدول `users`

---

### 4. جدول المرضى (patients)
**الملف:** `2024_01_01_000003_create_patients_table.php`

**الوصف:** جدول لتخزين المعلومات الإضافية للمرضى.

**الحقول:**
- `id` - المعرف الفريد
- `user_id` - المعرف الخارجي المرتبط بجدول users (مع cascade delete)
- `gender` - الجنس (enum: 'male', 'female')
- `age` - العمر
- `mobile_number` - رقم الموبايل
- `medical_history` - التاريخ المرضي
- `created_at` - تاريخ الإنشاء
- `updated_at` - تاريخ التحديث

**العلاقات:**
- علاقة many-to-one مع جدول `users`

---

### 5. جدول العلاقة بين الأطباء والمرضى (doctor_patient)
**الملف:** `2024_01_01_000004_create_doctor_patient_table.php`

**الوصف:** جدول pivot لربط الأطباء بالمرضى (علاقة many-to-many).

**الحقول:**
- `id` - المعرف الفريد
- `doctor_id` - المعرف الخارجي المرتبط بجدول users (للطبيب)
- `patient_id` - المعرف الخارجي المرتبط بجدول users (للمريض)
- `created_at` - تاريخ الإنشاء
- `updated_at` - تاريخ التحديث

**القيود:**
- `unique(['doctor_id', 'patient_id'])` - منع تكرار العلاقة بين نفس الطبيب والمريض
- `cascade delete` - عند حذف الطبيب أو المريض، يتم حذف العلاقة تلقائياً

**العلاقات:**
- علاقة many-to-many بين الأطباء والمرضى

---

### 6. جدول الأوقات المتاحة (available_times)
**الملف:** `2024_01_01_000005_create_available_times_table.php`

**الوصف:** جدول لتخزين الأوقات المتاحة لكل طبيب.

**الحقول:**
- `id` - المعرف الفريد
- `doctor_id` - المعرف الخارجي المرتبط بجدول users (للطبيب)
- `date` - التاريخ
- `time` - الوقت
- `is_booked` - هل تم الحجز (القيمة الافتراضية: false)
- `created_at` - تاريخ الإنشاء
- `updated_at` - تاريخ التحديث

**العلاقات:**
- علاقة many-to-one مع جدول `users` (للطبيب)

---

### 7. جدول المواعيد (appointments)
**الملف:** `2024_01_01_000006_create_appointments_table.php`

**الوصف:** جدول لتخزين مواعيد المرضى مع الأطباء.

**الحقول:**
- `id` - المعرف الفريد
- `doctor_id` - المعرف الخارجي المرتبط بجدول users (للطبيب)
- `patient_id` - المعرف الخارجي المرتبط بجدول users (للمريض)
- `available_time_id` - المعرف الخارجي المرتبط بجدول available_times
- `appointment_date` - تاريخ الموعد
- `appointment_time` - وقت الموعد
- `status` - حالة الموعد (enum: 'pending', 'confirmed', 'completed', 'cancelled') - القيمة الافتراضية: 'pending'
- `created_at` - تاريخ الإنشاء
- `updated_at` - تاريخ التحديث

**العلاقات:**
- علاقة many-to-one مع جدول `users` (للطبيب)
- علاقة many-to-one مع جدول `users` (للمريض)
- علاقة many-to-one مع جدول `available_times`

---

### 8. جدول تنبؤات أمراض القلب (heart_disease_predictions)
**الملف:** `2024_01_01_000007_create_heart_disease_predictions_table.php`

**الوصف:** جدول لتخزين بيانات تنبؤات أمراض القلب للمرضى.

**الحقول:**
- `id` - المعرف الفريد
- `patient_id` - المعرف الخارجي المرتبط بجدول users (للمريض)
- `age` - العمر
- `sex` - الجنس (enum: 'M', 'F')
- `chest_pain_type` - نوع ألم الصدر (enum: 'TA', 'ATA', 'NAP', 'ASY')
- `resting_bp` - ضغط الدم أثناء الراحة
- `cholesterol` - الكوليسترول
- `fasting_bs` - سكر الدم أثناء الصيام (enum: 0, 1)
- `resting_ecg` - نتائج تخطيط القلب أثناء الراحة (enum: 'Normal', 'ST', 'LVH')
- `max_hr` - الحد الأقصى لمعدل ضربات القلب
- `exercise_angina` - ذبحة صدرية أثناء التمرين (enum: 'N', 'Y')
- `oldpeak` - انخفاض ST (decimal: 5,2)
- `st_slope` - منحنى ST (enum: 'Up', 'Flat', 'Down')
- `prediction_result` - نتيجة التنبؤ (enum: 0, 1)
- `created_at` - تاريخ الإنشاء
- `updated_at` - تاريخ التحديث

**العلاقات:**
- علاقة many-to-one مع جدول `users` (للمريض)

---

## ملخص الجداول

| رقم | اسم الجدول | الوصف | عدد الحقول |
|-----|-----------|-------|------------|
| 1 | users | جدول المستخدمين الأساسي | 8 |
| 2 | doctors | معلومات الأطباء | 9 |
| 3 | patients | معلومات المرضى | 7 |
| 4 | doctor_patient | ربط الأطباء بالمرضى | 5 |
| 5 | available_times | الأوقات المتاحة للأطباء | 6 |
| 6 | appointments | المواعيد | 8 |
| 7 | heart_disease_predictions | تنبؤات أمراض القلب | 16 |

---

## العلاقات بين الجداول

```
users (المستخدمون)
├── doctors (الأطباء) - one-to-one
├── patients (المرضى) - one-to-one
├── doctor_patient (العلاقات) - many-to-many
├── available_times (الأوقات المتاحة) - one-to-many (للأطباء)
├── appointments (المواعيد) - one-to-many (للأطباء والمرضى)
└── heart_disease_predictions (التنبؤات) - one-to-many (للمرضى)
```

---

## ملاحظات مهمة

1. جميع الجداول تستخدم `timestamps()` لتسجيل تاريخ الإنشاء والتحديث.
2. جميع العلاقات الخارجية تستخدم `onDelete('cascade')` للحفاظ على سلامة البيانات.
3. جدول `doctor_patient` يحتوي على قيد `unique` لمنع تكرار العلاقة.
4. جدول `users` يحتوي على حقل `type` لتحديد نوع المستخدم (طبيب أو مريض).
5. جدول `appointments` يحتوي على حالات متعددة للمواعيد (pending, confirmed, completed, cancelled).

---

## تاريخ الإنشاء

تم إنشاء جميع الجداول في تاريخ: **2024-01-01**

---

**آخر تحديث:** 2024-01-01

