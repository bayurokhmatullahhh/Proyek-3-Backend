<?php

namespace App\Services;

/**
 * ================================================================
 * TranslationService.php
 * app/Services/TranslationService.php
 *
 * Translate semua output ML Model (EN) → Bahasa Indonesia
 * Tanpa retrain model, cukup inject di Controller sebelum return.
 * ================================================================
 */
class TranslationService
{
    // ────────────────────────────────────────────────────────────
    // DISEASES — EN → ID
    // ────────────────────────────────────────────────────────────
    private static array $diseases = [
        'Fungal infection'                      => 'Infeksi Jamur',
        'Allergy'                               => 'Alergi',
        'GERD'                                  => 'GERD (Asam Lambung Naik)',
        'Chronic cholestasis'                   => 'Kolestasis Kronis',
        'Drug Reaction'                         => 'Reaksi Obat',
        'Peptic ulcer disease'                  => 'Tukak Lambung',
        'Aids'                                  => 'HIV/AIDS',
        'Diabetes'                              => 'Diabetes',
        'Gastroenteritis'                       => 'Radang Lambung & Usus',
        'Bronchial Asthma'                      => 'Asma Bronkial',
        'Hypertension'                          => 'Hipertensi (Tekanan Darah Tinggi)',
        'Migraine'                              => 'Migrain',
        'Cervical spondylosis'                  => 'Spondilosis Servikal',
        'Paralysis (brain hemorrhage)'          => 'Kelumpuhan (Pendarahan Otak)',
        'Jaundice'                              => 'Penyakit Kuning',
        'Malaria'                               => 'Malaria',
        'Chicken pox'                           => 'Cacar Air',
        'Dengue'                                => 'Demam Berdarah Dengue (DBD)',
        'Typhoid'                               => 'Demam Tifus',
        'Hepatitis A'                           => 'Hepatitis A',
        'Hepatitis B'                           => 'Hepatitis B',
        'Hepatitis C'                           => 'Hepatitis C',
        'Hepatitis D'                           => 'Hepatitis D',
        'Hepatitis E'                           => 'Hepatitis E',
        'Alcoholic hepatitis'                   => 'Hepatitis Alkoholik',
        'Tuberculosis'                          => 'Tuberkulosis (TBC)',
        'Common Cold'                           => 'Flu Biasa / Pilek',
        'Pneumonia'                             => 'Pneumonia (Radang Paru)',
        'Dimorphic hemorrhoids(piles)'          => 'Wasir (Ambeien)',
        'Heart attack'                          => 'Serangan Jantung',
        'Varicose veins'                        => 'Varises',
        'Hypothyroidism'                        => 'Hipotiroidisme (Tiroid Kurang Aktif)',
        'Hyperthyroidism'                       => 'Hipertiroidisme (Tiroid Terlalu Aktif)',
        'Hypoglycemia'                          => 'Hipoglikemia (Gula Darah Rendah)',
        'Osteoarthritis'                        => 'Osteoartritis',
        'Arthritis'                             => 'Radang Sendi (Artritis)',
        '(Vertigo) Paroxysmal Positional Vertigo' => 'Vertigo',
        'Acne'                                  => 'Jerawat',
        'Urinary tract infection'               => 'Infeksi Saluran Kemih (ISK)',
        'Psoriasis'                             => 'Psoriasis',
        'Impetigo'                              => 'Impetigo (Infeksi Kulit Bakteri)',
    ];

