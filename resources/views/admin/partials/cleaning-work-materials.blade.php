<div data-cleaning-setup>
    <button type="button" class="ops-link" data-cleaning-setup-open aria-haspopup="dialog" aria-controls="cleaning-work-materials">Select cleaning materials</button>
    <span data-cleaning-setup-summary aria-live="polite"></span>
    <dialog id="cleaning-work-materials" class="inventory-restock-dialog cleaning-work-materials" aria-labelledby="cleaning-work-materials-title">
        <div class="inventory-restock-dialog-head">
            <h2 id="cleaning-work-materials-title">Select cleaning materials</h2>
            <button type="button" data-cleaning-setup-close aria-label="Cancel">×</button>
        </div>
        <div class="inventory-restock-dialog-body">
            <p>Stock updates when you start work, not when you schedule it.</p>
            <div class="cleaning-work-materials-grid">
                @foreach(['cleaning' => 'Reusable cleaning tools', 'cleaning_consumables' => 'Consumables'] as $category => $heading)
                    <section><h3>{{ $heading }}</h3>
                        <p>{{ $category === 'cleaning' ? 'Returned automatically after cleaning.' : 'Deducted when work starts.' }}</p>
                        <div class="dashboard-detail-table-wrap"><table class="dashboard-detail-table">
                            <thead><tr><th scope="col">Item</th><th scope="col">Quantity</th><th scope="col">Stock</th></tr></thead>
                            <tbody>
                        @forelse($cleaningSetupItems->where('category', $category) as $item)
                            <tr><th scope="row">{{ $item->name }}</th>
                                <td><div class="cleaning-materials-stepper">
                                    <button type="button" data-setup-step="-1" aria-label="Decrease {{ $item->name }}">−</button>
                                    <input type="number" name="cleaning_plan[{{ $item->id }}]" aria-label="Quantity of {{ $item->name }}" min="0" max="{{ min(1000000, $item->stock) }}" value="{{ old('cleaning_plan.'.$item->id, 0) }}" @disabled($item->stock <= 0) inputmode="numeric">
                                    <button type="button" data-setup-step="1" aria-label="Increase {{ $item->name }}">+</button>
                                </div></td>
                                <td><span class="cleaning-work-stock">{{ number_format($item->stock) }} {{ match ($item->unit) { 'Milliliter' => 'mL', 'Piece' => 'pcs', default => $item->unit } }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3">No items in this category.</td></tr>
                        @endforelse
                            </tbody>
                        </table></div>
                    </section>
                @endforeach
            </div>
            <div class="cleaning-work-materials-actions">
                <button type="button" class="ops-link" data-cleaning-setup-close>Cancel</button>
                <button type="button" class="ops-work-action" data-cleaning-setup-apply>Use selected materials</button>
            </div>
        </div>
    </dialog>
</div>
<script defer src="{{ asset('js/cleaning-work-materials.js') }}?v={{ filemtime(public_path('js/cleaning-work-materials.js')) }}"></script>
