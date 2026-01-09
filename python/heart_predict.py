

import sys
import numpy as np
import os
import warnings

warnings.filterwarnings('ignore')

def main():
    """
    سكريبت التنبؤ بأمراض القلب
    يستقبل البيانات من Laravel ويعيد النتيجة
    """
    
    try:
        # تحقق من وجود argument
        if len(sys.argv) < 2:
            print("Error: No input data provided.", file=sys.stderr)
            sys.exit(1)

        # استلام البيانات من Laravel
        data_input = sys.argv[1]
        
        # طباعة البيانات المستلمة للتشخيص
        print(f"Received input: {data_input}", file=sys.stderr)

        # تحويل البيانات إلى numpy array
        try:
            data_list = [float(x.strip()) for x in data_input.split(',')]
            data = np.array(data_list).reshape(1, -1)
            print(f"Data shape: {data.shape}", file=sys.stderr)
            print(f"Data values: {data}", file=sys.stderr)
            print(f"Number of features: {data.shape[1]}", file=sys.stderr)
        except ValueError as e:
            print(f"Error: Invalid input data format - {e}", file=sys.stderr)
            sys.exit(1)

        # تحديد المسارات 
        BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
        base_path = os.path.join(BASE_DIR, 'storage', 'ml')
        scaler_path = os.path.join(base_path, 'scaler.pkl')
        model_path  = os.path.join(base_path, 'svm_model.pkl')

        print(f"Looking for scaler at: {scaler_path}", file=sys.stderr)
        print(f"Looking for model at: {model_path}", file=sys.stderr)

        # التحقق من وجود الملفات
        if not os.path.exists(scaler_path):
            print(f"Error: scaler.pkl not found at {scaler_path}", file=sys.stderr)
            sys.exit(1)

        if not os.path.exists(model_path):
            print(f"Error: svm_model.pkl not found at {model_path}", file=sys.stderr)
            sys.exit(1)

         # استخدام joblib لتحميل النماذج   
        try:
            import joblib
            
            print("Loading with joblib...", file=sys.stderr)
            
            # تحميل scaler
            scaler = joblib.load(scaler_path)
            print("✓ Scaler loaded successfully", file=sys.stderr)
            
            # تحميل model
            model = joblib.load(model_path)
            print("✓ Model loaded successfully", file=sys.stderr)
            
        except ImportError:
            print("ERROR: joblib is not installed. Please run: pip install joblib", file=sys.stderr)
            sys.exit(1)
        except Exception as e:
            print(f"Error loading models with joblib: {e}", file=sys.stderr)
            sys.exit(1)

        # تحويل البيانات باستخدام scaler
        try:
            scaled_data = scaler.transform(data)
            print(f"✓ Data scaled successfully", file=sys.stderr)
        except Exception as e:
            print(f"Error scaling data: {e}", file=sys.stderr)
            sys.exit(1)

        # التنبؤ
        try:
            prediction = model.predict(scaled_data)
            print(f"✓ Prediction made successfully", file=sys.stderr)
            print(f"Raw prediction: {prediction}", file=sys.stderr)
        except Exception as e:
            print(f"Error making prediction: {e}", file=sys.stderr)
            sys.exit(1)

        # الحصول على احتمالات التنبؤ  
        try:
            if hasattr(model, 'predict_proba'):
                probabilities = model.predict_proba(scaled_data)
                prob_no_disease = probabilities[0][0] * 100
                prob_disease = probabilities[0][1] * 100
                print(f"Probability - No Disease: {prob_no_disease:.2f}%", file=sys.stderr)
                print(f"Probability - Disease: {prob_disease:.2f}%", file=sys.stderr)
        except:
            pass

        # طباعة النتيجة النهائية فقط 
     
        result = int(prediction[0])
        print(result)
        
        # إنهاء البرنامج بنجاح
        sys.exit(0)

    except Exception as e:
        print(f"Unexpected error: {e}", file=sys.stderr)
        import traceback
        traceback.print_exc(file=sys.stderr)
        sys.exit(1)

if __name__ == "__main__":
    main()