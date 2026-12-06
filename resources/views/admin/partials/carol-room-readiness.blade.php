@php
    $propertyDate = \App\Support\PropertyTime::today();
    $displayTime = static fn ($time) => $time->format($time->toDateString() === $propertyDate ? 'g:i A' : 'M j, g:i A');
    $localTime = static fn ($time) => $time->copy()->shiftTimezone('Asia/Manila')->toIso8601String();
    $canOpenRoomOperations = \App\Support\AdminPermissions::allows(auth()->user(), 'room_operations');
@endphp
@foreach($roomReadinessAlerts as $alert)
    @php
        $arrivalAt = $alert['arrival_at'];
        $checkoutAt = $alert['checkout_at'];
        $readyAt = $alert['ready_at'];
        $stayFrom = $alert['stay_from'];
        $stayUntil = $alert['stay_until'];
        $delayMinutes = $alert['delay_minutes'];
        $checkupId = $alert['checkup_id'] ?? null;
    @endphp
    <{{ $loop->first ? 'article' : 'details' }} class="carol-readiness-alert" data-carol-readiness-alert="{{ $alert['booking_id'] }}" aria-labelledby="carol-readiness-title-{{ $alert['booking_id'] }}">
        <{{ $loop->first ? 'div' : 'summary' }} class="carol-readiness-alert-top">
            <h3 id="carol-readiness-title-{{ $alert['booking_id'] }}">{{ $alert['room'] }} may miss check-in</h3>
            <span class="carol-readiness-risk">{{ $delayMinutes === null ? 'Ready time unconfirmed' : $delayMinutes.' min estimated delay' }}</span>
        </{{ $loop->first ? 'div' : 'summary' }}>
        <p class="carol-readiness-reason">{{ implode(' ', $alert['blockers']) }}</p>

        <dl class="carol-readiness-times">
            @if($checkoutAt)
                <div>
                    <dt>Actual checkout</dt>
                    <dd><time datetime="{{ $localTime($checkoutAt) }}">{{ $displayTime($checkoutAt) }}</time></dd>
                </div>
            @endif
            <div>
                <dt>Next check-in</dt>
                <dd><time datetime="{{ $localTime($arrivalAt) }}">{{ $displayTime($arrivalAt) }}</time></dd>
            </div>
            <div>
                <dt>Earliest ready</dt>
                <dd>
                    @if($readyAt)
                        <time datetime="{{ $localTime($readyAt) }}">{{ $displayTime($readyAt) }}</time>
                    @else
                        Unconfirmed
                    @endif
                </dd>
            </div>
        </dl>

        <div class="carol-readiness-actions">
            @if($canOpenRoomOperations)
                @if($checkupId)
                    <a class="carol-readiness-checkup" data-carol-readiness-action href="{{ route('admin.room-operations.checkups.show', ['checkup' => $checkupId]) }}">View room checkup</a>
                @else
                    <a class="carol-readiness-checkup" data-carol-readiness-action href="{{ route('admin.room-operations') }}">View room operations</a>
                @endif
            @else
                <a class="carol-readiness-checkup" data-carol-readiness-action href="{{ route('admin.arrivals') }}">Review arrivals</a>
            @endif
            <details class="carol-readiness-options">
                <summary>Check backup rooms <span class="frontdesk-upcoming-chevron" aria-hidden="true"></span></summary>
                <div class="carol-readiness-backups">
                    @if($alert['backup_rooms']->isNotEmpty())
                        <ul class="carol-readiness-matches">
                            @foreach($alert['backup_rooms'] as $backup)
                                <li>
                                    <div>
                                        <strong>{{ $backup['name'] }}</strong>
                                        <p>@if($backup['cooling_label']){{ $backup['cooling_label'] }} · @endif Fits {{ $backup['guest_limit'] }} {{ $backup['guest_limit'] === 1 ? 'guest' : 'guests' }}</p>
                                    </div>
                                    <div>
                                        <strong class="carol-readiness-match-status">Available for review</strong>
                                        @if($stayFrom && $stayUntil)
                                            <p>No scheduling conflicts found from <time datetime="{{ $localTime($stayFrom) }}">{{ $displayTime($stayFrom) }}</time> to <time datetime="{{ $localTime($stayUntil) }}">{{ $displayTime($stayUntil) }}</time>.</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <p>Confirm room readiness before moving the guest.</p>
                    @else
                        <p>No matching backup rooms found for this stay.</p>
                    @endif
                </div>
            </details>
        </div>
    </{{ $loop->first ? 'article' : 'details' }}>
@endforeach
