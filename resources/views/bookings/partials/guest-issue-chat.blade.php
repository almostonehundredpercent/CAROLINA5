@if($guestIssueChatEnabled)
    <aside class="stay-help-chat" data-stay-issue-chat data-send-url="{{ $guestIssueSendUrl }}" data-poll-url="{{ $guestIssuePollUrl }}" data-last-id="{{ $guestIssueMessages->last()?->id ?? 0 }}">
        <button class="stay-help-chat-trigger" type="button" data-stay-chat-toggle aria-expanded="false" aria-controls="stay-help-chat-panel">
            <span class="stay-help-chat-trigger-icon" aria-hidden="true">●</span><span><strong>Need help?</strong><small>Chat with the front desk</small></span>
        </button>
        <section class="stay-help-chat-panel" id="stay-help-chat-panel" data-stay-chat-panel aria-label="Chat with the front desk" hidden>
            <header class="stay-help-chat-header"><div><h2>Need help?</h2><p>Send a message to the front desk.</p></div><button type="button" data-stay-chat-close aria-label="Close help chat">×</button></header>
            <div class="stay-help-chat-messages" data-stay-chat-messages role="log" aria-live="polite" aria-relevant="additions text">
                @forelse($guestIssueMessages as $chatMessage)
                    <article class="stay-help-chat-message {{ $chatMessage->sender_type === 'guest' ? 'is-guest' : 'is-staff' }}">
                        <small>{{ $chatMessage->sender_type === 'guest' ? 'You' : 'Front desk' }}</small>
                        <p>{{ $chatMessage->message }}</p>
                        <time>{{ $chatMessage->created_at?->format('g:i A') }}</time>
                    </article>
                @empty
                    <p class="stay-help-chat-empty" data-stay-chat-empty>Tell us what’s wrong in your room. Your message will go straight to the front desk.</p>
                @endforelse
            </div>
            <form class="stay-help-chat-form" data-stay-chat-form>
                @csrf
                <label class="sr-only" for="stay-help-chat-message">Message the front desk</label>
                <textarea id="stay-help-chat-message" name="message" maxlength="1500" rows="2" placeholder="Message the front desk…" required></textarea>
                <button type="submit">Send</button>
            </form>
            <p class="stay-help-chat-status" data-stay-chat-status role="status" aria-live="polite"></p>
        </section>
    </aside>
    <script src="{{ asset('js/stay-issue-chat.js') }}?v={{ filemtime(public_path('js/stay-issue-chat.js')) }}" defer></script>
@endif
