<?php

namespace App\Livewire\ExpertSystem;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Disease;
use App\Models\Rule;
use App\Models\Symptom;
use App\Models\CategoryQuestion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

#[Layout('layouts.app')]
class DiseaseRuleManager extends Component
{
    public $disease;
    public $relatedSymptoms;
    public $categoryQuestions;

    public $showModal = false;

    // Field form penambahan Gejala -> Rule
    public $name; // Nama / Pertanyaan Utama (Forward Chaining context)
    public $follow_up_question; // Dipakai untuk verifikasi lanjutan bila diperlukan
    public $cf_value = 0.8; // Kepastian / Certainty Factor Value
    public $keywords;
    public $problem_label;
    public $problem_description;
    public $question_text;
    public $expected_keyword = 'ya,iya,ada,benar';
    public $sync_problem_entry = false;
    public $sync_category_question = true;

    // Pilih gejala yang sudah ada
    public $isExistingSymptom = false;
    public $existingSymptomId;
    public $symptomSearch = '';
    public $allSymptoms = [];

    // Form pertanyaan diagnosis yang tampil ke pelanggan
    public $diagnosis_question;
    public $diagnosis_question_symptom_id;
    public $diagnosis_expected_keyword = 'ya,iya,ada,benar';
    public $diagnosis_expected_answer = '';
    public $diagnosis_question_order;
    public $diagnosis_question_weight = 60;
    public $diagnosis_positive_route = '';
    public $diagnosis_negative_route = '';
    public $diagnosis_negative_symptom_id;
    public $diagnosis_branch_tags = '';

    protected $rules = [
        'name' => 'required_if:isExistingSymptom,false|string|max:255',
        'follow_up_question' => 'nullable|string|max:255',
        'existingSymptomId' => 'required_if:isExistingSymptom,true',
        'cf_value' => 'required|numeric|min:0.1|max:1.0',
        'keywords' => 'nullable|string|max:500',
        'problem_label' => 'nullable|string|max:255',
        'problem_description' => 'nullable|string|max:255',
        'question_text' => 'nullable|string|max:255',
        'expected_keyword' => 'nullable|string|max:255',
        'sync_problem_entry' => 'boolean',
        'sync_category_question' => 'boolean',
    ];

    public function mount($disease_id)
    {
        $this->disease = Disease::with('deviceType')->findOrFail($disease_id);
        $this->loadData();
    }

    public function loadData()
    {
        // Get symptoms linked to this disease
        $this->disease->load(['component', 'deviceType', 'symptoms']);
        $this->relatedSymptoms = $this->disease->symptoms()->orderBy('rules.id', 'desc')->get();
        $relatedSymptomIds = $this->relatedSymptoms->pluck('id')->all();

        $this->categoryQuestions = CategoryQuestion::with(['symptom', 'negativeSymptom'])
            ->where('device_type', $this->engineDeviceType())
            ->where('category', $this->engineCategory())
            ->when(!empty($relatedSymptomIds), fn ($query) => $query->whereIn('leads_to_symptom_id', $relatedSymptomIds))
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        // Load all symptoms for this device type to allow attaching existing ones without moving them permanently.
        $this->allSymptoms = Symptom::where('device_type_id', $this->disease->device_type_id)
            ->orderBy('name')
            ->get();
    }

    public function openModal()
    {
        $this->resetInput();
        $this->showModal = true;
    }

