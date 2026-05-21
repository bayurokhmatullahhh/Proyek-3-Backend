<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\Patient; 
use App\Models\ClinicQueue;
use App\Models\UrgencyResult;
use App\Models\DiagnosisSession;
use App\Models\LifestyleData;
use Illuminate\Support\Facades\DB;

class PatientController extends Controller {

    /**
     * GET /api/patient/profile
     */
    public function profile(Request $request): JsonResponse {
        $user = $request->user()->load('patient');

        return response()->json([
            'success' => true,
            'user'    => $user,
            'patient' => $user->patient
        ]);
    }

    /**
     * PUT /api/patient/profile
     */
    public function updateProfile(Request $request): JsonResponse {

        $user = $request->user();

        // ✅ Pakai validator versi baru (lebih fleksibel)
        $validator = Validator::make($request->all(), [
            'name'           => 'sometimes|required|string|max:100',
            'email'          => 'sometimes|required|email|unique:users,email,' . $user->id,
            'phone'          => 'nullable|string|max:20',
            'date_of_birth'  => 'nullable|date',
            'gender'         => 'nullable|in:L,P,male,female,other',
            'blood_type'     => 'nullable|in:A,B,AB,O',
            'weight_kg'      => 'nullable|numeric',
            'height_cm'      => 'nullable|numeric',
            'address'        => 'nullable|string',
            'medical_history'=> 'nullable|array',
            'allergies'      => 'nullable|array',
        ], [
            'name.required'  => 'Nama tidak boleh kosong.',
            'email.required' => 'Email tidak boleh kosong.',
            'email.email'    => 'Format email tidak valid.',
            'email.unique'   => 'Email sudah digunakan akun lain.',
            'gender.in'      => 'Jenis kelamin tidak valid.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // ✅ Update USER
        $user->update(array_filter([
            'name'  => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
        ], fn($v) => $v !== null));

        // ✅ Update PATIENT (tetap pakai struktur lama)
        if ($user->patient) {

            $patientData = $request->only([
                'date_of_birth','blood_type','weight_kg',
                'height_cm','address','medical_history','allergies'
            ]);

            // ✅ Normalisasi gender (fitur baru)
            if ($request->has('gender')) {
                $patientData['gender'] = match($request->gender) {
                    'L', 'male' => 'male',
                    'P', 'female' => 'female',
                    default => $request->gender,
                };
            }

            $user->patient->update(array_filter($patientData, fn($v) => $v !== null));
        }

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'user'    => $user->fresh()->load('patient'),
        ]);
    }

    /**
     * GET /api/patient/dashboard
     */
    public function dashboard(Request $request): JsonResponse {
        $patient = $request->user()->patient;

        // Diagnosa terakhir
        $lastDiag = DiagnosisSession::where('patient_id', $patient->id)
            ->with(['diagnosisResults' => fn($q) => $q->where('rank',1), 'urgencyResult'])
            ->latest()->first();

        // Lifestyle terakhir
        $lastLife = LifestyleData::where('patient_id', $patient->id)->latest()->first();

        // Antrian aktif
        $activeQueue = ClinicQueue::where('patient_id', $patient->id)
            ->whereDate('queue_date', today())
            ->whereIn('status', ['waiting','in_progress'])
            ->first();

        return response()->json([
            'success' => true,
            'patient' => [
                'name' => $request->user()->name,
                'age'  => $patient->age
            ],
            'last_diagnosis' => $lastDiag ? [
                'date'          => $lastDiag->created_at->diffForHumans(),
                'top_disease'   => $lastDiag->diagnosisResults->first()?->disease_name,
                'urgency_level' => $lastDiag->urgencyResult?->urgency_level,
                'urgency_emoji' => $lastDiag->urgencyResult?->emoji,
            ] : null,
            'last_lifestyle' => $lastLife ? [
                'date'       => $lastLife->created_at->diffForHumans(),
                'risk_level' => $lastLife->risk_level,
                'color'      => $lastLife->risk_color,
            ] : null,
            'active_queue' => $activeQueue ? [
                'queue_number'  => $activeQueue->queue_number,
                'urgency_emoji' => $activeQueue->urgency_emoji,
            ] : null,
        ]);
    }

    /**
     * PUT /api/patient/change-password
     */
    public function changePassword(Request $request): JsonResponse {

        $validator = Validator::make($request->all(), [
            'current_password'      => 'required|string',
            'password'              => 'required|string|min:6|confirmed',
            'password_confirmation' => 'required|string',
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'password.required'         => 'Password baru wajib diisi.',
            'password.min'              => 'Password baru minimal 6 karakter.',
            'password.confirmed'        => 'Konfirmasi password tidak cocok.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = $request->user();

        // cek password lama
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password lama salah.',
            ], 401);
        }

