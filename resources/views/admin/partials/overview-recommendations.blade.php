@forelse($signals as $signal)
    @php
        $kind = $signal['kind'] ?? '';
        $maintenance = $kind === 'carol_maintenance';
        $canSchedule = $maintenance && \App\Support\AdminPermissions::allows(auth()->user(), 'room_operations');
        $canReview = in_array($kind, ['elevated_cancellations', 'no_rooms_available', 'repeated_maintenance', 'high_booking_demand', 'zero_turnover_gap'], true)
            && \App\Support\AdminPermissions::allows(auth()->user(), 'decision_support');
        $quote = $kind === 'carol_repair_cost_review' && \App\Support\AdminPermissions::allows(auth()->user(), 'room_operations');
        $reminder = $kind === 'unpaid_hold_payment_reminder' && \App\Support\AdminPermissions::allows(auth()->user(), 'decision_support');
        $apply = match (true) {
            $canSchedule => route('admin.decision-support.maintenance.apply', $signal['recommendation_id']),
            $quote => route('admin.decision-support.maintenance.quote-review', $signal['recommendation_id']),
            $reminder => route('admin.decision-support.payment-reminder', 'apply'),
            $canReview => route('admin.decision-support.recommendations.confirm', $kind),
            default => null,
        };
        $dismiss = match (true) {
            $canSchedule || $quote => route('admin.decision-support.maintenance.discard', $signal['recommendation_id']),
            $reminder => route('admin.decision-support.payment-reminder', 'dismiss'),
            $canReview => route('admin.decision-support.recommendations.dismiss', $kind),
            default => null,
        };
        $id = 'ov-recommendation-'.$loop->index;
        $start = \App\Support\PropertyTime::now()->addHours(2)->startOfHour();
    @endphp
    <div class="ov-recommendation" data-ov-recommendation @if(!$loop->first) hidden @endif>
        <div class="ov-recommendation-title"><strong>{{ $signal['title'] }}</strong>
            @if(!empty($signal['confidence']))<span class="ov-badge" data-status="pending">{{ Str::ucfirst($signal['confidence']) }} confidence</span>@endif
        </div>
        <p>{{ $signal['evidence'] }}</p>
        @if(!empty($signal['recommendation']))<small>{{ $signal['recommendation'] }}</small>@endif
        @if($maintenance || $kind === 'repeated_maintenance')<small>Triggered at 3 or more maintenance blocks in the last 30 days.</small>@endif
        <div class="ov-actions">
            @if($apply)
                <button class="ov-control ov-primary" type="button" data-popup="{{ $id }}-confirm">Confirm suggestion</button>
                <button class="ov-control" type="button" data-popup="{{ $id }}-dismiss" aria-expanded="false">Dismiss</button>
            @elseif($kind)
                <a class="ov-control" href="{{ route('admin.decision-support') }}">Open CAROL</a>
            @else
                <a class="ov-control" href="{{ route('admin.bookings') }}">Review bookings</a>
            @endif
            @if(count($signals) > 1)<button class="ov-control" type="button" data-next-recommendation>Next</button>@endif
        </div>
        @if($apply)
            <x-admin.modal id="{{ $id }}-confirm" icon="✦">
                <x-slot:title>Confirm suggestion</x-slot:title>
                <x-slot:description>{{ $canSchedule ? 'Create an inspection work order for each listed room.' : ($quote ? 'Create a quote follow-up for this room.' : ($reminder ? 'Enable the CAROL payment reminder workflow.' : 'Review the records that triggered this recommendation.')) }}</x-slot:description>
                <form method="POST" data-popup-form data-recommendation-action action="{{ $apply }}">
                    @csrf
                    @unless($reminder)<input type="hidden" name="signature" value="{{ $signal['signature'] }}">@endunless
                    @if($canSchedule)
                        <p>{{ collect($signal['affected_rooms'])->pluck('name')->join(', ', ' and ') }}</p>
                        <label for="{{ $id }}-date">Due date</label>
                        <input type="date" id="{{ $id }}-date" min="{{ $start->toDateString() }}" value="{{ $start->toDateString() }}" required data-inspection-date>
                        <p>Inspection begins at {{ $start->format('g:i A') }} Philippine time.</p>
                        @foreach($signal['affected_rooms'] as $room)
                            <input type="hidden" name="rooms[{{ $room['id'] }}][starts_at]" value="{{ $start->format('Y-m-d\TH:i') }}" data-inspection-start>
                        @endforeach
                    @elseif(isset($signal['room_id']))
                        <input type="hidden" name="room_id" value="{{ $signal['room_id'] }}">
                    @endif
                    <p data-form-error role="alert"></p>
                    <footer><button type="button" class="ov-control" data-popup-close>Cancel</button><button type="submit" class="ov-control ov-primary">Confirm</button></footer>
                </form>
            </x-admin.modal>
            <div class="admin-popover" id="{{ $id }}-dismiss" hidden>
                <form method="POST" data-popup-form data-recommendation-action action="{{ $dismiss }}">
                    @csrf
                    @unless($reminder)<input type="hidden" name="signature" value="{{ $signal['signature'] }}">@endunless
                    <label for="{{ $id }}-reason">Dismiss this recommendation?</label>
                    @unless($reminder)<textarea name="reason" id="{{ $id }}-reason" placeholder="Reason (optional)" maxlength="500"></textarea>@endunless
                    <p data-form-error role="alert"></p>
                    <button type="submit" class="ov-control">Dismiss suggestion</button>
                </form>
            </div>
        @endif
    </div>
@empty
    <div class="ov-empty"><span class="ov-icon" aria-hidden="true">✓</span><p>No recommendations right now.</p></div>
@endforelse
