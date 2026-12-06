<dialog class="dashboard-detail-dialog cleaning-materials-dialog" id="cleaning-materials-dialog" aria-labelledby="cleaning-materials-title">
    <div class="dashboard-detail-shell">
        <header class="dashboard-detail-header">
            <div><p class="admin-kicker" data-cleaning-room-label></p><h2 id="cleaning-materials-title">Record cleaning materials</h2></div>
            <form method="dialog"><button class="dashboard-detail-close" aria-label="Close">×</button></form>
        </header>
        <div class="dashboard-detail-body">
            <section class="cleaning-tool-section" aria-labelledby="cleaning-tools-title">
                <h3 id="cleaning-tools-title" class="cleaning-consumables-heading">Reusable cleaning tools</h3>
                <p class="cleaning-panel-description">Set the total needed. Tools return automatically when cleaning ends.</p>
                <form method="POST" data-cleaning-tools-form>
                    @csrf
                <div class="dashboard-detail-table-wrap">
                    <table class="dashboard-detail-table">
                    <thead><tr><th scope="col">Cleaning tool</th><th scope="col">Quantity to loan</th><th scope="col">Available stock</th></tr></thead>
                    <tbody>
                    @forelse($cleaningTools as $tool)
                        <tr data-cleaning-tool="{{ $cleaningToolLoans->get($tool->id, collect())->pluck('quantity', 'room_id')->toJson() }}" data-tool-stock="{{ $tool->stock }}">
                            <td><div class="cleaning-material-label cleaning-tool-label"><span><strong>{{ $tool->name }}</strong><small data-tool-loan-status></small></span></div></td>
                            <td><div class="cleaning-materials-stepper">
                                <input type="hidden" name="tool_ids[]" value="{{ $tool->id }}" disabled>
                                <button type="button" data-tool-step="-1" aria-label="Decrease {{ $tool->name }}" disabled>−</button>
                                <input type="number" inputmode="numeric" name="tool_quantities[{{ $tool->id }}]" aria-label="Total {{ $tool->name }} to loan" min="0" value="0" disabled>
                                <button type="button" data-tool-step="1" aria-label="Increase {{ $tool->name }}" disabled>+</button>
                            </div></td>
                            <td><span class="cleaning-material-stock">{{ $tool->stock ? number_format($tool->stock).' pcs' : 'None available' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3">No reusable cleaning tools in inventory.</td></tr>
                    @endforelse
                    </tbody>
                    </table>
                </div>
                    <div class="cleaning-materials-actions"><button type="submit" class="cleaning-materials-save" disabled>Assign selected tools</button></div>
                </form>
            </section>
            <section class="cleaning-consumables-section">
            <h3 class="cleaning-consumables-heading">Consumables used</h3>
            @if($cleaningMaterials->isEmpty())
                <p>No cleaning consumables yet. Add them under Inventory → Add stock item first.</p>
                <a class="status-select" href="{{ route('admin.inventory') }}#add-stock-item">Open inventory</a>
            @else
                <form method="POST" data-cleaning-materials-form>
                    @csrf
                    <input type="hidden" name="submission" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <p class="cleaning-panel-description">Enter the amount used. Saving permanently deducts it from the stockroom.</p>
                    <div class="dashboard-detail-table-wrap">
                        <table class="dashboard-detail-table">
                            <thead><tr><th scope="col">Cleaning material</th><th scope="col">Quantity used</th><th scope="col">Available stock</th></tr></thead>
                            <tbody>
                            @foreach($cleaningMaterials as $material)
                                @php
                                    $available = max(0, $material->stock - $material->reserved);
                                    $unitLabel = match ($material->unit) { 'Milliliter' => 'mL', 'Piece' => 'pcs', default => $material->unit };
                                @endphp
                                <tr data-cleaning-item data-unit="{{ $unitLabel }}">
                                    <td>
                                        <label class="cleaning-material-label">
                                            <input type="checkbox" data-cleaning-select @disabled($available < 1)>
                                            <span><strong>{{ $material->name }}</strong><small>{{ $unitLabel }}</small></span>
                                        </label>
                                    </td>
                                    <td><div class="cleaning-materials-stepper">
                                        <button type="button" data-cleaning-step="-1" aria-label="Decrease {{ $material->name }}" disabled>−</button>
                                        <input type="number" inputmode="numeric" name="quantities[{{ $material->id }}]" aria-label="Quantity used: {{ $material->name }}" min="0" max="{{ min(1000000, $available) }}" value="0" @disabled($available < 1)>
                                        <button type="button" data-cleaning-step="1" aria-label="Increase {{ $material->name }}" @disabled($available < 1)>+</button>
                                    </div></td>
                                    <td><span class="cleaning-material-stock">{{ $available ? number_format($available).' '.$unitLabel : 'None available' }}</span></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <label class="cleaning-materials-notes">Cleaning notes (optional)<textarea name="notes" rows="2" maxlength="140" placeholder="e.g., Bathroom and floors disinfected, trash bins replaced."></textarea></label>
                    <div class="cleaning-materials-summary" aria-live="polite">
                        <div><strong>Usage summary</strong><output data-cleaning-count>No materials selected</output></div>
                        <div><strong>Total deduction</strong><output data-cleaning-summary>—</output></div>
                    </div>
                    <div class="cleaning-materials-actions">
                        <button class="status-select" type="button" data-cleaning-cancel>Cancel</button>
                        <button class="cleaning-materials-save" type="submit" disabled>Save usage</button>
                    </div>
                </form>
            @endif
            </section>
        </div>
    </div>
</dialog>
<script defer src="{{ asset('js/frontdesk-cleaning-materials.js') }}?v={{ filemtime(public_path('js/frontdesk-cleaning-materials.js')) }}"></script>
