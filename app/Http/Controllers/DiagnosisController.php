<?php

// INI KODE BARU FIKS HARUSNYA UNTUK AWALAN DARI TAMPILAN SAMPAI SETERUSNYA.(!-1)

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;
use App\Models\DiagnosisSession;

class DiagnosisController extends Controller
{
    /**
     * URL FastAPI ML Server
     */
    private string $mlApiUrl = 'http://127.0.0.1:8000';

    /**
     * =========================================================
     * POST /api/diagnosis/assess
     * Flutter → Laravel → FastAPI → Save DB → Return Result
     * =========================================================
     */
    public function assess(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'symptoms'   => 'required|array|min:1',
            'symptoms.*' => 'string',
            'age'        => 'required|integer|min:1|max:120',
            'gender'     => 'nullable|string',
        ]);

        try {

            /**
             * =========================================================
             * CALL FASTAPI
             * =========================================================
             */
            $mlResponse = Http::timeout(25)->post(
                "{$this->mlApiUrl}/predict",
                [
                    'symptoms' => $validated['symptoms'],
                    'age'      => $validated['age'],
                ]
            );

            /**
             * =========================================================
             * HANDLE ML API ERROR
             * =========================================================
             */
            if ($mlResponse->failed()) {

                Log::error('ML API ERROR', [
                    'status' => $mlResponse->status(),
                    'body'   => $mlResponse->body(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'ML Server tidak dapat dijangkau',
                ], 500);
            }

            /**
             * =========================================================
             * AMBIL HASIL AI
             * =========================================================
             */
            $result = $mlResponse->json();

            Log::info('ML RESULT', $result);

            /**
             * ========================================================
             * EXTRACT DATA
             * ========================================================
             */
            $topDisease = data_get(
                $result,
                'diagnosis.top_disease',
                'Tidak diketahui'
            );

            $confidence = (float) data_get(
                $result,
                'urgency.confidence',
                0
            );

            /**
             * =========================================================
             * NORMALISASI SYMPTOMS
             * =========================================================
             */
            $symptoms = array_map(function ($s) {
                return strtolower(str_replace(' ', '_', trim($s)));
            }, $validated['symptoms']);

            /**
             * =========================================================
             * HYBRID URGENCY LOGIC
             * =========================================================
             * Jangan full percaya AI
             * Gunakan rule-based tambahan
             */

            $urgentSymptoms = [
                'blood_in_sputum',
                'chest_pain',
                'breathlessness',
                'stomach_bleeding',
                'coma',
                'slurred_speech',
                'weakness_of_one_body_side',
                'high_fever',
                'unconsciousness',
            ];

            $semiSymptoms = [
                'vomiting',
                'dehydration',
                'fatigue',
                'dizziness',
                'swelling_joints',
                'fast_heart_rate',
                'muscle_weakness',
            ];

            $urgency = 'Normal';

            // CEK URGENT
            foreach ($urgentSymptoms as $danger) {
                if (in_array($danger, $symptoms)) {
                    $urgency = 'Urgent';
                    break;
                }
            }

            // CEK SEMI
            if ($urgency === 'Normal') {

                foreach ($semiSymptoms as $semi) {
                    if (in_array($semi, $symptoms)) {
                        $urgency = 'Semi';
                        break;
                    }
                }

                // fallback confidence
                if ($confidence >= 0.6) {
                    $urgency = 'Semi';
                }
            }

            /**
             * =========================================================
             * DEBUG LOG
             * =========================================================
             */
            Log::info('DEBUG URGENCY', [
                'raw_symptoms'   => $validated['symptoms'],
                'normalized'     => $symptoms,
                'confidence'     => $confidence,
                'final_urgency'  => $urgency,
                'top_disease'    => $topDisease,
            ]);

            /**
             * =========================================================
             * SAVE DATABASE
             * =========================================================
             * sementara user_id hardcode = 1
             * karena auth belum full
             */

            $session = new DiagnosisSession();

            $session->patient_id     = 1;

$session->symptoms_input = json_encode(
    $validated['symptoms']
);

$session->age_at_check   = $validated['age'];

$session->pain_level     = 1;

$session->duration_days  = 1;

$session->status         = 'completed';

$session->top_disease    = $topDisease;

$session->urgency        = $urgency;

$session->confidence     = $confidence;

//$session->result_json    = json_encode($result);

$session->save();

            /**
             * =========================================================
             * RETURN RESPONSE KE FLUTTER
             * =========================================================
             */

            // 🔥 SISIPKAN URGENCY HYBRID KE RESULT
$result['urgency']['level'] = $urgency;
$result['urgency']['confidence'] = $confidence;
$result['urgency']['color'] = $this->urgencyColor($urgency);

// 🔥 RETURN FULL RESULT ASLI FASTAPI
return response()->json($result);

        } catch (\Exception $e) {

            Log::error('DiagnosisController ERROR: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * =========================================================
     * GET /api/diagnosis/history
     * =========================================================
     */
    public function history(Request $request): JsonResponse
    {
        try {

            $history = DiagnosisSession::where('patient_id', 1)
                ->latest()
                ->take(50)
                ->get()
                ->map(function ($h) {

                    return [
                        'id' => $h->id,

                        'top_disease' => $h->top_disease ?? '-',

                        'urgency_level' => $h->urgency ?? 'Normal',

                        'urgency_color' => $this->urgencyColor(
                            $h->urgency ?? 'Normal'
                        ),

                        'confidence' => (float) ($h->confidence ?? 0),

                        'created_at' => $h->created_at?->toIso8601String(),
                    ];
                });

            return response()->json([
                'success' => true,
                'data'    => $history,
            ]);

        } catch (\Exception $e) {

            Log::error('History ERROR: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil riwayat diagnosis',
            ], 500);
        }
    }

    /**
     * =========================================================
     * GET /api/diagnosis/{id}
     * =========================================================
     */
    public function show(Request $request, $sessionId): JsonResponse
    {
        try {

            $session = DiagnosisSession::where('patient_id', 1)
                ->findOrFail($sessionId);

            return response()->json([
                'success' => true,

                'data' => [
                    'id'            => $session->id,

                    'top_disease'   => $session->top_disease,

                    'urgency_level' => $session->urgency,

                    'urgency_color' => $this->urgencyColor(
                        $session->urgency
                    ),

                    'confidence'    => (float) $session->confidence,

                    'symptoms'      => json_decode(
                        $session->symptoms,
                        true
                    ),

                    // 'result'        => json_decode(
                    //     $session->result_json,
                    //     true
                    // ),

                    'created_at'    => $session->created_at
                        ->toIso8601String(),
                ],
            ]);

        } catch (\Exception $e) {

            Log::error('Show Diagnosis ERROR: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Detail diagnosis tidak ditemukan',
            ], 404);
        }
    }

    /**
     * =========================================================
     * GET /api/symptoms
     * =========================================================
     */
    public function getSymptoms(): JsonResponse
    {
        $symptoms = [
            "abdominal_pain","abnormal_menstruation","acidity",
            "acute_liver_failure","altered_sensorium","anxiety",
            "back_pain","belly_pain","blackheads","bladder_discomfort",
            "blister","blood_in_sputum","bloody_stool",
            "blurred_and_distorted_vision","breathlessness","brittle_nails",
            "bruising","burning_micturition","chest_pain","chills",
            "cold_hands_and_feets","coma","congestion","constipation",
            "continuous_feel_of_urine","continuous_sneezing","cough",
            "cramps","dark_urine","dehydration","depression","diarrhoea",
            "dischromic__patches","distention_of_abdomen","dizziness",
            "drying_and_tingling_lips","enlarged_thyroid","excessive_hunger",
            "family_history","fast_heart_rate","fatigue","fluid_overload",
            "foul_smell_of_urine","headache","high_fever","hip_joint_pain",
            "history_of_alcohol_consumption","increased_appetite","indigestion",
            "inflammatory_nails","internal_itching","irregular_sugar_level",
            "irritability","irritation_in_anus","itching","joint_pain",
            "knee_pain","lack_of_concentration","lethargy","loss_of_appetite",
            "loss_of_balance","loss_of_smell","malaise","mild_fever",
            "mood_swings","movement_stiffness","mucoid_sputum","muscle_pain",
            "muscle_wasting","muscle_weakness","nausea","neck_pain",
            "nodal_skin_eruptions","obesity","pain_behind_the_eyes",
            "pain_during_bowel_movements","pain_in_anal_region",
            "painful_walking","palpitations","passage_of_gases",
            "patches_in_throat","phlegm","polyuria","prominent_veins_on_calf",
            "puffy_face_and_eyes","pus_filled_pimples",
            "receiving_blood_transfusion","red_sore_around_nose",
            "red_spots_over_body","redness_of_eyes","restlessness",
            "runny_nose","rusty_sputum","shivering","silver_like_dusting",
            "sinus_pressure","skin_peeling","skin_rash","slurred_speech",
            "small_dents_in_nails","spinning_movements","spotting__urination",
            "stiff_neck","stomach_bleeding","stomach_pain","sunken_eyes",
            "sweating","swelled_lymph_nodes","swelling_joints",
            "swelling_of_stomach","swollen_blood_vessels","swollen_extremeties",
            "swollen_legs","throat_irritation","toxic_look_(typhos)",
            "ulcers_on_tongue","unsteadiness","visual_disturbances","vomiting",
            "watering_from_eyes","weakness_in_limbs",
            "weakness_of_one_body_side",
            "weight_gain","weight_loss","yellow_crust_ooze","yellow_urine",
            "yellowing_of_eyes","yellowish_skin",
        ];

        return response()->json([
            'success' => true,
            'data'    => $symptoms,
        ]);
    }

    /**
     * =========================================================
     * URGENCY COLOR
     * =========================================================
     */
    private function urgencyColor(string $level): string
    {
        return match (strtolower($level)) {

            'urgent' => '#FF3B30',

            'semi'   => '#FFCC00',

            default  => '#34C759',
        };
    }
}



