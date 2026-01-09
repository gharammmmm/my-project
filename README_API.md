# Clinics Management API Documentation

## Base URL
```
/api
```

## Authentication
جميع الـ endpoints (عدا register و login) تتطلب Bearer Token في Header:
```
Authorization: Bearer {token}
```

---

## Authentication Endpoints

### 1. Register (تسجيل مستخدم جديد)
```
POST /api/register
```

**Body:**
```json
{
    "name": "اسم المستخدم",
    "email": "email@example.com",
    "password": "password",
    "password_confirmation": "password",
    "type": "doctor" // أو "patient"
}
```

### 2. Login (تسجيل الدخول)
```
POST /api/login
```

**Body:**
```json
{
    "email": "email@example.com",
    "password": "password"
}
```

**Response:**
```json
{
    "message": "تم تسجيل الدخول بنجاح",
    "user": {...},
    "token": "token_here"
}
```

### 3. Logout (تسجيل الخروج)
```
POST /api/logout
```

### 4. Get Current User (الحصول على معلومات المستخدم الحالي)
```
GET /api/me
```

---

## Doctor Endpoints

### 1. Get Doctor Info (الحصول على معلومات الطبيب)
```
GET /api/doctor/info
```

### 2. Update Doctor Info (تحديث معلومات الطبيب)
```
PUT /api/doctor/info
```

**Body (جميع الحقول اختيارية):**
```json
{
    "name": "الاسم الكامل",
    "specialization": "الاختصاص الطبي",
    "university": "الجامعة المتخرج منها",
    "graduation_year": 2020,
    "years_of_experience": 5,
    "syndicate_id_photo": "file", // ملف صورة
    "certificate_photo": "file" // ملف صورة
}
```

---

## Patient Endpoints

### 1. Get Patient Info (الحصول على معلومات المريض)
```
GET /api/patient/info
```

### 2. Update Medical History (تحديث السيرة الطبية)
```
PUT /api/patient/medical-history
```

**Body:**
```json
{
    "gender": "male", // أو "female"
    "age": 30,
    "mobile_number": "0123456789",
    "medical_history": "التاريخ المرضي"
}
```

---

## Associated Patients Endpoints (للطبيب)

### 1. Get Associated Patients (الحصول على المرضى المرتبطين)
```
GET /api/doctor/patients
```

### 2. Add Patient to Doctor (إضافة مريض مرتبط)
```
POST /api/doctor/patients
```

**Body:**
```json
{
    "patient_name": "اسم المريض"
}
```

### 3. Remove Patient from Doctor (حذف مريض مرتبط)
```
DELETE /api/doctor/patients/{patientId}
```

---

## Available Times Endpoints (للطبيب)

### 1. Get Available Times (الحصول على الأوقات المتاحة)
```
GET /api/available-times
```

### 2. Add Available Time (إضافة وقت متاح)
```
POST /api/available-times
```

**Body:**
```json
{
    "date": "2025-12-20",
    "time": "20:57"
}
```

### 3. Update Available Time (تحديث وقت متاح)
```
PUT /api/available-times/{id}
```

**Body:**
```json
{
    "date": "2025-12-20",
    "time": "21:00"
}
```

### 4. Delete Available Time (حذف وقت متاح)
```
DELETE /api/available-times/{id}
```

---

## Appointments Endpoints

### 1. Book Appointment by Patient (حجز موعد - للمريض)
```
POST /api/appointments/book
```

**Body:**
```json
{
    "doctor_id": 1,
    "available_time_id": 1
}
```

### 2. Book Appointment by Doctor (حجز موعد - للطبيب)
```
POST /api/appointments/book-by-doctor
```

**Body:**
```json
{
    "patient_id": 2,
    "available_time_id": 1
}
```

### 3. Get Doctor Appointments (الحصول على مواعيد الطبيب)
```
GET /api/appointments/doctor
```

### 4. Get Patient Appointments (الحصول على مواعيد المريض)
```
GET /api/appointments/patient
```

### 5. Update Appointment (تحديث موعد)
```
PUT /api/appointments/{id}
```

**Body:**
```json
{
    "appointment_date": "2025-12-20",
    "appointment_time": "21:00",
    "status": "confirmed" // pending, confirmed, completed, cancelled
}
```

### 6. Delete Appointment (حذف موعد)
```
DELETE /api/appointments/{id}
```

---


## Heart Disease Prediction Endpoints

## Heart Disease Prediction Endpoints

Endpoints المتاحة
1. إنشاء تنبؤ جديد
httpPOST /api/heart-disease-prediction
Content-Type: application/json

