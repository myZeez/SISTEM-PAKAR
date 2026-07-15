<?php

namespace App\Livewire\ExpertSystem;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\DeviceType;
use App\Models\DeviceComponent;
use App\Models\CategoryQuestion;
use App\Models\Rule;
use App\Models\Symptom;
use Illuminate\Support\Str;

#[Layout('layouts.app')]
class DeviceComponentManager extends Component
{
    public $deviceType;
    public $components;

    public $showModal = false;
    public $isEdit = false;

    // Form fields
    public $editId;
    public $name;
    public $icon;
    public $description;
    public $engine_category;

    public $showComplaintModal = false;
    public $complaintComponent;
    public $complaintKey;
    public $complaintLabel;
    public $complaintDescription;
    public $complaintSymptoms;
    public array $complaintSymptomCodes = [];
    public array $complaintQuestionOrders = [];
    public $complaintEngineCategory;
    public string $complaintQuestionMode = 'existing';
    public $isEditComplaint = false;
    public $newQuestionText;
    public $newQuestionSymptomId;
    public $newQuestionExpectedKeyword = 'ya,iya,ada,benar';
    public $newQuestionExpectedAnswer = '';
    public $newQuestionDiseaseId;
    public $newQuestionCf = 0.8;
    public $newQuestionWeight = 60;
    public $newQuestionPositiveRoute = '';
    public $newQuestionNegativeRoute = '';
    public $newQuestionNegativeSymptomId;
    public $newQuestionBranchTags = '';

    protected $rules = [
        'name' => 'required|string|max:255',
        'icon' => 'nullable|string|max:255',
        'description' => 'nullable|string',
        'engine_category' => 'nullable|string|max:255',
    ];

    public function mount($device_type_id)
    {
        $this->deviceType = DeviceType::findOrFail($device_type_id);
        $this->loadData();
    }

    public function loadData()
    {
        $this->components = DeviceComponent::where('device_type_id', $this->deviceType->id)
            ->withCount(['diseases', 'symptoms', 'categoryQuestions'])
            ->orderBy('order_column')->get();
    }

    public function openModal()
    {
        $this->resetInput();
        $this->isEdit = false;
        $this->showModal = true;
    }

    public function edit($id)
    {
        $this->resetInput();
        $this->isEdit = true;
        $this->editId = $id;

        $component = DeviceComponent::findOrFail($id);
        $this->name = $component->name;
        $this->icon = $component->icon;
        $this->description = $component->description;
        $this->engine_category = $component->engine_category;

        $this->showModal = true;
    }

    public function save()
    {
        $this->validate();

        $data = [
            'device_type_id' => $this->deviceType->id,
            'name' => $this->name,
            'slug' => Str::slug($this->name),
            'icon' => $this->icon,
            'description' => $this->description,
            'engine_category' => $this->engine_category ?: Str::headline(Str::slug($this->name, ' ')),
        ];

        if ($this->isEdit) {
            DeviceComponent::findOrFail($this->editId)->update($data);
            session()->flash('message', 'Komponen berhasil diperbarui.');
        } else {
            $data['order_column'] = DeviceComponent::where('device_type_id', $this->deviceType->id)->max('order_column') + 1;
            $data['problems_data'] = [];
            DeviceComponent::create($data);
            session()->flash('message', 'Komponen berhasil ditambahkan.');
        }

        $this->closeModal();
        $this->loadData();
        $this->clearDiagnosisCache();
    }

    public function delete($id)
    {
        $component = DeviceComponent::findOrFail($id);
        if ($component->diseases()->exists()) {
            session()->flash('error', 'Komponen tidak bisa dihapus karena masih memiliki kerusakan. Hapus kerusakan dulu, lalu coba lagi.');
            return;
        }

        $releasedSymptoms = $component->symptoms()->count();
        $releasedQuestions = $component->categoryQuestions()->count();

        Symptom::where('device_component_id', $component->id)->update([
            'device_component_id' => null,
        ]);

        CategoryQuestion::where('device_component_id', $component->id)->update([
            'device_component_id' => null,
        ]);

        $component->delete();
        session()->flash('message', "Komponen berhasil dihapus. {$releasedSymptoms} gejala dan {$releasedQuestions} pertanyaan dilepas dari komponen ini.");
        $this->loadData();
    }

    public function toggleStatus($id)
    {
        $component = DeviceComponent::findOrFail($id);
        $component->is_active = !$component->is_active;
        $component->save();
        $this->loadData();
        $this->clearDiagnosisCache();
    }

    public function openComplaintManager($componentId)
    {
        $this->resetComplaintInput();
        $this->complaintComponent = DeviceComponent::with([
            'symptoms' => fn ($query) => $query->orderBy('name'),
            'diseases' => fn ($query) => $query->orderBy('name'),
            'categoryQuestions.symptom',
        ])->findOrFail($componentId);
        $this->showComplaintModal = true;
    }

