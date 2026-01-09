<?php

namespace App\Http\Controllers;

use App\Models\HeartDiseasePrediction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Exception;

class HeartDiseasePredictionController extends Controller
{
    /**
     * حفظ بيانات التنبؤ وتشغيل نموذج الذكاء الاصطناعي
     */
    public function store(Request $request)
    {
        try {
            $user = $request->user();

            // السماح للطبيب فقط
            if ($user->type !== 'doctor') {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول'
                ], 403);
            }

            // التحقق من صحة البيانات
            $validated = $request->validate([
                'patient_id' => 'nullable|exists:users,id',
                'age' => 'required|integer|min:0|max:150',
                'sex' => 'required|in:M,F',
                'chest_pain_type' => 'required|in:TA,ATA,NAP,ASY',
                'resting_bp' => 'required|integer|min:0',
                'cholesterol' => 'required|integer|min:0',
                'fasting_bs' => 'required|in:0,1',
                'resting_ecg' => 'required|in:Normal,ST,LVH',
                'max_hr' => 'required|integer|min:0|max:300',
                'exercise_angina' => 'required|in:N,Y',
                'oldpeak' => 'required|numeric|min:0',
                'st_slope' => 'required|in:Up,Flat,Down',
            ]);

            // حفظ البيانات بدون نتيجة التنبؤ
            $prediction = HeartDiseasePrediction::create([
                'patient_id' => $validated['patient_id'] ?? null,
                'age' => $validated['age'],
                'sex' => $validated['sex'],
                'chest_pain_type' => $validated['chest_pain_type'],
                'resting_bp' => $validated['resting_bp'],
                'cholesterol' => $validated['cholesterol'],
                'fasting_bs' => (int)$validated['fasting_bs'],
                'resting_ecg' => $validated['resting_ecg'],
                'max_hr' => $validated['max_hr'],
                'exercise_angina' => $validated['exercise_angina'],
                'oldpeak' => $validated['oldpeak'],
                'st_slope' => $validated['st_slope'],
                'prediction_result' => null,
            ]);

            Log::info('Heart prediction record created', ['prediction_id' => $prediction->id]);

        
            $dataToPredict = implode(',', [
                $validated['age'],
                $validated['sex'] === 'M' ? 1 : 0,
                $this->mapChestPainType($validated['chest_pain_type']),
                $validated['resting_bp'],
                $validated['cholesterol'],
                $validated['fasting_bs'],
                $this->mapRestingECG($validated['resting_ecg']),
                $validated['max_hr'],
                $validated['exercise_angina'] === 'Y' ? 1 : 0,
                $validated['oldpeak'],
                $this->mapSTSlope($validated['st_slope'])
            ]);

            Log::info('Prepared data for Python', ['data' => $dataToPredict]);

         
            $pythonScript = base_path('python/heart_predict.py');
  
