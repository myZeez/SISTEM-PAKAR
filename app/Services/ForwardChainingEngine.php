<?php

namespace App\Services;

use App\Models\Symptom;
use App\Models\Disease;
use App\Models\Rule;
use App\Models\CategoryQuestion;
use Illuminate\Support\Collection;

/**
 * Forward Chaining Engine v2 - Sistem Pakar Diagnosis Multi-Device
 *
 * Engine ini bekerja dalam mode wizard (step-by-step):
 * 1. User memilih masalah → initial symptom ditambahkan ke facts
 * 2. Engine mengajukan pertanyaan Ya/Tidak berdasarkan kategori
 * 3. Jawaban diproses: match expected_keyword → tambah gejala / negative evidence
 * 4. Forward Chaining dijalankan dengan filter device_type
 * 5. Negative evidence digunakan untuk penalti penyakit yang tidak relevan
 *
 * Metode CF Combine: CF1 + CF2 × (1 - CF1)
 */
class ForwardChainingEngine
{
    private Collection $facts;
    private Collection $allSymptoms;
    private array $askedQuestions = [];
    private ?string $currentCategory = null;
    private string $deviceType = 'laptop';
    private array $complaintContext = [];
    private array $routeEvidence = [];

    /**
     * Negative evidence: disease IDs yang harus di-penalti
     * Diisi ketika user menjawab "Tidak" pada pertanyaan yang seharusnya
     * mengarah ke gejala tertentu (artinya gejala tersebut TIDAK ada)
     */
    private array $negativeEvidence = [];
    private array $negativeSymptomIds = [];

    /**
     * Question filter: daftar nomor urut pertanyaan yang relevan
     * Jika tidak null, hanya pertanyaan dengan order di daftar ini yang ditampilkan.
     * Diisi berdasarkan sub-keluhan yang dipilih user (dari question_filters.php)
     */
    private ?array $questionFilter = null;

    /**
     * Question symptom filter: daftar gejala yang relevan untuk kerusakan
     * yang dipilih pelanggan. Dipakai supaya pelanggan hanya ditanya gejala
     * pendukung kerusakan itu, bukan seluruh pertanyaan di komponen.
     */
    private ?array $questionSymptomIds = null;

    public function __construct(string $deviceType = 'laptop')
    {
        $this->deviceType = $deviceType;
        $this->facts = collect();
        $this->allSymptoms = Symptom::where('device_type', $this->deviceType)->get();
    }

    /**
     * Set device type dan reload symptoms
     */
    public function setDeviceType(string $deviceType): void
    {
        $this->deviceType = $deviceType;
        $this->allSymptoms = Symptom::where('device_type', $this->deviceType)->get();
    }

    /**
     * Get current device type
     */
    public function getDeviceType(): string
    {
        return $this->deviceType;
    }

    /**
     * Reset engine state
     */
    public function reset(): void
    {
        $this->facts = collect();
        $this->askedQuestions = [];
        $this->currentCategory = null;
        $this->negativeEvidence = [];
        $this->negativeSymptomIds = [];
        $this->routeEvidence = [];
        $this->allSymptoms = Symptom::where('device_type', $this->deviceType)->get();
    }

    /**
     * Load state dari session/Livewire
     */
    public function loadState(array $state): void
    {
        $this->facts = collect($state['facts'] ?? []);
        $this->askedQuestions = $state['asked_questions'] ?? [];
        $this->currentCategory = $state['current_category'] ?? null;
        $this->negativeEvidence = $state['negative_evidence'] ?? [];
        $this->negativeSymptomIds = $state['negative_symptom_ids'] ?? [];
        $this->routeEvidence = is_array($state['route_evidence'] ?? null)
            ? $state['route_evidence']
            : [];
        $this->questionFilter = $state['question_filter'] ?? null;
        $this->questionSymptomIds = $state['question_symptom_ids'] ?? null;
        $this->complaintContext = is_array($state['complaint_context'] ?? null)
            ? $state['complaint_context']
            : [];

        if (isset($state['device_type'])) {
            $this->setDeviceType($state['device_type']);
        }
    }

    /**
     * Export state untuk session/Livewire
     */
    public function exportState(): array
    {
        return [
            'facts' => $this->facts->toArray(),
            'asked_questions' => $this->askedQuestions,
            'current_category' => $this->currentCategory,
            'negative_evidence' => $this->negativeEvidence,
            'negative_symptom_ids' => $this->negativeSymptomIds,
            'route_evidence' => $this->routeEvidence,
            'device_type' => $this->deviceType,
            'question_filter' => $this->questionFilter,
            'question_symptom_ids' => $this->questionSymptomIds,
            'complaint_context' => $this->complaintContext,
        ];
    }

