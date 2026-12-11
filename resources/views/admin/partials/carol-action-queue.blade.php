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
