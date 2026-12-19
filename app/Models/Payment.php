<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const CHECKOUT_EXTRA_NOTE_PREFIX = 'Additional checkout payment: ';

    public function checkoutExtraReason(): ?string
    {
        return $this->status === 'paid' && $this->method === 'cash'
            && str_starts_with((string) $this->notes, self::CHECKOUT_EXTRA_NOTE_PREFIX)
            ? substr($this->notes, strlen(self::CHECKOUT_EXTRA_NOTE_PREFIX))
            : null;
    }

    protected $fillable = ['booking_id', 'amount', 'method', 'status', 'reference', 'notes', 'paid_at', 'recorded_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function timeAdjustment()
    {
        return $this->hasOne(BookingTimeAdjustment::class, 'payment_id');
    }
}
