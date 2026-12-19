@php
    $restockDraft = $errors->any() && old('action') === 'receive' && old('item_id')
        ? array_filter(\Illuminate\Support\Arr::only(session()->getOldInput(), [
            'item_id', 'amount', 'movement_date', 'unit_price', 'purchase_source', 'supplier', 'receipt_number',
        ]), 'is_scalar')
        : [];
    $transferDraft = $errors->any() && old('action') === 'assign'
        ? \Illuminate\Support\Arr::only(session()->getOldInput(), ['room_ids', 'item_ids', 'quantities'])
        : null;
@endphp
@php
    $stockroomCategories = ['amenities' => 'Amenities', 'equipment' => 'Equipment', 'furniture' => 'Furniture', 'cleaning' => 'Cleaning', 'cleaning_consumables' => 'Consumables'];
    $inventorySummaries = [
        'stockroom' => ['Stockroom items', 'search', $items->total(), 'Across all categories'],
        'assigned' => ['Assigned units', 'menu', $assigned->sum(), 'Items on this page · excludes missing units'],
        'low-stock' => ['Low-stock items', 'bell', $lowStockItems->count(), 'At or below the restock threshold'],
    ];
@endphp
<section class="inventory-overview-grid" aria-label="Inventory overview">
    @foreach ($inventorySummaries as $key => [$label, $icon, $count, $description])
        <button type="button" class="admin-kpi-card inventory-summary-trigger" aria-haspopup="dialog"
            aria-controls="inventory-summary-{{ $key }}" data-inventory-summary
            @if ($key === 'low-stock' && $count) data-stock-low @endif>
            <span class="inventory-kpi-icon"><x-admin.header-icon :name="$icon" /></span>
            <small>{{ $label }}</small><strong>{{ number_format($count) }}</strong><small>{{ $description }}</small>
        </button>
    @endforeach
</section>
@foreach ($inventorySummaries as $key => [$label, $icon, $count, $description])
    <dialog class="inventory-restock-dialog" id="inventory-summary-{{ $key }}" aria-labelledby="inventory-summary-title-{{ $key }}">
        <div class="inventory-restock-dialog-head">
            <div>
                <h2 id="inventory-summary-title-{{ $key }}">{{ $label }} · {{ number_format($count) }}</h2>
                <p>{{ $description }}</p>
            </div>
            <form method="dialog"><button type="submit" aria-label="Close {{ $label }}">×</button></form>
        </div>
        <div class="inventory-restock-dialog-body">
            <dl class="inventory-summary-list">
                @if ($key === 'stockroom')
                    @foreach ($categoryCounts as $category => $categoryCount)
                        <div><dt>{{ $stockroomCategories[$category] ?? str($category)->headline() }}</dt><dd>{{ number_format($categoryCount) }}</dd></div>
                    @endforeach
                @elseif ($key === 'assigned')
                    @foreach ($items as $stockItem)
                        @if ($quantity = $assigned[$stockItem->id] ?? 0)
                            <div><dt>{{ $stockItem->name }}</dt><dd>{{ number_format($quantity) }}</dd></div>
                        @endif
                    @endforeach
                @else
                    @foreach ($lowStockItems as $stockItem)
                        <div><dt>{{ $stockItem->name }}</dt><dd>{{ number_format($stockItem->stock) }} in stock · {{ number_format($stockItem->minimum) }} threshold</dd></div>
                    @endforeach
                @endif
            </dl>
            @if (! $count)<p>No {{ strtolower($label) }} to display.</p>@endif
        </div>
    </dialog>
