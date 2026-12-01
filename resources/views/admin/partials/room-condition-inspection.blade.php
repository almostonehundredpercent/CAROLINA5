@php
    $latest = $history->first();
    $findings = collect($latest ? json_decode($latest->checks, true) : [])->where('status', 'attention')->pluck('label');
    $itemIssues = collect($rows)->filter(fn ($row) => $row->inspected_at && (($row->observed !== null && $row->observed < $row->quantity) || $row->broken > 0))->count();
@endphp
<div class="ops-list">
    <p>Room status: <strong>{{ $room->display_status === 'reserved' ? 'Reserved later' : ucfirst($room->display_status) }}</strong> ·
        {{ $latest ? 'Last inspected '.$inspectionDate($latest).' by '.($latest->inspector ?? 'Former staff') : 'No condition inspection yet' }}</p>
    <p>{{ $findings->count() }} condition {{ $findings->count() === 1 ? 'issue' : 'issues' }} · {{ $itemIssues }} assigned items with shortages or damage</p>
    <section aria-labelledby="condition-heading-{{ $room->id }}">
        <h3 id="condition-heading-{{ $room->id }}">Room condition checks</h3>
        <form method="POST" action="{{ route('admin.rooms.checklist.condition', $room) }}">
            @csrf
            <div class="room-condition-grid">
                @foreach($conditionLabels[$room->id] as $key => $label)
                    <fieldset class="room-condition-row">
                        <legend>{{ $label }}</legend>
                        <div class="room-condition-options">
                            @foreach(['' => 'Not checked', 'ok' => 'OK', 'attention' => 'Needs attention', 'na' => 'Not applicable'] as $value => $status)
                                <label><input type="radio" name="checks[{{ $key }}]" value="{{ $value }}" @checked($value === '')> {{ $status }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>
            <label>Inspection notes<textarea name="notes" maxlength="1000" rows="2"></textarea></label>
            <button type="submit">Save inspection</button>
        </form>
        @if($findings->isNotEmpty())
            <ul>
                @foreach($findings as $finding)
                    <li>{{ $finding }} · Needs attention <a class="ops-link" href="{{ route('admin.room-operations', ['kind' => 'repair', 'room_id' => $room->id, 'notes' => $finding]) }}#new-work-order">Create work order</a></li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
