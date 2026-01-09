<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AvailableTime;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
   
    public function book(Request $request)
    {
        $patient = $request->user();

        if ($patient->type !== 'patient') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $request->validate([
            'doctor_id' => 'required|exists:users,id',
            'available_time_id' => 'required|exists:available_times,id',
        ]);

        $availableTime = AvailableTime::findOrFail($request->available_time_id);


        if ($availableTime->is_booked) {
            return response()->json([
                'message' => 'هذا الوقت محجوز بالفعل'
            ], 400);
        }

     
        $doctor = \App\Models\User::where('id', $request->doctor_id)
                                  ->where('type', 'doctor')
                                  ->first();

        if (!$doctor) {
            return response()->json([
                'message' => 'الطبيب غير موجود'
            ], 404);
        }

  
        if ($availableTime->doctor_id != $doctor->id) {
            return response()->json([
                'message' => 'هذا الوقت لا يخص هذا الطبيب'
            ], 400);
        }


        $appointment = Appointment::create([
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'available_time_id' => $availableTime->id,
            'appointment_date' => $availableTime->date,
            'appointment_time' => $availableTime->time,
            'status' => 'pending',
        ]);

      
        $availableTime->update(['is_booked' => true]);

        $appointment->load(['doctor', 'patient', 'availableTime']);

        return response()->json([
            'message' => 'تم حجز الموعد بنجاح',
            'appointment' => $appointment,
        ], 201);
    }

  
    public function bookByDoctor(Request $request)
    {
        $doctor = $request->user();

        if ($doctor->type !== 'doctor') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $request->validate([
            'patient_id' => 'required|exists:users,id',
            'available_time_id' => 'required|exists:available_times,id',
        ]);

        $patient = \App\Models\User::findOrFail($request->patient_id);

        if ($patient->type !== 'patient') {
            return response()->json([
                'message' => 'المستخدم المحدد ليس مريضاً'
            ], 400);
        }

        // التحقق من أن المريض مرتبط بالطبيب
        if (!$doctor->associatedPatients()->where('patient_id', $patient->id)->exists()) {
            return response()->json([
                'message' => 'المريض غير مرتبط بك'
            ], 400);
        }

        $availableTime = AvailableTime::findOrFail($request->available_time_id);

        // التحقق من أن الوقت متاح ويخص هذا الطبيب
        if ($availableTime->doctor_id != $doctor->id) {
            return response()->json([
                'message' => 'هذا الوقت لا يخصك'
            ], 400);
        }

        if ($availableTime->is_booked) {
            return response()->json([
                'message' => 'هذا الوقت محجوز بالفعل'
            ], 400);
        }

        // إنشاء الموعد
        $appointment = Appointment::create([
            'doctor_id' => $doctor->id,
            'patient_id' => $patient->id,
            'available_time_id' => $availableTime->id,
            'appointment_date' => $availableTime->date,
            'appointment_time' => $availableTime->time,
            'status' => 'confirmed',
        ]);

        // تحديث حالة الوقت ليصبح محجوزاً
        $availableTime->update(['is_booked' => true]);

        $appointment->load(['doctor', 'patient', 'availableTime']);

        return response()->json([
            'message' => 'تم حجز الموعد بنجاح',
            'appointment' => $appointment,
        ], 201);
    }

    /**
     * الحصول على مواعيد الطبيب القادمة
     */
    public function getDoctorAppointments(Request $request)
    {
        $doctor = $request->user();

        if ($doctor->type !== 'doctor') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $appointments = Appointment::where('doctor_id', $doctor->id)
                                  ->where('appointment_date', '>=', now()->toDateString())
                                  ->with(['patient', 'availableTime'])
                                  ->orderBy('appointment_date')
                                  ->orderBy('appointment_time')
                                  ->get();

        return response()->json([
            'appointments' => $appointments
        ]);
    }

    /**
     * الحصول على مواعيد المريض
     */
    public function getPatientAppointments(Request $request)
    {
        $patient = $request->user();

        if ($patient->type !== 'patient') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $appointments = Appointment::where('patient_id', $patient->id)
                                  ->with(['doctor', 'availableTime'])
                                  ->orderBy('appointment_date', 'desc')
                                  ->orderBy('appointment_time', 'desc')
                                  ->get();

        return response()->json([
            'appointments' => $appointments
        ]);
    }

    /**
     * تحديث موعد
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        $appointment = Appointment::findOrFail($id);

        // التحقق من أن المستخدم هو الطبيب أو المريض المرتبط بالموعد
        if ($appointment->doctor_id != $user->id && $appointment->patient_id != $user->id) {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $request->validate([
            'appointment_date' => 'sometimes|required|date|after_or_equal:today',
            'appointment_time' => 'sometimes|required|date_format:H:i',
        ]);

        $oldAvailableTime = $appointment->availableTime;

 
        if ($request->has('appointment_date') || $request->has('appointment_time')) {
            $newDate = $request->appointment_date ?? $appointment->appointment_date;
            $newTime = $request->appointment_time ?? $appointment->appointment_time;

    
            $newAvailableTime = AvailableTime::where('doctor_id', $appointment->doctor_id)
                                             ->where('date', $newDate)
                                             ->where('time', $newTime)
                                             ->where('is_booked', false)
                                             ->first();

            if (!$newAvailableTime) {
             
                $newAvailableTime = AvailableTime::create([
                    'doctor_id' => $appointment->doctor_id,
                    'date' => $newDate,
                    'time' => $newTime,
                    'is_booked' => true,
                ]);
            } else {
                $newAvailableTime->update(['is_booked' => true]);
            }


            $oldAvailableTime->update(['is_booked' => false]);

            $appointment->update([
                'available_time_id' => $newAvailableTime->id,
                'appointment_date' => $newDate,
                'appointment_time' => $newTime,
            ]);
        } else {
            $appointment->update($request->only(['status']));
        }

        $appointment->load(['doctor', 'patient', 'availableTime']);

        return response()->json([
            'message' => 'تم تحديث الموعد بنجاح',
            'appointment' => $appointment,
        ]);
    }

    /**
     * حذف موعد
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        $appointment = Appointment::findOrFail($id);

        // التحقق من أن المستخدم هو الطبيب أو المريض المرتبط بالموعد
        if ($appointment->doctor_id != $user->id && $appointment->patient_id != $user->id) {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        // تحرير الوقت المتاح
        $availableTime = $appointment->availableTime;
        $availableTime->update(['is_booked' => false]);

        $appointment->delete();

        return response()->json([
            'message' => 'تم حذف الموعد بنجاح'
        ]);
    }
}
