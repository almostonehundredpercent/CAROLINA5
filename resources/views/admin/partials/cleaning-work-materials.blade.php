<div data-cleaning-setup>
    <input type="hidden" name="cleaning_review_room" value="{{ old('cleaning_review_room') }}">
    <button type="button" class="ops-link btn-secondary" data-cleaning-setup-open aria-haspopup="dialog" aria-controls="cleaning-work-materials" disabled>Materials… <span data-material-count hidden></span></button>
    <span data-cleaning-setup-summary aria-live="polite"></span>
    @error('cleaning_review_room') <p role="alert">{{ $message }}</p> @enderror
    <dialog id="cleaning-work-materials" class="dashboard-detail-dialog cleaning-materials-dialog" data-cleaning-planner aria-labelledby="cleaning-work-materials-title">
        <div class="dashboard-detail-shell">
            <header class="dashboard-detail-header">
                <div><p class="admin-kicker" data-cleaning-room-label></p><h2 id="cleaning-work-materials-title">Record cleaning materials</h2></div>
                <button type="button" class="dashboard-detail-close" data-cleaning-setup-close aria-label="Close">×</button>
            </header>
            <div class="dashboard-detail-body" data-cleaning-materials-form>
                @include('admin.partials.cleaning-material-panels', [
                    'planning' => true,
                    'cleaningTools' => $cleaningSetupItems->where('category', 'cleaning'),
                    'cleaningMaterials' => $cleaningSetupItems->where('category', 'cleaning_consumables'),
                ])
                <div class="cleaning-materials-actions" style="grid-column:1 / -1">
                    <button type="button" class="status-select" data-cleaning-setup-close>Cancel</button>
                    <button type="button" class="status-select" data-cleaning-setup-none>No materials needed</button>
                    <button type="button" class="cleaning-materials-save" data-cleaning-setup-apply disabled>Confirm assignment and usage</button>
                </div>
            </div>
        </div>
    </dialog>
</div>
<script defer src="{{ asset('js/frontdesk-cleaning-materials.js') }}?v={{ filemtime(public_path('js/frontdesk-cleaning-materials.js')) }}"></script>
<script defer src="{{ asset('js/cleaning-work-materials.js') }}?v={{ filemtime(public_path('js/cleaning-work-materials.js')) }}"></script>