    public function save()
    {
        $this->sync_problem_entry = false;
        $this->sync_category_question = false;

        $this->validate();

        try {
            $wasRecentlyCreated = false;

            DB::transaction(function () use (&$wasRecentlyCreated) {
                $symptom = null;

                if ($this->isExistingSymptom) {
                    $symptom = Symptom::findOrFail($this->existingSymptomId);
                } else {
                    $component = $this->disease->component;
                    $deviceTypeSlug = $this->disease->deviceType?->slug ?: $this->disease->device_type ?: 'custom';
                    $category = $component?->engine_category ?: $this->disease->category ?: $component?->slug ?: 'General';

                    $symptom = Symptom::create([
                        'device_type_id' => $this->disease->device_type_id,
                        'device_component_id' => $this->disease->device_component_id,
                        'device_type' => $deviceTypeSlug,
                        'category' => $category,
                        'code' => $this->generateSymptomCode($deviceTypeSlug),
                        'name' => $this->name,
                        'follow_up_question' => $this->follow_up_question ?: null,
                        'keywords' => $this->parseKeywords($this->keywords, $this->name),
                        'weight' => 1.0,
                    ]);
                }

                $rule = Rule::firstOrNew([
                    'disease_id' => $this->disease->id,
                    'symptom_id' => $symptom->id,
                ]);

                if (!$rule->exists) {
                    $rule->priority = ((int) Rule::where('disease_id', $this->disease->id)->max('priority')) + 1;
                }

                $rule->cf_value = $this->cf_value;
                $rule->save();
                $wasRecentlyCreated = $rule->wasRecentlyCreated;

                $this->sync_problem_entry = false;
            });

            if ($wasRecentlyCreated) {
                session()->flash('message', 'Gejala berhasil ditambahkan ke kerusakan ini. Lanjutkan dengan membuat pertanyaan diagnosis jika diperlukan.');
            } else {
                session()->flash('message', 'Gejala sudah terhubung. Nilai keyakinan berhasil diperbarui.');
            }

            $this->closeModal();
            $this->loadData();
        } catch (\Throwable $exception) {
            Log::error('Gagal menyimpan aturan gejala.', [
                'disease_id' => $this->disease->id ?? null,
                'existing_symptom_id' => $this->existingSymptomId,
                'is_existing_symptom' => $this->isExistingSymptom,
                'message' => $exception->getMessage(),
            ]);

            session()->flash('error', 'Gejala gagal disimpan. Periksa kembali nama gejala atau pilihan gejala lama, lalu coba lagi.');
        }
    }

    public function updatedIsExistingSymptom($value): void
    {
        $this->isExistingSymptom = filter_var($value, FILTER_VALIDATE_BOOLEAN);
        $this->existingSymptomId = null;
        $this->symptomSearch = '';
    }

    public function detachSymptom($symptomId)
    {
        $this->disease->symptoms()->detach($symptomId);
        session()->flash('message', 'Gejala berhasil dilepas dari penyakit ini.');
        $this->loadData();
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetInput();
    }

    public function saveDiagnosisQuestion()
    {
        $this->validate([
            'diagnosis_question' => 'required|string|max:500',
            'diagnosis_question_symptom_id' => 'required|exists:symptoms,id',
            'diagnosis_expected_keyword' => 'nullable|string|max:255',
            'diagnosis_expected_answer' => 'nullable|in:ya,tidak',
            'diagnosis_question_order' => 'nullable|integer|min:1|max:999',
            'diagnosis_question_weight' => 'nullable|integer|min:1|max:100',
            'diagnosis_positive_route' => 'nullable|string|max:255',
            'diagnosis_negative_route' => 'nullable|string|max:255',
            'diagnosis_negative_symptom_id' => 'nullable|exists:symptoms,id',
            'diagnosis_branch_tags' => 'nullable|string|max:255',
        ]);

        $symptom = Symptom::findOrFail($this->diagnosis_question_symptom_id);
        $questionText = trim($this->diagnosis_question);
        $existingQuestion = CategoryQuestion::where('device_type', $this->engineDeviceType())
            ->where('category', $this->engineCategory())
            ->where('question', $questionText)
            ->first();

        if (!Rule::where('disease_id', $this->disease->id)->where('symptom_id', $symptom->id)->exists()) {
            session()->flash('error', 'Pilih gejala yang sudah terhubung dengan kerusakan ini.');
            return;
        }

        $order = $this->diagnosis_question_order ?: ($this->categoryQuestions->count() + 1);
        $weight = max(1, min(100, (int) ($this->diagnosis_question_weight ?: 60)));

        CategoryQuestion::updateOrCreate(
            [
                'device_type' => $this->engineDeviceType(),
                'category' => $this->engineCategory(),
                'question' => $questionText,
            ],
            [
                'expected_keyword' => trim($this->diagnosis_expected_keyword ?: 'ya,iya,ada,benar'),
                'expected_answer' => $this->diagnosis_expected_answer ?: null,
                'leads_to_symptom_id' => $symptom->id,
                'order' => $order,
                'question_type' => 'yesno',
                'options' => null,
                'question_weight' => $weight,
                'positive_route' => $this->nullableString($this->diagnosis_positive_route),
                'negative_route' => $this->nullableString($this->diagnosis_negative_route),
                'negative_symptom_id' => $this->diagnosis_negative_symptom_id ?: $symptom->id,
                'positive_excludes_symptom_ids' => null,
                'negative_excludes_symptom_ids' => null,
                'branch_tags' => $this->parseTags($this->diagnosis_branch_tags),
                'device_type_id' => $symptom->device_type_id ?: $this->disease->device_type_id,
                'device_component_id' => $symptom->device_component_id ?: $this->disease->device_component_id,
            ]
        );

        $this->resetDiagnosisQuestionInput();
        $this->loadData();
        session()->flash('message', 'Pertanyaan diagnosis berhasil disimpan.');
    }

