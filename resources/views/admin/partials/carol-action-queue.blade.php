<section class="carol-action-queue" aria-label="CAROL prioritized actions">
    <p class="carol-action-hint">Ranked by urgency, arrival deadlines, and guest wait time.</p>
    @if($carolActionQueue['items']->isEmpty())
        <p class="carol-action-empty">No urgent action is triggered by the current arrival, guest-message, or room-work records.</p>
    @else
        <ol class="carol-action-list">
            @foreach($carolActionQueue['items'] as $action)
                <li class="carol-action-item">
                    <div class="carol-action-main">
                        <span class="carol-action-rank" aria-label="Priority {{ $loop->iteration }}">{{ $loop->iteration }}</span>
                        <span class="carol-action-priority" data-priority="{{ $action['priority_label'] }}">{{ $action['priority_label'] }}</span>
                        <div class="carol-action-copy">
                            <h3>{{ $action['title'] }}</h3>
                            <p><strong>Why:</strong> {{ $action['evidence'] }}</p>
                            <p class="carol-action-next"><strong>Next:</strong> {{ $action['recommendation'] }}</p>
                        </div>
                    </div>
                    <div class="carol-action-controls">
                        @if($action['source'] === 'guest_issue')
                            <button class="carol-action-open" type="button" data-guest-issues-open aria-haspopup="dialog" aria-controls="frontdesk-guest-issues-dialog">{{ $action['link_label'] }}</button>
                        @elseif($action['source'] === 'arrival_risk')
                            <button class="carol-action-open" type="button" data-frontdesk-booking-details="{{ $action['booking_url'] }}" data-booking-reference="{{ $action['booking_reference'] }}" aria-haspopup="dialog" aria-controls="frontdesk-booking-dialog">{{ $action['link_label'] }}</button>
                        @elseif($action['source'] === 'room_work')
                            <button class="carol-action-open" type="button" data-carol-work-order-open
                                data-work-order-id="{{ $action['work_order_id'] }}"
                                data-work-order-title="{{ $action['title'] }}"
                                data-work-order-room="{{ $action['room_name'] }}"
                                data-work-order-kind="{{ $action['kind'] }}"
                                data-work-order-status="{{ $action['status'] }}"
                                data-work-order-priority="{{ $action['priority'] }}"
                                data-work-order-problem="{{ $action['problem'] }}"
                                data-work-order-evidence="{{ $action['evidence'] }}"
                                data-work-order-recommendation="{{ $action['recommendation'] }}"
                                data-work-order-schedule="{{ $action['schedule_label'] }}"
                                data-work-order-start="{{ $action['starts_at'] }}"
                                data-work-order-end="{{ $action['ends_at'] }}"
                                data-work-order-update-url="{{ $action['update_url'] }}"
                                data-work-order-reschedule-url="{{ $action['reschedule_url'] }}"
                                data-work-order-closeout-url="{{ $action['closeout_url'] }}"
                                aria-haspopup="dialog" aria-controls="carol-work-order-dialog">Review work order</button>
                        @else
                            <a class="carol-action-open" href="{{ $action['url'] }}">{{ $action['link_label'] }}</a>
                        @endif
                        <form method="POST" action="{{ route('admin.frontdesk.carol-actions.store', ['actionKey' => $action['key'], 'decision' => 'handled']) }}">
                            @csrf
                            <button class="carol-action-outcome" type="submit">Mark handled</button>
                        </form>
                        <form method="POST" action="{{ route('admin.frontdesk.carol-actions.store', ['actionKey' => $action['key'], 'decision' => 'dismissed']) }}">
                            @csrf
                            <button class="carol-action-dismiss" type="submit">Dismiss</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif

    @if($carolActionQueue['recent']->isNotEmpty())
        <details class="carol-action-history">
            <summary>Recent outcomes · {{ $carolActionQueue['reviewed_today'] }} reviewed today</summary>
            <ul>
                @foreach($carolActionQueue['recent'] as $review)
                    <li>
                        <span class="carol-action-outcome-label" data-decision="{{ $review->decision }}">{{ $review->decision === 'handled' ? 'Marked handled' : 'Dismissed' }}</span>
                        <span>{{ $review->title }}</span>
                        <small>{{ $review->user?->name ?? 'Staff' }} · {{ $review->acted_at?->setTimezone('Asia/Manila')->format('M j · g:i A') }}</small>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
</section>
