@php($balanceDialogId = 'remaining-balance-'.($dialogContext ?? 'booking').'-'.$booking->id)
<button class="balance-due-link" type="button" data-balance-dialog-open="{{ $balanceDialogId }}">Balance due</button>
<dialog class="balance-due-dialog" id="{{ $balanceDialogId }}" aria-labelledby="{{ $balanceDialogId }}-title">
    <section>
        <p class="admin-kicker">BALANCE DUE</p>
        <h2 id="{{ $balanceDialogId }}-title">Remaining balance</h2>
        <strong>₱{{ number_format($balance, 2) }}</strong>
        @if(\App\Support\AdminPermissions::allows(auth()->user(), 'payments'))
            <form class="balance-receive-payment" method="POST" action="{{ route('admin.bookings.payment', $booking) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="amount" value="{{ number_format($balance, 2, '.', '') }}">
                <label>Payment received through
                    <select name="payment_method" required>
                        <option value="">Choose method</option>
                        <option value="cash">Cash</option>
                        <option value="gcash">GCash (received and verified)</option>
                    </select>
                </label>
                <label class="balance-payment-confirm"><input type="checkbox" required> I confirm receipt of ₱{{ number_format($balance, 2) }}.</label>
                <button class="balance-receive-button" type="submit">Confirm payment received &amp; mark paid</button>
            </form>
        @endif
        <form method="dialog"><button class="balance-dialog-close" type="submit">Close</button></form>
    </section>
</dialog>
