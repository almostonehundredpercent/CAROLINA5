@props(['status'])
@php
    [$icon, $label] = match ($status) {
        'confirmed' => ['✓','Confirmed'], 'paid' => ['✓','Paid'], 'pending' => ['◷','Pending'],
        'in-house' => ['⌂','In house'], 'completed' => ['✓','Completed'], 'cancelled' => ['×','Cancelled'],
        'partial' => ['◐','Partial'], 'refunded' => ['↶','Refunded'], 'unpaid' => ['○','Unpaid'], default => ['○', ucfirst($status)],
    };
@endphp
<span class="ov-badge bk-badge" data-status="{{ $status }}"><span aria-hidden="true" data-badge-icon>{{ $icon }}</span><span data-badge-label>{{ $label }}</span></span>
