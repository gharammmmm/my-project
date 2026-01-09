<?php

namespace App\Http\Controllers;

use App\Models\AvailableTime;
use Illuminate\Http\Request;

class AvailableTimeController extends Controller
{
    /**
     * إضافة وقت متاح
     */
    public function store(Request $request)
    {
        $doctor = $request->user();

        if ($doctor->type !== 'doctor') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $request->validate([
            'date' => 'required|date|after_or_equal:today',
            'time' => 'required|date_format:H:i',
        ]);


        $existing = AvailableTime::where('doctor_id', $doctor->id)
                                 ->where('date', $request->date)
                                 ->where('time', $request->time)
                                 ->first();

        if ($existing) {
            return response()->json([
                'message' => 'هذا الوقت موجود بالفعل'
            ], 400);
        }

        $availableTime = AvailableTime::create([
            'doctor_id' => $doctor->id,
            'date' => $request->date,
            'time' => $request->time,
            'is_booked' => false,
        ]);

        return response()->json([
            'message' => 'تم إضافة الوقت بنجاح',
            'available_time' => $availableTime,
        ], 201);
    }

    /**
     * الحصول على الأوقات المتاحة للطبيب
     */
    public function index(Request $request)
    {
        $doctor = $request->user();

        if ($doctor->type !== 'doctor') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $availableTimes = AvailableTime::where('doctor_id', $doctor->id)
                                       ->where('is_booked', false)
                                       ->orderBy('date')
                                       ->orderBy('time')
                                       ->get();

        return response()->json([
            'available_times' => $availableTimes
        ]);
    }

    /**
     * تحديث وقت متاح
     */
    public function update(Request $request, $id)
    {
        $doctor = $request->user();

        if ($doctor->type !== 'doctor') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $availableTime = AvailableTime::where('id', $id)
                                      ->where('doctor_id', $doctor->id)
                                      ->first();

        if (!$availableTime) {
            return response()->json([
                'message' => 'الوقت غير موجود'
            ], 404);
        }

        if ($availableTime->is_booked) {
            return response()->json([
                'message' => 'لا يمكن تعديل وقت محجوز'
            ], 400);
        }

        $request->validate([
            'date' => 'sometimes|required|date|after_or_equal:today',
            'time' => 'sometimes|required|date_format:H:i',
        ]);

        $availableTime->update($request->only(['date', 'time']));

        return response()->json([
            'message' => 'تم تحديث الوقت بنجاح',
            'available_time' => $availableTime,
        ]);
    }

    /**
     * حذف وقت متاح
     */
    public function destroy(Request $request, $id)
    {
        $doctor = $request->user();

        if ($doctor->type !== 'doctor') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $availableTime = AvailableTime::where('id', $id)
                                      ->where('doctor_id', $doctor->id)
                                      ->first();

        if (!$availableTime) {
            return response()->json([
                'message' => 'الوقت غير موجود'
            ], 404);
        }

        if ($availableTime->is_booked) {
            return response()->json([
                'message' => 'لا يمكن حذف وقت محجوز'
            ], 400);
        }

        $availableTime->delete();

        return response()->json([
            'message' => 'تم حذف الوقت بنجاح'
        ]);
    }

    /**
     * الحصول على الأوقات المتاحة لطبيب معين (public endpoint للمرضى)
     */
    public function getDoctorAvailableTimes(Request $request, $doctorId)
    {
        $doctor = \App\Models\User::where('id', $doctorId)
                                  ->where('type', 'doctor')
                                  ->first();

        if (!$doctor) {
            return response()->json([
                'message' => 'الطبيب غير موجود'
            ], 404);
        }

        $availableTimes = AvailableTime::where('doctor_id', $doctorId)
                                       ->where('is_booked', false)
                                       ->where('date', '>=', now()->toDateString())
                                       ->orderBy('date')
                                       ->orderBy('time')
                                       ->get()
                                       ->map(function($time) {
                                           return [
                                               'id' => $time->id,
                                               'date' => $time->date->format('Y-m-d'),
                                               'time' => $time->time,
                                           ];
                                       });

        return response()->json([
            'available_times' => $availableTimes
        ]);
    }
}