@endforeach
<x-admin.modal id="add-stock-item" class="inventory-add-panel">
<x-slot:title>Add stock item</x-slot:title>
<x-slot:description>Set the starting quantity and restock threshold.</x-slot:description>
<form class="ops-form inventory-add" method="POST" action="{{ route('admin.inventory.store') }}">@csrf
<label class="field">Item Name<input class="input" name="name" placeholder="e.g., Towel" maxlength="120" required></label>
<label class="field">Category<select class="select" name="category">@foreach(['amenities'=>'Amenities','equipment'=>'Equipment','furniture'=>'Extra furniture','cleaning'=>'Cleaning tools','cleaning_consumables'=>'Cleaning consumables'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
<label class="field">Unit<select class="select" name="unit">@foreach(['Piece','Bottle','Set','Pack','Roll','Liter','Milliliter','Kilogram'] as $unit)<option>{{ $unit }}</option>@endforeach</select></label>
<label class="field">Starting Stock<input class="input" type="number" name="stock" min="0" max="1000000" value="0" required></label>
<label class="field">Low-Stock Threshold<input class="input" type="number" name="minimum" min="0" max="1000000" value="5" required></label><button type="submit" class="btn btn-primary">Add item</button>
</form></x-admin.modal>
<div class="inventory-workspace">
<section class="panel ops-panel"><h2>Stockroom</h2>
<label class="field inventory-search-label">Find a stock item<span class="inventory-search-control"><x-admin.header-icon name="search" /><input class="input" type="search" data-stockroom-search placeholder="Search items on this page"></span></label>
<x-admin.tabs class="inventory-tabs" aria-label="Stock categories">@foreach(['all'=>'All','amenities'=>'Amenities','equipment'=>'Equipment','furniture'=>'Furniture','cleaning'=>'Cleaning','cleaning_consumables'=>'Consumables'] as $value=>$label)<button type="button" data-inventory-tab="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $label }} ({{ $value === 'all' ? $items->total() : ($categoryCounts[$value] ?? 0) }})</button>@endforeach</x-admin.tabs>
<p class="inventory-search-result" data-stockroom-result role="status" hidden></p>
<div class="ops-work-table-scroll admin-folder-panel" data-stockroom-table="10" role="region" aria-label="Stockroom items" tabindex="0">
    <table class="ops-work-table inventory-stockroom-table" aria-label="Stockroom inventory">
        <thead><tr>
            <th scope="col">Item</th>
            <th scope="col">In stock</th>
            <th scope="col">Reserved</th>
            <th scope="col">Available</th>
            <th scope="col">Assigned</th>
            <th scope="col">Threshold</th>
        </tr></thead>
        <tbody>
            @forelse($items as $item)
                @php($reservedUnits = $reserved[$item->id] ?? 0)
                <tr class="inventory-item-row" style="--stockroom-row-index: {{ min($loop->index, 9) }}" data-category="{{ $item->category }}" data-stock-name="{{ $item->name }}">
                    <th scope="row">
                        <button type="button" class="inventory-item-name" data-item="{{ $item->id }}" aria-pressed="false">{{ $item->name }}</button>
                        <a class="btn btn-ghost btn-sm" href="{{ route('admin.room-operations.damage', ['pick'=>'stockroom-'.$item->id]) }}">Report damage</a>
                        <a class="btn btn-ghost btn-sm" href="{{ request()->fullUrlWithQuery(['valuation'=>$item->id]) }}#valuation">Value & condition</a>
                        <small>{{ $item->unit }}</small>
                    </th>
                    <td>{{ number_format($item->stock) }}</td>
                    <td>{{ number_format($reservedUnits) }}</td>
                    <td class="inventory-available">
                        {{ number_format(max(0, $item->stock - $reservedUnits)) }}
                        @if($item->stock <= $item->minimum)<span class="inventory-stock-label">Low</span>@endif
                    </td>
                    <td><button type="button" class="inventory-assigned-button" data-assignment-details="inventory-assigned-{{ $item->id }}" aria-haspopup="dialog" aria-controls="inventory-assigned-{{ $item->id }}" aria-label="View room assignments for {{ $item->name }} ({{ $assigned[$item->id] ?? 0 }} assigned)">{{ number_format($assigned[$item->id] ?? 0) }}<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 4 4 4-4 4"/></svg></button></td>
                    <td>{{ number_format($item->minimum) }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No stock items on this page.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>@include('admin.partials.inventory-pagination', ['pages'=>$items])
@foreach($items as $item)
    <dialog class="inventory-restock-dialog" id="inventory-assigned-{{ $item->id }}" aria-labelledby="inventory-assigned-title-{{ $item->id }}">
        <div class="inventory-restock-dialog-head">
            <div><small>Room assignments</small><h2 id="inventory-assigned-title-{{ $item->id }}">{{ $item->name }}</h2></div>
            <form method="dialog"><button class="btn btn-secondary" type="submit" aria-label="Close room assignments">×</button></form>
        </div>
        <div class="inventory-restock-dialog-body">
            <dl class="inventory-item-conditions" aria-label="Item condition totals">
                @foreach($conditions[$item->id] as $condition => $quantity)
                    <div><dt>{{ $condition }}</dt><dd>{{ number_format($quantity) }}</dd></div>
                @endforeach
            </dl>
            <p><small>Available includes stockroom units and room units without recorded damage. Damaged units remain usable and assigned. Disposed is a historical count.</small></p>
            @if(isset($roomAssignments[$item->id]))
                @php($loanCount = $roomAssignments[$item->id]->where('is_cleaning_loan', true)->sum('available_quantity'))
                <p>{{ number_format($assigned[$item->id] - $loanCount) }} assigned to rooms · {{ number_format($loanCount) }} on cleaning loan</p>
                @if($loanCount)
                    <p><small>Cleaning loans return to the stockroom when cleaning finishes.</small></p>
                @endif
                <div class="dashboard-detail-table-wrap"><table class="dashboard-detail-table inventory-assignment-table"><thead><tr><th scope="col">Room</th><th scope="col">Assigned quantity</th><th scope="col">Last assigned (PHT)</th></tr></thead><tbody>
                    @foreach($roomAssignments[$item->id] as $assignment)
                        <tr><td>{{ $assignment->room_name }} @if($assignment->is_cleaning_loan ?? false)<small class="inventory-cleaning-loan">Cleaning loan</small>@endif @if($assignment->under_repair ?? 0)<small>{{ number_format($assignment->under_repair) }} under repair</small>@endif</td><td>{{ number_format($assignment->available_quantity) }}@if($assignment->missing_quantity)<small>{{ number_format($assignment->missing_quantity) }} missing</small>@endif</td><td>{{ $assignment->last_assigned_at ? \Carbon\Carbon::parse($assignment->last_assigned_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, Y · g:i A') : 'Not recorded' }}</td></tr>
                    @endforeach
                </tbody></table></div>
            @else
                <p>No units are assigned to rooms.</p>
            @endif
        </div>
    </dialog>
@endforeach
</section>
<section class="panel ops-panel"><h2>Manage Stock</h2>
<div class="inventory-stock-action-panel">
<x-admin.tabs tag="div" class="inventory-quick-actions" role="group" aria-label="Quick stock actions">
    <button type="button" aria-controls="inventory-movement-form" data-stock-action="receive" aria-pressed="true">Restock</button>
    <button type="button" aria-controls="inventory-movement-form" data-stock-action="assign" aria-pressed="false">Move to room</button>
    <button type="button" aria-controls="inventory-movement-form" data-stock-action="return" aria-pressed="false">Return stock</button>
</x-admin.tabs>
<form class="inventory-movement-form" id="inventory-movement-form" method="POST" data-movement-form data-batch-url="{{ route('admin.inventory.move-batch') }}">@csrf
<label class="field">Select Action<select class="select" name="action" required><option value="receive">Restock</option><option value="assign">Move to room</option><option value="return">Return from room</option><option value="register">Count items already in room</option><option value="use">Other stock use</option></select></label>
<p class="inventory-action-help" data-action-help>Add new stock to the stockroom.</p>
<label class="field">Item<select class="select" name="item_id" data-movement-item required><option value="">Select an item</option>@foreach($items as $item)<option value="{{ $item->id }}" data-url="{{ route('admin.inventory.move', $item->id) }}">{{ $item->name }}</option>@endforeach</select></label>
<label class="field">Quantity<input class="input" type="number" name="amount" min="1" max="1000000" required></label>
<fieldset class="inventory-batch-picker" data-batch-picker hidden>
    <legend>Stockroom items</legend>
    <div class="inventory-batch-list">
        @foreach($items as $item)
            @php($available = max(0, $item->stock - ($reserved[$item->id] ?? 0)))
            @if($available > 0)
                <div class="inventory-batch-row" data-available="{{ $available }}">
                    <label><input type="checkbox" name="item_ids[]" value="{{ $item->id }}" disabled><span>{{ $item->name }} <small>{{ $available }} available</small></span></label>
                    <div class="inventory-quantity-stepper">
                        <button class="btn btn-secondary" type="button" data-quantity-step="-1" aria-label="Decrease quantity for {{ $item->name }}" disabled>−</button>
                        <input class="input" aria-label="Quantity per room for {{ $item->name }}" type="number" inputmode="numeric" name="quantities[{{ $item->id }}]" min="1" max="{{ $available }}" value="1" required disabled>
                        <button class="btn btn-secondary" type="button" data-quantity-step="1" aria-label="Increase quantity for {{ $item->name }}" disabled>+</button>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</fieldset>
<label class="field">Date<input class="input" type="date" name="movement_date" value="{{ \App\Support\PropertyTime::today() }}" max="{{ \App\Support\PropertyTime::today() }}" required></label>
<div class="inventory-purchase" data-purchase-fields>
<div class="inventory-price-row"><label class="field">Unit price<span class="money-field"><span aria-hidden="true">₱</span><input class="input" type="number" name="unit_price" min="0" max="999999.99" step="0.01" placeholder="0.00" @if($restockDraft && $errors->has('unit_price')) aria-invalid="true" aria-describedby="restock-price-error" @endif></span>@if($restockDraft && $errors->has('unit_price')) <small id="restock-price-error">{{ $errors->first('unit_price') }}</small>@endif</label><label class="field">Total Cost (₱)<output data-total-cost>₱0.00</output></label></div>
<h3>Purchase Details</h3>
<label class="field">Purchase Source<select class="select" name="purchase_source"><option>Business Funds</option><option>Personal Funds</option><option>Donation</option><option>Other</option></select></label>
<label class="field">Supplier / Store<input class="input" name="supplier" maxlength="160" placeholder="Supplier or store name"></label>
<label class="field inventory-receipt">Receipt Number (Optional)<input class="input" name="receipt_number" maxlength="100" placeholder="Receipt number"></label>
</div>
<label class="field" data-movement-room hidden>Room<select class="select" name="room_id" disabled><option value="">Select room</option>@foreach($rooms as $room)<option value="{{ $room->id }}">{{ $room->name }}</option>@endforeach</select></label>
<fieldset class="inventory-batch-picker" data-batch-rooms hidden>
    <legend>Rooms</legend>
    <p class="inventory-room-hint">Each selected room receives the quantity entered for each item.</p>
    <div class="inventory-room-tiles">
        @foreach($rooms->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE) as $room)
            <label><input type="checkbox" name="room_ids[]" value="{{ $room->id }}" disabled><span>{{ $room->name }}</span></label>
        @endforeach
    </div>
</fieldset>
<div class="inventory-form-actions"><button type="reset" class="btn btn-ghost inventory-clear">Clear</button><button type="submit" class="btn btn-primary" data-stock-save>Save</button></div></form>
</div>
</section>
</div>
<section class="panel ops-panel"><h2>Recent Stock Movements</h2><x-admin.tabs class="inventory-movement-tabs" aria-label="Movement tables">@foreach($movementGroups as $value => $caption)<a href="{{ route('admin.inventory', ['movement_type' => $value]) }}#stock-movements" @if($movementType === $value) aria-current="page" @endif>{{ $caption }}</a>@endforeach</x-admin.tabs><h3 class="inventory-movement-heading" id="stock-movements">{{ $movementGroups[$movementType] }}</h3><div class="ops-work-table-scroll" @if($movementType === 'all' && $movements->count() > 10) data-completed-work-scroll="10" @endif role="region" aria-labelledby="stock-movements" tabindex="0"><table class="ops-work-table inventory-movement-table"><thead><tr><th>Date &amp; Time</th><th>Item</th><th>Action</th><th>Quantity</th><th>Unit price</th><th>Total cost</th><th>Room</th><th>Handled By</th></tr></thead><tbody>
@forelse($movements as $movement)
<tr>
    @php($recorded = \Carbon\Carbon::parse($movement->created_at, 'UTC')->setTimezone('Asia/Manila'))
    @php($movementDate = $movement->movement_date ? \Carbon\Carbon::parse($movement->movement_date, 'Asia/Manila') : $recorded)
    <td><strong class="inventory-movement-date">{{ $movementDate->format('M j') }} · {{ $recorded->format('g:i A') }}</strong><br><small class="inventory-muted">{{ $movementDate->copy()->setTimeFrom($recorded)->diffForHumans() }}</small></td>
    <td>
        @if(str_starts_with((string) $movement->reason, 'Delivery received'))
            <button class="inventory-restock-item" type="button" data-restock-details="restock-details-{{ $movement->id }}" aria-haspopup="dialog" aria-controls="restock-details-{{ $movement->id }}" aria-label="View purchase details for {{ $movement->name }}">{{ $movement->name }}</button>
        @else
            {{ $movement->name }}
        @endif
    </td>
    <td>{{ $movement->reason }}</td>
    <td class="{{ $movement->stock_delta > 0 ? 'stock-in' : ($movement->stock_delta < 0 ? 'stock-out' : '') }}">{{ $movement->stock_delta > 0 ? '+' : '' }}{{ $movement->stock_delta }}</td>
    @php($isDelivery = str_starts_with((string) $movement->reason, 'Delivery received'))
    <td>{{ $movement->unit_price !== null ? '₱'.number_format((float) $movement->unit_price, 2) : ($isDelivery ? 'Not recorded' : '—') }}</td>
    <td>{{ $movement->total_cost !== null ? '₱'.number_format((float) $movement->total_cost, 2) : ($isDelivery ? 'Not recorded' : '—') }}</td>
    <td>{{ $movement->room_name ?? '—' }}</td>
    <td class="inventory-muted">{{ $movement->handler ?? 'System' }}</td>
</tr>
@empty<tr><td colspan="8">No stock movements yet.</td></tr>@endforelse
</tbody></table></div></section>
@foreach($movements as $movement)
    @if(str_starts_with((string) $movement->reason, 'Delivery received'))
        <dialog class="inventory-restock-dialog" id="restock-details-{{ $movement->id }}" aria-labelledby="restock-title-{{ $movement->id }}">
            <div class="inventory-restock-dialog-head">
                <div><small>Restock details</small><h2 id="restock-title-{{ $movement->id }}">{{ $movement->name }}</h2></div>
                <form method="dialog"><button class="btn btn-secondary" type="submit" aria-label="Close restock details">×</button></form>
            </div>
            <div class="inventory-restock-dialog-body">
                <dl class="inventory-restock-breakdown">
                    <div><dt>Quantity received</dt><dd>{{ number_format($movement->stock_delta) }}</dd></div>
                    <div><dt>Unit price</dt><dd>{{ $movement->unit_price !== null ? '₱'.number_format((float) $movement->unit_price, 2) : 'Not recorded' }}</dd></div>
                    <div class="inventory-restock-total"><dt>Total cost @if($movement->unit_price !== null)<small>{{ number_format($movement->stock_delta) }} × ₱{{ number_format((float) $movement->unit_price, 2) }}</small>@endif</dt><dd>{{ $movement->total_cost !== null ? '₱'.number_format((float) $movement->total_cost, 2) : 'Not recorded' }}</dd></div>
                </dl>
                <dl class="inventory-restock-meta">
                    <div><dt>Purchase source</dt><dd>{{ $movement->purchase_source ?: 'Not recorded' }}</dd></div>
                    <div><dt>Supplier / store</dt><dd>{{ $movement->supplier ?: 'Not recorded' }}</dd></div>
                    <div><dt>Receipt number</dt><dd>{{ $movement->receipt_number ?: 'Not recorded' }}</dd></div>
                    <div><dt>Purchase date</dt><dd>{{ $movement->movement_date ?? \Carbon\Carbon::parse($movement->created_at, 'UTC')->setTimezone('Asia/Manila')->format('Y-m-d') }}</dd></div>
                    <div><dt>Recorded by</dt><dd>{{ $movement->handler ?? 'System' }}</dd></div>
                </dl>
            </div>
        </dialog>
    @endif
@endforeach
<script>
(() => {
document.querySelectorAll('[data-inventory-summary]').forEach(button => button.addEventListener('click', () => {
    document.getElementById(button.getAttribute('aria-controls'))?.showModal();
}));
document.querySelectorAll('[data-assignment-details]').forEach(button=>button.addEventListener('click',()=>{
    document.getElementById(button.dataset.assignmentDetails)?.showModal();
}));
document.querySelectorAll('[data-restock-details]').forEach(button=>button.addEventListener('click',()=>{
    document.getElementById(button.dataset.restockDetails)?.showModal();
}));
const form=document.querySelector('[data-movement-form]'), item=form.querySelector('[data-movement-item]');
const restockDraft=@js($restockDraft);
Object.entries(restockDraft).forEach(([name,value])=>{
    form.elements.namedItem(name).value=value;
});
const actionField=form.elements.namedItem('action');
const picker=form.querySelector('[data-batch-picker]');
const roomPicker=form.querySelector('[data-batch-rooms]');
const roomTiles=[...roomPicker.querySelectorAll('input')];
const batchRows=[...picker.querySelectorAll('.inventory-batch-row')];
const transferDraft=@js($transferDraft);
if(transferDraft){
    actionField.value='assign';
    const roomIds=Array.isArray(transferDraft.room_ids)?transferDraft.room_ids.map(String):[];
    const itemIds=Array.isArray(transferDraft.item_ids)?transferDraft.item_ids.map(String):[];
    roomTiles.forEach(tile=>tile.checked=roomIds.includes(tile.value));
    batchRows.forEach(row=>{
        const checkbox=row.querySelector('input[type=checkbox]');
        checkbox.checked=itemIds.includes(checkbox.value);
        const quantity=transferDraft.quantities?.[checkbox.value];
        if(checkbox.checked&&(typeof quantity==='number'||typeof quantity==='string')){
            row.querySelector('input[type=number]').value=quantity;
        }
    });
}
const syncItems=()=>{
    const batch=actionField.value==='assign';
    const endpoint=batch?form.dataset.batchUrl:item.selectedOptions[0]?.dataset.url;
    if(endpoint) form.setAttribute('action',endpoint);
    else form.removeAttribute('action');
    picker.hidden=!batch;
    roomPicker.hidden=!batch;
    roomTiles.forEach(tile=>tile.disabled=!batch);
    const roomCount=roomTiles.filter(tile=>tile.checked).length;
    roomTiles[0]?.setCustomValidity(batch&&!roomCount?'Select at least one room.':'');
    item.disabled=batch;
    item.closest('label').hidden=batch;
    form.elements.amount.disabled=batch;
    form.elements.amount.closest('label').hidden=batch;
    form.elements.movement_date.disabled=batch;
    form.elements.movement_date.closest('label').hidden=batch;
    batchRows.forEach(row=>{
        const checkbox=row.querySelector('input[type=checkbox]');
        checkbox.disabled=!batch;
        const quantity=row.querySelector('input[type=number]');
        quantity.disabled=!batch||!checkbox.checked;
        const available=Number(row.dataset.available);
        quantity.max=Math.floor(available/Math.max(1,roomCount));
        quantity.setCustomValidity(!quantity.disabled&&quantity.valueAsNumber*roomCount>available
            ? 'Only '+available+' units are available for the selected rooms.' : '');
        const value=quantity.valueAsNumber;
        row.querySelector('[data-quantity-step="-1"]').disabled=quantity.disabled||(Number.isFinite(value)&&value<=Number(quantity.min));
        row.querySelector('[data-quantity-step="1"]').disabled=quantity.disabled||(Number.isFinite(value)&&value>=Number(quantity.max));
    });
    const first=batchRows[0]?.querySelector('input');
    if(first) first.setCustomValidity(batch&&!batchRows.some(row=>row.querySelector('input').checked)?'Select at least one item.':'');
    form.querySelector('[data-stock-save]').disabled=batch&&(!first||!roomTiles.length);
};
item.addEventListener('change',syncItems);
picker.addEventListener('change',syncItems);
picker.addEventListener('input',syncItems);
picker.addEventListener('click',event=>{
    const button=event.target.closest('[data-quantity-step]');
    if(!button||button.disabled)return;
    const quantity=button.parentElement.querySelector('input');
    if(button.dataset.quantityStep==='1')quantity.stepUp();
    else quantity.stepDown();
    syncItems();
});
roomPicker.addEventListener('change',syncItems);
form.addEventListener('submit',event=>{if(!form.hasAttribute('action'))event.preventDefault();});
const tabs=[...document.querySelectorAll('[data-inventory-tab]')], search=document.querySelector('[data-stockroom-search]');
const stockList=document.querySelector('[data-stockroom-table]');
const stockTable=stockList.querySelector('table');
const stockRows=[...stockList.querySelectorAll('[data-stock-name]')];
const visibleStockLimit=Number(stockList.dataset.stockroomTable);
const sizeStockroom=()=>{
    const visible=stockRows.filter(row=>!row.hidden);
    if(visible.length<=visibleStockLimit){
        stockList.style.removeProperty('--stockroom-height');
        return;
    }
    const contentHeight=visible[visibleStockLimit-1].getBoundingClientRect().bottom-stockTable.getBoundingClientRect().top;
    const frameHeight=stockList.offsetHeight-stockList.clientHeight;
    stockList.style.setProperty('--stockroom-height',Math.ceil(contentHeight+frameHeight)+'px');
};
new ResizeObserver(sizeStockroom).observe(stockTable);
sizeStockroom();
const filterStock=()=>{
    const category=tabs.find(tab=>tab.getAttribute('aria-pressed')==='true').dataset.inventoryTab;
    const query=search.value.trim().toLocaleLowerCase();
    let shown=0;
    stockRows.forEach(row=>{
        row.hidden=(category!=='all'&&row.dataset.category!==category)||!row.dataset.stockName.toLocaleLowerCase().includes(query);
        if(!row.hidden) shown++;
    });
    const result=document.querySelector('[data-stockroom-result]');
    result.hidden=false;
    result.textContent=shown?shown+' items shown':'No matching items on this page.';
    stockList.scrollTop=0;
    sizeStockroom();
};
let stockFade;
tabs.forEach(tab=>tab.addEventListener('click',()=>{
    if(tab.getAttribute('aria-pressed')==='true')return;
    tabs.forEach(other=>other.setAttribute('aria-pressed',String(other===tab)));
    filterStock();
    if(window.matchMedia('(prefers-reduced-motion: no-preference)').matches){
        stockFade?.cancel();
        stockFade=stockList.animate([{opacity:0.65},{opacity:1}],{duration:140,easing:'ease-out'});
    }
}));
search.addEventListener('input',filterStock);
const addDialog=document.getElementById('add-stock-item');
document.querySelector('[data-stock-add-open]').addEventListener('click',event=>{
    event.preventDefault();
    addDialog.showModal();
});
addDialog.querySelector('[data-popup-close]').addEventListener('click',()=>addDialog.close());
@if($errors->hasAny(['name','category','unit','stock','minimum']))
addDialog.showModal();
@else
if(location.hash==='#add-stock-item') addDialog.showModal();
@endif
const actionTabs=document.querySelectorAll('[data-stock-action]');
actionTabs.forEach(button=>button.addEventListener('click',()=>{
    actionField.value=button.dataset.stockAction;
    actionField.dispatchEvent(new Event('change'));
    (item.disabled ? picker.querySelector('input[type=checkbox]') : item)?.focus();
}));
document.querySelectorAll('.inventory-item-row').forEach(row=>row.addEventListener('click',event=>{
    if (!event.target.closest('button')) row.querySelector('[data-item]').click();
}));
document.querySelectorAll('[data-item]').forEach(row=>row.addEventListener('click',()=>{
document.querySelectorAll('[data-item]').forEach(other=>other.setAttribute('aria-pressed',String(other===row)));
item.value=row.dataset.item;item.dispatchEvent(new Event('change'));
if(!picker.hidden){
    const checkbox=batchRows.map(entry=>entry.querySelector('input')).find(input=>input.value===row.dataset.item);
    if(checkbox) checkbox.click();
    return;
}
document.getElementById("inventory-assigned-"+row.dataset.item)?.showModal();
}));
const syncStockAction=()=>{
const action=actionField.value,room=form.querySelector('[data-movement-room]'),needs=['return','register'].includes(action);
actionTabs.forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.stockAction===action)));
room.hidden=!needs;room.querySelector('select').disabled=!needs;room.querySelector('select').required=needs;
const purchase=form.querySelector('[data-purchase-fields]');purchase.hidden=action!=='receive';purchase.querySelectorAll('input,select').forEach(input=>input.disabled=action!=='receive');
syncPurchasePrice();
form.querySelector('[data-action-help]').textContent={receive:'Add new stock to the stockroom.',assign:'Transfer stockroom items into a room.',return:'Return room items to the stockroom.',register:'Register existing room items without deducting stock.',use:'Record stock used outside a booking.'}[action];
syncItems();
};
const syncPurchasePrice=()=>{
    form.elements.unit_price.required=actionField.value==='receive'&&form.elements.purchase_source.value==='Business Funds';
};
const updateCost=()=>{form.querySelector('[data-total-cost]').textContent=new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format((Number(form.elements.amount.value)||0)*(Number(form.elements.unit_price.value)||0));};
actionField.addEventListener('change',syncStockAction);
form.elements.purchase_source.addEventListener('change',syncPurchasePrice);
window.addEventListener('pageshow',()=>{syncStockAction();updateCost();});
syncStockAction();
updateCost();
form.elements.amount.addEventListener('input',updateCost);
form.elements.unit_price.addEventListener('input',updateCost);
form.addEventListener('reset',()=>{
    setTimeout(()=>{
        item.dispatchEvent(new Event('change'));
        actionField.dispatchEvent(new Event('change'));
        updateCost();
        form.querySelectorAll('details').forEach(details=>details.open=false);
        document.querySelectorAll('[data-item]').forEach(row=>row.setAttribute('aria-pressed','false'));
    },0);
});
})();
</script>