    // ────────────────────────────────────────────────────────────
    // SYMPTOMS — EN → ID
    // ────────────────────────────────────────────────────────────
    private static array $symptoms = [
        'itching'                       => 'Gatal-gatal',
        'skin_rash'                     => 'Ruam Kulit',
        'nodal_skin_eruptions'          => 'Benjolan/Ruam Kulit',
        'continuous_sneezing'           => 'Bersin Terus-menerus',
        'shivering'                     => 'Menggigil',
        'chills'                        => 'Kedinginan',
        'joint_pain'                    => 'Nyeri Sendi',
        'stomach_pain'                  => 'Sakit Perut',
        'acidity'                       => 'Asam Lambung / Mulas',
        'vomiting'                      => 'Muntah',
        'fatigue'                       => 'Kelelahan / Lemas',
        'weight_loss'                   => 'Berat Badan Turun',
        'anxiety'                       => 'Kecemasan',
        'cold_hands_and_feets'          => 'Tangan & Kaki Terasa Dingin',
        'mood_swings'                   => 'Perubahan Suasana Hati',
        'weight_gain'                   => 'Berat Badan Naik',
        'lethargy'                      => 'Tubuh Terasa Lemas',
        'patches_in_throat'             => 'Bercak di Tenggorokan',
        'irregular_sugar_level'         => 'Gula Darah Tidak Stabil',
        'cough'                         => 'Batuk',
        'high_fever'                    => 'Demam Tinggi',
        'sunken_eyes'                   => 'Mata Cekung',
        'breathlessness'                => 'Sesak Napas',
        'sweating'                      => 'Berkeringat Berlebih',
        'dehydration'                   => 'Dehidrasi',
        'indigestion'                   => 'Gangguan Pencernaan',
        'headache'                      => 'Sakit Kepala',
        'yellowish_skin'                => 'Kulit Menguning',
        'dark_urine'                    => 'Urin Berwarna Gelap',
        'nausea'                        => 'Mual',
        'loss_of_appetite'              => 'Nafsu Makan Berkurang',
        'pain_behind_the_eyes'          => 'Nyeri di Belakang Mata',
        'back_pain'                     => 'Nyeri Punggung',
        'constipation'                  => 'Sembelit / Susah BAB',
        'abdominal_pain'                => 'Nyeri Perut',
        'diarrhoea'                     => 'Diare',
        'mild_fever'                    => 'Demam Ringan',
        'yellow_urine'                  => 'Urin Berwarna Kuning Pekat',
        'yellowing_of_eyes'             => 'Mata Menguning',
        'acute_liver_failure'           => 'Gagal Hati Akut',
        'swelling_of_stomach'           => 'Perut Membengkak',
        'swelled_lymph_nodes'           => 'Kelenjar Getah Bening Membengkak',
        'malaise'                       => 'Badan Terasa Tidak Nyaman',
        'blurred_and_distorted_vision'  => 'Penglihatan Kabur',
        'phlegm'                        => 'Dahak / Lendir',
        'throat_irritation'             => 'Tenggorokan Teriritasi',
        'redness_of_eyes'               => 'Mata Merah',
        'sinus_pressure'                => 'Tekanan pada Sinus',
        'runny_nose'                    => 'Hidung Meler',
        'congestion'                    => 'Hidung Tersumbat',
        'chest_pain'                    => 'Nyeri Dada',
        'weakness_in_limbs'             => 'Anggota Tubuh Terasa Lemah',
        'fast_heart_rate'               => 'Detak Jantung Cepat',
        'muscle_pain'                   => 'Nyeri Otot',
        'neck_pain'                     => 'Nyeri Leher',
        'dizziness'                     => 'Pusing / Kepala Berputar',
        'cramps'                        => 'Kram',
        'bruising'                      => 'Memar Mudah',
        'obesity'                       => 'Obesitas',
        'swollen_legs'                  => 'Kaki Bengkak',
        'puffy_face_and_eyes'           => 'Wajah & Mata Bengkak',
        'enlarged_thyroid'              => 'Kelenjar Tiroid Membesar',
        'brittle_nails'                 => 'Kuku Rapuh',
        'excessive_hunger'              => 'Rasa Lapar Berlebih',
        'blurred_vision'                => 'Penglihatan Buram',
        'slurred_speech'                => 'Bicara Pelo / Cadel',
        'knee_pain'                     => 'Nyeri Lutut',
        'hip_joint_pain'                => 'Nyeri Sendi Panggul',
        'muscle_weakness'               => 'Otot Lemah',
        'stiff_neck'                    => 'Leher Kaku',
        'swelling_joints'               => 'Sendi Bengkak',
        'movement_stiffness'            => 'Kaku Saat Bergerak',
        'spinning_movements'            => 'Rasa Berputar',
        'loss_of_balance'               => 'Kehilangan Keseimbangan',
        'loss_of_smell'                 => 'Kehilangan Penciuman',
        'bladder_discomfort'            => 'Tidak Nyaman di Kandung Kemih',
        'foul_smell_of_urine'           => 'Urin Berbau Tidak Sedap',
        'continuous_feel_of_urine'      => 'Sering Ingin Buang Air Kecil',
        'passage_of_gases'              => 'Sering Buang Angin',
        'depression'                    => 'Depresi',
        'irritability'                  => 'Mudah Marah / Rewel',
        'muscle_twitch'                 => 'Kedutan Otot',
        'distention_of_abdomen'         => 'Perut Terasa Penuh / Kembung',
        'blood_in_sputum'               => 'Batuk Berdarah',
        'palpitations'                  => 'Jantung Berdebar-debar',
        'painful_walking'               => 'Nyeri Saat Berjalan',
        'pus_filled_pimples'            => 'Jerawat Bernanah',
        'blackheads'                    => 'Komedo',
        'skin_peeling'                  => 'Kulit Mengelupas',
        'small_dents_in_nails'          => 'Kuku Berlekuk',
        'inflammatory_nails'            => 'Kuku Meradang',
        'blister'                       => 'Lepuh / Melepuh',
        'scurring'                      => 'Bekas Luka',
        'dischromic_patches'            => 'Bercak Perubahan Warna Kulit',
        'watering_from_eyes'            => 'Mata Berair',
        'increased_appetite'            => 'Nafsu Makan Meningkat',
        'polyuria'                      => 'Sering Buang Air Kecil (Banyak)',
        'toxic_look_(typhos)'           => 'Tampak Sangat Sakit',
        'prominent_veins_on_calf'       => 'Pembuluh Vena di Betis Menonjol',
        'pain_during_bowel_movements'   => 'Nyeri Saat Buang Air Besar',
        'pain_in_anal_region'           => 'Nyeri di Area Anus',
    ];