//INI KODE BARU DARI SEBELUMNYA PAS AWAL KETIKA INGIN MEMBUAT TAMPILAN INISIASI PADA HOME PAGE SERTA MEMBUAT RIWAYAT PAGE DENGAN MENGAMBIL DATA DARI HASIL DIAGNOSIS DAN FAST API

// namespace App\Http\Controllers;

// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Http;
// use Illuminate\Support\Facades\Log;
// use Illuminate\Http\JsonResponse;
// use App\Models\DiagnosisSession;  // ← import model

// class DiagnosisController extends Controller
// {
//     private string $mlApiUrl = 'http://127.0.0.1:8000';

//     /**
//      * POST /api/diagnosis/assess
//      * Flutter → Laravel → FastAPI → simpan ke DB → return result
//      */
//     public function assess(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'symptoms'   => 'required|array|min:1',
//             'symptoms.*' => 'string',
//             'age'        => 'required|integer|min:1|max:120',
//             'gender'     => 'nullable|string',
//         ]);

//         try {
//             $mlResponse = Http::timeout(25)
//                 ->post("{$this->mlApiUrl}/predict", [
//                     'symptoms' => $validated['symptoms'],
//                     'age'      => $validated['age'],
//                 ]);

//             if ($mlResponse->failed()) {
//                 Log::error('ML API error', [
//                     'status' => $mlResponse->status(),
//                     'body'   => $mlResponse->body(),
//                 ]);
//                 return response()->json([
//                     'success' => false,
//                     'message' => 'ML server tidak dapat dijangkau. '
//                                 .'Pastikan FastAPI aktif di port 8000.',
//                 ], 500);
//             }