    // ================================================================
    // PERTANYAAN LANJUTAN
    // ================================================================

    /**
     * Dapatkan pertanyaan berikutnya berdasarkan kategori dan relevansi
     *
     * Prioritas:
     * 1. Pertanyaan yang relevan dengan gejala terdeteksi (keyword overlap)
     * 2. Pertanyaan sesuai urutan default (order)
     */
    public function getNextQuestion(): ?array
    {
        if (!$this->currentCategory) {
            return null;
        }

        // Kumpulkan keyword dari gejala terdeteksi untuk relevance scoring
        $detectedKeywords = [];
        $detectedNames = [];
        foreach ($this->facts as $fact) {
            $symptom = $this->allSymptoms->firstWhere('id', $fact['id']);
            if ($symptom) {
                $detectedNames[] = strtolower($symptom->name);
                $detectedKeywords = array_merge($detectedKeywords, $this->tokenizeText($symptom->name));
                foreach ($symptom->keywords ?? [] as $kw) {
                    $detectedKeywords[] = strtolower($kw);
                    $detectedKeywords = array_merge($detectedKeywords, $this->tokenizeText($kw));
                }
            }
        }
        $detectedKeywords = array_unique($detectedKeywords);
        $complaintKeywords = $this->contextKeywords();
        $routeKeywords = $this->routeKeywords();
        $deniedSymptomIds = $this->normalizedIds($this->negativeSymptomIds);

        // Ambil pertanyaan dari kategori saat ini yang belum ditanyakan
        $query = CategoryQuestion::where('category', $this->currentCategory)
            ->where('device_type', $this->deviceType)
            ->whereNotIn('id', $this->askedQuestions);

        // Terapkan question filter jika ada (hanya tampilkan pertanyaan yang relevan)
        $useFilter = !empty($this->questionFilter);
        if ($useFilter) {
            $query->whereIn('order', $this->questionFilter);
        }

        $useSymptomFilter = !empty($this->questionSymptomIds);
        if ($useSymptomFilter) {
            $query->whereIn('leads_to_symptom_id', $this->questionSymptomIds);
        }

        $questions = $query->orderBy('order')
            ->with('symptom')
            ->get();

        if ($questions->isEmpty()) {
            return null;
        }

        $filteredOrders = array_map('intval', $this->questionFilter ?? []);

        // Skip pertanyaan yang gejala targetnya sudah ada di facts.
        // Pengecualian: pertanyaan yang dipilih manual lewat question_filter
        // tetap harus tampil, karena admin memang menjadikannya alur keluhan ini.
        $questions = $questions->filter(function ($q) use ($useFilter, $filteredOrders, $deniedSymptomIds) {
            $targetId = $q->symptom ? (int) $q->symptom->id : null;
            $negativeTargetId = $q->negative_symptom_id ? (int) $q->negative_symptom_id : null;

            if ($targetId && in_array($targetId, $deniedSymptomIds, true)) return false;
            if ($negativeTargetId && in_array($negativeTargetId, $deniedSymptomIds, true)) return false;
            if (!$q->symptom) return true;
            if ($useFilter && in_array((int) $q->order, $filteredOrders, true)) return true;
            return !$this->facts->contains('id', $q->symptom->id);
        });

        // Jika pertanyaan habis karena filter, tetapi belum mencapai batas minimal (4 pertanyaan),
        // lepas filter dan ambil pertanyaan lain di kategori yang sama
        if ($questions->isEmpty() && $useFilter && !$useSymptomFilter && count($this->askedQuestions) < 4) {
            $fallbackQuery = CategoryQuestion::where('category', $this->currentCategory)
                ->where('device_type', $this->deviceType)
                ->whereNotIn('id', $this->askedQuestions);

            $questions = $fallbackQuery->orderBy('order')
                ->with('symptom')
                ->get()
                ->filter(function ($q) use ($deniedSymptomIds) {
                    $targetId = $q->symptom ? (int) $q->symptom->id : null;
                    $negativeTargetId = $q->negative_symptom_id ? (int) $q->negative_symptom_id : null;

                    if ($targetId && in_array($targetId, $deniedSymptomIds, true)) return false;
                    if ($negativeTargetId && in_array($negativeTargetId, $deniedSymptomIds, true)) return false;
                    if (!$q->symptom) return true;
                    return !$this->facts->contains('id', $q->symptom->id);
                });
        }

        if ($questions->isEmpty()) {
            return null;
        }

        // Relevance scoring
        $scored = $questions->map(function ($q) use ($detectedKeywords, $detectedNames, $complaintKeywords, $routeKeywords, $useFilter, $filteredOrders) {
            $relevance = 0;
            $relevance += min(40, max(1, (int) ($q->question_weight ?? 60)) * 0.4);

            // Score: keyword pertanyaan cocok dengan keyword gejala terdeteksi
            $questionLower = strtolower($q->question);
            $expectedLower = strtolower((string) $q->expected_keyword);
            $targetText = '';
            foreach ($detectedKeywords as $kw) {
                if (strlen($kw) >= 3 && $this->textContainsTerm($questionLower . ' ' . $expectedLower, $kw)) {
                    $relevance += 15;
                }
            }

            // Score: keyword gejala target overlap dengan keyword gejala terdeteksi
            if ($q->symptom) {
                $symKeywords = array_map('strtolower', $q->symptom->keywords ?? []);
                $targetText = strtolower($q->symptom->name . ' ' . $q->symptom->category . ' ' . implode(' ', $symKeywords));
                $targetTerms = array_unique(array_merge($symKeywords, $this->tokenizeText($targetText)));
                $overlap = count(array_intersect($targetTerms, $detectedKeywords));
                $relevance += $overlap * 10;

                // Score: nama gejala target mengandung kata dari gejala terdeteksi
                $symName = strtolower($q->symptom->name);
                foreach ($detectedNames as $name) {
                    $parts = array_filter(explode(' ', $name), fn($p) => strlen($p) > 3);
                    foreach ($parts as $part) {
                        if (str_contains($symName, $part)) {
                            $relevance += 8;
                        }
                    }
                }
            }

            foreach ($complaintKeywords as $kw) {
                if (strlen($kw) < 3) {
                    continue;
                }

                if ($this->textContainsTerm($questionLower . ' ' . $expectedLower, $kw)) {
                    $relevance += 22;
                }

                if ($targetText && $this->textContainsTerm($targetText, $kw)) {
                    $relevance += 28;
                }
            }

            $routeOverlap = count(array_intersect($this->questionRouteTerms($q), $routeKeywords));
            if ($routeOverlap > 0) {
                $relevance += $routeOverlap * 35;
            }

            if ($useFilter && in_array((int) $q->order, $filteredOrders, true)) {
                $relevance += 50;
            }

            return [
                'question' => $q,
                'relevance' => $relevance,
                'order' => $q->order,
            ];
        });

        // Sort: relevance DESC, lalu order ASC sebagai tiebreaker
        $sorted = $scored->sort(function ($a, $b) {
            if ($b['relevance'] !== $a['relevance']) {
                return $b['relevance'] - $a['relevance'];
            }
            return $a['order'] - $b['order'];
        });

        $best = $sorted->first();
        $question = $best['question'];

        return [
            'id' => $question->id,
            'question' => $question->question,
            'expected_keywords' => explode(',', $question->expected_keyword ?? ''),
            'leads_to_symptom' => $question->symptom ? [
                'code' => $question->symptom->code,
                'name' => $question->symptom->name,
            ] : null,
            'question_type' => $question->question_type ?? 'yesno',
            'options' => (function ($opts) {
                if (is_array($opts)) return $opts;
                if (is_string($opts) && !empty($opts)) return json_decode($opts, true) ?? null;
                return null;
            })($question->options),
        ];
    }