    // ────────────────────────────────────────────────────────────
    // PRECAUTIONS — EN → ID
    // ────────────────────────────────────────────────────────────
    private static array $precautions = [
        // Umum
        'consult doctor'                        => 'Konsultasikan ke dokter',
        'drink plenty of water'                 => 'Minum air putih yang cukup',
        'rest'                                  => 'Istirahat yang cukup',
        'avoid fatty spicy food'                => 'Hindari makanan berlemak dan pedas',
        'avoid cold food'                       => 'Hindari makanan/minuman dingin',
        'take OTC antacid'                      => 'Konsumsi antasida (obat maag)',
        'wear cotton clothes'                   => 'Gunakan pakaian katun',
        'use detol or neem in bathing water'    => 'Gunakan sabun antiseptik saat mandi',
        'keep area moisturized'                 => 'Jaga area kulit tetap lembap',
        'use clean cloths'                      => 'Gunakan pakaian bersih',
        'eat healthy'                           => 'Konsumsi makanan sehat & bergizi',
        'avoid stress'                          => 'Hindari stres berlebih',
        'exercise'                              => 'Olahraga secara rutin',
        'keep mosquito away'                    => 'Cegah gigitan nyamuk',
        'avoid public places'                   => 'Hindari tempat umum yang ramai',
        'vaccination'                           => 'Lakukan vaksinasi',
        'follow up'                             => 'Lakukan kunjungan kontrol rutin',
        'take prescribed drugs'                 => 'Konsumsi obat sesuai resep dokter',
        'take vapour'                           => 'Hirup uap hangat',
        'avoid alcohol'                         => 'Hindari konsumsi alkohol',
        'reduce weight'                         => 'Turunkan berat badan',
        'get proper sleep'                      => 'Tidur yang cukup dan teratur',
        'stop taking drugs'                     => 'Hentikan konsumsi obat penyebab',
        'take antifungal drugs'                 => 'Konsumsi obat antijamur',
        'use antifungal cream'                  => 'Oleskan krim antijamur',
        'maintain hygiene'                      => 'Jaga kebersihan diri & lingkungan',
        'bath twice'                            => 'Mandi dua kali sehari',
        'cut nails'                             => 'Potong dan bersihkan kuku',
        'wear loose clothes'                    => 'Kenakan pakaian yang longgar',
        'take a bath'                           => 'Mandi secara teratur',
        'use clean water'                       => 'Gunakan air bersih',
        'boost immune system'                   => 'Tingkatkan imunitas tubuh',
        'avoid smoking'                         => 'Hindari merokok',
        'stay hydrated'                         => 'Jaga tubuh tetap terhidrasi',
        'take paracetamol'                      => 'Minum paracetamol untuk demam',
        'isolate yourself'                      => 'Lakukan isolasi mandiri',
        'rest and drink fluids'                 => 'Istirahat dan perbanyak minum',
        'consult nearest hospital'              => 'Segera ke rumah sakit/klinik terdekat',
        'use mosquito repellent'                => 'Gunakan obat nyamuk',
        'wear full sleeves'                     => 'Kenakan pakaian lengan panjang',
        'avoid going out'                       => 'Hindari keluar rumah bila tidak perlu',
        'hospital admission'                    => 'Segera rawat inap di rumah sakit',
    ];

