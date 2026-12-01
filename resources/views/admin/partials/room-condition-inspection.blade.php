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
            @php
                $checks = collect($conditionLabels[$room->id]);
                $cleaning = $checks->only(['bedding', 'bathroom', 'floors_bins']);
                $choices = ['ok' => 'Checked', 'attention' => 'Needs attention', 'na' => 'Not applicable'];
            @endphp
            <p>Select one status per item. Add notes if needed.</p>
            <div class="ops-detailed-checks">
                @foreach(['Cleaning' => $cleaning, 'Equipment and fixtures' => $checks->except($cleaning->keys()->all())] as $group => $items)
                    <fieldset class="ops-detail-group"><legend>{{ $group }}</legend>
                        <p class="ops-detail-scroll-hint">Scroll sideways to see every status and notes.</p>
                        <div class="ops-detail-scroll" role="region" aria-label="{{ $group }} inspection" tabindex="0">
                            <table class="ops-detail-table room-condition-table"><thead><tr><th scope="col">Item</th>@foreach($choices as $caption)<th scope="col">{{ $caption }}</th>@endforeach<th scope="col">Notes</th></tr></thead><tbody>
                            @foreach($items as $key => $label)
                                <tr class="ops-detail-row"><th scope="row">{{ $label }}</th>
                                    @foreach($choices as $value => $caption)
                                        <td><label class="ops-inspection-choice" data-result="{{ $value }}"><input type="radio" name="checks[{{ $key }}]" value="{{ $value }}" aria-label="{{ $label }}: {{ $caption }}"></label></td>
                                    @endforeach
                                    <td><details class="ops-item-notes"><summary>Add notes (optional)</summary>
                                        <input name="check_notes[{{ $key }}]" aria-label="{{ $label }} notes" maxlength="500" placeholder="Describe the issue or comment">
                                    </details></td>
                                </tr>
                            @endforeach
                            </tbody></table>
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
