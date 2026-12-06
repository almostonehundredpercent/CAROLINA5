<dialog class="dashboard-detail-dialog cleaning-materials-dialog" id="cleaning-materials-dialog" aria-labelledby="cleaning-materials-title">
    <div class="dashboard-detail-shell">
        <header class="dashboard-detail-header">
            <div><p class="admin-kicker" data-cleaning-room-label></p><h2 id="cleaning-materials-title">Record cleaning materials</h2></div>
            <form method="dialog"><button class="dashboard-detail-close" aria-label="Close">×</button></form>
        </header>
        <form class="dashboard-detail-body" method="POST" data-cleaning-materials-form>
            @csrf
            <input type="hidden" name="submission" value="{{ \Illuminate\Support\Str::uuid() }}">
            @include('admin.partials.cleaning-material-panels')
                    <div class="cleaning-materials-actions" style="grid-column:1 / -1">
                        <button class="status-select" type="button" data-cleaning-cancel>Cancel</button>
                        <button class="cleaning-materials-save" type="submit" disabled>Confirm assignment and usage</button>
                    </div>
        </form>
    </div>
</dialog>
<script defer src="{{ asset('js/frontdesk-cleaning-materials.js') }}?v={{ filemtime(public_path('js/frontdesk-cleaning-materials.js')) }}"></script>