    // ────────────────────────────────────────────────────────────
    // URGENCY LEVELS — EN → ID
    // ────────────────────────────────────────────────────────────
    private static array $urgency = [
        'Urgent' => [
            'label'       => 'Segera Ditangani',
            'description' => 'Kondisi Anda memerlukan penanganan medis segera. Harap segera ke klinik atau IGD terdekat.',
            'emoji'       => '🟥',
            'color'       => '#FF3B30',
            'badge_text'  => 'DARURAT',
        ],
        'Semi' => [
            'label'       => 'Perlu Perhatian',
            'description' => 'Kondisi Anda memerlukan penanganan dalam waktu dekat (30–60 menit). Jangan tunda terlalu lama.',
            'emoji'       => '🟧',
            'color'       => '#FF9500',
            'badge_text'  => 'PERLU PERHATIAN',
        ],
        'Normal' => [
            'label'       => 'Antrian Normal',
            'description' => 'Kondisi Anda stabil. Anda dapat menunggu antrian reguler.',
            'emoji'       => '🟩',
            'color'       => '#34C759',
            'badge_text'  => 'NORMAL',
        ],
    ];

    // ────────────────────────────────────────────────────────────
    // RISK LEVELS — EN → ID
    // ────────────────────────────────────────────────────────────
    private static array $riskLevels = [
        'Low' => [
            'label'       => 'Risiko Rendah',
            'description' => 'Gaya hidup Anda tergolong sehat. Pertahankan kebiasaan baik ini!',
            'emoji'       => '🟢',
            'color'       => '#34C759',
        ],
        'Medium' => [
            'label'       => 'Risiko Sedang',
            'description' => 'Ada beberapa aspek gaya hidup yang perlu diperbaiki. Mulai dari langkah kecil!',
            'emoji'       => '🟡',
            'color'       => '#FF9500',
        ],
        'High' => [
            'label'       => 'Risiko Tinggi',
            'description' => 'Gaya hidup Anda berisiko tinggi terhadap kesehatan. Segera konsultasikan ke dokter.',
            'emoji'       => '🔴',
            'color'       => '#FF3B30',
        ],
    ];

