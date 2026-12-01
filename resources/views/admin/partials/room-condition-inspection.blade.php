@php
    $latest = $history->first();
    $findings = collect($latest ? json_decode($latest->checks, true) : [])->whereIn('status', ['attention', 'missing', 'broken']);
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
                                        <td><label class="ops-inspection-choice" data-result="{{ $value }}"><input type="checkbox" data-condition-key="{{ $key }}" name="checks[{{ $key }}]" value="{{ $value }}" aria-label="{{ $label }}: {{ $caption }}"></label></td>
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
            <div class="room-inspection-extras">
                <fieldset class="ops-issue-checklist room-issue-grid"><legend>Missing or broken items</legend>
                    @foreach($checks->except($cleaning->keys()->all()) as $key => $label)
                        <div class="room-issue-options" role="group" aria-label="{{ $label }} issue">
                            <strong>{{ $label }}</strong>
                            @foreach(['missing' => 'Missing', 'broken' => 'Broken'] as $value => $caption)
                                <label class="ops-inspection-choice" data-result="{{ $value }}"><input type="checkbox" data-condition-key="{{ $key }}" name="issues[{{ $key }}]" value="{{ $value }}" aria-label="{{ $label }}: {{ $caption }}">{{ $caption }}</label>
                            @endforeach
                        </div>
                    @endforeach
                </fieldset>
                @if(\App\Support\AdminPermissions::allows(auth()->user(), 'inventory') && $suppliesByRoom[$room->id]->isNotEmpty())
                    <fieldset class="ops-issue-checklist room-replenishment-grid"><legend>Supplies to replenish</legend>
                        @foreach($suppliesByRoom[$room->id] as $supply)
                            <label>{{ $supply->name }} <small>({{ $supply->stock }} in stockroom)</small>
                                <input type="number" name="replenish[{{ $supply->id }}]" min="0" max="{{ min(1000000, $supply->stock) }}" value="0">
                            </label>
                        @endforeach
                    </fieldset>
                @elseif(\App\Support\AdminPermissions::allows(auth()->user(), 'inventory'))
                    <p class="room-replenishment-empty"><strong>Supplies to replenish:</strong> No stockroom supplies are listed or assigned to this room.</p>
                @endif
            </div>
            <label>Inspection notes<textarea name="notes" maxlength="1000" rows="2"></textarea></label>
            <button type="submit">Save inspection</button>
        </form>
        @if($findings->isNotEmpty())
            <ul>
                @foreach($findings as $finding)
                    <li>{{ $finding['label'] }} · <strong class="missing-log-status">{{ ['attention' => 'Needs attention', 'missing' => 'Missing', 'broken' => 'Broken'][$finding['status']] }}</strong>
                        <a class="ops-link" href="{{ route('admin.room-operations', ['kind' => 'repair', 'room_id' => $room->id, 'notes' => $finding['label']]) }}#new-work-order">Create work order</a></li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