    public function deleteDiagnosisQuestion($questionId)
    {
        $question = CategoryQuestion::where('id', $questionId)
            ->where('device_type', $this->engineDeviceType())
            ->where('category', $this->engineCategory())
            ->first();

        if (!$question) {
            return;
        }

        $question->delete();
        $this->loadData();
        session()->flash('message', 'Pertanyaan diagnosis berhasil dihapus.');
    }

    private function resetInput()
    {
        $this->isExistingSymptom = false;
        $this->existingSymptomId = null;
        $this->symptomSearch = '';
        $this->name = '';
        $this->follow_up_question = '';
        $this->cf_value = 0.8;
        $this->keywords = '';
        $this->problem_label = '';
        $this->problem_description = '';
        $this->question_text = '';
        $this->expected_keyword = 'ya,iya,ada,benar';
        $this->sync_problem_entry = false;
        $this->sync_category_question = false;
        $this->resetDiagnosisQuestionInput();
    }

    private function resetDiagnosisQuestionInput(): void
    {
        $this->diagnosis_question = '';
        $this->diagnosis_question_symptom_id = null;
        $this->diagnosis_expected_keyword = 'ya,iya,ada,benar';
        $this->diagnosis_expected_answer = '';
        $this->diagnosis_question_order = null;
        $this->diagnosis_question_weight = 60;
        $this->diagnosis_positive_route = '';
        $this->diagnosis_negative_route = '';
        $this->diagnosis_negative_symptom_id = null;
        $this->diagnosis_branch_tags = '';
    }

    private function generateSymptomCode(string $deviceTypeSlug): string
    {
        $prefix = match ($deviceTypeSlug) {
            'pc' => 'PCG',
            'aio' => 'AIOG',
            'printer' => 'PRG',
            default => 'G',
        };

        $lastCode = Symptom::where('device_type', $deviceTypeSlug)
            ->where('code', 'like', $prefix . '%')
            ->pluck('code')
            ->map(fn ($code) => (int) preg_replace('/\D/', '', $code))
            ->max();

        do {
            $lastCode = ((int) $lastCode) + 1;
            $code = $prefix . str_pad($lastCode, 3, '0', STR_PAD_LEFT);
        } while (Symptom::where('device_type', $deviceTypeSlug)->where('code', $code)->exists());

        return $code;
    }