    // ────────────────────────────────────────────────────────────
    // DOMINANT FACTORS — EN → ID
    // ────────────────────────────────────────────────────────────
    private static array $factors = [
        'Kurang tidur'          => 'Kurang Tidur',
        'Stres tinggi'          => 'Tingkat Stres Tinggi',
        'Aktivitas fisik rendah'=> 'Kurang Aktivitas Fisik',
        'Jam kerja berlebih'    => 'Jam Kerja Berlebihan',
        'Commute panjang'       => 'Waktu Perjalanan Terlalu Panjang',
        // (faktor sudah dalam ID, ini untuk normalisasi)
    ];

    // ================================================================
    // PUBLIC METHODS — dipanggil dari Controller
    // ================================================================

    /**
     * Translate nama penyakit EN → ID
     * Jika tidak ada di map, return nama asli dengan format rapi
     */
    public static function disease(string $name): string
    {
        return self::$diseases[$name]
            ?? self::$diseases[ucfirst(strtolower($name))]
            ?? self::formatFallback($name);
    }

    /**
     * Translate nama gejala (snake_case EN) → ID
     */
    public static function symptom(string $name): string
    {
        $key = strtolower(str_replace(' ', '_', $name));
        return self::$symptoms[$key]
            ?? self::formatFallback($name);
    }

    /**
     * Translate list gejala
     */
    public static function symptoms(array $names): array
    {
        return array_map(fn($n) => self::symptom($n), $names);
    }

    /**
     * Translate precaution string
     */
    public static function precaution(string $text): string
    {
        $key = strtolower(trim($text));
        return self::$precautions[$key]
            ?? self::formatFallback($text);
    }

    /**
     * Translate list precautions
     */
    public static function precautions(array $items): array
    {
        return array_map(fn($p) => self::precaution($p), array_filter($items));
    }

    /**
     * Translate urgency level EN → ID (full object)
     */
    public static function urgency(string $level): array
    {
        return self::$urgency[$level] ?? self::$urgency['Normal'];
    }

    /**
     * Translate risk level EN → ID (full object)
     */
    public static function riskLevel(string $level): array
    {
        return self::$riskLevels[$level] ?? self::$riskLevels['Low'];
    }

    /**
     * ── FUNGSI UTAMA ──
     * Translate seluruh response dari FastAPI /api/full-assessment
     * Dipanggil di DiagnosisController sebelum return ke Flutter
     */
    public static function translateDiagnosisResponse(array $mlResponse): array
    {
        // Translate predictions (top 3)
        $predictions = [];
        foreach ($mlResponse['diagnosis']['predictions'] ?? [] as $pred) {
            // $diseaseID  = self::disease($pred['disease']);
            $diseaseName = $pred['disease'] ?? $pred['disease_en'] ?? '-';
            $diseaseID = self::disease($diseaseName);
            $predictions[] = [
                'rank'                => $pred['rank'],
                'disease_en'          => $pred['disease'],           // simpan EN untuk DB
                'disease'             => $diseaseID,                 // tampil ID ke user
                'probability_rf'      => $pred['probability_rf'],
                'probability_nb'      => $pred['probability_nb'] ?? null,
                'probability_label'   => number_format($pred['probability_rf']* 100, 1) . '%',
                'description'         => $pred['description'] ?? '',
                'precautions'         => self::precautions($pred['precautions'] ?? []),
                'precautions_en'      => $pred['precautions'] ?? [],
            ];
        }

        // Translate urgency
        $urgencyEN   = $mlResponse['urgency']['urgency'] ?? 'Normal';
        $urgencyData = self::urgency($urgencyEN);

        // Translate symptoms yang matched
        $matchedEN = $mlResponse['diagnosis']['input']['symptoms_matched'] ?? [];
        $matchedID = self::symptoms($matchedEN);

        return [
            'diagnosis' => [
                'predictions'       => $predictions,
                'top_disease'       => $predictions[0]['disease'] ?? '-',
                'top_disease_en'    => $predictions[0]['disease_en'] ?? '-',
                'symptoms_matched'  => $matchedID,
                'symptoms_matched_en' => $matchedEN,
            ],
            'urgency' => [
                'level'       => $urgencyEN,
                'label'       => $urgencyData['label'],
                'description' => $urgencyData['description'],
                'emoji'       => $urgencyData['emoji'],
                'color'       => $urgencyData['color'],
                'badge_text'  => $urgencyData['badge_text'],
                'confidence'  => $mlResponse['urgency']['confidence'] ?? 0,
                'action'      => $mlResponse['urgency']['action'] ?? $urgencyData['description'],
            ],
        ];
    }