//             $result = $mlResponse->json();

//             // Ekstrak data untuk disimpan ke DB
//             $topDisease = $result['diagnosis']['top_disease'] ?? 'Unknown';
//             $urgency    = $result['urgency']['level']         ?? 'Normal';
//             $confidence = $result['urgency']['confidence']    ?? 0;

//             // Simpan ke tabel diagnosis_sessions
//             DiagnosisSession::create([
//                 'user_id'     => $request->user()->id,
//                 'symptoms'    => json_encode($validated['symptoms']),
//                 'top_disease' => $topDisease,
//                 'urgency'     => $urgency,
//                 'confidence'  => (float) $confidence,
//                 'result_json' => json_encode($result),
//             ]);

//             return response()->json($result);

//         } catch (\Exception $e) {
//             Log::error('DiagnosisController@assess: ' . $e->getMessage());
//             return response()->json([
//                 'success' => false,
//                 'message' => 'Error: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     /**
//      * GET /api/diagnosis/history
//      * Return riwayat diagnosis user yang sedang login
//      */
//     public function history(Request $request): JsonResponse
//     {
//         $history = DiagnosisSession::where('user_id', $request->user()->id)
//             ->latest()
//             ->take(50)
//             ->get()
//             ->map(fn($h) => [
//                 'id'            => $h->id,
//                 'top_disease'   => $h->top_disease,
//                 'urgency_level' => $h->urgency,
//                 'urgency_color' => $this->urgencyColor($h->urgency),
//                 'confidence'    => (float) $h->confidence,
//                 'created_at'    => $h->created_at->toIso8601String(),
//             ]);

