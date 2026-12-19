<dialog class="admin-confirm-dialog" id="admin-confirm-dialog" aria-labelledby="admin-confirm-title" aria-describedby="admin-confirm-message">
    <div class="admin-confirm-card">
        <span class="admin-confirm-mark" aria-hidden="true">✓</span>
        <p class="admin-confirm-kicker">CONFIRM CHECK-IN</p>
        <h2 id="admin-confirm-title">Check in this guest?</h2>
        <p id="admin-confirm-message"></p>
        @if($showCheckoutPayment ?? false)
            <fieldset class="admin-confirm-payment" data-confirm-payment hidden disabled aria-describedby="checkout-payment-help">
                <legend>Additional cash payment <small>· Optional</small></legend>
                <p id="checkout-payment-help">Only record cash already received. Leave both fields blank to check out without an additional payment.</p>
                <div class="admin-confirm-payment-fields">
                    <div>
                        <label for="checkout-payment-amount">Amount received (₱)</label>
                        <input class="input" id="checkout-payment-amount" name="checkout_payment_amount" type="text" inputmode="decimal" autocomplete="off" pattern="[0-9]+([.][0-9]{1,2})?" maxlength="11" placeholder="0.00" data-confirm-payment-amount>
                    </div>
                    <div>
                        <label for="checkout-payment-reason">Reason</label>
                        <input class="input" id="checkout-payment-reason" name="checkout_payment_reason" type="text" autocomplete="off" maxlength="500" placeholder="e.g. Extra towel" data-confirm-payment-reason>
                    </div>
                </div>
            </fieldset>
        @endif
        <div class="admin-confirm-actions">
            <button class="admin-confirm-cancel" type="button" data-confirm-cancel>Cancel</button>
            <button class="admin-confirm-accept" type="button" data-confirm-accept>Check in guest</button>
        </div>
    </div>
</dialog>
<script src="{{ asset('js/admin-confirmations.js') }}?v={{ filemtime(public_path('js/admin-confirmations.js')) }}" defer></script>
<script src="{{ asset('js/admin-balance-dialog.js') }}?v={{ filemtime(public_path('js/admin-balance-dialog.js')) }}" defer></script>
