@props(['status'])
@php
    [$icon, $label] = match ($status) {
        'confirmed' => ['✓','Confirmed'], 'paid' => ['✓','Paid'], 'pending' => ['◷','Pending'],
        'in-house' => ['⌂','In house'], 'completed' => ['✓','Completed'], 'cancelled' => ['×','Cancelled'],
        'partial' => ['◐','Partial'], 'refunded' => ['↶','Refunded'], default => ['○','Unpaid'],
    };
@endphp
<span class="ov-badge bk-badge" data-status="{{ $status }}"><span aria-hidden="true">{{ $icon }}</span>{{ $label }}</span>
