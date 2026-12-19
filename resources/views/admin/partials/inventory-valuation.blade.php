@php
    $catalog = DB::table('inventory_items')->orderBy('name')->pluck('name','id');
    $selectedItem = request()->integer('valuation');
@endphp
<details class="card" id="valuation" @if($selectedItem) open @endif>
    <summary>Inventory condition & value · All time</summary>
    <form method="get" action="{{ url()->current() }}#valuation">
        <label>Inventory item<select class="select" name="valuation" required>
            <option value="">Choose an item</option>
            @foreach($catalog as $id=>$name)
                <option value="{{ $id }}" @selected($selectedItem==$id)>{{ $name }} #{{ $id }}</option>
            @endforeach
        </select></label>
        <button class="btn btn-secondary">Show value</button>
    </form>
    @if($catalog->has($selectedItem))
        @php
            $snapshot = app(\App\Services\InventoryValue::class)->snapshot($selectedItem);
            $minor = DB::table('inventory_damage_flags')->where('inventory_item_id',$selectedItem)->sum('quantity');
            $totals = DB::table('property_damage_reports')->where('inventory_item_id',$selectedItem)
                ->selectRaw('SUM(isolated_quantity) as held, SUM(disposed_quantity) as disposed, SUM(replacement_needed) as needed')->first();
            $history = DB::table('inventory_movements')->where('inventory_item_id',$selectedItem)->where('stock_delta','>',0)
                ->whereNotNull('total_cost')->latest('id')->paginate(10,['*'],'receipt_page')->withQueryString();
        @endphp
        <h3>{{ $catalog[$selectedItem] }} · {{ $snapshot['owned'] }} owned</h3>
        <p>{{ $snapshot['usable'] }} usable (includes {{ $minor }} minor) · {{ $totals->held ?? 0 }} isolated · {{ $totals->disposed ?? 0 }} disposed · {{ $totals->needed ?? 0 }} outstanding</p>
        <dl>
            @foreach(['last_price'=>'Last price','usable'=>'Usable value','purchase'=>'Recorded purchases','loss'=>'Disposal loss (non-cash)','replacement'=>'Of purchases, replacements'] as $metric=>$label)
                <dt>{{ $label }}</dt>
                <dd>{{ $snapshot[$metric.'_centavos'] === null ? 'Unknown' : '₱'.number_format($snapshot[$metric.'_centavos']/100,2) }}</dd>
            @endforeach
        </dl>
        @if($snapshot['owned'] && $snapshot['unit_cost'] === null)
            <form method="post" action="{{ route('admin.inventory.opening',$selectedItem) }}">
                @csrf
                <input type="hidden" name="owned" value="{{ $snapshot['owned'] }}">
                <label>Verified average cost per owned unit (₱)<input type="number" class="input" name="unit_cost" min="0" step=".01" value="{{ old('unit_cost') }}" required></label>
                <button class="btn btn-secondary">Save verified cost</button>
            </form>
        @endif
        <h3>Purchase history</h3>
        @forelse($history as $receipt)
            <p>{{ $receipt->movement_date }} · {{ $receipt->stock_delta }} × ₱{{ number_format($receipt->unit_price,2) }} · {{ $receipt->supplier }} {{ $receipt->receipt_number }}
                @if($receipt->damage_report_id)<a href="{{ route('admin.room-operations.damage',['report'=>$receipt->damage_report_id]) }}">Replacement #{{ $receipt->damage_report_id }}</a>@endif
            </p>
        @empty
            <p>No priced receipts yet.</p>
        @endforelse
        @include('admin.partials.inventory-pagination',['pages'=>$history])
    @endif
</details>
