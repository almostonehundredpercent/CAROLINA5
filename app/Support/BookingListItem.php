<?php

namespace App\Support;

use App\Models\Booking;

class BookingListItem
{
    public static function display(Booking $booking, $now): array
    {
        $guest = $booking->guest_name ?? $booking->user?->name ?? 'Guest';
        $starts = $booking->check_in_at ?? $booking->check_in->copy()->startOfDay();
        $ends = $booking->check_out_at ?? $booking->check_out->copy()->endOfDay();
        $financial = FinancialSummary::forBooking($booking);
        $cancelled = $booking->status === 'cancelled';
        $status = match (true) {
            $cancelled => 'cancelled',
            (bool) $booking->checked_out_at => 'completed',
            (bool) $booking->checked_in_at => 'in-house',
            default => $booking->status,
        };
        $primary = match (true) {
            $cancelled, $status === 'completed' => null,
            $status === 'in-house' => 'check_out',
            $booking->cancellation_request_status === 'requested' => 'review',
            $ends->lt($now) => null,
            $status === 'pending' => 'review',
            $status === 'confirmed' && $starts->lte($now) => 'check_in',
            default => null,
        };
        $payment = in_array($booking->payment_status, ['paid','partial','refunded'], true) ? $booking->payment_status : 'unpaid';

        return [
            'guest' => $guest,
            'email' => $booking->guest_email ?? $booking->user?->email,
            'initials' => collect(preg_split('/\s+/', trim($guest)))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''),
            'starts' => $starts,
            'ends' => $ends,
            'status' => $status,
            'payment' => $payment,
            'primary' => $primary,
            'verified' => $booking->deposit_status === 'verified' || $booking->deposit_verified_at,
            'canCancel' => ! $cancelled && ! $booking->checked_in_at && ! $booking->checked_out_at
                && $booking->cancellation_request_status !== 'requested',
            'financial' => $financial,
            'fallback' => ! $booking->checked_in_at && ! $cancelled && $ends->lt($now) ? 'No-show?' : null,
        ];
    }
}
