<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Patient;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    /**
     * تحديث معلومات المريض (السيرة الطبية)
     */
    public function updateMedicalHistory(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'patient') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $request->validate([
            'gender' => 'sometimes|nullable|in:male,female',
            'age' => 'sometimes|nullable|integer|min:0|max:150',
            'mobile_number' => 'sometimes|nullable|string|max:20',
            'medical_history' => 'sometimes|nullable|string',
        ]);

        $patient = Patient::where('user_id', $user->id)->first();

        if (!$patient) {
            $patient = Patient::create(['user_id' => $user->id]);
        }

        $patient->update($request->only([
            'gender',
            'age',
            'mobile_number',
            'medical_history',
        ]));

        $patient->load('user');

        return response()->json([
            'message' => 'تم تحديث السيرة الطبية بنجاح',
            'patient' => $patient,
        ]);
    }
    public function getPatientById(Request $request, $id)
    {
        $doctor = $request->user();
    
        if ($doctor->type !== 'doctor') {
            return response()->json(['message' => 'غير مصرح لك بالوصول'], 403);
        }
    
        // تحقق أن المريض مرتبط بالطبيب
        if (!$doctor->associatedPatients()->where('patient_id', $id)->exists()) {
            return response()->json(['message' => 'المريض غير مرتبط بك'], 403);
        }
    
        // البحث حسب user_id وليس id في جدول patients
        $patient = Patient::where('user_id', $id)->with('user')->first();
    
        if (!$patient) {
            return response()->json(['message' => 'المريض غير موجود'], 404);
        }
    
        return response()->json(['patient' => $patient]);
    }
    
    /**
     * الحصول على معلومات المريض
     */
    public function getInfo(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'patient') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $patient = Patient::where('user_id', $user->id)->with('user')->first();

        if (!$patient) {
            return response()->json([
                'patient' => null
            ]);
        }

        return response()->json([
            'patient' => $patient
        ]);
    }

    /**
     * إضافة مريض مرتبط بالطبيب
     */
    public function addPatientToDoctor(Request $request)
    {
        $doctor = $request->user();

        if ($doctor->type !== 'doctor') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $request->validate([
            'patient_name' => 'required|string|max:255',
        ]);

        // البحث عن المريض بالاسم أو إنشاء واحد جديد
        $patient = User::where('name', $request->patient_name)
                      ->where('type', 'patient')
                      ->first();

        if (!$patient) {
            return response()->json([
                'message' => 'المريض غير موجود'
            ], 404);
        }

        // التحقق من عدم وجود العلاقة بالفعل
        if ($doctor->associatedPatients()->where('patient_id', $patient->id)->exists()) {
            return response()->json([
                'message' => 'المريض مرتبط بالفعل'
            ], 400);
        }

        $doctor->associatedPatients()->attach($patient->id);

        return response()->json([
            'message' => 'تم إضافة المريض بنجاح',
            'patient' => $patient,
        ]);
    }

    /**
     * الحصول على قائمة المرضى المرتبطين بالطبيب
     */
    public function getAssociatedPatients(Request $request)
    {
        $doctor = $request->user();

        if ($doctor->type !== 'doctor') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $patients = $doctor->associatedPatients()->with('patient')->get();

        return response()->json([
            'patients' => $patients
        ]);
    }

    /**
     * حذف مريض مرتبط بالطبيب
     */
    public function removePatientFromDoctor(Request $request, $patientId)
    {
        $doctor = $request->user();

        if ($doctor->type !== 'doctor') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $doctor->associatedPatients()->detach($patientId);

        return response()->json([
            'message' => 'تم حذف المريض بنجاح'
        ]);
    }
}