    // ================================================================
    // PROSES JAWABAN
    // ================================================================

    /**
     * Proses jawaban user untuk pertanyaan lanjutan
     *
     * Logika utama:
     * - Cocokkan jawaban dengan expected_keyword (BUKAN positive words generik)
     * - Jika COCOK → tambah gejala ke facts (positive evidence)
     * - Jika TIDAK COCOK → tambah penyakit terkait ke negative evidence (penalti)
     * - "Tidak Tahu" → skip, tidak ada evidence positif maupun negatif
     *
     * PENTING: Tidak ada "positive words override" seperti engine lama.
     * Alasan: Pertanyaan seperti "LED charger menyala?" punya expected_keyword
     * "tidak,ga nyala,mati". Jika user jawab "Ya" (LED nyala = port OK),
     * engine lama salah menambahkan gejala port rusak karena "ya" ada di
     * positive words. Fix: hanya gunakan expected_keyword.
     */
    public function processAnswer(int $questionId, string $answer): array
    {
        $question = CategoryQuestion::with('symptom')->find($questionId);

        if (!$question) {
            return ['status' => 'error', 'message' => 'Pertanyaan tidak ditemukan'];
        }

        // Tandai pertanyaan sudah dijawab
        $this->askedQuestions[] = $questionId;

        $answerLower = strtolower(trim($answer));

        // Skip "tidak tahu" — tidak ada evidence ke arah manapun
        if (in_array($answerLower, ['tidak tahu', 'skip', 'lewat'])) {
            return [
                'status' => 'skipped',
                'total_facts' => $this->facts->count(),
            ];
        }

        // Cocokkan jawaban dengan expected keywords
        $expectedKeywords = array_map(
            fn($k) => strtolower(trim($k)),
            explode(',', $question->expected_keyword ?? '')
        );

        $isMatch = $this->answerMatchesQuestionExpectation($question, $answerLower, $expectedKeywords);

        if ($isMatch) {
            $this->recordQuestionRoute($question, true);
            $this->denySymptoms($this->normalizedIds($question->positive_excludes_symptom_ids ?? []));
        } else {
            $this->recordQuestionRoute($question, false);
        }

        if ($isMatch && $question->symptom) {
            // ✅ POSITIVE EVIDENCE: Jawaban cocok → gejala ADA → tambah ke facts
            $symptom = $question->symptom;
            if (!$this->facts->contains('id', $symptom->id)) {
                $this->facts->push([
                    'id' => $symptom->id,
                    'code' => $symptom->code,
                    'name' => $symptom->name,
                    'category' => $symptom->category,
                    'weight' => $symptom->weight,
                ]);
            }

            return [
                'status' => 'processed',
                'is_positive' => true,
                'symptom_added' => $symptom->name,
                'total_facts' => $this->facts->count(),
            ];
        }

        if (!$isMatch) {
            // ❌ NEGATIVE EVIDENCE: Jawaban tidak cocok → gejala TIDAK ADA
            $deniedSymptomIds = [];
            if ($question->negative_symptom_id) {
                $deniedSymptomIds[] = (int) $question->negative_symptom_id;
            } elseif ($question->symptom) {
                $deniedSymptomIds[] = (int) $question->symptom->id;
            }

            $deniedSymptomIds = array_merge(
                $deniedSymptomIds,
                $this->normalizedIds($question->negative_excludes_symptom_ids ?? [])
            );

            // Cari semua penyakit yang membutuhkan gejala ini → penalti
            $relatedDiseaseIds = $this->denySymptoms($deniedSymptomIds);
            $deniedSymptom = $this->allSymptoms->firstWhere('id', $deniedSymptomIds[0] ?? null);

            return [
                'status' => 'processed',
                'is_positive' => false,
                'symptom_denied' => $deniedSymptom?->name,
                'diseases_penalized' => count($relatedDiseaseIds),
                'total_facts' => $this->facts->count(),
            ];
        }

        return [
            'status' => 'processed',
            'is_positive' => false,
            'total_facts' => $this->facts->count(),
        ];
    }