//         return response()->json([
//             'success' => true,
//             'data'    => $history,
//         ]);
//     }

//     /**
//      * GET /api/diagnosis/{sessionId}
//      * Detail satu sesi diagnosis
//      */
//     public function show(Request $request, $sessionId): JsonResponse
//     {
//         $session = DiagnosisSession::where('user_id', $request->user()->id)
//             ->findOrFail($sessionId);

//         return response()->json([
//             'success' => true,
//             'data'    => [
//                 'id'            => $session->id,
//                 'top_disease'   => $session->top_disease,
//                 'urgency_level' => $session->urgency,
//                 'urgency_color' => $this->urgencyColor($session->urgency),
//                 'confidence'    => (float) $session->confidence,
//                 'symptoms'      => json_decode($session->symptoms, true),
//                 'result'        => json_decode($session->result_json, true),
//                 'created_at'    => $session->created_at->toIso8601String(),
//             ],
//         ]);
//     }

//     /**
//      * GET /api/symptoms
//      * Daftar gejala valid dari model ML
//      */
//     public function getSymptoms(): JsonResponse
//     {
//         $symptoms = [
//             "abdominal_pain","abnormal_menstruation","acidity",
//             "acute_liver_failure","altered_sensorium","anxiety",
//             "back_pain","belly_pain","blackheads","bladder_discomfort",
//             "blister","blood_in_sputum","bloody_stool",
//             "blurred_and_distorted_vision","breathlessness","brittle_nails",
//             "bruising","burning_micturition","chest_pain","chills",
//             "cold_hands_and_feets","coma","congestion","constipation",
//             "continuous_feel_of_urine","continuous_sneezing","cough",
//             "cramps","dark_urine","dehydration","depression","diarrhoea",
//             "dischromic__patches","distention_of_abdomen","dizziness",
//             "drying_and_tingling_lips","enlarged_thyroid","excessive_hunger",
//             "family_history","fast_heart_rate","fatigue","fluid_overload",
//             "foul_smell_of_urine","headache","high_fever","hip_joint_pain",
//             "history_of_alcohol_consumption","increased_appetite","indigestion",
//             "inflammatory_nails","internal_itching","irregular_sugar_level",
//             "irritability","irritation_in_anus","itching","joint_pain",
//             "knee_pain","lack_of_concentration","lethargy","loss_of_appetite",
//             "loss_of_balance","loss_of_smell","malaise","mild_fever",
//             "mood_swings","movement_stiffness","mucoid_sputum","muscle_pain",
//             "muscle_wasting","muscle_weakness","nausea","neck_pain",
//             "nodal_skin_eruptions","obesity","pain_behind_the_eyes",
//             "pain_during_bowel_movements","pain_in_anal_region",
//             "painful_walking","palpitations","passage_of_gases",
//             "patches_in_throat","phlegm","polyuria","prominent_veins_on_calf",
//             "puffy_face_and_eyes","pus_filled_pimples",
//             "receiving_blood_transfusion","red_sore_around_nose",
//             "red_spots_over_body","redness_of_eyes","restlessness",
//             "runny_nose","rusty_sputum","shivering","silver_like_dusting",
//             "sinus_pressure","skin_peeling","skin_rash","slurred_speech",
//             "small_dents_in_nails","spinning_movements","spotting__urination",
//             "stiff_neck","stomach_bleeding","stomach_pain","sunken_eyes",
//             "sweating","swelled_lymph_nodes","swelling_joints",
//             "swelling_of_stomach","swollen_blood_vessels","swollen_extremeties",
//             "swollen_legs","throat_irritation","toxic_look_(typhos)",
//             "ulcers_on_tongue","unsteadiness","visual_disturbances","vomiting",
//             "watering_from_eyes","weakness_in_limbs","weakness_of_one_body_side",
//             "weight_gain","weight_loss","yellow_crust_ooze","yellow_urine",
//             "yellowing_of_eyes","yellowish_skin",
//         ];