            if (!file_exists($pythonScript)) {
                Log::error('Python script not found', ['path' => $pythonScript]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'تم حفظ البيانات ولكن لم يتم العثور على نموذج التنبؤ',
                    'prediction' => $prediction,
                ], 201);
            }

        
            $pythonPath = 'python'; 
            $command = sprintf(
                '%s %s "%s" 2>&1',
                $pythonPath,
                escapeshellarg($pythonScript),
                $dataToPredict
            );

            Log::info('Executing Python command', ['command' => $command]);

          
            exec($command, $output, $returnCode);
            
            $outputString = implode("\n", $output);
            $result = !empty($output) ? trim(end($output)) : '';

            Log::info('Python script executed', [
                'return_code' => $returnCode,
                'output' => $outputString,
                'result' => $result
            ]);

            // تحديث النتيجة داخل قاعدة البيانات
            if ($returnCode === 0 && in_array($result, ['0', '1'], true)) {
                $prediction->update([
                    'prediction_result' => (int)$result,
                ]);
                
                Log::info('Prediction result updated successfully', [
                    'prediction_id' => $prediction->id,
                    'result' => $result
                ]);
            } else {
                Log::warning('Python script failed or returned invalid result', [
                    'return_code' => $returnCode,
                    'output' => $outputString,
                    'result' => $result
                ]);
            }

            // إعادة تحميل البيانات المحدثة
            $prediction->refresh();

            return response()->json([
                'success' => true,
                'message' => 'تم حفظ بيانات التنبؤ بنجاح',
                'prediction' => $prediction,
                'debug_info' => config('app.debug') ? [
                    'python_output' => $outputString,
                    'return_code' => $returnCode
                ] : null
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation failed', ['errors' => $e->errors()]);
            
            return response()->json([
                'success' => false,
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $e->errors()
            ], 422);

        } catch (Exception $e) {
            Log::error('Error in heart prediction store', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حفظ البيانات',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * دوال مساعدة لتحويل القيم النصية إلى أرقام
     */
    private function mapChestPainType($type)
    {
        $map = [
            'TA' => 0,   // Typical Angina
            'ATA' => 1,  // Atypical Angina
            'NAP' => 2,  // Non-Anginal Pain
            'ASY' => 3   // Asymptomatic
        ];
        return $map[$type] ?? 0;
    }

    private function mapRestingECG($ecg)
    {
        $map = [
            'Normal' => 0,
            'ST' => 1,
            'LVH' => 2
        ];
        return $map[$ecg] ?? 0;
    }

    private function mapSTSlope($slope)
    {
        $map = [
            'Up' => 0,
            'Flat' => 1,
            'Down' => 2
        ];
        return $map[$slope] ?? 0;
    }

    /**
     * الحصول على جميع التنبؤات
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();

            // السماح للطبيب فقط
            if ($user->type !== 'doctor') {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول'
                ], 403);
            }

            // الحصول على جميع التنبؤات مع معلومات المريض
            $predictions = HeartDiseasePrediction::with('patient:id,name,email')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'predictions' => $predictions,
                'total' => $predictions->count()
            ], 200);

        } catch (Exception $e) {
            Log::error('Error fetching predictions', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب البيانات',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * الحصول على تنبؤ واحد
     */
    public function show(Request $request, $id)
    {
        try {
            $user = $request->user();

            if ($user->type !== 'doctor') {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول'
                ], 403);
            }

            $prediction = HeartDiseasePrediction::with('patient:id,name,email')
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'prediction' => $prediction
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'التنبؤ غير موجود'
            ], 404);

        } catch (Exception $e) {
            Log::error('Error fetching prediction', [
                'id' => $id,
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب البيانات'
            ], 500);
        }
    }

    /**
     * الحصول على تنبؤات مريض معين
     */
    public function getPatientPredictions(Request $request, $patientId)
    {
        try {
            $user = $request->user();

            if ($user->type !== 'doctor') {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول'
                ], 403);
            }

            $predictions = HeartDiseasePrediction::where('patient_id', $patientId)
                ->with('patient:id,name,email')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'predictions' => $predictions,
                'total' => $predictions->count()
            ], 200);

        } catch (Exception $e) {
            Log::error('Error fetching patient predictions', [
                'patient_id' => $patientId,
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب البيانات'
            ], 500);
        }
    }

    /**
     * تحديث نتيجة التنبؤ
     */
    public function updatePredictionResult(Request $request, $id)
    {
        try {
            $user = $request->user();

            // السماح للطبيب فقط
            if ($user->type !== 'doctor') {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول'
                ], 403);
            }

            $validated = $request->validate([
                'prediction_result' => 'required|in:0,1',
            ]);

            $prediction = HeartDiseasePrediction::findOrFail($id);

            $prediction->update([
                'prediction_result' => (int)$validated['prediction_result'],
            ]);

            Log::info('Prediction result manually updated', [
                'prediction_id' => $id,
                'result' => $validated['prediction_result']
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث نتيجة التنبؤ بنجاح',
                'prediction' => $prediction,
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'التنبؤ غير موجود'
            ], 404);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $e->errors()
            ], 422);

        } catch (Exception $e) {
            Log::error('Error updating prediction result', [
                'id' => $id,
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث البيانات'
            ], 500);
        }
    }

    /**
     * حذف تنبؤ
     */
    public function destroy(Request $request, $id)
    {
        try {
            $user = $request->user();

            if ($user->type !== 'doctor') {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول'
                ], 403);
            }

            $prediction = HeartDiseasePrediction::findOrFail($id);
            $prediction->delete();

            Log::info('Prediction deleted', ['prediction_id' => $id]);

            return response()->json([
                'success' => true,
                'message' => 'تم حذف التنبؤ بنجاح'
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'التنبؤ غير موجود'
            ], 404);

        } catch (Exception $e) {
            Log::error('Error deleting prediction', [
                'id' => $id,
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف البيانات'
            ], 500);
        }
    }

    /**
     * إحصائيات التنبؤات
     */
    public function statistics(Request $request)
    {
        try {
            $user = $request->user();

            if ($user->type !== 'doctor') {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح لك بالوصول'
                ], 403);
            }

            $total = HeartDiseasePrediction::count();
            $withDisease = HeartDiseasePrediction::where('prediction_result', 1)->count();
            $withoutDisease = HeartDiseasePrediction::where('prediction_result', 0)->count();
            $pending = HeartDiseasePrediction::whereNull('prediction_result')->count();

            return response()->json([
                'success' => true,
                'statistics' => [
                    'total' => $total,
                    'with_disease' => $withDisease,
                    'without_disease' => $withoutDisease,
                    'pending' => $pending,
                    'disease_percentage' => $total > 0 ? round(($withDisease / $total) * 100, 2) : 0
                ]
            ], 200);

        } catch (Exception $e) {
            Log::error('Error fetching statistics', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب الإحصائيات'
            ], 500);
        }
    }
}