    // ================================================================
    // KESIAPAN DIAGNOSIS
    // ================================================================

    /**
     * Cek apakah sudah cukup data untuk diagnosis
     *
     * Kondisi ready:
     * - Sudah menjawab minimal 2 pertanyaan
     * - DAN (punya minimal 2 gejala ATAU tidak ada pertanyaan lagi)
     */
    public function isReadyForDiagnosis(): bool
    {
        $answeredCount = count($this->askedQuestions);
        $noMoreQuestions = $this->getNextQuestion() === null;

        // Jika tidak ada lagi pertanyaan yang relevan, ya sudah kita diagnosis
        if ($noMoreQuestions) {
            return true;
        }

        // Jangan gegabah sebelum menanyakan minimal 2 soal
        if ($answeredCount < 2) {
            return false;
        }

        // Lakukan "intipan" (peek) hasil inferensi sementara (tanpa mengubah state)
        if ($this->facts->count() >= 1) {
            $peekResult = $this->runInference();

            // ADAPTIVE THRESHOLDING:
            // Jika CF tertinggi sudah sangat meyakinkan (misal >= 85%),
            // kita bisa berhenti lebih cepat secara otomatis!
            if (isset($peekResult['diagnoses']) && count($peekResult['diagnoses']) > 0) {
                $topDiagnosis = $peekResult['diagnoses'][0];
                if ($topDiagnosis['confidence'] >= 85) {
                    return true; // Berhenti awal (Early Stopping) karena sistem sudah cukup yakin
                }
            }
        }

        // Jika CF masih rendah (kurang dari 85%), sistem akan MEMAKSA bertanya terus
        // sampai batas maksimal dinamis dari frontend / Livewire.
        return false;
    }

    // ================================================================
    // INFERENSI FORWARD CHAINING
    // ================================================================

