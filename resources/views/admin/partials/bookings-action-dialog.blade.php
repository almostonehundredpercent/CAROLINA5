<button type="button" data-popup="bk-action-dialog" data-bk-action-trigger hidden></button>
<x-admin.modal id="bk-action-dialog" icon="▤">
    <x-slot:title>Change booking status</x-slot:title>
    <x-slot:description>Review the details before saving.</x-slot:description>
    <form method="POST" data-popup-form data-bk-action-form>
        @csrf
        <input type="hidden" name="_method" value="PATCH">
        <input type="hidden" name="action" disabled>
        <label data-bk-status-field>Booking status
            <select name="status"><option value="pending">Pending</option><option value="confirmed">Confirmed</option><option value="cancelled">Cancelled</option></select>
            <small data-field-error="status"></small>
        </label>
        <label data-bk-reason hidden>Reason (optional)
            <select name="cancellation_reason" disabled><option value="">Select reason</option><option>Guest requested cancellation</option><option>Duplicate booking</option><option>Other</option></select>
            <small data-field-error="cancellation_reason"></small>
        </label>
        <label data-bk-note>Note (optional)<textarea name="staff_note" maxlength="500"></textarea><small data-field-error="staff_note"></small></label>
        <p class="popup-warning bk-warning" data-bk-warning hidden></p>
        <p data-form-error role="alert"></p>
        <footer><button class="bk-button" type="button" data-popup-close>Cancel</button><button class="bk-button bk-primary" type="submit">Save changes</button></footer>
    </form>
</x-admin.modal>
