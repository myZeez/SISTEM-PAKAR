<?php

use App\Models\CategoryQuestion;
use App\Models\DeviceComponent;
use App\Models\Disease;
use App\Models\Rule;
use App\Models\Symptom;
use App\Services\ForwardChainingEngine;
use Illuminate\Contracts\Console\Kernel;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$limit = (int) (getenv('AUDIT_LIMIT') ?: 80);
$issues = [];

function addIssue(array &$issues, string $type, string $severity, array $context): void
{
    $issues[] = array_merge([
        'type' => $type,
        'severity' => $severity,
    ], $context);
}

function engineCategoryFor(Disease $disease): string
{
    return $disease->component?->engine_category
        ?: $disease->category
        ?: $disease->component?->slug
        ?: 'General';
}

function engineDeviceFor(Disease $disease): string
{
    return $disease->deviceType?->slug
        ?: $disease->device_type
        ?: 'custom';
}

function answerForQuestion(array $question): string
{
    $expected = collect($question['expected_keywords'] ?? [])
        ->map(fn ($keyword) => trim(strtolower((string) $keyword)))
        ->filter()
        ->values();

    if (($question['question_type'] ?? 'yesno') === 'choice' && !empty($question['options'])) {
        foreach ($question['options'] as $option) {
            $value = strtolower((string) ($option['value'] ?? ''));
            foreach ($expected as $keyword) {
                if ($keyword !== '' && str_contains($value, $keyword)) {
                    return (string) ($option['value'] ?? '');
                }
            }
        }

        return (string) ($question['options'][0]['value'] ?? 'tidak tahu');
    }

    if ($expected->contains('ya')) {
        return 'ya';
    }

    if ($expected->contains('tidak')) {
        return 'tidak';
    }

    return 'ya';
}

function questionCanMatchCurrentUi(CategoryQuestion $question): bool
{
    $expected = collect(explode(',', strtolower((string) $question->expected_keyword)))
        ->map(fn ($keyword) => trim($keyword))
        ->filter()
        ->values();

    if (($question->question_type ?? 'yesno') === 'choice' && !empty($question->options)) {
        foreach ($question->options as $option) {
            $value = strtolower((string) ($option['value'] ?? ''));
            foreach ($expected as $keyword) {
                if ($keyword !== '' && str_contains($value, $keyword)) {
                    return true;
                }
            }
        }

        return false;
    }

    return $expected->contains('ya') || $expected->contains('tidak');
}

$diseases = Disease::with(['component', 'deviceType', 'symptoms'])
    ->orderBy('device_type')
    ->orderBy('category')
    ->orderBy('name')
    ->get();