    /**
     * Jalankan Forward Chaining dan hasilkan diagnosis
     *
     * Proses:
     * 1. Ambil semua symptom IDs dari facts
     * 2. Jalankan Rule::forwardChain() dengan filter device_type
     * 3. Terapkan penalti negative evidence
     * 4. Format dan return hasil diagnosis (top 3)
     */
    public function runInference(): array
    {
        if ($this->facts->isEmpty()) {
            return [
                'status' => 'insufficient_data',
                'message' => 'Tidak ada gejala yang terdeteksi.',
                'diagnoses' => [],
            ];
        }

        $symptomIds = $this->facts->pluck('id')->toArray();

        // Jalankan Forward Chaining dengan filter device_type
        $results = Rule::forwardChain($symptomIds, $this->deviceType);
        $rawResults = $results;

        if (empty($results)) {
            return $this->getFallbackDiagnosis();
        }

        // Terapkan penalti negative evidence
        $results = $this->applyNegativeEvidence($results);

        // Re-sort setelah penalti
        usort($results, fn($a, $b) => $b['cf_combined'] <=> $a['cf_combined']);

        // Filter hasil dengan CF terlalu rendah setelah penalti
        $results = array_values(array_filter($results, fn($r) => $r['cf_combined'] >= 0.1));

        if (empty($results)) {
            if (!empty($this->negativeSymptomIds)) {
                return [
                    'status' => 'no_match',
                    'message' => 'Diagnosis yang cocok sudah ditolak oleh jawaban pelanggan. Diperlukan pemeriksaan lebih lanjut oleh teknisi.',
                    'detected_symptoms' => $this->facts->pluck('name')->toArray(),
                    'symptom_codes' => $this->facts->pluck('code')->toArray(),
                    'category' => $this->currentCategory,
                    'diagnoses' => [],
                    'total_rules_matched' => 0,
                ];
            }

            return $this->getFallbackDiagnosis($rawResults);
        }

        // Format hasil diagnosis
        $diagnoses = [];
        foreach ($results as $result) {
            $disease = $result['disease'];

            $matchedSymptomNames = $this->facts
                ->whereIn('id', $result['matched_symptoms'])
                ->pluck('name')
                ->toArray();

            $diagnoses[] = [
                'code' => $disease->code,
                'name' => $disease->name,
                'description' => $disease->description,
                'category' => $disease->category,
                'solution' => $disease->solution,
                'actions' => $disease->actions ?? [],
                'level' => $disease->level,
                'level_color' => $disease->level_color ?? null,
                'cost_range' => $disease->cost_range,
                'min_cost' => $disease->min_cost ?? null,
                'max_cost' => $disease->max_cost ?? null,
                'confidence' => round($result['cf_combined'] * 100),
                'match_percentage' => $result['match_percentage'],
                'matched_symptoms' => $matchedSymptomNames,
                'penalized' => $result['penalized'] ?? false,
            ];
        }

        return [
            'status' => 'success',
            'detected_symptoms' => $this->facts->pluck('name')->toArray(),
            'symptom_codes' => $this->facts->pluck('code')->toArray(),
            'category' => $this->currentCategory,
            'diagnoses' => array_slice($diagnoses, 0, 3),
            'total_rules_matched' => count($results),
        ];
    }

    /**
     * Terapkan penalti negative evidence pada hasil diagnosis
     *
     * Setiap penyakit yang ada di negative evidence mendapat penalti:
     * - 1 gejala yang ditolak: CF × 0.3 (penalti 70%)
     * - 2+ gejala yang ditolak: CF × 0.3^n (makin banyak ditolak, makin kecil)
     */
    private function applyNegativeEvidence(array $results): array
    {
        if (empty($this->negativeEvidence) && empty($this->negativeSymptomIds)) {
            return $results;
        }

        $deniedSymptomIds = array_values(array_unique(array_map('intval', $this->negativeSymptomIds)));

        if (!empty($deniedSymptomIds)) {
            $results = array_values(array_filter($results, function ($result) use ($deniedSymptomIds) {
                $requiredSymptomIds = array_map('intval', $result['required_symptoms'] ?? []);

                return empty(array_intersect($requiredSymptomIds, $deniedSymptomIds));
            }));
        }

        if (empty($results)) {
            return [];
        }

        // Hitung berapa kali setiap disease muncul di negative evidence
        $penaltyCounts = array_count_values($this->negativeEvidence);

        foreach ($results as $key => $result) {
            $diseaseId = $result['disease']->id;

            if (isset($penaltyCounts[$diseaseId])) {
                $count = $penaltyCounts[$diseaseId];
                // Penalti disesuaikan agar tidak terlalu ekstrem (sebelumnya pow(0.3, count) -> 70% drop per gejala)
                // Sekarang menggunakan pow(0.8, count) -> 20% drop per gejala, konsisten dengan Backward Chaining.
                $penalty = pow(0.8, $count);
                $results[$key]['cf_combined'] *= $penalty;
                $results[$key]['penalized'] = true;
            }
        }

        return $results;
    }

