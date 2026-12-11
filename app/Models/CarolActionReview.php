<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarolActionReview extends Model
{
    protected $fillable = [
        'action_key',
        'source',
        'title',
        'evidence',
        'recommendation',
        'decision',
        'user_id',
        'acted_at',
    ];

    protected function casts(): array
    {
        return ['acted_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
