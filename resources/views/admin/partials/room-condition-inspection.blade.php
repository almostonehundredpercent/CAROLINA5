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
                $choices = ['ok' => 'Checked', 'attention' => 'Needs attention', 'broken' => 'Broken', 'na' => 'Not applicable'];
            @endphp
            <p>Select one status per item. Add notes if needed.</p>
            <div class="ops-detailed-checks">
                @foreach(['Cleaning' => $cleaning, 'Equipment and fixtures' => $checks->except($cleaning->keys()->all())] as $group => $items)
                    <fieldset class="ops-detail-group"><legend>{{ $group }}</legend>
                        <p class="ops-detail-scroll-hint">Scroll sideways to see every status and notes.</p>
                        <div class="ops-detail-scroll" role="region" aria-label="{{ $group }} inspection" tabindex="0">
                            <table class="ops-detail-table room-condition-table"><thead><tr><th scope="col">Item</th>@foreach($choices as $caption)<th scope="col">{{ $caption }}</th>@endforeach<th scope="col">Notes</th></tr></thead><tbody>
                            @foreach($items as $key => $label)
                                <tr class="ops-detail-row"><th scope="row"><span class="room-condition-item-label">{{ $label }}</span></th>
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
            <div class="room-missing-prompt">
                <div><strong>Report Missing Items</strong><p>Did you find any missing items during the inspection?</p></div>
                <div class="room-missing-actions">
                    <button type="button" data-room-missing-choice="no" aria-pressed="false" aria-controls="room-missing-{{ $room->id }}">No, none found</button>
                    <button type="button" data-room-missing-choice="yes" aria-haspopup="dialog" aria-controls="room-missing-{{ $room->id }}">Yes, report items</button>
                </div>
            </div>
                @if(\App\Support\AdminPermissions::allows(auth()->user(), 'inventory') && $suppliesByRoom[$room->id]->isNotEmpty())
                    <details class="room-inspection-extras"><summary>Supplies to replenish</summary>
                    <fieldset class="ops-issue-checklist room-replenishment-grid"><legend>Supplies to replenish</legend>
                        @foreach($suppliesByRoom[$room->id] as $supply)
                            <label>{{ $supply->name }} <small>({{ $supply->stock }} in stockroom)</small>
                                <input type="number" name="replenish[{{ $supply->id }}]" min="0" max="{{ min(1000000, $supply->stock) }}" value="0">
                            </label>
                        @endforeach
                    </fieldset>
                    </details>
                @endif
            <button type="submit">Save inspection</button>
        </form>
        <dialog id="room-missing-{{ $room->id }}" class="ops-missing-quantity-dialog room-missing-report-dialog" aria-labelledby="room-missing-title-{{ $room->id }}">
            <form method="POST" action="{{ route('admin.rooms.checklist.missing-report', $room) }}">
                @csrf
                <header class="room-report-heading">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M8 5H5v16h14V5h-3M9 5a3 3 0 0 1 6 0v2H9zM12 10v5m0 2v1"/></svg>
                    <h2 id="room-missing-title-{{ $room->id }}">Report Missing Items</h2>
                    <button type="button" data-report-cancel class="room-report-close" aria-label="Close report">×</button>
                </header>
                <p>First, let's record how many specific items are missing and their details.</p>
                @if($reportItemsByRoom[$room->id]->isNotEmpty())
                    <div class="room-report-count">
                        <label><span>Number of Missing Items <b>*</b></span><select data-report-count><option value="1">1</option>@if($reportItemsByRoom[$room->id]->count() > 1)<option value="2">2</option>@endif</select></label>
                        <div class="room-report-hint"><span aria-hidden="true">ⓘ</span> Select how many different items are missing (maximum of 2).</div>
                    </div>
                    <h3 class="room-report-subtitle">Missing Item Details</h3>
                    @for($i = 0; $i < 2; $i++)
                        <fieldset data-report-row @if($i) hidden disabled @endif>
                            <span class="room-report-number" aria-hidden="true">{{ $i + 1 }}</span>
                            <label><span>Item <b>*</b></span><select required name="items[{{ $i }}][name]"><option value="">Choose item</option>
                                @foreach($reportItemsByRoom[$room->id] as $item)<option value="{{ $item }}">{{ $item }}</option>@endforeach
                            </select></label>
                            <label><span>Quantity <b>*</b></span><input required type="number" name="items[{{ $i }}][quantity]" value="1" min="1" max="1000000"></label>
                        </fieldset>
                    @endfor
                    <label>Notes (optional)<textarea name="notes" maxlength="1000" rows="3"></textarea></label>
                @else
                    <p>No reportable items are listed or assigned to this room.</p>
                @endif
                <div class="ops-missing-quantity-actions">
                    <button type="button" data-report-cancel>Cancel</button>
                    @if($reportItemsByRoom[$room->id]->isNotEmpty())<button type="submit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 4h13l3 3v13H4zM8 4v6h8V4M8 20v-6h8v6"/></svg>Save Report</button>@endif
                </div>
            </form>
        </dialog>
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
