<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use App\Models\Patient;
use App\Models\ClinicQueue;
use App\Models\UrgencyResult;
use App\Models\DiagnosisSession;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Services\TranslationService;
use App\Http\Controllers\Controller;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\DiagnosisController;
use App\Http\Controllers\LifestyleController;
use App\Http\Controllers\QueueController;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class QueueController extends Controller {

    /**
     * POST /api/queue/register
     * Pasien daftar antrian klinik
     */
    public function register(Request $request): JsonResponse {
        $validated = $request->validate([
            'clinic_id'  => 'required|exists:clinics,id',
            'session_id' => 'nullable|exists:diagnosis_sessions,id',
        ]);

        $patient = $request->user()->patient;

        // Cek apakah pasien sudah ada di antrian hari ini
        $existing = ClinicQueue::where('patient_id', $patient->id)
            ->where('clinic_id', $validated['clinic_id'])
            ->whereDate('queue_date', today())
            ->whereIn('status', ['waiting','in_progress'])
            ->first();

        if ($existing) {
            return response()->json([
                'success'      => false,
                'message'      => 'Anda sudah terdaftar di antrian hari ini.',
                'queue_number' => $existing->queue_number,
            ], 422);
        }

        // Generate nomor antrian
        $lastQueue = ClinicQueue::where('clinic_id', $validated['clinic_id'])
            ->whereDate('queue_date', today())
            ->max('queue_number') ?? 0;

        // Ambil urgency dari session jika ada
        $urgencyLevel = 'Normal';
        $priorityScore = 3;
        if ($validated['session_id']) {
            $urgencyResult = UrgencyResult::where('session_id', $validated['session_id'])->first();
            if ($urgencyResult) {
                $urgencyLevel  = $urgencyResult->urgency_level;
                $priorityScore = $urgencyResult->queue_priority;
            }
        }

        $queue = ClinicQueue::create([
            'clinic_id'      => $validated['clinic_id'],
            'patient_id'     => $patient->id,
            'session_id'     => $validated['session_id'] ?? null,
            'queue_number'   => $lastQueue + 1,
            'queue_date'     => today(),
            'urgency_level'  => $urgencyLevel,
            'priority_score' => $priorityScore,
        ]);

        return response()->json([
            'success'       => true,
            'queue_number'  => $queue->queue_number,
            'urgency_level' => $queue->urgency_level,
            'urgency_emoji' => $queue->urgency_emoji,
            'message'       => "Antrian #{$queue->queue_number} berhasil didaftarkan.",
        ], 201);
    }

    /**
     * GET /api/queue/clinic/{clinicId}
     * Daftar antrian klinik hari ini (untuk Mode Klinik / staff)
     * Sudah terurut: Urgent → Semi → Normal, lalu by waktu daftar
     */
    public function clinicQueue(Request $request, int $clinicId): JsonResponse {
        // Pastikan user adalah clinic staff atau admin
        $user = $request->user();
        if (!$user->isClinicStaff() && !$user->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $queue = ClinicQueue::with(['patient.user', 'session.diagnosisResults'])
            ->activeToday($clinicId)
            ->get()
            ->map(function ($q) {
                return [
                    'id'             => $q->id,
                    'queue_number'   => $q->queue_number,
                    'patient_name'   => $q->patient->user->name ?? 'Unknown',
                    'urgency_level'  => $q->urgency_level,
                    'urgency_emoji'  => $q->urgency_emoji,
                    'status'         => $q->status,
                    'registered_at'  => $q->registered_at,
                    'top_diagnosis'  => $q->session?->diagnosisResults->where('rank', 1)->first()?->disease_name,
                    'pain_level'     => $q->session?->pain_level,
                    'age'            => $q->patient->age,
                ];
            });

        // Stats
        $stats = [
            'total'   => $queue->count(),
            'urgent'  => $queue->where('urgency_level', 'Urgent')->count(),
            'semi'    => $queue->where('urgency_level', 'Semi')->count(),
            'normal'  => $queue->where('urgency_level', 'Normal')->count(),
        ];

        return response()->json([
            'success' => true,
            'date'    => today()->format('Y-m-d'),
            'stats'   => $stats,
            'queue'   => $queue,
        ]);
    }

    /**
     * PATCH /api/queue/{queueId}/status
     * Update status antrian (clinic staff)
     */
    public function updateStatus(Request $request, int $queueId): JsonResponse {
        $validated = $request->validate([
            'status' => 'required|in:in_progress,done,cancelled',
        ]);

        $queue = ClinicQueue::findOrFail($queueId);
        $queue->status = $validated['status'];
        if ($validated['status'] === 'in_progress') $queue->called_at = now();
        if ($validated['status'] === 'done')        $queue->done_at   = now();
        $queue->save();

        return response()->json(['success' => true, 'message' => 'Status antrian diperbarui.', 'queue' => $queue]);
    }

    /**
     * GET /api/queue/my-status
     * Status antrian pasien saat ini
     */
    public function myStatus(Request $request): JsonResponse {
        $patient = $request->user()->patient;
        $queue   = ClinicQueue::where('patient_id', $patient->id)
            ->whereDate('queue_date', today())
            ->whereIn('status', ['waiting','in_progress'])
            ->with('clinic')
            ->first();

        if (!$queue) {
            return response()->json(['success' => true, 'in_queue' => false]);
        }

        // Berapa orang di depan?
        $aheadCount = ClinicQueue::where('clinic_id', $queue->clinic_id)
            ->whereDate('queue_date', today())
            ->where('status', 'waiting')
            ->where(function($q) use ($queue) {
                $q->where('priority_score', '<', $queue->priority_score)
                  ->orWhere(function($q2) use ($queue) {
                      $q2->where('priority_score', $queue->priority_score)
                         ->where('registered_at', '<', $queue->registered_at);
                  });
            })->count();

        return response()->json([
            'success'       => true,
            'in_queue'      => true,
            'queue_number'  => $queue->queue_number,
            'urgency_level' => $queue->urgency_level,
            'urgency_emoji' => $queue->urgency_emoji,
            'status'        => $queue->status,
            'clinic_name'   => $queue->clinic->name,
            'people_ahead'  => $aheadCount,
            'registered_at' => $queue->registered_at,
        ]);
    }
}