{
    "patient_id": null,
    "age": 50,
    "sex": "M",
    "chest_pain_type": "ATA",
    "resting_bp": 140,
    "cholesterol": 250,
    "fasting_bs": 0,
    "resting_ecg": "Normal",
    "max_hr": 150,
    "exercise_angina": "N",
    "oldpeak": 1.5,
    "st_slope": "Flat"
}

النتيجه تكون كالاتي 
{
    "success": true,
    "message": "تم حفظ بيانات التنبؤ بنجاح",
    "prediction": {
        "id": 3,
        "patient_id": ,
        "age": 50,
        "sex": "M",
        "chest_pain_type": "ATA",
        "resting_bp": 140,
        "cholesterol": 250,
        "fasting_bs": 0,
        "resting_ecg": "Normal",
        "max_hr": 150,
        "exercise_angina": "N",
        "oldpeak": "1.50",
        "st_slope": "Flat",
        "prediction_result": 1,   ->>
        الآن النتيجة 1 تعني وجود خطر للإصابة بمرض القلب مع احتمالية 56.32%.

        "created_at": "2025-11-29T17:11:21.000000Z",
        "updated_at": "2025-11-29T17:11:31.000000Z"
    },
    "debug_info": {
        "python_output":"Received input: 50,1,1,140,250,0,0,150,0,1.5,1\nData shape: (1, 11)\nData values: [[ 50.    1.    1.  140.  250.    0.    0.  150.    0.    1.5   1. ]]\nNumber of features: 11\nLooking for scaler at: C:\\Users\\Zaher\\Clinics_Management\\storage\\ml\\scaler.pkl\nLooking for model at: C:\\Users\\Zaher\\Clinics_Management\\storage\\ml\\svm_model.pkl\nLoading with joblib...\n\✓ Scaler loaded successfully\n\✓ Model loaded successfully\n\✓ Data scaled successfully\n\✓ Prediction made successfully\nRaw prediction: [1]\nProbability - No Disease: 43.68%\nProbability - Disease: 56.32%\n1",
        "return_code": 0
    }
}










## قسم المريض 
1. 
 /**
     * الحصول على جميع الأطباء (public endpoint للمرضى)
     * يمكن التصفية حسب التخصص
     */

```
GET

http://127.0.0.1:8000/api/doctors

أو:

http://localhost:8000/api/doctors
```

 (اختياري) إضافة فلترة التخصص specialization

إذا أردت إرجاع قائمة الأطباء حسب تخصص معين:

مثال:
http://127.0.0.1:8000/api/doctors?specialization=Cardiology


أي تخصص آخر أيضًا:

http://127.0.0.1:8000/api/doctors?specialization=Dentist


```
سيعيد لك الرد بصيغة JSON مثل:

{
    "doctors": [
        {
            "id": 5,
            "name": "Dr. Ahmed",
            "email": "ahmed@example.com",
            "specialization": "Cardiology",
            "university": "Cairo University",
            "graduation_year": 2015,
            "years_of_experience": 8,
            "available_times": [
                {
                    "id": 12,
                    "date": "2025-02-15",
                    "time": "10:00"
                },
                {
                    "id": 14,
                    "date": "2025-02-16",
                    "time": "09:00"
                }
            ]
        }
    ]
}
```

###############################################

2. 

    /**
     * الحصول على الأوقات المتاحة لطبيب معين (public endpoint للمرضى)
     */

عنوان الـ API

الـ endpoint المستخدم هو:

GET /api/doctors/{doctorId}/available-times


وهو Public — لا يحتاج تسجيل دخول ولا Token.



GET


الصيغة العامة:
http://127.0.0.1:8000/api/doctors/{doctorId}/available-times

مثال عملي:

إذا كان رقم الطبيب في قاعدة البيانات:

doctorId = 5


ضع الرابط:

http://127.0.0.1:8000/api/doctors/5/available-times


النتيجة المتوقعة

إذا كان الطبيب موجودًا وله أوقات متاحة، سيظهر رد مثل:

{
    "available_times": [
        {
            "id": 10,
            "date": "2025-01-20",
            "time": "10:00"
        },
        {
            "id": 11,
            "date": "2025-01-20",
            "time": "11:00"
        }
    ]
}

 إذا الطبيب غير موجود

ستحصل على الرد:

{
    "message": "الطبيب غير موجود"
}


والـ status code سيكون:

404 Not Found

نقاط مهمة يجب التأكد منها

قبل الاختبار:

✔ الطبيب موجود في جدول users
✔ type = "doctor"
✔ يوجد أوقات في جدول available_times
✔ is_booked = false
✔ date >= اليوم


