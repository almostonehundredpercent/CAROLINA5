<dialog class="dashboard-detail-dialog carol-work-order-dialog" id="carol-work-order-dialog" aria-labelledby="carol-work-order-title">
    <div class="dashboard-detail-shell">
        <header class="dashboard-detail-header">
            <div>
                <p class="admin-kicker">CAROL · WORK ORDER</p>
                <h2 id="carol-work-order-title" data-carol-work-order-title>Review work order</h2>
                <p><span data-carol-work-order-room></span> · Work order #<span data-carol-work-order-id></span></p>
            </div>
            <button class="dashboard-detail-close" type="button" data-carol-work-order-close aria-label="Close work order">×</button>
        </header>
        <div class="dashboard-detail-body carol-work-order-body">
            <div class="dashboard-detail-metrics carol-work-order-metrics">
                <div><small>Status</small><strong data-carol-work-order-status></strong></div>
                <div><small>Priority</small><strong data-carol-work-order-priority></strong></div>
                <div><small>Scheduled window</small><strong data-carol-work-order-schedule></strong></div>
            </div>
            <section class="dashboard-detail-section carol-work-order-issue">
                <h3>Reported work</h3>
                <p data-carol-work-order-problem></p>
            </section>
            <section class="carol-work-order-guidance">
                <div><strong>Why CAROL flagged it</strong><p data-carol-work-order-evidence></p></div>
                <div><strong>Suggested next step</strong><p data-carol-work-order-recommendation></p></div>
            </section>

            @if(\App\Support\AdminPermissions::allows(auth()->user(), 'room_operations'))
                <form class="carol-work-order-form" data-carol-reschedule-form method="POST" action="" hidden>
                    @csrf
                    @method('PATCH')
                    <h3>Change the work window</h3>
                    <div class="carol-work-order-window-fields">
                        <fieldset>
                            <legend>Start (Manila)</legend>
                            <div class="carol-work-order-date-time">
                                <label>Date<input type="date" data-carol-work-order-start-date required></label>
                                <label>Time<input type="time" step="60" data-carol-work-order-start-time required></label>
                            </div>
                            <input type="hidden" name="starts_at" data-carol-work-order-start>
                        </fieldset>
                        <fieldset>
                            <legend>End (Manila)</legend>
                            <div class="carol-work-order-date-time">
                                <label>Date<input type="date" data-carol-work-order-end-date required></label>
                                <label>Time<input type="time" step="60" data-carol-work-order-end-time required></label>
                            </div>
                            <input type="hidden" name="ends_at" data-carol-work-order-end>
                        </fieldset>
                    </div>
                    <p class="carol-work-order-note">The new time is checked against room bookings and other work before it is saved.</p>
                    <button class="carol-work-order-primary" type="submit">Save new schedule</button>
                </form>

                <div class="carol-work-order-actions">
                    <form class="carol-work-order-form" data-carol-start-form method="POST" action="" hidden>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="in_progress">
                        <p>Ready to begin this work order?</p>
                        <button class="carol-work-order-primary" type="submit">Start work</button>
                    </form>
                    <form class="carol-work-order-form" data-carol-cleaning-complete-form method="POST" action="" hidden>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="complete">
                        <p>Confirm the room cleaning is finished.</p>
                        <button class="carol-work-order-primary" type="submit">Mark cleaning complete</button>
                    </form>
                    <form class="carol-work-order-form" data-carol-generic-complete-form method="POST" action="" hidden>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="complete">
                        <p>Confirm this follow-up is finished.</p>
                        <button class="carol-work-order-primary" type="submit">Complete follow-up</button>
                    </form>
                </div>

                <form class="carol-work-order-form" data-carol-repair-closeout-form method="POST" action="" hidden>
                    @csrf
                    <h3>Record the repair result</h3>
                    <div class="carol-work-order-fields">
                        <label>Verified cause<input name="verified_cause" maxlength="2000" required></label>
                        <label>Repair performed<input name="repair_performed" maxlength="4000" required></label>
                        <label>Actual cost (₱)<input type="number" name="actual_cost" min="0" max="999999999999.99" step="0.01" required></label>
                        <label>Purchase source<select name="purchase_source" required><option value="Business Funds">Business Funds</option><option value="Personal Funds">Personal Funds</option><option value="Donation">Donation</option><option value="Other">Other</option></select></label>
                        <label>Supplier (optional)<input name="supplier" maxlength="160"></label>
                        <label>Receipt number (optional)<input name="receipt_number" maxlength="100"></label>
                    </div>
                    <p class="carol-work-order-note">Saving completes the repair and records this cost against the selected fund once.</p>
                    <button class="carol-work-order-primary" type="submit">Record result and complete</button>
                </form>
                <p class="carol-work-order-error" data-carol-work-order-error role="alert" hidden></p>
                <p class="carol-work-order-success" data-carol-work-order-success role="status" hidden></p>
            @else
                <p class="carol-work-order-note">You can review this work order, but your account does not have access to update room operations.</p>
            @endif
        </div>
    </div>
</dialog>
