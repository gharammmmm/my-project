#!/usr/bin/env python3
# -*- coding: utf-8 -*-



import os

def fix_svm_model():

    
    base_path = r'C:\Users\Zaher\Clinics_Management\storage\ml'
    model_path = os.path.join(base_path, 'svm_model.pkl')
    backup_path = os.path.join(base_path, 'svm_model_backup.pkl')
    
    print("=" * 60)
    print("إصلاح ملف SVM Model")
    print("=" * 60)
    
    # التحقق من وجود الملف
    if not os.path.exists(model_path):
        print(f"\ الملف غير موجود: {model_path}")
        return False
    
    print(f"\nالملف موجود: {model_path}")
    print(f"حجم الملف: {os.path.getsize(model_path)} bytes")
    
    
    model = None
    
    # الطريقة 1: joblib
    print("\n1. محاولة التحميل باستخدام joblib...")
    try:
        import joblib
        model = joblib.load(model_path)
        print("   نجح!")
        
        # إعادة الحفظ
        temp_path = os.path.join(base_path, 'svm_model_temp.pkl')
        joblib.dump(model, temp_path, compress=0)
        print(f"   تم الحفظ في: {temp_path}")
        
        # استبدال الملف
        if os.path.exists(backup_path):
            os.remove(backup_path)
        os.rename(model_path, backup_path)
        os.rename(temp_path, model_path)
        
        print("   تم استبدال الملف بنجاح!")
        return True
        
    except Exception as e:
        print(f"   فشل: {e}")
    
    # الطريقة 2: pickle مع encodings مختلفة
    print("\n2. محاولة التحميل باستخدام pickle...")
    import pickle
    
    for encoding in [None, 'latin1', 'bytes']:
        try:
            print(f"  محاولة مع encoding={encoding}...")
            with open(model_path, 'rb') as f:
                if encoding:
                    model = pickle.load(f, encoding=encoding, fix_imports=True)
                else:
                    model = pickle.load(f, fix_imports=True)
            
            print(f"   نجح مع encoding={encoding}!")
            
            # إعادة الحفظ
            import joblib
            temp_path = os.path.join(base_path, 'svm_model_temp.pkl')
            joblib.dump(model, temp_path, compress=0)
            
            # استبدال الملف
            if os.path.exists(backup_path):
                os.remove(backup_path)
            os.rename(model_path, backup_path)
            os.rename(temp_path, model_path)
            
            print("   تم استبدال الملف بنجاح!")
            return True
            
        except Exception as e:
            print(f"   فشل: {e}")
    
    # الطريقة 3: استخدام النسخة الاحتياطية
    if os.path.exists(backup_path):
        print("\n3. محاولة استخدام النسخة الاحتياطية...")
        try:
            import joblib
            model = joblib.load(backup_path)
            print("   تم تحميل النسخة الاحتياطية!")
            
            # حفظها بصيغة جديدة
            joblib.dump(model, model_path, compress=0)
            print("   تم حفظ نسخة جديدة!")
            return True
            
        except Exception as e:
            print(f"   فشل: {e}")
    
    print("\n" + "=" * 60)
    print(" فشلت جميع المحاولات")
    print("=" * 60)

    
    return False

if __name__ == "__main__":
    success = fix_svm_model()
    
    if success:
        print("\n" + "=" * 60)
        print(" تم الإصلاح بنجاح!")
        print("=" * 60)
  
    else:
        print("\nفشل الإصلاح .")