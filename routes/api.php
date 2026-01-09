<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\AvailableTimeController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\HeartDiseasePredictionController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Routes بدون authentication
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public routes للمرضى (لا تحتاج authentication)
Route::get('/doctors', [DoctorController::class, 'getAllDoctors']); // جلب جميع الأطباء مع إمكانية التصفية حسب التخصص
Route::get('/doctors/{doctorId}/available-times', [AvailableTimeController::class, 'getDoctorAvailableTimes']); // جلب الأوقات المتاحة لطبيب معين

// Routes تتطلب authentication
Route::middleware('auth:sanctum')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/doctor/patient/{id}', [PatientController::class, 'getPatientById']);
    });
    
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Doctor routes
    Route::prefix('doctor')->group(function () {
        Route::get('/info', [DoctorController::class, 'getInfo']);
        Route::post('/info', [DoctorController::class, 'updateInfo']);
        
    });

    // Patient routes
    Route::prefix('patient')->group(function () {
        Route::get('/info', [PatientController::class, 'getInfo']);
        Route::put('/medical-history', [PatientController::class, 'updateMedicalHistory']);
    });

    // Available Times routes (للطبيب)
    Route::prefix('available-times')->group(function () {
        Route::get('/', [AvailableTimeController::class, 'index']);
        Route::post('/', [AvailableTimeController::class, 'store']);
        Route::put('/{id}', [AvailableTimeController::class, 'update']);
        Route::delete('/{id}', [AvailableTimeController::class, 'destroy']);
    });

    // Appointments routes
    Route::prefix('appointments')->group(function () {
        Route::post('/book', [AppointmentController::class, 'book']); // للمريض
        Route::post('/book-by-doctor', [AppointmentController::class, 'bookByDoctor']); // للطبيب
        Route::get('/doctor', [AppointmentController::class, 'getDoctorAppointments']); // مواعيد الطبيب
        Route::get('/patient', [AppointmentController::class, 'getPatientAppointments']); // مواعيد المريض
        Route::put('/{id}', [AppointmentController::class, 'update']);
        Route::delete('/{id}', [AppointmentController::class, 'destroy']);
    });

    // Associated Patients routes (للطبيب)
    Route::prefix('doctor')->group(function () {
        Route::get('/patients', [PatientController::class, 'getAssociatedPatients']);
        Route::post('/patients', [PatientController::class, 'addPatientToDoctor']);
        Route::delete('/patients/{patientId}', [PatientController::class, 'removePatientFromDoctor']);
    });

    // Heart Disease Prediction routes
    Route::prefix('heart-disease-prediction')->group(function () {
        Route::get('/', [HeartDiseasePredictionController::class, 'index']);
        Route::post('/', [HeartDiseasePredictionController::class, 'store']);
        Route::put('/{id}/result', [HeartDiseasePredictionController::class, 'updatePredictionResult']);
    });
});
