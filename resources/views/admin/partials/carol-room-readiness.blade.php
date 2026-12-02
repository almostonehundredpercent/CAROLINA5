@foreach($roomReadinessAlerts as $alert)
    @php
        $arrivalAt = $alert['arrival_at'];
        $checkoutAt = $alert['checkout_at'];
        $readyAt = $alert['ready_at'];
        $stayFrom = $alert['stay_from'];
        $stayUntil = $alert['stay_until'];
        $delayMinutes = $alert['delay_minutes'];
        $arrivalTimeFormat = $arrivalAt->copy()->shiftTimezone('Asia/Manila')->isToday() ? 'g:i A' : 'M j, g:i A';
        $machineTimeFormat = 'Y-m-d\TH:i:s';
        $arrivalPosition = null;
        if ($checkoutAt && $readyAt && $checkoutAt->lt($arrivalAt) && $arrivalAt->lt($readyAt)) {
            $arrivalPosition = round(100 * ($arrivalAt->timestamp - $checkoutAt->timestamp) / ($readyAt->timestamp - $checkoutAt->timestamp), 2);
        }
    @endphp
    <article class="carol-readiness-alert" data-carol-readiness-alert="{{ $alert['booking_id'] }}" aria-labelledby="carol-readiness-title-{{ $alert['booking_id'] }}">
        <div class="carol-readiness-alert-top">
            <span class="carol-readiness-label"><span aria-hidden="true">✦</span> CAROL · Room readiness</span>
            <span class="carol-readiness-risk">{{ $delayMinutes === null ? 'Ready time unconfirmed' : $delayMinutes.'+ min delay expected' }}</span>
        </div>
        <h2 id="carol-readiness-title-{{ $alert['booking_id'] }}">{{ $alert['room'] }}’s next check-in is at risk</h2>
        <p class="carol-readiness-reason">{{ implode(' ', $alert['blockers']) }}</p>

        <div class="carol-readiness-timing{{ $arrivalPosition !== null ? ' has-track' : '' }}" @if($arrivalPosition !== null) style="--carol-readiness-arrival: {{ $arrivalPosition }}%" @endif>
            @if($arrivalPosition !== null)
                <div class="carol-readiness-track" aria-hidden="true"></div>
            @endif
            <dl class="carol-readiness-times">
                @if($checkoutAt)
                    <div>
                        <dt>Actual checkout</dt>
                        <dd><time datetime="{{ $checkoutAt->format($machineTimeFormat) }}">{{ $checkoutAt->format($checkoutAt->isSameDay($arrivalAt) ? $arrivalTimeFormat : 'M j, g:i A') }}</time></dd>
                    </div>
                @endif
                <div class="carol-readiness-arrival">
                    <dt>Next check-in</dt>
                    <dd><time datetime="{{ $arrivalAt->format($machineTimeFormat) }}">{{ $arrivalAt->format($arrivalTimeFormat) }}</time></dd>
                </div>
                @if($readyAt)
                    <div>
                        <dt>Earliest room ready</dt>
                        <dd><time datetime="{{ $readyAt->format($machineTimeFormat) }}">{{ $readyAt->format($readyAt->isSameDay($arrivalAt) ? $arrivalTimeFormat : 'M j, g:i A') }}</time></dd>
                    </div>
                @endif
            </dl>
        </div>

        <details class="carol-readiness-options">
            <summary>Check backup rooms <span class="carol-readiness-chevron" aria-hidden="true"></span></summary>
            @if($alert['backup_rooms']->isNotEmpty())
                @php($stayTimeFormat = $stayFrom && $stayUntil && !$stayFrom->isSameDay($stayUntil) ? 'M j, g:i A' : 'g:i A')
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
                                    <p>Free for the full stay, <time datetime="{{ $stayFrom->format($machineTimeFormat) }}">{{ $stayFrom->format($stayTimeFormat) }}</time> to <time datetime="{{ $stayUntil->format($machineTimeFormat) }}">{{ $stayUntil->format($stayTimeFormat) }}</time></p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p class="carol-readiness-confirmation">Confirm room readiness before moving the guest.</p>
            @else
                <p class="carol-readiness-no-match">No matching backup rooms found for this stay.</p>
            @endif
        </details>
    </article>
@endforeach
