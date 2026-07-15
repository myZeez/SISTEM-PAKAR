<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class DeviceComponent extends Model
{
    protected $fillable = [
        'device_type_id',
        'name',
        'slug',
        'icon',
        'description',
        'engine_category',
        'problems_data',
        'is_active',
        'order_column',
    ];

    /**
     * Always read problems_data as an array, even if a legacy row was stored
     * double-encoded (a JSON string of a JSON string). Writes are encoded once.
     */
    protected function problemsData(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                $decoded = is_string($value) ? json_decode($value, true) : $value;

                if (is_string($decoded)) {
                    $decoded = json_decode($decoded, true);
                }

                return is_array($decoded) ? $decoded : [];
            },
            set: fn ($value) => json_encode(is_array($value) ? $value : []),
        );
    }

    public function deviceType()
    {
        return $this->belongsTo(DeviceType::class);
    }

    public function diseases()
    {
        return $this->hasMany(Disease::class);
    }

    public function symptoms()
    {
        return $this->hasMany(Symptom::class);
    }

    public function categoryQuestions()
    {
        return $this->hasMany(CategoryQuestion::class);
    }
}
