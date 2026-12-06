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
                    <fieldset><legend>{{ $heading }}</legend>
                        <p>{{ $category === 'cleaning' ? 'Returned automatically after cleaning.' : 'Deducted when work starts.' }}</p>
                        @forelse($cleaningSetupItems->where('category', $category) as $item)
                            <label><span>{{ $item->name }} <small>{{ number_format($item->stock) }} {{ $item->unit }} in stock</small></span>
                                <input type="number" name="cleaning_plan[{{ $item->id }}]" min="0" max="{{ min(1000000, $item->stock) }}" value="{{ old('cleaning_plan.'.$item->id, 0) }}" @disabled($item->stock <= 0) inputmode="numeric">
                            </label>
                        @empty
                            <p>No items in this category.</p>
                        @endforelse
                    </fieldset>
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
