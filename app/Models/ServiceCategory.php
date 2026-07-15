<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCategory extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'icon',
        'description',
        'services_data',
        'estimated_cost_range',
        'is_active',
        'order_column',
    ];
}