    public function editComplaint(string $key)
    {
        if (!$this->complaintComponent) {
            return;
        }

        $problems = $this->complaintProblems();
        if (!isset($problems[$key])) {
            return;
        }

        $problem = $problems[$key];
        $this->isEditComplaint = true;
        $this->complaintKey = $key;
        $this->complaintLabel = $problem['label'] ?? '';
        $this->complaintDescription = $problem['desc'] ?? '';
        $this->complaintSymptomCodes = $this->normalizeSymptoms($problem['symptoms'] ?? []);
        $this->complaintSymptoms = implode(', ', $this->complaintSymptomCodes);
        $this->complaintQuestionOrders = $this->normalizeQuestionOrders($problem['question_filter'] ?? []);
        $this->complaintEngineCategory = $problem['engine_category'] ?? '';
    }

    public function saveComplaintQuestion()
    {
        $this->validate([
            'newQuestionText' => 'required|string|max:500',
            'newQuestionSymptomId' => 'required|exists:symptoms,id',
            'newQuestionExpectedKeyword' => 'nullable|string|max:255',
            'newQuestionExpectedAnswer' => 'nullable|in:ya,tidak',
            'newQuestionDiseaseId' => 'nullable|exists:diseases,id',
            'newQuestionCf' => 'nullable|numeric|min:0.1|max:1',
            'newQuestionWeight' => 'nullable|integer|min:1|max:100',
            'newQuestionPositiveRoute' => 'nullable|string|max:255',
            'newQuestionNegativeRoute' => 'nullable|string|max:255',
            'newQuestionNegativeSymptomId' => 'nullable|exists:symptoms,id',
            'newQuestionBranchTags' => 'nullable|string|max:255',
        ]);

        if (!$this->complaintComponent) {
            return;
        }

        $component = DeviceComponent::with('deviceType')->findOrFail($this->complaintComponent->id);
        $symptom = Symptom::findOrFail($this->newQuestionSymptomId);
        $questionCategory = filled($this->complaintEngineCategory)
            ? trim($this->complaintEngineCategory)
            : ($component->engine_category ?: $component->slug);

        $order = ((int) CategoryQuestion::where('device_type', $this->deviceType->slug)
            ->where('category', $questionCategory)
            ->max('order')) + 1;

        $question = CategoryQuestion::updateOrCreate(
            [
                'device_type' => $this->deviceType->slug,
                'category' => $questionCategory,
                'question' => trim($this->newQuestionText),
            ],
            [
                'expected_keyword' => trim($this->newQuestionExpectedKeyword ?: 'ya,iya,ada,benar'),
                'expected_answer' => $this->newQuestionExpectedAnswer ?: null,
                'leads_to_symptom_id' => $symptom->id,
                'order' => $order,
                'question_type' => 'yesno',
                'options' => null,
                'question_weight' => max(1, min(100, (int) ($this->newQuestionWeight ?: 60))),
                'positive_route' => $this->nullableString($this->newQuestionPositiveRoute),
                'negative_route' => $this->nullableString($this->newQuestionNegativeRoute),
                'negative_symptom_id' => $this->newQuestionNegativeSymptomId ?: $symptom->id,
                'positive_excludes_symptom_ids' => null,
                'negative_excludes_symptom_ids' => null,
                'branch_tags' => $this->parseTags($this->newQuestionBranchTags),
                'device_type_id' => $component->device_type_id,
                'device_component_id' => $component->id,
            ]
        );

        if ($this->newQuestionDiseaseId) {
            $rule = Rule::firstOrNew([
                'disease_id' => $this->newQuestionDiseaseId,
                'symptom_id' => $symptom->id,
            ]);

            if (!$rule->exists) {
                $rule->priority = ((int) Rule::where('disease_id', $this->newQuestionDiseaseId)->max('priority')) + 1;
            }

            $rule->cf_value = $this->newQuestionCf ?: 0.8;
            $rule->save();
        }

        $this->complaintQuestionOrders = $this->normalizeQuestionOrders(array_merge(
            $this->complaintQuestionOrders,
            [$question->order]
        ));

        if ($this->isEditComplaint && $this->complaintKey) {
            $problems = is_array($component->problems_data) ? $component->problems_data : [];
            if (isset($problems[$this->complaintKey])) {
                $problems[$this->complaintKey]['question_filter'] = $this->complaintQuestionOrders;
                $component->update(['problems_data' => $problems]);
            }
        }

        $this->resetNewQuestionInput();
        $this->complaintComponent = $component->fresh([
            'symptoms' => fn ($query) => $query->orderBy('name'),
            'diseases' => fn ($query) => $query->orderBy('name'),
            'categoryQuestions.symptom',
        ]);
        $this->loadData();
        $this->clearDiagnosisCache();
        session()->flash('message', 'Pertanyaan baru berhasil dibuat dan langsung dipilih untuk keluhan ini. Simpan keluhan agar pilihan pertanyaan tersimpan.');
    }

