            <section class="cleaning-tool-section" aria-labelledby="cleaning-tools-title">
                <h3 id="cleaning-tools-title" class="cleaning-consumables-heading">Reusable cleaning tools</h3>
                <p class="cleaning-panel-description">{{ ($planning ?? false) ? 'Choose the tools needed. They return automatically when cleaning ends.' : 'Enter how many more tools to assign. Tools return automatically when cleaning ends.' }}</p>
                <div class="dashboard-detail-table-wrap">
                    <table class="dashboard-detail-table">
                    <thead><tr><th scope="col">Cleaning tool</th><th scope="col">Add to room</th><th scope="col">Available stock</th></tr></thead>
                    <tbody>
                    @forelse($cleaningTools as $tool)
                        <tr data-cleaning-tool="{{ ($cleaningToolLoans ?? collect())->get($tool->id, collect())->pluck('quantity', 'room_id')->toJson() }}" data-tool-stock="{{ $tool->stock }}">
                            <td><div class="cleaning-material-label cleaning-tool-label"><span><strong>{{ $tool->name }}</strong><small data-tool-loan-status></small>
                                @foreach(($cleaningToolLoans ?? collect())->get($tool->id, collect()) as $loan)
                                    @if($loan->generation)
                                        <a hidden data-loan-room="{{ $loan->room_id }}" href="{{ route('admin.room-operations.damage',['pick'=>'cleaning-'.$loan->generation]) }}">Report damage</a>
                                    @endif
                                @endforeach</span></div></td>
                            <td><div class="cleaning-materials-stepper">
                                @unless($planning ?? false)
                                <input type="hidden" name="tool_ids[]" value="{{ $tool->id }}" disabled>
                                <input type="hidden" name="tool_quantities[{{ $tool->id }}]" data-tool-target disabled>
                                @endunless
                                <button type="button" data-tool-step="-1" aria-label="Decrease {{ $tool->name }}" disabled>−</button>
                                <input type="number" inputmode="numeric" aria-label="Additional units of {{ $tool->name }} to assign" min="0" max="{{ min(1000000, $tool->stock) }}" @if($planning ?? false) name="cleaning_plan[{{ $tool->id }}]" value="{{ old('cleaning_plan.'.$tool->id, 0) }}" @disabled($tool->stock < 1) @else value="0" disabled @endif>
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
            </section>
            <section class="cleaning-consumables-section">
            <h3 class="cleaning-consumables-heading">Consumables used</h3>
            @if($cleaningMaterials->isEmpty())
                <p>No cleaning consumables yet. Add them under Inventory → Add stock item first.</p>
                <a class="status-select" href="{{ route('admin.inventory') }}#add-stock-item">Open inventory</a>
            @else
                    <p class="cleaning-panel-description">{{ ($planning ?? false) ? 'Selected amounts are deducted when work starts.' : 'Enter the amount used. Saving permanently deducts it from the stockroom.' }}</p>
                    <div class="dashboard-detail-table-wrap">
                        <table class="dashboard-detail-table">
                            <thead><tr><th scope="col">Cleaning material</th><th scope="col">Quantity used</th><th scope="col">Available stock</th></tr></thead>
                            <tbody>
                            @foreach($cleaningMaterials as $material)
                                @php
                                    $available = max(0, $material->stock - ($material->reserved ?? 0));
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
                                        <input type="number" inputmode="numeric" name="{{ ($planning ?? false) ? 'cleaning_plan' : 'quantities' }}[{{ $material->id }}]" aria-label="Quantity used: {{ $material->name }}" min="0" max="{{ min(1000000, $available) }}" value="{{ ($planning ?? false) ? old('cleaning_plan.'.$material->id, 0) : 0 }}" @disabled($available < 1)>
                                        <button type="button" data-cleaning-step="1" aria-label="Increase {{ $material->name }}" @disabled($available < 1)>+</button>
                                    </div></td>
                                    <td><span class="cleaning-material-stock">{{ $available ? number_format($available).' '.$unitLabel : 'None available' }}</span></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="cleaning-materials-summary" aria-live="polite">
                        <div><strong>Usage summary</strong><output data-cleaning-count>No materials selected</output></div>
                        <div><strong>Total deduction</strong><output data-cleaning-summary>—</output></div>
                    </div>
            @endif
            </section>
