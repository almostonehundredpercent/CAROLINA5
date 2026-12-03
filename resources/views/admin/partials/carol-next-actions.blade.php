@if($carolNextActions->isEmpty())
    <p class="carol-next-empty">No priority actions right now.</p>
@else
    <ol class="carol-next-list" role="list">
        @foreach($carolNextActions as $action)
            <li data-carol-next-action="{{ $action['key'] }}">
                <div>
                    <h4>{{ $action['title'] }}</h4>
                    <p>{{ $action['reason'] }}</p>
                </div>
                @if($action['thread_id'])
                    <button class="carol-next-link" type="button" data-guest-issues-open data-guest-issues-thread="{{ $action['thread_id'] }}" aria-haspopup="dialog" aria-controls="frontdesk-guest-issues-dialog">{{ $action['action_label'] }}</button>
                @else
                    <a class="carol-next-link" href="{{ $action['action_url'] }}">{{ $action['action_label'] }}</a>
                @endif
            </li>
        @endforeach
    </ol>
@endif