        // update password
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah.',
        ]);
    }
}

// KODE AWAL DENGAN FUNGSI DASHBOARD UNTUK HOME SCREEN FLUTTER, BISA DIHAPUS JIKA TIDAK DIPERLUKAN

// namespace App\Http\Controllers;

// use Illuminate\Http\Request;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Support\Facades\Auth;
// use App\Models\Patient; 
// use App\Models\ClinicQueue;
// use App\Models\UrgencyResult;
// use App\Models\DiagnosisSession;
// use App\Models\Clinic;
// use App\Models\User;
// use Illuminate\Support\Facades\Log;
// use Illuminate\Support\Facades\DB;
// use App\Services\TranslationService;
// use App\Http\Controllers\Controller;
// use App\Http\Controllers\AuthController;
// use App\Http\Controllers\PatientController;
// use App\Http\Controllers\DiagnosisController;
// use App\Http\Controllers\LifestyleController;
// use App\Http\Controllers\QueueController;
// use Illuminate\Support\Facades\Http;
// use Illuminate\Support\Facades\Hash;
// use Illuminate\Support\Facades\Validator;
// use Illuminate\Validation\Rule;

// class PatientController extends Controller {

//     /**
//      * GET /api/patient/profile
//      */
//     public function profile(Request $request): JsonResponse {
//         $user    = $request->user();
//         $patient = $user->patient;
//         return response()->json(['success' => true, 'user' => $user, 'patient' => $patient]);
//     }

//     /**
//      * PUT /api/patient/profile
//      */
//     public function updateProfile(Request $request): JsonResponse {
//         $validated = $request->validate([
//             'name'           => 'nullable|string|max:100',
//             'phone'          => 'nullable|string|max:20',
//             'date_of_birth'  => 'nullable|date',
//             'gender'         => 'nullable|in:male,female,other',
//             'blood_type'     => 'nullable|in:A,B,AB,O',
//             'weight_kg'      => 'nullable|numeric',
//             'height_cm'      => 'nullable|numeric',
//             'address'        => 'nullable|string',
//             'medical_history'=> 'nullable|array',
//             'allergies'      => 'nullable|array',
//         ]);

//         $user    = $request->user();
//         $patient = $user->patient;

//         if (isset($validated['name'])) $user->update(['name' => $validated['name']]);
//         if (isset($validated['phone'])) $user->update(['phone' => $validated['phone']]);

//         $patientFields = ['date_of_birth','gender','blood_type','weight_kg',
//                           'height_cm','address','medical_history','allergies'];
//         $patient->update(array_intersect_key($validated, array_flip($patientFields)));

//         return response()->json(['success' => true, 'message' => 'Profil diperbarui.', 'patient' => $patient->fresh()]);
//     }

//     /**
//      * GET /api/patient/dashboard
//      * Summary untuk home screen Flutter
//      */
//     public function dashboard(Request $request): JsonResponse {
//         $patient = $request->user()->patient;

//         // Diagnosa terakhir
//         $lastDiag = DiagnosisSession::where('patient_id', $patient->id)
//             ->with(['diagnosisResults' => fn($q) => $q->where('rank',1), 'urgencyResult'])
//             ->latest()->first();

//         // Lifestyle terakhir
//         $lastLife = LifestyleData::where('patient_id', $patient->id)->latest()->first();

//         // Antrian aktif
//         $activeQueue = ClinicQueue::where('patient_id', $patient->id)
//             ->whereDate('queue_date', today())
//             ->whereIn('status', ['waiting','in_progress'])
//             ->first();

//         return response()->json([
//             'success' => true,
//             'patient' => ['name' => $request->user()->name, 'age' => $patient->age],
//             'last_diagnosis' => $lastDiag ? [
//                 'date'          => $lastDiag->created_at->diffForHumans(),
//                 'top_disease'   => $lastDiag->diagnosisResults->first()?->disease_name,
//                 'urgency_level' => $lastDiag->urgencyResult?->urgency_level,
//                 'urgency_emoji' => $lastDiag->urgencyResult?->emoji,
//             ] : null,
//             'last_lifestyle' => $lastLife ? [
//                 'date'       => $lastLife->created_at->diffForHumans(),
//                 'risk_level' => $lastLife->risk_level,
//                 'color'      => $lastLife->risk_color,
//             ] : null,
//             'active_queue' => $activeQueue ? [
//                 'queue_number'  => $activeQueue->queue_number,
//                 'urgency_emoji' => $activeQueue->urgency_emoji,
//             ] : null,
//         ]);
//     }
// }
