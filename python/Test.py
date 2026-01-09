#!/usr/bin/env python3
# -*- coding: utf-8 -*-

"""
سكريبت لاختبار نموذج التنبؤ بشكل مستقل

"""

import pickle
import numpy as np
import os

def test_prediction():
    """اختبار نموذج التنبؤ بأمراض القلب"""
    
    print("=" * 60)
    print("اختبار نموذج التنبؤ بأمراض القلب")
    print("=" * 60)
    
    # المسارات
    base_path = r'C:\Users\Zaher\Clinics_Management\storage\ml'
    scaler_path = os.path.join(base_path, 'scaler.pkl')
    model_path = os.path.join(base_path, 'svm_model.pkl')
    
    # التحقق من وجود الملفات
    print("\n1. التحقق من وجود الملفات...")
    if not os.path.exists(scaler_path):
        print(f"   ❌ scaler.pkl غير موجود في: {scaler_path}")
        return
    print(f"   ✓ scaler.pkl موجود")
    
    if not os.path.exists(model_path):
        print(f"   ❌ svm_model.pkl غير موجود في: {model_path}")
        return
    print(f"   ✓ svm_model.pkl موجود")
    
    # تحميل النماذج
    print("\n2. تحميل النماذج...")
    try:
        with open(scaler_path, 'rb') as f:
            scaler = pickle.load(f)
        print("   ✓ تم تحميل Scaler بنجاح")
    except Exception as e:
        print(f"   ❌ خطأ في تحميل Scaler: {e}")
        return
    
    try:
        with open(model_path, 'rb') as f:
            model = pickle.load(f)
        print("   ✓ تم تحميل Model بنجاح")
    except Exception as e:
        print(f"   ❌ خطأ في تحميل Model: {e}")
        return
    
    # بيانات اختبارية
    print("\n3. اختبار التنبؤ...")
    
    # حالة 1: مريض بخطر عالي
    test_cases = [
        {
            'name': 'حالة 1: خطر عالي',
            'data': [60, 1, 3, 160, 300, 1, 2, 120, 1, 2.5, 2]
            # العمر, الجنس, نوع الألم, ضغط الدم, الكوليسترول, السكر الصيامي,
            # ECG, معدل القلب, ألم التمرين, oldpeak, ST slope
        },
        {
            'name': 'حالة 2: خطر منخفض',
            'data': [35, 0, 0, 110, 180, 0, 0, 170, 0, 0.5, 0]
        },
        {
            'name': 'حالة 3: خطر متوسط',
            'data': [50, 1, 1, 140, 250, 0, 0, 150, 0, 1.5, 1]
        }
    ]
    
    for test_case in test_cases:
        print(f"\n   {test_case['name']}:")
        print(f"   البيانات: {test_case['data']}")
        
        try:
            # تحويل البيانات
            data = np.array(test_case['data']).reshape(1, -1)
            print(f"   - شكل البيانات: {data.shape}")
            
            # تطبيع البيانات
            scaled_data = scaler.transform(data)
            print(f"   - تم تطبيع البيانات بنجاح")
            
            # التنبؤ
            prediction = model.predict(scaled_data)
            result = int(prediction[0])
            
            # الاحتمالات 
            if hasattr(model, 'predict_proba'):
                probabilities = model.predict_proba(scaled_data)
                prob_no_disease = probabilities[0][0] * 100
                prob_disease = probabilities[0][1] * 100
                print(f"   - احتمالية عدم وجود مرض: {prob_no_disease:.2f}%")
                print(f"   - احتمالية وجود مرض: {prob_disease:.2f}%")
            
            # النتيجة النهائية
            result_text = "يوجد خطر للإصابة بمرض القلب ⚠️" if result == 1 else "لا يوجد خطر ✓"
            print(f"   - النتيجة: {result} ({result_text})")
            
        except Exception as e:
            print(f"   ❌ خطأ في التنبؤ: {e}")
            import traceback
            traceback.print_exc()
    
    print("\n" + "=" * 60)
    print("انتهى الاختبار")
    print("=" * 60)

if __name__ == "__main__":
    test_prediction()