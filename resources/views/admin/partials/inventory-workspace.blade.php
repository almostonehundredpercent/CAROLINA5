<div class="inventory-funds-link"><div><strong>Fund balances</strong><span>Track repair costs and purchases by source.</span></div><a class="ops-link" href="{{ route('admin.inventory.funds') }}">Manage funds →</a></div>
<section class="panel ops-panel"><h2>Add Stock Item</h2>
<form class="ops-form inventory-add" method="POST" action="{{ route('admin.inventory.store') }}">@csrf
<label>Item Name<input name="name" placeholder="e.g., Towel" maxlength="120" required></label>
<label>Category<select name="category">@foreach(['amenities'=>'Amenities','equipment'=>'Equipment','furniture'=>'Extra furniture','cleaning'=>'Cleaning supplies'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
<label>Unit<select name="unit">@foreach(['Piece','Bottle','Set','Pack','Roll','Liter','Kilogram'] as $unit)<option>{{ $unit }}</option>@endforeach</select></label>
<label>Starting Stock<input type="number" name="stock" min="0" max="1000000" value="0" required></label>
<label>Low-Stock Threshold<input type="number" name="minimum" min="0" max="1000000" value="5" required></label><button>Add Item</button>
</form></section>
<div class="inventory-workspace">
<section class="panel ops-panel"><h2>Stockroom</h2>
<nav class="inventory-tabs" aria-label="Stock categories">@foreach(['amenities'=>'Amenities','equipment'=>'Equipment','furniture'=>'Furniture','cleaning'=>'Cleaning'] as $value=>$label)<button type="button" data-inventory-tab="{{ $value }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $label }} ({{ $categoryCounts[$value] ?? 0 }})</button>@endforeach</nav>
<div class="inventory-item-list">
@foreach($items as $item)
<div class="inventory-item-row" data-category="{{ $item->category }}" @if($item->category !== 'amenities') hidden @endif>
<button type="button" class="inventory-item-name" data-item="{{ $item->id }}" aria-pressed="false"><span><strong>{{ $item->name }}</strong><small>Unit: {{ $item->unit }} · Threshold: {{ $item->minimum }}</small>@if($reserved[$item->id] ?? 0)<small>{{ $reserved[$item->id] }} reserved · {{ max(0, $item->stock - $reserved[$item->id]) }} unreserved</small>@endif</span></button>
<span><small>In Stock</small><strong>{{ $item->stock }}</strong></span>
<button type="button" class="inventory-assigned-button" data-assignment-details="inventory-assigned-{{ $item->id }}" aria-haspopup="dialog" aria-controls="inventory-assigned-{{ $item->id }}" aria-label="View room assignments for {{ $item->name }} ({{ $assigned[$item->id] ?? 0 }} assigned)"><span><small>Assigned</small><strong>{{ $assigned[$item->id] ?? 0 }}</strong></span><svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 4 4 4-4 4"/></svg></button>
<span class="inventory-stock-label {{ $item->stock <= $item->minimum ? 'is-low' : '' }}">{{ $item->stock <= $item->minimum ? 'Low Stock' : 'Available' }}</span><span aria-hidden="true">›</span>
</div>
@endforeach
</div>@include('admin.partials.inventory-pagination', ['pages'=>$items])
@foreach($items as $item)
    <dialog class="inventory-restock-dialog" id="inventory-assigned-{{ $item->id }}" aria-labelledby="inventory-assigned-title-{{ $item->id }}">
        <div class="inventory-restock-dialog-head">
            <div><small>Room assignments</small><h2 id="inventory-assigned-title-{{ $item->id }}">{{ $item->name }}</h2></div>
            <form method="dialog"><button type="submit" aria-label="Close room assignments">×</button></form>
        </div>
        <div class="inventory-restock-dialog-body">
            @if(isset($roomAssignments[$item->id]))
                <p>{{ number_format($assigned[$item->id]) }} assigned in total, excluding missing units</p>
                <div class="dashboard-detail-table-wrap"><table class="dashboard-detail-table inventory-assignment-table"><thead><tr><th scope="col">Room</th><th scope="col">Assigned quantity</th><th scope="col">Last assigned (PHT)</th></tr></thead><tbody>
                    @foreach($roomAssignments[$item->id] as $assignment)
                        <tr><td>{{ $assignment->room_name }}</td><td>{{ number_format($assignment->available_quantity) }}@if($assignment->missing_quantity)<small>{{ number_format($assignment->missing_quantity) }} missing</small>@endif</td><td>{{ $assignment->last_assigned_at ? \Carbon\Carbon::parse($assignment->last_assigned_at, 'UTC')->setTimezone('Asia/Manila')->format('M j, Y · g:i A') : 'Not recorded' }}</td></tr>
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
<form class="inventory-movement-form" method="POST" data-movement-form>@csrf
<label>Select Action<select name="action" required><option value="receive">Restock</option><option value="assign">Move to room</option><option value="return">Return from room</option><option value="register">Count items already in room</option><option value="use">Other stock use</option></select></label>
<p class="inventory-action-help" data-action-help>Add new stock to the stockroom.</p>
<label>Item<select data-movement-item required><option value="">Select an item</option>@foreach($items as $item)<option value="{{ $item->id }}" data-url="{{ route('admin.inventory.move', $item->id) }}">{{ $item->name }}</option>@endforeach</select></label>
<label>Quantity<input type="number" name="amount" min="1" max="1000000" required></label>
<label>Date<input type="date" name="movement_date" value="{{ \App\Support\PropertyTime::today() }}" max="{{ \App\Support\PropertyTime::today() }}" required></label>
<div class="inventory-purchase" data-purchase-fields>
<div class="inventory-price-row"><label>Unit Price (₱)<input type="number" name="unit_price" min="0" max="999999.99" step="0.01" placeholder="0.00"></label><label>Total Cost (₱)<output data-total-cost>₱0.00</output></label></div>
<h3>Purchase Details</h3>
<label>Purchase Source<select name="purchase_source"><option>Business Funds</option><option>Personal Funds</option><option>Donation</option><option>Other</option></select></label>
<label>Supplier / Store<input name="supplier" maxlength="160" placeholder="Supplier or store name"></label>
<label class="inventory-receipt">Receipt Number (Optional)<input name="receipt_number" maxlength="100" placeholder="Receipt number"></label>
</div>
<label data-movement-room hidden>Room<select name="room_id" disabled><option value="">Select room</option>@foreach($rooms as $room)<option value="{{ $room->id }}">{{ $room->name }}</option>@endforeach</select></label>
<div class="inventory-form-actions"><button type="reset" class="inventory-clear">Clear</button><button type="submit">Save</button></div></form></section></div>
<section class="panel ops-panel"><h2>Recent Stock Movements</h2><nav class="inventory-movement-tabs" aria-label="Movement tables">@foreach($movementGroups as $value => $caption)<a href="{{ route('admin.inventory', ['movement_type' => $value]) }}#stock-movements" @if($movementType === $value) aria-current="page" @endif>{{ $caption }}</a>@endforeach</nav><h3 class="inventory-movement-heading" id="stock-movements">{{ $movementGroups[$movementType] }}</h3><div class="ops-work-table-scroll" @if($movementType === 'all' && $movements->count() > 10) data-completed-work-scroll="10" @endif role="region" aria-labelledby="stock-movements" tabindex="0"><table class="ops-work-table"><thead><tr><th>Date &amp; Time</th><th>Item</th><th>Action</th><th>Quantity</th><th>Unit price</th><th>Total cost</th><th>Room</th><th>Handled By</th></tr></thead><tbody>
@forelse($movements as $movement)
<tr>
    <td><strong class="inventory-movement-date">{{ $movement->movement_date ?? \Carbon\Carbon::parse($movement->created_at, 'UTC')->setTimezone('Asia/Manila')->format('Y-m-d') }}</strong><br>{{ \Carbon\Carbon::parse($movement->created_at, 'UTC')->setTimezone('Asia/Manila')->format('g:i A') }}</td>
    <td>
        @if(str_starts_with((string) $movement->reason, 'Delivery received'))
            <button class="inventory-restock-item" type="button" data-restock-details="restock-details-{{ $movement->id }}" aria-haspopup="dialog" aria-controls="restock-details-{{ $movement->id }}" aria-label="View purchase details for {{ $movement->name }}">{{ $movement->name }}</button>
        @else
            {{ $movement->name }}
        @endif
    </td>
    <td>{{ $movement->reason }}</td>
    <td>{{ $movement->stock_delta > 0 ? '+' : '' }}{{ $movement->stock_delta }}</td>
    @php($isDelivery = str_starts_with((string) $movement->reason, 'Delivery received'))
    <td>{{ $movement->unit_price !== null ? '₱'.number_format((float) $movement->unit_price, 2) : ($isDelivery ? 'Not recorded' : '—') }}</td>
    <td>{{ $movement->total_cost !== null ? '₱'.number_format((float) $movement->total_cost, 2) : ($isDelivery ? 'Not recorded' : '—') }}</td>
    <td>{{ $movement->room_name ?? '—' }}</td>
    <td>{{ $movement->handler ?? 'System' }}</td>
</tr>
@empty<tr><td colspan="8">No stock movements yet.</td></tr>@endforelse
</tbody></table></div></section>
@foreach($movements as $movement)
    @if(str_starts_with((string) $movement->reason, 'Delivery received'))
        <dialog class="inventory-restock-dialog" id="restock-details-{{ $movement->id }}" aria-labelledby="restock-title-{{ $movement->id }}">
            <div class="inventory-restock-dialog-head">
                <div><small>Restock details</small><h2 id="restock-title-{{ $movement->id }}">{{ $movement->name }}</h2></div>
                <form method="dialog"><button type="submit" aria-label="Close restock details">×</button></form>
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
document.querySelectorAll('[data-assignment-details]').forEach(button=>button.addEventListener('click',()=>{
    document.getElementById(button.dataset.assignmentDetails)?.showModal();
}));
document.querySelectorAll('[data-restock-details]').forEach(button=>button.addEventListener('click',()=>{
    document.getElementById(button.dataset.restockDetails)?.showModal();
}));
const form=document.querySelector('[data-movement-form]'), item=form.querySelector('[data-movement-item]');
item.addEventListener('change',()=>{form.action=item.selectedOptions[0].dataset.url||'';});
form.addEventListener('submit',event=>{if(!item.value)event.preventDefault();});
document.querySelectorAll('[data-inventory-tab]').forEach(tab=>tab.addEventListener('click',()=>{
document.querySelectorAll('[data-inventory-tab]').forEach(other=>other.setAttribute('aria-pressed',String(other===tab)));
document.querySelectorAll('.inventory-item-row').forEach(row=>row.hidden=row.dataset.category!==tab.dataset.inventoryTab);
}));
document.querySelectorAll('.inventory-item-row').forEach(row=>row.addEventListener('click',event=>{
    if (!event.target.closest('button')) row.querySelector('[data-item]').click();
}));
document.querySelectorAll('[data-item]').forEach(row=>row.addEventListener('click',()=>{
document.querySelectorAll('[data-item]').forEach(other=>other.setAttribute('aria-pressed',String(other===row)));
item.value=row.dataset.item;item.dispatchEvent(new Event('change'));
}));
form.elements.action.addEventListener('change',()=>{
const action=form.elements.action.value,room=form.querySelector('[data-movement-room]'),needs=['assign','return','register'].includes(action);
room.hidden=!needs;room.querySelector('select').disabled=!needs;room.querySelector('select').required=needs;
const purchase=form.querySelector('[data-purchase-fields]');purchase.hidden=action!=='receive';purchase.querySelectorAll('input,select').forEach(input=>input.disabled=action!=='receive');
form.querySelector('[data-action-help]').textContent={receive:'Add new stock to the stockroom.',assign:'Transfer stockroom items into a room.',return:'Return room items to the stockroom.',register:'Register existing room items without deducting stock.',use:'Record stock used outside a booking.'}[action];
});
const updateCost=()=>{form.querySelector('[data-total-cost]').textContent=new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format((Number(form.elements.amount.value)||0)*(Number(form.elements.unit_price.value)||0));};
form.elements.amount.addEventListener('input',updateCost);
form.elements.unit_price.addEventListener('input',updateCost);
form.addEventListener('reset',()=>{
    setTimeout(()=>{
        item.dispatchEvent(new Event('change'));
        form.elements.action.dispatchEvent(new Event('change'));
        updateCost();
        form.querySelectorAll('details').forEach(details=>details.open=false);
        document.querySelectorAll('[data-item]').forEach(row=>row.setAttribute('aria-pressed','false'));
    },0);
});
})();
</script>