    private function parseKeywords(?string $keywords, string $fallback): array
    {
        $rawKeywords = collect(explode(',', $keywords ?: $fallback))
            ->map(fn ($keyword) => trim(Str::lower($keyword)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $rawKeywords ?: [Str::lower($fallback)];
    }

    private function parseTags(?string $value): ?array
    {
        $tags = collect(explode(',', (string) $value))
            ->map(fn ($tag) => trim(Str::lower($tag)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $tags ?: null;
    }

    private function nullableString(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function syncCategoryQuestion(Symptom $symptom): void
    {
        $question = trim($this->question_text ?: $symptom->follow_up_question ?: "Apakah perangkat mengalami {$symptom->name}?");
        $expectedKeyword = trim($this->expected_keyword ?: 'ya,iya,ada,benar');
        $category = $symptom->category ?: $this->disease->category ?: $this->disease->component?->slug ?: 'General';
        $deviceType = $symptom->device_type ?: $this->disease->device_type ?: $this->disease->deviceType?->slug ?: 'custom';
        $nextOrder = (int) CategoryQuestion::where('device_type', $deviceType)
            ->where('category', $category)
            ->max('order') + 1;

        $categoryQuestion = CategoryQuestion::firstOrNew([
            'device_type' => $deviceType,
            'category' => $category,
            'question' => $question,
        ]);

        if (!$categoryQuestion->exists) {
            $categoryQuestion->order = $nextOrder;
        }

        $categoryQuestion->fill([
            'expected_keyword' => $expectedKeyword,
            'expected_answer' => null,
            'leads_to_symptom_id' => $symptom->id,
            'question_type' => 'yesno',
            'options' => null,
            'question_weight' => 60,
            'positive_route' => null,
            'negative_route' => null,
            'negative_symptom_id' => $symptom->id,
            'positive_excludes_symptom_ids' => null,
            'negative_excludes_symptom_ids' => null,
            'branch_tags' => null,
            'device_type_id' => $symptom->device_type_id,
            'device_component_id' => $symptom->device_component_id,
        ])->save();
    }

    private function engineCategory(): string
    {
        return $this->disease->component?->engine_category
            ?: $this->disease->category
            ?: $this->disease->component?->slug
            ?: 'General';
    }

    private function engineDeviceType(): string
    {
        return $this->disease->deviceType?->slug
            ?: $this->disease->device_type
            ?: 'custom';
    }

    private function syncProblemEntry(Symptom $symptom): void
    {
        $component = $this->disease->component;
        if (!$component) {
            return;
        }

        $problems = is_array($component->problems_data) ? $component->problems_data : [];
        $keyBase = Str::slug($this->problem_label ?: $symptom->name, '_') ?: 'gejala_' . $symptom->id;
        $key = $keyBase;
        $counter = 2;

        while (isset($problems[$key]) && !in_array($symptom->code, $this->problemSymptoms($problems[$key]), true)) {
            $key = $keyBase . '_' . $counter;
            $counter++;
        }

        $existingSymptoms = $this->problemSymptoms($problems[$key] ?? []);

        $problems[$key] = [
            'label' => $this->problem_label ?: $symptom->name,
            'desc' => $this->problem_description ?: ($symptom->follow_up_question ?: $symptom->name),
            'symptoms' => array_values(array_unique(array_merge($existingSymptoms, [$symptom->code]))),
        ];

        if ($symptom->category !== $component->engine_category) {
            $problems[$key]['engine_category'] = $symptom->category;
        }

        $component->update([
            'engine_category' => $component->engine_category ?: $symptom->category,
            'problems_data' => $problems,
        ]);
    }

    private function normalizeProblemSymptoms(mixed $symptoms): array
    {
        if (is_array($symptoms)) {
            return collect($symptoms)
                ->flatten()
                ->map(fn ($code) => is_scalar($code) ? trim((string) $code) : null)
                ->filter()
                ->values()
                ->all();
        }

        if (is_string($symptoms)) {
            return collect(explode(',', $symptoms))
                ->map(fn ($code) => trim($code))
                ->filter()
                ->values()
                ->all();
        }

        return [];
    }

    private function problemSymptoms(mixed $problem): array
    {
        return is_array($problem)
            ? $this->normalizeProblemSymptoms($problem['symptoms'] ?? [])
            : [];
    }

    public function render()
    {
        $filteredSymptoms = collect($this->allSymptoms)
            ->when(trim($this->symptomSearch) !== '', function ($symptoms) {
                $search = Str::lower(trim($this->symptomSearch));

                return $symptoms->filter(function ($symptom) use ($search) {
                    return str_contains(Str::lower((string) data_get($symptom, 'name', '')), $search)
                        || str_contains(Str::lower((string) data_get($symptom, 'code', '')), $search)
                        || str_contains(Str::lower((string) data_get($symptom, 'category', '')), $search);
                });
            })
            ->values();

        return view('livewire.expert-system.disease-rule-manager', [
            'filteredSymptoms' => $filteredSymptoms,
        ]);
    }
}