foreach ($diseases as $disease) {
    $deviceType = engineDeviceFor($disease);
    $category = engineCategoryFor($disease);
    $symptomIds = $disease->symptoms->pluck('id')->filter()->values()->all();
    $symptomCodes = $disease->symptoms->pluck('code')->filter()->values()->all();

    $baseContext = [
        'device' => $deviceType,
        'component' => $disease->component?->name ?: '-',
        'disease_id' => $disease->id,
        'disease' => $disease->name,
    ];

    if (empty($symptomIds)) {
        addIssue($issues, 'DISEASE_WITHOUT_SYMPTOMS', 'HIGH', $baseContext);
        continue;
    }

    $questions = CategoryQuestion::where('device_type', $deviceType)
        ->where('category', $category)
        ->whereIn('leads_to_symptom_id', $symptomIds)
        ->orderBy('order')
        ->get();

    if ($questions->isEmpty()) {
        addIssue($issues, 'DISEASE_WITHOUT_QUESTIONS', 'HIGH', $baseContext + [
            'symptoms' => implode('|', $symptomCodes),
        ]);
    } elseif ($questions->count() < min(2, count($symptomIds))) {
        addIssue($issues, 'TOO_FEW_QUESTIONS', 'MEDIUM', $baseContext + [
            'questions' => $questions->count(),
            'symptoms' => count($symptomIds),
        ]);
    }

    foreach ($questions as $question) {
        if (!questionCanMatchCurrentUi($question)) {
            addIssue($issues, 'QUESTION_CANNOT_MATCH_UI', 'HIGH', $baseContext + [
                'question_id' => $question->id,
                'question_type' => $question->question_type ?: 'yesno',
                'expected' => $question->expected_keyword,
                'question' => $question->question,
            ]);
        }
    }

    $engine = new ForwardChainingEngine($deviceType);
    $engine->loadState([
        'facts' => [],
        'asked_questions' => [],
        'current_category' => $category,
        'negative_evidence' => [],
        'device_type' => $deviceType,
        'question_filter' => null,
        'question_symptom_ids' => $symptomIds,
    ]);

    for ($i = 0; $i < 5; $i++) {
        $question = $engine->getNextQuestion();
        if (!$question) {
            break;
        }

        $engine->processAnswer((int) $question['id'], answerForQuestion($question));
    }

    $result = $engine->runInference();
    $diagnosisNames = collect($result['diagnoses'] ?? [])->pluck('name')->all();
    $diagnosisCodes = collect($result['diagnoses'] ?? [])->pluck('code')->all();

    if (empty($diagnosisNames)) {
        addIssue($issues, 'SIMULATION_NO_DIAGNOSIS', 'HIGH', $baseContext + [
            'status' => $result['status'] ?? '-',
            'questions' => $questions->count(),
            'symptoms' => count($symptomIds),
        ]);
    } elseif (!in_array($disease->name, $diagnosisNames, true)) {
        addIssue($issues, 'SIMULATION_SELECTED_DISEASE_NOT_IN_TOP3', 'MEDIUM', $baseContext + [
            'diagnoses' => implode('|', $diagnosisNames),
            'codes' => implode('|', $diagnosisCodes),
        ]);
    }
}

$orphanQuestions = CategoryQuestion::whereNotNull('leads_to_symptom_id')
    ->whereDoesntHave('symptom')
    ->get();

foreach ($orphanQuestions as $question) {
    addIssue($issues, 'QUESTION_WITH_MISSING_SYMPTOM', 'HIGH', [
        'device' => $question->device_type,
        'component' => $question->category,
        'disease_id' => '-',
        'disease' => '-',
        'question_id' => $question->id,
        'question' => $question->question,
    ]);
}

$rulesWithMismatch = Rule::with(['disease', 'symptom'])
    ->get()
    ->filter(fn ($rule) => $rule->disease && $rule->symptom && $rule->disease->device_type !== $rule->symptom->device_type);

foreach ($rulesWithMismatch as $rule) {
    addIssue($issues, 'RULE_DEVICE_MISMATCH', 'HIGH', [
        'device' => $rule->disease->device_type,
        'component' => $rule->disease->category,
        'disease_id' => $rule->disease_id,
        'disease' => $rule->disease->name,
        'symptom' => $rule->symptom->code . ' ' . $rule->symptom->name,
        'symptom_device' => $rule->symptom->device_type,
    ]);
}

$grouped = collect($issues)
    ->groupBy('type')
    ->map(fn ($items) => $items->count())
    ->sortKeys();

echo "Diagnosis coverage audit\n";
echo "Diseases: {$diseases->count()} | Components: " . DeviceComponent::count() . " | Symptoms: " . Symptom::count() . " | Questions: " . CategoryQuestion::count() . "\n";
echo "Issues: " . count($issues) . "\n\n";

foreach ($grouped as $type => $count) {
    echo str_pad($type, 42) . " {$count}\n";
}

echo "\nTop issues (limit {$limit}):\n";

foreach (array_slice($issues, 0, $limit) as $index => $issue) {
    $number = str_pad((string) ($index + 1), 3, ' ', STR_PAD_LEFT);
    $line = "{$number}. [{$issue['severity']}] {$issue['type']} | {$issue['device']} | {$issue['component']} | {$issue['disease']}";

    foreach (['question_id', 'question_type', 'expected', 'status', 'questions', 'symptoms', 'diagnoses', 'question'] as $key) {
        if (isset($issue[$key]) && $issue[$key] !== '') {
            $line .= " | {$key}: {$issue[$key]}";
        }
    }

    echo $line . "\n";
}

if (count($issues) > $limit) {
    echo "\nSet AUDIT_LIMIT=999 to print more rows.\n";
}