//         return response()->json(['success' => true, 'data' => $symptoms]);
//     }

//     private function urgencyColor(string $level): string
//     {
//         return match($level) {
//             'Urgent' => '#FF3B30',
//             'Semi'   => '#FFCC00',
//             default  => '#34C759',
//         };
//     }
// }


// KODE AMAN DARI HASIL DIAGNOIS SERTA FAST API UNTUK RIWAYAT PAGE

// namespace App\Http\Controllers;

// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Http;
// use Illuminate\Support\Facades\Log;
// use Illuminate\Http\JsonResponse;
// use App\Models\DiagnosisSession;

// class DiagnosisController extends Controller
// {
//     private string $mlApiUrl = 'http://127.0.0.1:8000';

//     /**
//      * POST /api/diagnosis/assess
//      */
//     public function assess(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'symptoms' => 'required|array|min:1',
//             'symptoms.*' => 'string',
//             'age' => 'required|integer|min:1|max:120',
//             'gender' => 'nullable|string',
//         ]);

//         try {
//             // 🔥 CALL FASTAPI
//             $mlResponse = Http::timeout(25)->post("{$this->mlApiUrl}/predict", [
//                 'symptoms' => $validated['symptoms'],
//                 'age' => $validated['age'],
//             ]);

//             if ($mlResponse->failed()) {
//                 Log::error('ML API error', [
//                     'status' => $mlResponse->status(),
//                     'body' => $mlResponse->body(),
//                 ]);

//                 return response()->json([
//                     'success' => false,
//                     'message' => 'ML server error',
//                 ], 500);
//             }

//             $result = $mlResponse->json();

//             // 🔥 AMBIL DATA AI
//             $topDisease = data_get($result, 'diagnosis.top_disease', 'Tidak diketahui');
//             $confidence = (float) data_get($result, 'urgency.confidence', 0);

//             // 🔥 NORMALISASI SYMPTOMS
//             $symptoms = array_map(function ($s) {
//                 return strtolower(str_replace(' ', '_', $s));
//             }, $validated['symptoms']);

//             // 🔥 RULE URGENCY (ANTI "NORMAL TERUS")
//             if (
//                 in_array('blood_in_sputum', $symptoms) ||
//                 in_array('chest_pain', $symptoms) ||
//                 in_array('breathlessness', $symptoms)
//             ) {
//                 $urgency = 'urgent';
//             } elseif ($confidence >= 0.6) {
//                 $urgency = 'semi';
//             } else {
//                 $urgency = 'normal';
//             }

