<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