    /**
     * Fallback diagnosis jika tidak ada rule yang cocok
     */
    private function getFallbackDiagnosis(array $candidateResults = []): array
    {
        $deniedSymptomIds = $this->normalizedIds($this->negativeSymptomIds);

        if (!empty($candidateResults)) {
            if (!empty($deniedSymptomIds)) {
                $candidateResults = array_values(array_filter($candidateResults, function ($result) use ($deniedSymptomIds) {
                    $requiredSymptomIds = array_map('intval', $result['required_symptoms'] ?? []);

                    return empty(array_intersect($requiredSymptomIds, $deniedSymptomIds));
                }));
            }

            usort($candidateResults, fn($a, $b) => $b['cf_combined'] <=> $a['cf_combined']);

            $diagnoses = [];
            foreach (array_slice($candidateResults, 0, 3) as $result) {
                $disease = $result['disease'] ?? null;
                if (!$disease) {
                    continue;
                }

                $matchedSymptomNames = $this->facts
                    ->whereIn('id', $result['matched_symptoms'] ?? [])
                    ->pluck('name')
                    ->toArray();

                $diagnoses[] = [
                    'code' => $disease->code,
                    'name' => $disease->name,
                    'description' => $disease->description,
                    'category' => $disease->category,
                    'solution' => $disease->solution,
                    'actions' => $disease->actions ?? [],
                    'level' => $disease->level,
                    'level_color' => $disease->level_color ?? null,
                    'cost_range' => $disease->cost_range,
                    'min_cost' => $disease->min_cost ?? null,
                    'max_cost' => $disease->max_cost ?? null,
                    'confidence' => max(15, min(49, round(($result['cf_combined'] ?? 0) * 100))),
                    'match_percentage' => $result['match_percentage'] ?? 0,
                    'matched_symptoms' => $matchedSymptomNames,
                    'penalized' => true,
                    'low_confidence_fallback' => true,
                ];
            }

            if (!empty($diagnoses)) {
                return [
                    'status' => 'partial',
                    'message' => 'Diagnosis spesifik belum cukup kuat. Sistem menampilkan kandidat terdekat berdasarkan gejala yang cocok.',
                    'detected_symptoms' => $this->facts->pluck('name')->toArray(),
                    'symptom_codes' => $this->facts->pluck('code')->toArray(),
                    'category' => $this->currentCategory,
                    'diagnoses' => $diagnoses,
                    'total_rules_matched' => count($candidateResults),
                ];
            }
        }

        $categories = $this->facts->pluck('category')->unique();

        $diseases = Disease::where('device_type', $this->deviceType)
            ->whereIn('category', $categories)
            ->when(!empty($deniedSymptomIds), fn ($query) => $query->whereDoesntHave('symptoms', fn ($symptoms) => $symptoms->whereIn('symptoms.id', $deniedSymptomIds)))
            ->get();

        if ($diseases->isEmpty()) {
            return [
                'status' => 'no_match',
                'message' => 'Tidak dapat menentukan diagnosis spesifik. Diperlukan pemeriksaan lebih lanjut oleh teknisi.',
                'detected_symptoms' => $this->facts->pluck('name')->toArray(),
                'diagnoses' => [],
            ];
        }

        $diagnoses = $diseases->take(2)->map(fn($d) => [
            'code' => $d->code,
            'name' => $d->name,
            'description' => $d->description,
            'category' => $d->category,
            'solution' => $d->solution,
            'actions' => $d->actions ?? [],
            'level' => $d->level,
            'cost_range' => $d->cost_range,
            'confidence' => 50,
            'matched_symptoms' => $this->facts->pluck('name')->toArray(),
            'low_confidence_fallback' => true,
        ])->toArray();

        return [
            'status' => 'partial',
            'message' => 'Diagnosis berdasarkan kategori masalah. Disarankan pemeriksaan lebih lanjut.',
            'detected_symptoms' => $this->facts->pluck('name')->toArray(),
            'category' => $this->currentCategory,
            'diagnoses' => $diagnoses,
        ];
    }

    // ================================================================
    // UTILITY METHODS
    // ================================================================

    /**
     * Get current facts
     */
    public function getFacts(): Collection
    {
        return $this->facts;
    }