//             // 🔥 DEBUG (LIAT DI LOG)
//             Log::info('DEBUG URGENCY', [
//                 'raw_symptoms' => $validated['symptoms'],
//                 'normalized' => $symptoms,
//                 'confidence' => $confidence,
//                 'final_urgency' => $urgency,
//             ]);

//             // 🔥 SAVE KE DATABASE
//             $session = new DiagnosisSession();
//             $session->patient_id     = 1; // sementara
//             $session->symptoms_input = json_encode($validated['symptoms']);
//             $session->age_at_check   = $validated['age'];
//             $session->pain_level     = 1;
//             $session->duration_days  = 1;
//             $session->status         = 'completed';

//             $session->top_disease = $topDisease;
//             $session->urgency     = $urgency;
//             $session->confidence  = $confidence;

//             $session->save();

//             return response()->json($result);

//         } catch (\Exception $e) {
//             Log::error('DiagnosisController error: ' . $e->getMessage());

//             return response()->json([
//                 'success' => false,
//                 'message' => 'Server error: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     /**
//      * GET /api/diagnosis/history
//      */
//     public function history(Request $request): JsonResponse
//     {
//         $history = DiagnosisSession::latest()
//             ->take(20)
//             ->get()
//             ->map(function ($h) {
//                 return [
//                     'id' => $h->id,
//                     'top_disease' => $h->top_disease ?? '-',
//                     'urgency_level' => strtolower($h->urgency ?? 'normal'),
//                     'confidence' => (float) ($h->confidence ?? 0),
//                     'created_at' => $h->created_at?->toISOString(),
//                 ];
//             });

//         return response()->json([
//             'success' => true,
//             'data' => $history,
//         ]);
//     }

//     /**
//      * GET /api/symptoms
//      */
//     public function getSymptoms(): JsonResponse
//     {
//         $symptoms = [
//             "abdominal_pain","acidity","anxiety","back_pain",
//             "belly_pain","blackheads","bladder_discomfort",
//             "blurred_and_distorted_vision","breathlessness",
//             "burning_micturition","chest_pain","chills",
//             "cold_hands_and_feets","congestion","constipation",
//             "continuous_sneezing","cough","dark_urine",
//             "dehydration","depression","diarrhoea","dizziness",
//             "enlarged_thyroid","excessive_hunger","fatigue",
//             "fast_heart_rate","foul_smell_of_urine","headache",
//             "high_fever","hip_joint_pain","increased_appetite",
//             "indigestion","irregular_sugar_level","irritability",
//             "itching","joint_pain","knee_pain",
//             "lack_of_concentration","lethargy","loss_of_appetite",
//             "loss_of_balance","loss_of_smell","malaise",
//             "mild_fever","mood_swings","movement_stiffness",
//             "mucoid_sputum","muscle_pain","muscle_wasting",
//             "muscle_weakness","nausea","neck_pain",
//             "nodal_skin_eruptions","obesity","pain_behind_the_eyes",
//             "phlegm","polyuria","prominent_veins_on_calf",
//             "puffy_face_and_eyes","pus_filled_pimples",
//             "red_spots_over_body","redness_of_eyes","restlessness",
//             "runny_nose","shivering","silver_like_dusting",
//             "sinus_pressure","skin_peeling","skin_rash",
//             "slurred_speech","spinning_movements","stiff_neck",
//             "stomach_bleeding","stomach_pain","sunken_eyes",
//             "sweating","swelled_lymph_nodes","swelling_joints",
//             "swelling_of_stomach","swollen_legs",
//             "throat_irritation","ulcers_on_tongue","vomiting",
//             "watering_from_eyes","weakness_in_limbs","weight_gain",
//             "weight_loss","yellow_urine","yellowing_of_eyes",
//             "yellowish_skin",
//         ];

//         return response()->json([
//             'success' => true,
//             'data' => $symptoms
//         ]);
//     }
// }