    public function saveComplaint()
    {
        $this->validate([
            'complaintLabel' => 'required|string|max:255',
            'complaintDescription' => 'nullable|string|max:255',
            'complaintSymptomCodes' => 'array',
            'complaintSymptomCodes.*' => 'string|max:50',
            'complaintQuestionOrders' => 'array',
            'complaintQuestionOrders.*' => 'integer|min:1|max:999',
            'complaintEngineCategory' => 'nullable|string|max:255',
        ]);

        if (!$this->complaintComponent) {
            return;
        }

        $component = DeviceComponent::findOrFail($this->complaintComponent->id);
        $problems = is_array($component->problems_data) ? $component->problems_data : [];
        $key = $this->isEditComplaint && $this->complaintKey
            ? $this->complaintKey
            : (Str::slug($this->complaintLabel, '_') ?: 'keluhan_' . (count($problems) + 1));

        if (!$this->isEditComplaint) {
            $baseKey = $key;
            $counter = 2;
            while (isset($problems[$key])) {
                $key = $baseKey . '_' . $counter;
                $counter++;
            }
        }

        $payload = [
            'label' => trim($this->complaintLabel),
            'desc' => trim($this->complaintDescription ?: 'Keluhan yang perlu dicek lewat pertanyaan diagnosis.'),
            'symptoms' => $this->normalizeSymptoms($this->complaintSymptomCodes),
        ];

        $questionFilter = $this->normalizeQuestionOrders($this->complaintQuestionOrders);
        if (!empty($questionFilter)) {
            $payload['question_filter'] = $questionFilter;
        }

        if (filled($this->complaintEngineCategory)) {
            $payload['engine_category'] = trim($this->complaintEngineCategory);
        }

        $problems[$key] = $payload;
        $component->update(['problems_data' => $problems]);

        session()->flash('message', 'Keluhan pelanggan berhasil disimpan.');
        $this->complaintComponent = $component->fresh([
            'symptoms' => fn ($query) => $query->orderBy('name'),
            'diseases' => fn ($query) => $query->orderBy('name'),
            'categoryQuestions.symptom',
        ]);
        $this->resetComplaintInput(false);
        $this->loadData();
        $this->clearDiagnosisCache();
    }

    public function deleteComplaint(string $key)
    {
        if (!$this->complaintComponent) {
            return;
        }

        $component = DeviceComponent::findOrFail($this->complaintComponent->id);
        $problems = is_array($component->problems_data) ? $component->problems_data : [];
        unset($problems[$key]);

        $component->update(['problems_data' => $problems]);

        session()->flash('message', 'Keluhan pelanggan berhasil dihapus.');
        $this->complaintComponent = $component->fresh([
            'symptoms' => fn ($query) => $query->orderBy('name'),
            'diseases' => fn ($query) => $query->orderBy('name'),
            'categoryQuestions.symptom',
        ]);
        $this->resetComplaintInput(false);
        $this->loadData();
        $this->clearDiagnosisCache();
    }

    public function closeComplaintModal()
    {
        $this->showComplaintModal = false;
        $this->complaintComponent = null;
        $this->resetComplaintInput();
        $this->resetNewQuestionInput();
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetInput();
    }

    private function resetInput()
    {
        $this->editId = null;
        $this->name = '';
        $this->icon = '';
        $this->description = '';
        $this->engine_category = '';
    }

    private function resetComplaintInput(bool $clearComponent = true)
    {
        if ($clearComponent) {
            $this->complaintComponent = null;
        }

        $this->isEditComplaint = false;
        $this->complaintKey = null;
        $this->complaintLabel = '';
        $this->complaintDescription = '';
        $this->complaintSymptoms = '';
        $this->complaintSymptomCodes = [];
        $this->complaintQuestionOrders = [];
        $this->complaintEngineCategory = '';
        $this->complaintQuestionMode = 'existing';
        $this->resetNewQuestionInput();
    }

    private function resetNewQuestionInput(): void
    {
        $this->newQuestionText = '';
        $this->newQuestionSymptomId = null;
        $this->newQuestionExpectedKeyword = 'ya,iya,ada,benar';
        $this->newQuestionExpectedAnswer = '';
        $this->newQuestionDiseaseId = null;
        $this->newQuestionCf = 0.8;
        $this->newQuestionWeight = 60;
        $this->newQuestionPositiveRoute = '';
        $this->newQuestionNegativeRoute = '';
        $this->newQuestionNegativeSymptomId = null;
        $this->newQuestionBranchTags = '';
    }

    private function complaintProblems(): array
    {
        return $this->complaintComponent && is_array($this->complaintComponent->problems_data)
            ? $this->complaintComponent->problems_data
            : [];
    }

    private function normalizeSymptoms(mixed $symptoms): array
    {
        if (is_string($symptoms)) {
            $symptoms = explode(',', $symptoms);
        }

        if (!is_array($symptoms)) {
            return [];
        }

        return collect($symptoms)
            ->map(fn ($symptom) => trim(Str::upper((string) $symptom)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeQuestionOrders(mixed $orders): array
    {
        if (is_string($orders)) {
            $orders = explode(',', $orders);
        }

        if (!is_array($orders)) {
            return [];
        }

        return collect($orders)
            ->map(fn ($order) => (int) $order)
            ->filter(fn ($order) => $order > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();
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

    private function clearDiagnosisCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget("diagnosis.categories.{$this->deviceType->slug}");
    }

    public function render()
    {
        return view('livewire.expert-system.device-component-manager');
    }
}
