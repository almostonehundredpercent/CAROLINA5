<dialog class="dashboard-detail-dialog cleaning-materials-dialog" id="cleaning-materials-dialog" aria-labelledby="cleaning-materials-title">
    <div class="dashboard-detail-shell">
        <header class="dashboard-detail-header">
            <div><p class="admin-kicker" data-cleaning-room-label></p><h2 id="cleaning-materials-title">Record cleaning materials</h2></div>
            <form method="dialog"><button class="dashboard-detail-close" aria-label="Close">×</button></form>
        </header>
        <div class="dashboard-detail-body">
            @if($cleaningMaterials->isEmpty())
                <p>No cleaning consumables yet. Add them under Inventory → Add stock item first.</p>
                <a class="status-select" href="{{ route('admin.inventory') }}#add-stock-item">Open inventory</a>
            @else
                <form method="POST" data-cleaning-materials-form>
                    @csrf
                    <input type="hidden" name="submission" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <p>Only the amounts you record are deducted from the stockroom. Borrowed cleaning tools are not affected.</p>
                    <div class="dashboard-detail-table-wrap">
                        <table class="dashboard-detail-table">
                            <thead><tr><th scope="col">Cleaning material</th><th scope="col">Quantity used</th><th scope="col">In stock</th></tr></thead>
                            <tbody>
                            @foreach($cleaningMaterials as $material)
                                <tr data-cleaning-item data-unit="{{ $material->unit }}">
                                    <td><label><input type="checkbox" data-cleaning-select @disabled($material->stock < 1)> {{ $material->name }}</label><small>{{ $material->unit }}</small></td>
                                    <td><div class="cleaning-materials-stepper">
                                        <button type="button" data-cleaning-step="-1" aria-label="Decrease {{ $material->name }}" disabled>−</button>
                                        <input type="number" name="quantities[{{ $material->id }}]" aria-label="Quantity used: {{ $material->name }}" min="1" max="{{ min(1000000, $material->stock) }}" value="1" disabled required>
                                        <button type="button" data-cleaning-step="1" aria-label="Increase {{ $material->name }}" disabled>+</button>
                                    </div></td>
                                    <td>{{ number_format($material->stock) }} {{ $material->unit }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <label class="cleaning-materials-notes">Cleaning notes (optional)<textarea name="notes" rows="2" maxlength="140"></textarea></label>
                    <p><strong>Usage summary</strong> <output data-cleaning-summary aria-live="polite">No materials selected</output></p>
                    <div class="cleaning-materials-actions">
                        <button class="status-select" type="button" data-cleaning-cancel>Cancel</button>
                        <button class="frontdesk-walkin" type="submit" disabled>Save usage</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</dialog>
<script defer src="{{ asset('js/frontdesk-cleaning-materials.js') }}?v={{ filemtime(public_path('js/frontdesk-cleaning-materials.js')) }}"></script>
