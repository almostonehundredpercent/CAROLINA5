<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarolMaintenanceRecommendation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'evidence' => 'array',
            'affected_rooms' => 'array',
            'source_work_order_ids' => 'array',
            'work_order_ids' => 'array',
            'applied_at' => 'datetime',
            'dismissed_at' => 'datetime',
        ];
    }
}
