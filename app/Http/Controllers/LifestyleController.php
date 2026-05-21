<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\DiagnosisSession;
use App\Models\DiagnosisResult;
use App\Models\UrgencyResult;
use App\Models\LifestyleData;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;


class LifestyleController extends Controller
{
    private string $fastapiUrl;

    public function __construct()
    {
        $this->fastapiUrl = env('FASTAPI_URL', 'http://localhost:8001');
    }

    // ──────────────────────────────────────────────────────────
    // POST /api/lifestyle/scan
    // ──────────────────────────────────────────────────────────
    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sleep_hours'       => 'required|numeric|min:1|max:12',
            'stress_level'      => 'required|integer|min:1|max:10',
            'physical_activity' => 'required|in:rendah,sedang,tinggi',
            'work_hours'        => 'required|numeric|min:1|max:24',
            'commute_minutes'   => 'required|integer|min:0',
            'bmi_category'      => 'nullable|in:Normal,Overweight,Obese',
        ]);

        $patient = $request->user()->patient;

        // ── 1. Panggil FastAPI ──
        try {
            $resp = Http::timeout(30)->post("{$this->fastapiUrl}/api/lifestyle", array_merge(
                $validated,
                ['age' => $patient->age ?? 25]
            ));
            if ($resp->failed()) {
                return response()->json(['success' => false, 'message' => 'Layanan ML tidak tersedia.'], 503);
            }
            $mlRaw = $resp->json();
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal terhubung ke layanan AI.'], 503);
        }

        // ── 2. TRANSLATE ──
        $translated = TranslationService::translateLifestyleResponse($mlRaw);

        // ── 3. Simpan ke database ──
        $lifestyle = LifestyleData::create([
            'patient_id'        => $patient->id,
            'sleep_hours'       => $validated['sleep_hours'],
            'stress_level'      => $validated['stress_level'],
            'physical_activity' => $validated['physical_activity'],
            'work_hours'        => $validated['work_hours'],
            'commute_minutes'   => $validated['commute_minutes'],
            'bmi_category'      => $validated['bmi_category'] ?? 'Normal',
            'risk_level'        => $translated['risk_level'],
            'risk_confidence'   => $translated['confidence'],
            'lifestyle_cluster' => $mlRaw['lifestyle_cluster']['id'] ?? null,
            'dominant_factors'  => $translated['dominant_factors'],
            'recommendations'   => $translated['recommendations'],
        ]);

        // ── 4. Return response dalam Bahasa Indonesia ──
        return response()->json([
            'success'           => true,
            'id'                => $lifestyle->id,
            'risk_level'        => $translated['risk_level'],       // 'High'
            'risk_label'        => $translated['risk_label'],       // 'Risiko Tinggi'
            'risk_description'  => $translated['risk_description'], // kalimat lengkap
            'emoji'             => $translated['emoji'],
            'color'             => $translated['color'],
            'confidence'        => $translated['confidence'],
            'confidence_label'  => $translated['confidence_label'],
            'dominant_factors'  => $translated['dominant_factors'],
            'recommendations'   => $translated['recommendations'],
        ]);
    }

    // ──────────────────────────────────────────────────────────
    // GET /api/lifestyle/history
    // ──────────────────────────────────────────────────────────
    public function history(Request $request): JsonResponse
    {
        $patient = $request->user()->patient;
        $data    = LifestyleData::where('patient_id', $patient->id)
            ->latest()
            ->paginate(10);

        // Translate setiap record
        $data->getCollection()->transform(function ($item) {
            $riskData           = TranslationService::riskLevel($item->risk_level ?? 'Low');
            $item->risk_label   = $riskData['label'];
            $item->risk_emoji   = $riskData['emoji'];
            $item->risk_color   = $riskData['color'];
            return $item;
        });

        return response()->json(['success' => true, 'data' => $data]);
    }
}
