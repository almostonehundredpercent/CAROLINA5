<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuestIssueMessage extends Model
{
    protected $fillable = ['thread_id', 'sender_type', 'sender_id', 'message', 'read_by_staff_at', 'read_by_guest_at'];

    protected function casts(): array
    {
        return ['read_by_staff_at' => 'datetime', 'read_by_guest_at' => 'datetime'];
    }

    public function thread()
    {
        return $this->belongsTo(GuestIssueThread::class, 'thread_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
