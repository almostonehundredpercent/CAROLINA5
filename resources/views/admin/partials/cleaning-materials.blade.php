<dialog class="dashboard-detail-dialog cleaning-materials-dialog" id="cleaning-materials-dialog" aria-labelledby="cleaning-materials-title">
    <div class="dashboard-detail-shell">
        <header class="dashboard-detail-header">
            <div><p class="admin-kicker" data-cleaning-room-label></p><h2 id="cleaning-materials-title">Record cleaning materials</h2></div>
            <form method="dialog"><button class="dashboard-detail-close" aria-label="Close">×</button></form>
        </header>
        <div class="dashboard-detail-body">
            <details class="cleaning-tool-section">
                <summary><strong>Reusable cleaning tools</strong></summary>
                <p>Choose the tools to lend to this room. They return automatically when cleaning ends.</p>
                <form method="POST" data-cleaning-tools-form>
                    @csrf
                <ul class="cleaning-tool-list">
                    @forelse($cleaningTools as $tool)
                        <li data-cleaning-tool="{{ $cleaningToolLoans->get($tool->id, collect())->pluck('room_id')->join(',') }}">
                            <label><input type="checkbox" name="tool_ids[]" value="{{ $tool->id }}" data-tool-stock="{{ $tool->stock }}" disabled> <strong>{{ $tool->name }}</strong></label>
                            <small>{{ number_format($tool->stock) }} in stockroom</small>
                            <span class="cleaning-material-stock" data-tool-loan-status></span>
                        </li>
                    @empty
                        <li>No reusable cleaning tools in inventory.</li>
                    @endforelse
                </ul>
                    <button type="submit" class="status-select" disabled>Assign selected tools</button>
                </form>
            </details>
            <section class="cleaning-consumables-section">
            <h3 class="cleaning-consumables-heading">Consumables used</h3>
            @if($cleaningMaterials->isEmpty())
                <p>No cleaning consumables yet. Add them under Inventory → Add stock item first.</p>
                <a class="status-select" href="{{ route('admin.inventory') }}#add-stock-item">Open inventory</a>
            @else
                <form method="POST" data-cleaning-materials-form>
                    @csrf
                    <input type="hidden" name="submission" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <p>Enter the amount used. Saving permanently deducts it from the stockroom.</p>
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
