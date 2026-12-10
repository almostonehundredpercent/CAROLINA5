<div class="carol-recommendation-deck" data-carol-deck>
    @forelse($signals as $index => $signal)
        @php($kind = $signal['kind'] ?? null)
        @php($category = in_array($kind, ['carol_maintenance', 'carol_repair_cost_review'], true) ? 'recurring' : (in_array($kind, ['carol_maintenance_active', 'carol_quote_followup_active'], true) ? 'work-orders' : 'alerts'))
        <section class="carol-recommendation-card @if(in_array($kind, ['carol_maintenance', 'carol_repair_cost_review'], true)) carol-maintenance-draft @elseif(in_array($kind, ['carol_maintenance_active', 'carol_quote_followup_active'], true)) carol-maintenance-active @endif" data-carol-card data-carol-category="{{ $category }}" aria-label="CAROL recommendation" @if($index > 0) hidden @endif>
            <div class="carol-recommendation-heading"><span aria-hidden="true">✦</span><span>CAROL · DECISION SUPPORT</span></div>
            @if(($todayLayout ?? false) && $kind === 'carol_maintenance')
                <?php
                    $roomNames = collect($signal['affected_rooms'])->pluck('name');
                    $title = $signal['title'];
                    if ($roomNames->count() > 1 && str_contains($title, ' found in ')) {
                        $numericRooms = $roomNames->every(fn ($room) => preg_match('/^Room \d+$/i', $room));
                        $rooms = $numericRooms ? 'Rooms '.$roomNames->map(fn ($room) => substr($room, 5))->join(', ', ' and ') : $roomNames->join(', ', ' and ');
                        $title = Str::before($title, ' found in ').' in '.$rooms;
                    }
                ?>
                <div class="today-recommendation-title"><h3>{{ $title }}</h3><span>{{ $signal['confidence'] }} confidence</span></div>
            @else
                <h3>{{ $signal['title'] }}</h3>
            @endif
            <p>{{ $signal['evidence'] }}</p>
            @if($kind === 'carol_maintenance')
                <div class="carol-maintenance-summary">
                    <div class="carol-maintenance-cause"><strong>Possible cause</strong><p>{{ $signal['possible_cause'] }}</p>@unless($todayLayout ?? false)<span>{{ $signal['confidence'] }} confidence</span>@endunless</div>
                    <div class="carol-maintenance-evidence"><strong>Evidence from work records</strong><ul>
                        @foreach($signal['evidence_items'] as $item)
                            @if($todayLayout ?? false)
                                <?php
                                    $fields = [];
                                    foreach (explode(' · ', $item['note'] ?? '') as $entry) {
                                        [$label, $value] = array_pad(explode(': ', $entry, 2), 2, '');
                                        $value = trim($value);
                                        if ($value !== '' && !preg_match('/^(?:[.\s…]+|none[.]*|n\/a|null)$/i', $value)) {
                                            $fields[$label] = $value;
                                        }
                                    }
                                ?>
                                <li class="today-evidence-row">
                                    <b>{{ $item['room'] }} · {{ $item['date'] }}</b>
                                    <span>Problem · {{ $fields['Reported problem'] ?? $fields['Work-order notes'] ?? 'Not recorded' }}</span>
                                    <span>Cause · {{ $fields['Confirmed cause'] ?? 'Not recorded' }}</span>
                                    @if(isset($fields['Repair performed']))<span>Repair performed · {{ $fields['Repair performed'] }}</span>@endif
                                </li>
                            @else
                                <li><b>{{ $item['room'] }} · {{ $item['date'] }}</b><span>{{ $item['note'] }}</span></li>
                            @endif
                        @endforeach
                    </ul></div>
                </div>
                @if($todayLayout ?? false)
                    <div class="today-inspection-checklist">
                        <strong>Suggested inspection</strong>
                        <ol>
                            <li>Review the reported problem and any recorded repairs.</li>
                            <li>{{ $signal['inspection_step'] }}</li>
                            <li>Record the confirmed cause and any repair needed.</li>
                        </ol>
                    </div>
                @else
                    <p class="carol-recommendation-copy"><strong>Suggested inspection:</strong> {{ $signal['inspection_step'] }}</p>
                    <small class="carol-maintenance-review-note">Review before applying · No inspection has been scheduled yet.</small>
                @endif
                @php($defaultInspectionStart = \App\Support\PropertyTime::now()->copy()->addHours(2)->startOfHour())
                @once
                    <link rel="stylesheet" href="{{ asset('css/admin-report-calendar.css') }}?v={{ filemtime(public_path('css/admin-report-calendar.css')) }}">
                    <link rel="stylesheet" href="{{ asset('css/carol-inspection-schedule.css') }}?v={{ filemtime(public_path('css/carol-inspection-schedule.css')) }}">
                @endonce
                <div class="carol-recommendation-actions" data-carol-actions>
                    <button class="carol-action-button is-primary" type="button" data-carol-open-schedule aria-haspopup="dialog">Apply suggestion</button>
                    <form method="POST" action="{{ route('admin.decision-support.maintenance.discard', $signal['recommendation_id']) }}" data-carol-action>
                        @csrf
                        <input type="hidden" name="signature" value="{{ $signal['signature'] }}">
                        <button class="carol-action-button" type="submit">Discard</button>
                    </form>
                </div>
                @if($todayLayout ?? false)<p class="today-recommendation-status" data-carol-unscheduled>Status: Inspection not scheduled</p>@endif
                <div class="carol-action-result" data-carol-result role="status" aria-live="polite" hidden></div>
                <button class="carol-action-button carol-next-button" type="button" data-carol-next hidden>Next recommendation</button>
                <dialog class="carol-maintenance-dialog" data-carol-maintenance-dialog data-carol-schedule-dialog data-carol-calendar-module="{{ asset('js/admin-report-calendar.mjs') }}?v={{ filemtime(public_path('js/admin-report-calendar.mjs')) }}" aria-labelledby="carol-schedule-title-{{ $signal['recommendation_id'] }}">
                    <form class="carol-inspection-form" method="POST" action="{{ route('admin.decision-support.maintenance.apply', $signal['recommendation_id']) }}" data-carol-action data-carol-workflow="schedule">
                        @csrf
                        <header class="carol-maintenance-dialog-head">
                            <div><p class="admin-kicker">CAROL · INSPECTION</p><h2 id="carol-schedule-title-{{ $signal['recommendation_id'] }}">Schedule room inspections</h2></div>
                            <button class="carol-maintenance-dialog-close" type="button" data-carol-dialog-close aria-label="Close inspection schedule">×</button>
                        </header>
                        <div class="carol-maintenance-dialog-body">
                            <p>This creates one inspection work order per room for the date and time selected below. Times are in Manila. Work orders stay open through repair.</p>
                            <input type="hidden" name="signature" value="{{ $signal['signature'] }}">
                            <div class="carol-inspection-room-schedules">
                                @foreach($signal['affected_rooms'] as $room)
                                    @php($dateId = 'carol-inspection-'.$signal['recommendation_id'].'-'.$room['id'])
                                    <fieldset data-carol-inspection-room>
                                        <legend>{{ $room['name'] }}</legend>
                                        <input type="hidden" name="rooms[{{ $room['id'] }}][starts_at]" value="{{ $defaultInspectionStart->format('Y-m-d\\TH:i') }}" data-carol-inspection-start>
                                        <div class="report-date-field carol-inspection-date" data-booking-date-calendar data-inline-calendar data-calendar-label="Choose inspection date for {{ $room['name'] }}" data-min-date="{{ $defaultInspectionStart->toDateString() }}">
                                            <span id="{{ $dateId }}-label">Inspection date</span>
                                            <input type="date" value="{{ $defaultInspectionStart->toDateString() }}" min="{{ $defaultInspectionStart->toDateString() }}" aria-labelledby="{{ $dateId }}-label" data-date-input required>
                                            <button type="button" class="report-date-trigger" data-date-trigger="arrival" aria-expanded="false" aria-controls="{{ $dateId }}-calendar" aria-labelledby="{{ $dateId }}-label {{ $dateId }}-value" hidden>
                                                <span id="{{ $dateId }}-value" class="report-date-value" data-date-value>{{ $defaultInspectionStart->format('M j, Y') }}</span>
                                                <svg viewBox="0 0 20 20" aria-hidden="true"><rect x="3" y="5" width="14" height="12" rx="2"/><path d="M6 3v4m8-4v4M3 9h14"/></svg>
                                            </button>
                                            <div id="{{ $dateId }}-calendar" class="report-date-calendar" data-date-calendar="arrival" role="group" hidden></div>
                                        </div>
                                        <div class="carol-inspection-time-window">
                                            <label>Start time<input type="time" value="{{ $defaultInspectionStart->format('H:i') }}" min="{{ $defaultInspectionStart->format('H:i') }}" data-carol-inspection-time required></label>
                                            <label>Duration<select name="rooms[{{ $room['id'] }}][duration_hours]" required><option value="1">1 hour</option><option value="2" selected>2 hours</option><option value="4">4 hours</option></select></label>
                                        </div>
                                    </fieldset>
                                @endforeach
                            </div>
                            <p class="carol-maintenance-dialog-error" data-carol-modal-error role="alert" tabindex="-1" hidden></p>
                        </div>
                        <div class="carol-maintenance-dialog-actions carol-inspection-footer">
                            <button class="carol-action-button" type="button" data-carol-dialog-close>Cancel</button>
                            <button class="carol-action-button is-primary" type="submit">Schedule inspections</button>
                        </div>
                    </form>
                </dialog>
            @elseif($kind === 'carol_repair_cost_review')
                <div class="carol-maintenance-summary">
                    <div class="carol-maintenance-cause"><strong>Recorded repair costs</strong><p>₱{{ $signal['recorded_total'] }} across {{ $signal['costed_count'] }} costed repairs</p><span>{{ $signal['repair_count'] }} completed records · last 30 days</span></div>
                    <div class="carol-maintenance-evidence"><strong>Evidence from completed work orders</strong><ul>
                        @foreach($signal['evidence_items'] as $item)
                            <li><b>{{ $item['room'] }} · {{ $item['date'] }}@if($item['cost'] !== null) · ₱{{ $item['cost'] }}@endif</b><span>{{ $item['note'] }}</span></li>
                        @endforeach
                    </ul></div>
                </div>
                <p class="carol-recommendation-copy"><strong>Suggested next step:</strong> {{ $signal['inspection_step'] }}</p>
                <small class="carol-maintenance-review-note">Review only · CAROL has not decided that replacement is cheaper. Applying creates a quote follow-up; it does not spend or deduct funds.</small>
                <div class="carol-recommendation-actions" data-carol-actions>
                    <form method="POST" action="{{ route('admin.decision-support.maintenance.quote-review', $signal['recommendation_id']) }}" data-carol-action>
                        @csrf
                        <input type="hidden" name="signature" value="{{ $signal['signature'] }}">
                        <button class="carol-action-button is-primary" type="submit">Apply suggestion</button>
                    </form>
                    <form method="POST" action="{{ route('admin.decision-support.maintenance.discard', $signal['recommendation_id']) }}" data-carol-action>
                        @csrf
                        <input type="hidden" name="signature" value="{{ $signal['signature'] }}">
                        <button class="carol-action-button" type="submit">Discard</button>
                    </form>
                </div>
                <div class="carol-action-result" data-carol-result role="status" aria-live="polite" hidden></div>
                <button class="carol-action-button carol-next-button" type="button" data-carol-next hidden>Next recommendation</button>
            @elseif($kind === 'carol_maintenance_active')
                <div class="carol-maintenance-cause"><strong>Possible cause</strong><p>{{ $signal['possible_cause'] }}</p><span>{{ $signal['confidence'] }} confidence</span></div>
                <ul class="carol-maintenance-active-orders">
                    @foreach($signal['work_orders'] as $order)
                        <li>
                            <div class="carol-maintenance-order-copy"><b>{{ $order['room'] }}</b><span>Work order #{{ $order['id'] }} · {{ $order['status'] }}</span></div>
                            @if($order['status'] === 'Pending')
                                <form method="POST" action="{{ route('admin.room-operations.update', $order['id']) }}" data-carol-action data-carol-workflow="start">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="in_progress">
                                    <button class="carol-action-button" type="submit">Start inspection</button>
                                </form>
                            @elseif($order['status'] === 'In progress')
                                <button class="carol-action-button is-primary" type="button" data-carol-open-repair data-repair-url="{{ route('admin.room-operations.closeout', $order['id']) }}" data-repair-room="{{ $order['room'] }}" data-repair-order="{{ $order['id'] }}" aria-haspopup="dialog">Record repair</button>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <small class="carol-maintenance-review-note">Keep each order open until its inspection and any repair are complete.</small>
                <dialog class="carol-maintenance-dialog" data-carol-maintenance-dialog data-carol-repair-dialog aria-labelledby="carol-repair-title-{{ $signal['recommendation_id'] }}">
                    <form method="POST" action="{{ route('admin.room-operations.closeout', $signal['work_orders'][0]['id']) }}" data-carol-action data-carol-workflow="closeout" data-carol-closeout-form>
                        @csrf
                        <header class="carol-maintenance-dialog-head">
                            <div><p class="admin-kicker">CAROL · REPAIR RECORD</p><h2 id="carol-repair-title-{{ $signal['recommendation_id'] }}">Record repair · <span data-carol-repair-room>{{ $signal['work_orders'][0]['room'] }}</span></h2><p class="carol-maintenance-dialog-order">Work order #<span data-carol-repair-order>{{ $signal['work_orders'][0]['id'] }}</span></p></div>
                            <button class="carol-maintenance-dialog-close" type="button" data-carol-dialog-close aria-label="Close repair record">×</button>
                        </header>
                        <div class="carol-maintenance-dialog-body">
                            <p>Record the confirmed cause, work performed, and actual cost. The selected fund is charged when you save.</p>
                            <label>Confirmed cause<textarea name="verified_cause" rows="2" maxlength="2000" placeholder="What did the inspection confirm?" required autofocus></textarea></label>
                            <label>Repair performed<textarea name="repair_performed" rows="3" maxlength="4000" placeholder="Describe the repair completed" required></textarea></label>
                            <div class="carol-maintenance-cost-row">
                                <label>Actual cost<input type="number" name="actual_cost" min="0" max="999999999999.99" step="0.01" placeholder="0.00" required></label>
                                <label>Purchase source<select name="purchase_source" required><option value="Business Funds">Business Funds</option><option value="Personal Funds">Personal Funds</option><option value="Donation">Donation</option><option value="Other">Other</option></select></label>
                            </div>
                            <div class="carol-maintenance-cost-row">
                                <label>Supplier <span>Optional</span><input type="text" name="supplier" maxlength="160"></label>
                                <label>Receipt number <span>Optional</span><input type="text" name="receipt_number" maxlength="100"></label>
                            </div>
                            <p class="carol-maintenance-dialog-error" data-carol-modal-error role="alert" hidden></p>
                            <div class="carol-maintenance-dialog-actions">
                                <button class="carol-action-button" type="button" data-carol-dialog-close>Cancel</button>
                                <button class="carol-action-button is-primary" type="submit">Record repair and cost</button>
                            </div>
                        </div>
                    </form>
                </dialog>
            @elseif($kind === 'carol_quote_followup_active')
                <ul class="carol-maintenance-active-orders">
                    @foreach($signal['work_orders'] as $order)
                        <li>
                            <div class="carol-maintenance-order-copy"><b>{{ $order['room'] }}</b><span>Work order #{{ $order['id'] }} · {{ $order['status'] }} · {{ $order['kind'] }}</span></div>
                            <form method="POST" action="{{ route('admin.room-operations.update', $order['id']) }}" data-carol-action data-carol-workflow="start">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $order['status'] === 'Pending' ? 'in_progress' : 'complete' }}">
                                <button class="carol-action-button{{ $order['status'] === 'Pending' ? '' : ' is-primary' }}" type="submit">{{ $order['status'] === 'Pending' ? 'Start follow-up' : 'Complete follow-up' }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <small class="carol-maintenance-review-note">Keep this follow-up open while you gather and review a vendor quote. Completing it does not post a purchase or fund deduction.</small>
                <div class="carol-action-result" data-carol-result role="status" aria-live="polite" hidden></div>
                <button class="carol-action-button carol-next-button" type="button" data-carol-next hidden>Next recommendation</button>
            @elseif($kind)
                @if(!empty($signal['recommendation']))<p class="carol-recommendation-copy">{{ $signal['recommendation'] }}</p>@endif
                @if(!empty($signal['rule']))<small>{{ $signal['rule'] }}</small>@endif
                <div class="carol-recommendation-actions" data-carol-actions>
                    <form method="POST" action="{{ $kind === 'unpaid_hold_payment_reminder' ? route('admin.decision-support.payment-reminder', 'apply') : route('admin.decision-support.recommendations.confirm', $kind) }}" data-carol-action data-carol-confirm-suggestion data-carol-confirm-kind="{{ $kind }}">
                        @csrf
                        @if(!empty($signal['room_id']))<input type="hidden" name="room_id" value="{{ $signal['room_id'] }}">@endif
                        @if($kind !== 'unpaid_hold_payment_reminder')<input type="hidden" name="signature" value="{{ $signal['signature'] }}">@endif
                        <button class="carol-action-button is-primary" type="submit">Confirm suggestion</button>
                    </form>
                    @if($kind === 'unpaid_hold_payment_reminder')
                        <form method="POST" action="{{ route('admin.decision-support.payment-reminder', 'dismiss') }}" data-carol-action>
                            @csrf
                            <button class="carol-action-button" type="submit">Dismiss</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.decision-support.recommendations.dismiss', $kind) }}" data-carol-action>
                            @csrf
                            <input type="hidden" name="signature" value="{{ $signal['signature'] }}">
                            @if(!empty($signal['room_id']))<input type="hidden" name="room_id" value="{{ $signal['room_id'] }}">@endif
                            <button class="carol-action-button" type="submit">Dismiss</button>
                        </form>
                    @endif
                </div>
                <div class="carol-action-result" data-carol-result role="status" aria-live="polite" hidden></div>
                <button class="carol-action-button carol-next-button" type="button" data-carol-next hidden>Next recommendation</button>
            @else
                <small class="carol-readonly-note">This signal is temporarily read-only while dashboard data is restored.</small>
                <button class="carol-action-button" type="button" data-carol-next>Dismiss</button>
            @endif
        </section>
    @empty
        <p class="empty-copy" data-carol-no-recommendations>No operational rules were triggered by the current data.</p>
    @endforelse

    <p class="empty-copy" data-carol-filter-empty hidden></p>

    @if($signals->isNotEmpty())
        <p class="empty-copy" data-carol-caught-up hidden>No more CAROL recommendations need review.</p>
    @endif

    <dialog class="carol-confirm-dialog" data-carol-confirm-dialog aria-labelledby="carol-confirm-title">
        <div class="carol-confirm-dialog-content">
            <p class="admin-kicker">CAROL · CONFIRM ACTION</p>
            <h2 id="carol-confirm-title">Before you continue</h2>
            <p class="carol-confirm-recommendation" data-carol-confirm-recommendation></p>
            <p data-carol-confirm-message></p>
            <div class="carol-confirm-actions">
                <button class="carol-action-button" type="button" data-carol-confirm-cancel>Go back</button>
                <button class="carol-action-button is-primary" type="button" data-carol-confirm-continue>Continue</button>
            </div>
        </div>
    </dialog>
</div>

@once
    <script src="{{ asset('js/carol-recommendations.js') }}?v={{ filemtime(public_path('js/carol-recommendations.js')) }}" defer></script>
@endonce
