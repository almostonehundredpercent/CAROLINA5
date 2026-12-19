<p>{{ ucfirst($report->source) }} · {{ $report->quantity }} reported · {{ $report->disposed_quantity }} disposed</p>
@foreach($decisions->get($report->id,[]) as $decision)
    @php($location = $decision['location'])
    @php($needed = $decision['state'] === 'needed')
    <strong>{{ $decision['quantity'] }} {{ $decision['state'] }} · {{ ucfirst($location['source']) }}
        {{ $rooms->firstWhere('id',$location['room_id'] ?? null)?->name }}
        @isset($location['room_block_id']) · Cleaning #{{ $location['room_block_id'] }} @endisset
    </strong>
    @continue(!$canManage)
    @foreach(!$needed ? ['decision'] : ($location['source']==='room' ? ['transfer','purchase'] : ['purchase']) as $mode)
        @php($url = match($mode) {
            'decision'=>route('admin.room-operations.damage.update',$report->id),
            'transfer'=>route('admin.inventory.fulfill',$report->id),
            'purchase'=>route('admin.inventory.move',$report->inventory_item_id),
        })
        @php($key = $report->id.'-'.$loop->parent->index.'-'.$mode)
        @php($retry = old('decision_key') === $key)
        <form method="post" action="{{ $url }}" data-decision>
            @csrf
            <input type="hidden" name="decision_key" value="{{ $key }}">
            <input type="hidden" name="{{ $needed ? 'request_key' : 'operation_id' }}" value="{{ Str::uuid() }}">
            @foreach($location as $field=>$value)
                <input type="hidden" name="{{ $needed ? 'location['.$field.']' : $field }}" value="{{ $value }}">
            @endforeach
            <label>Quantity<input class="input" type="number" name="{{ $mode==='purchase' ? 'amount':'quantity' }}" min="1" max="{{ $decision['quantity'] }}" value="{{ $retry ? old('amount',old('quantity',1)) : 1 }}" required></label>
            @if(!$needed)
                @method('PATCH')
                @php($choices = match($decision['state']) {
                    'minor'=>['escalate'=>'Isolate for review'],
                    'disposed'=>['approve_disposed'=>'Approve replacement'],
                    default=>['repair'=>'Return repaired units','release'=>'Dismiss and release','dispose'=>'Dispose only','replace'=>'Dispose and approve replacement'],
                })
                <label>Decision<select class="select" name="action" required>
                    <option value="">Select decision</option>
                    @foreach($choices as $value=>$label)<option value="{{ $value }}" @selected($retry && old('action')===$value)>{{ $label }}</option>@endforeach
                </select></label>
                <button class="btn btn-primary">Save decision</button>
            @elseif($mode==='transfer')
                <button class="btn btn-secondary">Replace from stockroom</button>
            @else
                <input type="hidden" name="action" value="receive">
                <input type="hidden" name="damage_report_id" value="{{ $report->id }}">
                <label>Unit price (₱)<input class="input" type="number" min="0" step=".01" name="unit_price" value="{{ $retry ? old('unit_price') : '' }}" required></label>
                <label>Funding<select class="select" name="purchase_source" required>
                    <option value="">Select funding</option>
                    @foreach(['Business Funds','Personal Funds','Donation','Other'] as $fund)
                        <option @selected($retry && old('purchase_source')===$fund)>{{ $fund }}</option>
                    @endforeach
                </select></label>
                <label>Supplier<input class="input" name="supplier" value="{{ $retry ? old('supplier') : '' }}"></label>
                <label>Receipt number<input class="input" name="receipt_number" value="{{ $retry ? old('receipt_number') : '' }}"></label>
                <button class="btn btn-primary">Restock replacement · {{ $today }}</button>
            @endif
        </form>
    @endforeach
@endforeach
