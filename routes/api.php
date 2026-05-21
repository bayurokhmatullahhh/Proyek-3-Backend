<?php

// ================================================================
// routes/api.php — Smart Urban Health AI
// ================================================================

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    AuthController,
    DiagnosisController,
    LifestyleController,
    QueueController,
    PatientController,
};

// ────────────────────────────────────────────────────────────────
// PUBLIC ROUTES
// ────────────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
});

Route::get('/symptoms', [DiagnosisController::class, 'getSymptoms']);

Route::get('/clinics', fn() => response()->json([
    'success' => true,
    'data'    => \App\Models\Clinic::where('is_active', true)->get()
]));

// ────────────────────────────────────────────────────────────────
// PROTECTED ROUTES
// ────────────────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // ── Auth ──
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me',      [AuthController::class, 'me']);

    // ── Patient ──
    Route::prefix('patient')->group(function () {
        Route::get('/dashboard',         [PatientController::class, 'dashboard']);
        Route::get('/profile',           [PatientController::class, 'profile']);
        Route::put('/profile',           [PatientController::class, 'updateProfile']);
        // ✅ Tambahan baru — ganti password
        Route::put('/change-password',   [PatientController::class, 'changePassword']);
    });

    // ── Diagnosis ──
    Route::prefix('diagnosis')->group(function () {
        Route::post('/assess',     [DiagnosisController::class, 'assess']);
        Route::get('/history',     [DiagnosisController::class, 'history']);
        Route::get('/{sessionId}', [DiagnosisController::class, 'show']);
    });

    // ── Lifestyle ──
    Route::prefix('lifestyle')->group(function () {
        Route::post('/scan',    [LifestyleController::class, 'scan']);
        Route::get('/history',  [LifestyleController::class, 'history']);
    });

    // ── Queue ──
    Route::prefix('queue')->group(function () {
        Route::post('/register',                [QueueController::class, 'register']);
        Route::get('/my-status',                [QueueController::class, 'myStatus']);
        Route::get('/clinic/{clinicId}',        [QueueController::class, 'clinicQueue']);
        Route::patch('/{queueId}/status',       [QueueController::class, 'updateStatus']);
    });
});












// ================================================================
// routes/api.php — Smart Urban Health AI
// Semua endpoint API Laravel
// ================================================================

// use Illuminate\Support\Facades\Route;
// use App\Http\Controllers\{
//     AuthController,
//     DiagnosisController,
//     LifestyleController,
//     QueueController,
//     PatientController,
// };

// // ────────────────────────────────────────────────────────────────
// // PUBLIC ROUTES (tidak perlu login)
// // ────────────────────────────────────────────────────────────────
// Route::prefix('auth')->group(function () {
//     Route::post('/register', [AuthController::class, 'register']);
//     Route::post('/login',    [AuthController::class, 'login']);
// });

// // Daftar gejala untuk checkbox Flutter (public)
// Route::get('/symptoms', [DiagnosisController::class, 'getSymptoms']);

// // Daftar klinik
// Route::get('/clinics', fn() => response()->json([
//     'success' => true,
//     'data'    => \App\Models\Clinic::where('is_active', true)->get()
// ]));

// // ────────────────────────────────────────────────────────────────
// // PROTECTED ROUTES (butuh Sanctum token)
// // Header: Authorization: Bearer {token}
// // ────────────────────────────────────────────────────────────────
// Route::middleware('auth:sanctum')->group(function () {

//     // ── Auth ──
//     Route::post('/auth/logout', [AuthController::class, 'logout']);
//     Route::get('/auth/me',      [AuthController::class, 'me']);

//     // ── Mode Pasien ──
//     Route::prefix('patient')->group(function () {
//         Route::get('/dashboard',       [PatientController::class, 'dashboard']);
//         Route::get('/profile',         [PatientController::class, 'profile']);
//         Route::put('/profile',         [PatientController::class, 'updateProfile']);
//     });

//     // ── Diagnosis ──
//     Route::prefix('diagnosis')->group(function () {
//         Route::post('/assess',         [DiagnosisController::class, 'assess']);   // ← utama
//         Route::get('/history',         [DiagnosisController::class, 'history']);
//         Route::get('/{sessionId}',     [DiagnosisController::class, 'show']);
//     });

//     // ── Lifestyle ──
//     Route::prefix('lifestyle')->group(function () {
//         Route::post('/scan',           [LifestyleController::class, 'scan']);     // ← utama
//         Route::get('/history',         [LifestyleController::class, 'history']);
//     });

//     // ── Queue (Antrian) ──
//     Route::prefix('queue')->group(function () {
//         Route::post('/register',       [QueueController::class, 'register']);
//         Route::get('/my-status',       [QueueController::class, 'myStatus']);
//         // Clinic staff only:
//         Route::get('/clinic/{clinicId}',       [QueueController::class, 'clinicQueue']);
//         Route::patch('/{queueId}/status',      [QueueController::class, 'updateStatus']);
//     });
// });

// // ────────────────────────────────────────────────────────────────
// // SUMMARY ENDPOINT MAP
// // ────────────────────────────────────────────────────────────────
// /*
// PUBLIC:
//   POST  /api/auth/register
//   POST  /api/auth/login
//   GET   /api/symptoms
//   GET   /api/clinics

// PATIENT (auth required):
//   POST  /api/auth/logout
//   GET   /api/auth/me
//   GET   /api/patient/dashboard
//   GET   /api/patient/profile
//   PUT   /api/patient/profile
//   POST  /api/diagnosis/assess          ← Self Health Check (Model 1+2)
//   GET   /api/diagnosis/history
//   GET   /api/diagnosis/{id}
//   POST  /api/lifestyle/scan            ← Lifestyle Risk Scan (Model 3)
//   GET   /api/lifestyle/history
//   POST  /api/queue/register
//   GET   /api/queue/my-status

// CLINIC STAFF (auth required, role: clinic_staff):
//   GET   /api/queue/clinic/{clinicId}   ← Mode Klinik: lihat antrian
//   PATCH /api/queue/{id}/status         ← Update status pasien
// */