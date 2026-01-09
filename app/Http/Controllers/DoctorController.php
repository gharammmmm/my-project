<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DoctorController extends Controller
{
    /**
     * تحديث معلومات الطبيب
     */
    public function updateInfo(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'doctor') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'specialization' => 'sometimes|nullable|string|max:255',
            'university' => 'sometimes|nullable|string|max:255',
            'graduation_year' => 'sometimes|nullable|integer|min:1900|max:' . (date('Y') + 1),
            'years_of_experience' => 'sometimes|nullable|integer|min:0',
            'syndicate_id_photo' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'certificate_photo' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $doctor = Doctor::where('user_id', $user->id)->first();

        if (!$doctor) {
            $doctor = Doctor::create(['user_id' => $user->id]);
        }

        // تحديث اسم المستخدم إذا تم إرساله
        if ($request->has('name')) {
            $user->update(['name' => $request->name]);
        }

        // التعامل مع صور الهوية النقابية
        if ($request->hasFile('syndicate_id_photo')) {
            if ($doctor->syndicate_id_photo) {
                Storage::disk('public')->delete($doctor->syndicate_id_photo);
            }
            $path = $request->file('syndicate_id_photo')->store('doctors/syndicate_ids', 'public');
            $doctor->syndicate_id_photo = $path;
        }

        // التعامل مع صور الشهادة
        if ($request->hasFile('certificate_photo')) {
            if ($doctor->certificate_photo) {
                Storage::disk('public')->delete($doctor->certificate_photo);
            }
            $path = $request->file('certificate_photo')->store('doctors/certificates', 'public');
            $doctor->certificate_photo = $path;
        }

        $doctor->update($request->only([
            'specialization',
            'university',
            'graduation_year',
            'years_of_experience',
        ]));

        $doctor->load('user');

        return response()->json([
            'message' => 'تم تحديث المعلومات بنجاح',
            'doctor' => $doctor,
        ]);
    }

    /**
     * الحصول على معلومات الطبيب
     */
    public function getInfo(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'doctor') {
            return response()->json([
                'message' => 'غير مصرح لك بالوصول'
            ], 403);
        }

        $doctor = Doctor::where('user_id', $user->id)->with('user')->first();

        if (!$doctor) {
            return response()->json([
                'doctor' => null
            ]);
        }

        return response()->json([
            'doctor' => $doctor
        ]);
    }

    public function getAllDoctors(Request $request)
    {
        $query = User::where('type', 'doctor')
                     ->with(['doctor', 'availableTimes' => function($q) {
                         $q->where('is_booked', false)
                           ->where('date', '>=', now()->toDateString())
                           ->orderBy('date')
                           ->orderBy('time');
                     }]);

        // التصفية حسب التخصص إذا تم إرساله
        if ($request->has('specialization') && $request->specialization) {
            $query->whereHas('doctor', function($q) use ($request) {
                $q->where('specialization', $request->specialization);
            });
        }

        $doctors = $query->get()->map(function($user) {
            $doctor = $user->doctor;
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'specialization' => $doctor ? $doctor->specialization : null,
                'university' => $doctor ? $doctor->university : null,
                'graduation_year' => $doctor ? $doctor->graduation_year : null,
                'years_of_experience' => $doctor ? $doctor->years_of_experience : null,
                'available_times' => $user->availableTimes->map(function($time) {
                    return [
                        'id' => $time->id,
                        'date' => $time->date->format('Y-m-d'),
                        'time' => $time->time,
                    ];
                }),
            ];
        });

        return response()->json([
            'doctors' => $doctors
        ]);
    }
}