    /**
     * Get symptom names dari facts
     */
    public function getSymptomNames(): array
    {
        return $this->facts->pluck('name')->toArray();
    }

    /**
     * Get current category
     */
    public function getCurrentCategory(): ?string
    {
        return $this->currentCategory;
    }

    /**
     * Set category
     */
    public function setCategory(string $category): void
    {
        $this->currentCategory = $category;
    }

    /**
     * Add symptom by code
     */
    public function addSymptomByCode(string $code): bool
    {
        $symptom = $this->allSymptoms->firstWhere('code', $code);

        if (!$symptom || $this->facts->contains('id', $symptom->id)) {
            return false;
        }

        $this->facts->push([
            'id' => $symptom->id,
            'code' => $symptom->code,
            'name' => $symptom->name,
            'category' => $symptom->category,
            'weight' => $symptom->weight,
        ]);

        if (!$this->currentCategory) {
            $this->currentCategory = $symptom->category;
        }

        return true;
    }

    private function contextKeywords(): array
    {
        $text = implode(' ', array_filter([
            $this->complaintContext['label'] ?? null,
            $this->complaintContext['desc'] ?? null,
            $this->complaintContext['category_label'] ?? null,
            $this->complaintContext['category_key'] ?? null,
            $this->complaintContext['problem_key'] ?? null,
        ]));

        return $this->tokenizeText($text);
    }

    private function tokenizeText(?string $text): array
    {
        $text = strtolower((string) $text);
        $parts = preg_split('/[^a-z0-9]+/i', $text) ?: [];

        return collect($parts)
            ->map(fn ($part) => trim($part))
            ->filter(fn ($part) => strlen($part) >= 3)
            ->unique()
            ->values()
            ->all();
    }

    private function textContainsTerm(string $text, string $term): bool
    {
        $term = trim(strtolower($term));

        return $term !== '' && str_contains($text, $term);
    }

    private function answerMatchesQuestionExpectation(CategoryQuestion $question, string $answerLower, array $expectedKeywords): bool
    {
        $expectedAnswer = strtolower(trim((string) ($question->expected_answer ?? '')));

        if ($expectedAnswer !== '') {
            return match ($expectedAnswer) {
                'ya', 'yes', 'positive' => $this->isPositiveAnswer($answerLower),
                'tidak', 'no', 'negative' => $this->isNegativeAnswer($answerLower),
                default => $this->answerMatchesExpectedKeywords($answerLower, $expectedKeywords),
            };
        }

        return $this->answerMatchesExpectedKeywords($answerLower, $expectedKeywords);
    }

    private function answerMatchesExpectedKeywords(string $answerLower, array $expectedKeywords): bool
    {
        $answerLower = trim($answerLower);
        if ($answerLower === '') {
            return false;
        }

        foreach ($expectedKeywords as $keyword) {
            $keyword = strtolower(trim((string) $keyword));
            if ($keyword === '') {
                continue;
            }

            if (str_contains($answerLower, $keyword)) {
                return true;
            }

            $keywordTerms = $this->tokenizeAnswer($keyword);

            if ($this->isNegativeAnswer($answerLower) && !empty(array_intersect($keywordTerms, $this->negativeAnswerTokens()))) {
                return true;
            }

            if ($this->isPositiveAnswer($answerLower) && !empty(array_intersect($keywordTerms, $this->positiveAnswerTokens()))) {
                return true;
            }
        }

        return false;
    }