    /**
     * ── FUNGSI UTAMA ──
     * Translate response dari FastAPI /api/lifestyle
     */
    public static function translateLifestyleResponse(array $mlResponse): array
    {
        $riskEN   = $mlResponse['risk_level'] ?? 'Low';
        $riskData = self::riskLevel($riskEN);

        // Translate dominant factors
        $factors = [];
        foreach ($mlResponse['dominant_factors'] ?? [] as $f) {
            $factors[] = [
                'factor' => $f['factor'],   // sudah ID dari FastAPI kita
                'value'  => $f['value'],
                'impact' => self::translateImpact($f['impact'] ?? 'medium'),
            ];
        }

        // Translate recommendations (sudah ID dari FastAPI kita)
        $recommendations = $mlResponse['recommendations'] ?? [];

        return [
            'risk_level'        => $riskEN,
            'risk_label'        => $riskData['label'],
            'risk_description'  => $riskData['description'],
            'emoji'             => $riskData['emoji'],
            'color'             => $riskData['color'],
            'confidence'        => $mlResponse['confidence'] ?? 0,
            'confidence_label'  => number_format($mlResponse['confidence'] ?? 0, 1) . '%',
            'dominant_factors'  => $factors,
            'recommendations'   => $recommendations,
        ];
    }

    /**
     * Translate symptoms list untuk tampilan Flutter (EN → ID)
     * Dipanggil di GET /api/symptoms
     */
    public static function translateSymptomsList(array $data): array
    {
        // Translate categories
        $translatedCategories = [];
        $categoryNames = [
            'Umum'          => 'Gejala Umum',
            'Kepala & Neurologis' => 'Kepala & Saraf',
            'Pernapasan'    => 'Pernapasan',
            'Pencernaan'    => 'Pencernaan',
            'Kulit'         => 'Kulit',
            'Muskuloskeletal' => 'Otot & Sendi',
            'Lainnya'       => 'Lainnya',
        ];

        foreach ($data['categories'] ?? [] as $cat => $symptoms) {
            $catID = $categoryNames[$cat] ?? $cat;
            $translatedCategories[$catID] = array_map(function($s) {
                return [
                    'key'   => $s,                 // snake_case EN (untuk dikirim ke API)
                    'label' => self::symptom($s),  // Bahasa Indonesia (untuk ditampilkan)
                ];
            }, $symptoms);
        }

        return [
            'total'      => $data['total'] ?? 0,
            'categories' => $translatedCategories,
        ];
    }

    // ────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ────────────────────────────────────────────────────────────

    private static function formatFallback(string $text): string
    {
        // "snake_case_text" → "Snake Case Text"
        return ucwords(str_replace('_', ' ', $text));
    }

    private static function translateImpact(string $impact): string
    {
        return match(strtolower($impact)) {
            'high'   => 'Dampak Tinggi',
            'medium' => 'Dampak Sedang',
            'low'    => 'Dampak Rendah',
            default  => ucfirst($impact),
        };
    }
}