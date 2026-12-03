<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GuestIssueThread extends Model
{
    protected $fillable = ['booking_id', 'room_id', 'status', 'last_message_at', 'closed_at'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function messages()
    {
        return $this->hasMany(GuestIssueMessage::class, 'thread_id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(GuestIssueMessage::class, 'thread_id')->latestOfMany();
    }

    public function scopeFrontdeskQueue(Builder $query, int $selectedThread = 0): Builder
    {
        return $query->where('status', 'open')->has('messages')
            ->when($selectedThread > 0, fn (Builder $threads) => $threads->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$selectedThread]))
            ->orderByDesc('last_message_at')->orderByDesc('id');
    }
}