    private function tokenizeAnswer(string $text): array
    {
        $parts = preg_split('/[^a-z0-9]+/i', strtolower($text)) ?: [];

        return collect($parts)
            ->map(fn ($part) => trim($part))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function isPositiveAnswer(string $answer): bool
    {
        return in_array(strtolower(trim($answer)), $this->positiveAnswerTokens(), true);
    }

    private function isNegativeAnswer(string $answer): bool
    {
        return in_array(strtolower(trim($answer)), $this->negativeAnswerTokens(), true);
    }

    private function positiveAnswerTokens(): array
    {
        return ['ya', 'iya', 'y', 'yes', 'ada', 'benar'];
    }

    private function negativeAnswerTokens(): array
    {
        return ['tidak', 'tdk', 'nggak', 'ngga', 'gak', 'ga', 'no', 'belum'];
    }

    private function routeKeywords(): array
    {
        return array_keys(array_filter($this->routeEvidence, fn ($weight) => (int) $weight > 0));
    }

    private function questionRouteTerms(CategoryQuestion $question): array
    {
        $terms = array_merge(
            $this->normalizeRouteTokens($question->branch_tags ?? []),
            $this->normalizeRouteTokens($question->positive_route ?? null),
            $this->normalizeRouteTokens($question->negative_route ?? null),
            $this->inferRouteTerms($question, true),
            $this->inferRouteTerms($question, false)
        );

        return array_values(array_unique($terms));
    }

    private function recordQuestionRoute(CategoryQuestion $question, bool $isPositive): void
    {
        $route = $isPositive ? $question->positive_route : $question->negative_route;
        $terms = $this->normalizeRouteTokens($route);

        if ($isPositive) {
            $terms = array_merge($terms, $this->normalizeRouteTokens($question->branch_tags ?? []));
        }

        if (empty($terms)) {
            $terms = $this->inferRouteTerms($question, $isPositive);
        }

        foreach (array_unique($terms) as $term) {
            $this->routeEvidence[$term] = ((int) ($this->routeEvidence[$term] ?? 0)) + 1;
        }
    }

    private function inferRouteTerms(CategoryQuestion $question, bool $isPositive): array
    {
        $text = strtolower(trim($question->question . ' ' . ($question->symptom?->name ?? '')));
        $terms = [];

        if (str_contains($text, 'monitor eksternal') || str_contains($text, 'hdmi') || str_contains($text, 'vga')) {
            $terms = $isPositive ? ['internal_display', 'panel_lcd'] : ['gpu_output', 'mainboard_display'];
        }

        if (str_contains($text, 'retak') || str_contains($text, 'pecah') || str_contains($text, 'benturan')) {
            $terms = array_merge($terms, $isPositive ? ['physical_damage'] : ['physical_damage_rejected']);
        }

        if (str_contains($text, 'senter') || str_contains($text, 'lampu') || str_contains($text, 'samar')) {
            $terms = array_merge($terms, $isPositive ? ['backlight', 'panel_lcd'] : ['display_signal']);
        }

        if (str_contains($text, 'buka tutup') || str_contains($text, 'kedip') || str_contains($text, 'engsel') || str_contains($text, 'flexible') || str_contains($text, 'fleksibel')) {
            $terms = array_merge($terms, $isPositive ? ['flexible_lcd'] : ['flexible_rejected']);
        }

        return array_values(array_unique($this->normalizeRouteTokens($terms)));
    }

    private function normalizeRouteTokens(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = json_last_error() === JSON_ERROR_NONE && is_array($decoded)
                ? $decoded
                : preg_split('/[,|]+/', $value);
        }

        if (!is_array($value)) {
            $value = [$value];
        }

        $tokens = [];
        foreach ($value as $item) {
            if (!is_scalar($item)) {
                continue;
            }

            $item = strtolower(trim((string) $item));
            if ($item === '') {
                continue;
            }

            $tokens[] = $item;
            $tokens = array_merge($tokens, $this->tokenizeText($item));
        }

        return array_values(array_unique($tokens));
    }

    private function normalizedIds(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_numeric($value)) {
            return [(int) $value];
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = json_last_error() === JSON_ERROR_NONE && is_array($decoded)
                ? $decoded
                : explode(',', $value);
        }

        if (!is_array($value)) {
            return [];
        }

        return collect($value)
            ->flatten()
            ->map(fn ($id) => is_numeric($id) ? (int) $id : null)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    private function denySymptoms(array $symptomIds): array
    {
        $symptomIds = $this->normalizedIds($symptomIds);
        if (empty($symptomIds)) {
            return [];
        }

        $this->negativeSymptomIds = array_values(array_unique(array_merge(
            $this->normalizedIds($this->negativeSymptomIds),
            $symptomIds
        )));

        $relatedDiseaseIds = Rule::whereIn('symptom_id', $symptomIds)
            ->pluck('disease_id')
            ->toArray();

        $this->negativeEvidence = array_merge($this->negativeEvidence, $relatedDiseaseIds);

        return $relatedDiseaseIds;
    }

    // ================================================================
    // STATIC METHODS
    // ================================================================

    /**
     * Get available categories untuk device type
     */
    public static function getCategories(string $deviceType = 'laptop'): array
    {
        return Symptom::where('device_type', $deviceType)
            ->distinct()->pluck('category')->filter()->toArray();
    }

    /**
     * Get symptoms by category
     */
    public static function getSymptomsByCategory(string $category, string $deviceType = 'laptop'): Collection
    {
        return Symptom::where('device_type', $deviceType)
            ->where('category', $category)->get();
    }

    /**
     * Get available device types
     */
    public static function getDeviceTypes(): array
    {
        return [
            'laptop' => 'Laptop',
            'pc' => 'PC Desktop',
            'aio' => 'All-in-One (AIO)',
            'printer' => 'Printer',
        ];
    }
}
