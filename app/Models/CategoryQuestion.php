<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryQuestion extends Model
{
    protected $fillable = [
        'device_type',
        'category',
        'question',
        'expected_keyword',
        'expected_answer',
        'leads_to_symptom_id',
        'order',
        'question_type',
        'options',
        'question_weight',
        'positive_route',
        'negative_route',
        'negative_symptom_id',
        'positive_excludes_symptom_ids',
        'negative_excludes_symptom_ids',
        'branch_tags',
        'device_type_id',
        'device_component_id',
    ];

    protected $casts = [
        'options' => 'array',
        'question_weight' => 'integer',
        'positive_excludes_symptom_ids' => 'array',
        'negative_excludes_symptom_ids' => 'array',
        'branch_tags' => 'array',
    ];

    /**
     * Relasi ke Symptom
     */
    public function symptom(): BelongsTo
    {
        return $this->belongsTo(Symptom::class, 'leads_to_symptom_id');
    }

    public function negativeSymptom(): BelongsTo
    {
        return $this->belongsTo(Symptom::class, 'negative_symptom_id');
    }

    /**
     * Get questions for a category
     */
    public static function getQuestionsForCategory(string $category, string $deviceType = 'laptop')
    {
        return static::where('category', $category)
            ->where('device_type', $deviceType)
            ->orderBy('order')
            ->with('symptom')
            ->get();
    }

    /**
     * Scope berdasarkan tipe perangkat
     */
    public function scopeByDeviceType($query, string $deviceType)
    {
        return $query->where('device_type', $deviceType);
    }
}
