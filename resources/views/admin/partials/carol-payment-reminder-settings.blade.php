@php($remindersEnabled = (bool) ($paymentReminderEnabled ?? false))
<section class="panel dss-reminder-panel" aria-labelledby="dss-reminder-title">
    <div class="dss-reminder-copy">
        <p class="admin-kicker">PAYMENT REMINDERS</p>
        <h2 id="dss-reminder-title">Unpaid hold reminders</h2>
        <p>One email five minutes before an unpaid hold expires.</p>
    </div>
    <div class="carol-reminder-status dss-reminder-status">
        <span data-carol-reminder-copy role="status" aria-live="polite">Payment reminders are {{ $remindersEnabled ? 'on' : 'off' }}.</span>
        <form method="POST" action="{{ route('admin.decision-support.payment-reminder', 'disable') }}" data-carol-action data-carol-reminder-state="on" @if(!$remindersEnabled) hidden @endif>
            @csrf
            <button class="dss-secondary" type="submit">Turn off</button>
        </form>
        <form method="POST" action="{{ route('admin.decision-support.payment-reminder', 'enable') }}" data-carol-action data-carol-reminder-state="off" @if($remindersEnabled) hidden @endif>
            @csrf
            <button class="dss-primary" type="submit">Turn on</button>
        </form>
    </div>
</section>
