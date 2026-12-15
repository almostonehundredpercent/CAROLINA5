@php
    $latest = $history->first();
    $canAssignStock = $room->is_active && \App\Support\AdminPermissions::allows(auth()->user(), 'inventory');
    $findings = collect($latest ? json_decode($latest->checks, true) : [])->whereIn('status', ['attention', 'missing', 'broken']);
    $itemIssues = collect($rows)->filter(fn ($row) => $row->inspected_at && (($row->observed !== null && $row->observed < $row->quantity) || $row->broken > 0))->count();
@endphp
<div class="ops-list">
    <p>Room status: <strong>{{ $room->display_status === 'reserved' ? 'Reserved later' : ucfirst($room->display_status) }}</strong> ·
        {{ $latest ? 'Last inspected '.$inspectionDate($latest).' by '.($latest->inspector ?? 'Former staff') : 'No condition inspection yet' }}</p>
    <p>{{ $findings->count() }} condition {{ $findings->count() === 1 ? 'issue' : 'issues' }} · {{ $itemIssues }} assigned items with shortages or damage</p>
    <section aria-labelledby="condition-heading-{{ $room->id }}">
        <h3 id="condition-heading-{{ $room->id }}">Room condition checks</h3>
        @if($canAssignStock)
            @foreach($rows as $row)
                <form id="room-adjust-{{ $room->id }}-{{ $row->inventory_item_id }}" method="POST" action="{{ route('admin.rooms.checklist.assign', $room) }}" hidden>
                    @csrf
                    <input type="hidden" name="item_id" value="{{ $row->inventory_item_id }}">
                </form>
            @endforeach
        @endif
        <form method="POST" action="{{ route('admin.rooms.checklist.condition', $room) }}">
            @csrf
            @php
                $checks = collect($conditionLabels[$room->id]);
                $cleaning = $checks->only(['bedding', 'bathroom', 'floors_bins', 'walls_surfaces', 'odor_ventilation']);
                $choices = ['ok' => 'Checked', 'attention' => 'Needs attention', 'broken' => 'Broken', 'na' => 'Not applicable'];
            @endphp
            <div class="inspection-controls">
            <div class="room-condition-toolbar">
                <p>Select one status per item. Add notes if needed.</p>
                <label class="ops-inspection-choice room-condition-select-all">
                    <input type="checkbox" data-condition-select-all disabled aria-describedby="room-select-all-help-{{ $room->id }}">
                    <span>Select all as Checked</span>
                </label>
                <small id="room-select-all-help-{{ $room->id }}">Keeps items already marked with another status.</small>
            </div>
            <div class="ops-detailed-checks">
                @foreach(['Cleaning' => $cleaning, 'Equipment and Fixtures' => $checks->except($cleaning->keys()->all())] as $group => $items)
                    <fieldset class="ops-detail-group"><legend>{{ $group }}</legend>
                        <div class="ops-detail-scroll" role="region" aria-label="{{ $group }} inspection" tabindex="0">
                            <table class="ops-detail-table room-condition-table"><thead><tr><th scope="col">Item</th>@foreach($choices as $caption)<th scope="col">{{ $caption }}</th>@endforeach<th scope="col">Notes</th></tr></thead><tbody>
                            @foreach($items as $key => $label)
                                <tr class="ops-detail-row"><th scope="row"><span class="room-condition-item-label">{{ $label }}</span></th>
                                    @foreach($choices as $value => $caption)
                                        <td><label class="ops-inspection-choice" data-result="{{ $value }}"><input type="checkbox" data-condition-key="{{ $key }}" name="checks[{{ $key }}]" value="{{ $value }}" aria-label="{{ $label }}: {{ $caption }}"><span aria-hidden="true">{{ $caption }}</span></label></td>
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
            </div>
            <div class="room-inspection-action-grid">
            <div class="room-assignment-prompt">
                <strong>Assigned Items</strong>
                @if($rows->isNotEmpty())
                    <ul class="room-assigned-items room-assigned-items-editable">
                        @foreach($rows as $row)
                            <li data-assigned-row>
                                <span>{{ $row->name }} @unless($canAssignStock)<strong>× {{ number_format($row->quantity) }}</strong>@endunless @if($row->under_repair) <small> · {{ $row->under_repair }} under repair</small>@endif</span>
                                @if($canAssignStock)
                                    @php($adjustForm = 'room-adjust-'.$room->id.'-'.$row->inventory_item_id)
                                    <div class="room-item-adjustments">
                                        <div class="room-item-stepper">
                                            <button type="button" class="btn btn-ghost btn-sm room-item-adjust" data-assigned-step="-1" aria-label="Decrease assigned {{ $row->name }}" disabled>−</button>
                                            <input class="input room-item-amount" form="{{ $adjustForm }}" type="number" name="target_quantity" min="{{ $row->under_repair + $row->damaged }}" max="1000000" required value="{{ $row->quantity }}" inputmode="numeric" aria-label="Assigned quantity for {{ $row->name }}" readonly>
                                            <button type="button" class="btn btn-ghost btn-sm room-item-adjust" data-assigned-step="1" aria-label="Increase assigned {{ $row->name }}" disabled>+</button>
                                        </div>
                                        <button form="{{ $adjustForm }}" class="btn btn-primary btn-sm room-item-save" type="submit" disabled aria-label="Save assigned quantity for {{ $row->name }}">Save</button>
                                    </div>
                                    <small class="room-item-feedback" role="status"></small>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="room-assignment-empty">No items assigned to this room.</p>
                @endif
                @if($canAssignStock)
                    <div class="room-assignment-actions">
                        <button class="btn btn-secondary room-assignment-add" type="button" aria-label="Assign stock to {{ $room->name }}" aria-haspopup="dialog" aria-controls="room-assign-{{ $room->id }}" onclick="const dialog = document.getElementById(this.getAttribute('aria-controls')); dialog.querySelector('form').reset(); dialog.showModal()"><span aria-hidden="true">+</span> Assign stock</button>
                        <button class="btn btn-secondary room-assignment-add" type="button" aria-label="Return stock from {{ $room->name }}" aria-haspopup="dialog" aria-controls="room-return-{{ $room->id }}" onclick="const dialog = document.getElementById(this.getAttribute('aria-controls')); dialog.querySelector('form').reset(); dialog.showModal()" @disabled($rows->isEmpty())><span aria-hidden="true">−</span> Return stock</button>
                    </div>
                @endif
            </div>
            <div class="room-missing-prompt">
                <strong>Report Missing Items</strong>
                <div class="room-missing-actions">
                    <button type="button" class="btn btn-secondary" data-room-missing-choice="no" aria-pressed="false" aria-controls="room-missing-{{ $room->id }}">No, none found</button>
                    <button type="button" class="btn btn-primary" data-room-missing-choice="yes" aria-haspopup="dialog" aria-controls="room-missing-{{ $room->id }}">Yes, report items</button>
                </div>
            </div>
            @if(($roomMissingHistory = $missingHistoryByRoom->get($room->id, collect()))->isNotEmpty())
                <details class="room-missing-history">
                    <summary>Recent missing items <span>({{ $roomMissingHistory->count() }})</span></summary>
                    <ul class="room-assigned-items">
                        @foreach($roomMissingHistory as $record)
                            @php($status = !$record->resolved_at ? 'Unresolved' : ($record->outcome === 'lost' ? 'Lost' : 'Resolved'))
                            <li>{{ $record->checkup_id ? (\App\Models\CheckoutRoomCheckup::CHECKS['Supplies'][$record->item_name] ?? $record->item_name) : $record->item_name }} × {{ $record->missing_quantity }}
                                <strong class="missing-log-status {{ $status === 'Lost' ? 'is-lost' : ($status === 'Resolved' ? 'is-resolved' : '') }}">{{ $status }}</strong>
                            </li>
                        @endforeach
                    </ul>
                    <a class="link" href="{{ route('admin.room-operations', ['view' => 'missing-items', 'room_id' => $room->id]) }}">View room’s missing items log</a>
                </details>
            @endif
            </div>
                @if(\App\Support\AdminPermissions::allows(auth()->user(), 'inventory') && $suppliesByRoom[$room->id]->isNotEmpty())
                    <details class="room-inspection-extras"><summary id="replenishment-title-{{ $room->id }}">Supplies to replenish</summary>
                    <fieldset class="ops-issue-checklist room-replenishment-grid" aria-labelledby="replenishment-title-{{ $room->id }}">
                        @foreach($suppliesByRoom[$room->id] as $supply)
                            <label class="field"><span>{{ $supply->name }} <small>({{ $supply->stock }} in stockroom)</small></span>
                                <input class="input" type="number" name="replenish[{{ $supply->id }}]" min="0" max="{{ min(1000000, $supply->stock) }}" value="0">
                            </label>
                        @endforeach
                    </fieldset>
                    </details>
                @endif
            <div class="room-inspection-footer"><button type="submit" class="btn btn-primary">Save inspection</button></div>
        </form>
        @if($canAssignStock)
            <dialog id="room-assign-{{ $room->id }}" class="ops-missing-quantity-dialog room-stock-dialog" aria-labelledby="room-assign-title-{{ $room->id }}" aria-describedby="room-assign-help-{{ $room->id }}">
                <header class="room-stock-dialog-header">
                    <span class="room-stock-dialog-kicker">Stockroom</span>
                    <h3 id="room-assign-title-{{ $room->id }}">Assign stock to {{ $room->name }}</h3>
                    <p id="room-assign-help-{{ $room->id }}">Move items from the stockroom into this room.</p>
                </header>
                @if($stockChoices->isNotEmpty())
                    <form method="POST" action="{{ route('admin.rooms.checklist.assign', $room) }}">
                        @csrf
                        <div class="room-stock-dialog-fields">
                        <label>Stock item<select class="room-stock-picker" name="item_id" required autofocus><option value="" disabled selected>Choose stock item</option>
                            @foreach($stockChoices as $item)
                                <option value="{{ $item->id }}">{{ $item->name }} · {{ $item->stock }} in stock</option>
                            @endforeach
                        </select></label>
                        <label>Quantity<input type="number" name="amount" min="1" max="1000000" value="1" required></label>
                        </div>
                        <div class="room-stock-dialog-actions">
                            <button class="room-stock-dialog-cancel" type="button" onclick="this.closest('dialog').close()">Cancel</button>
                            <button type="submit">Assign item</button>
                        </div>
                    </form>
                @else
                    <p>No items are available in the stockroom.</p>
                    <form class="room-stock-dialog-actions" method="dialog"><button class="room-stock-dialog-cancel" type="submit" autofocus>Close</button></form>
                @endif
            </dialog>
            @if($rows->isNotEmpty())
                <dialog id="room-return-{{ $room->id }}" class="ops-missing-quantity-dialog room-stock-dialog" aria-labelledby="room-return-title-{{ $room->id }}">
                    <header class="room-stock-dialog-header">
                        <h3 id="room-return-title-{{ $room->id }}">Remove assigned stock from {{ $room->name }}</h3>
                        <p>Return items from this room to the stockroom.</p>
                    </header>
                    <form method="POST" action="{{ route('admin.rooms.checklist.return', $room) }}">
                        @csrf
                        <div class="room-stock-dialog-fields">
                            <label>Assigned item<select class="room-stock-picker" name="item_id" required autofocus>
                                <option value="" disabled selected>Choose assigned item</option>
                                @foreach($rows as $row)
                                    <option value="{{ $row->inventory_item_id }}">{{ $row->name }} · {{ $row->quantity }} in room</option>
                                @endforeach
                            </select></label>
                            <label>Quantity<input type="number" name="amount" min="1" max="1000000" value="1" required></label>
                        </div>
                        <div class="room-stock-dialog-actions">
                            <button class="room-stock-dialog-cancel" type="button" onclick="this.closest('dialog').close()">Cancel</button>
                            <button type="submit">Return to stockroom</button>
                        </div>
                    </form>
                </dialog>
            @endif
        @endif
        <dialog id="room-missing-{{ $room->id }}" class="ops-missing-quantity-dialog room-missing-report-dialog" aria-labelledby="room-missing-title-{{ $room->id }}">
            <form method="POST" action="{{ route('admin.rooms.checklist.missing-report', $room) }}">
                @csrf
                <header class="room-report-heading">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M8 5H5v16h14V5h-3M9 5a3 3 0 0 1 6 0v2H9zM12 10v5m0 2v1"/></svg>
                    <h2 id="room-missing-title-{{ $room->id }}">Report Missing Items</h2>
                    <button type="button" data-report-cancel class="room-report-close" aria-label="Close report">×</button>
                </header>
                <p>First, let's record how many specific items are missing and their details.</p>
                    <div class="room-report-count">
                        <button type="button" data-report-add>+ Add item</button>
                        <div class="room-report-hint"><span aria-hidden="true">ⓘ</span> Add a row for each different missing item.</div>
                    </div>
                    <h3 class="room-report-subtitle">Missing Item Details</h3>
                    <div data-report-rows>
                    @php($i = 0)
                        <fieldset data-report-row>
                            <span class="room-report-number" aria-hidden="true">{{ $i + 1 }}</span>
                            <label><span>Item <b>*</b></span><select data-report-item required name="items[{{ $i }}][name]"><option value="" disabled selected>Choose item</option>
                                @foreach($reportItemsByRoom[$room->id] as $item)<option value="{{ $item }}">{{ $item }}</option>@endforeach
                                <option value="__other__">Other</option>
                            </select></label>
                            <label><span>Quantity <b>*</b></span><input required type="number" name="items[{{ $i }}][quantity]" value="1" min="1" max="1000000"></label>
                            <label class="room-report-other" hidden><span>Specify item <b>*</b></span><input disabled name="items[{{ $i }}][other]" maxlength="255" placeholder="Enter item name"></label>
                            <button type="button" data-report-remove hidden>Remove item</button>
                        </fieldset>
                    </div>
                    <label>Notes (optional)<textarea name="notes" maxlength="1000" rows="3"></textarea></label>
                <div class="ops-missing-quantity-actions">
                    <button type="button" data-report-cancel>Cancel</button>
                    <button type="submit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 4h13l3 3v13H4zM8 4v6h8V4M8 20v-6h8v6"/></svg>Save Report</button>
                </div>
            </form>
        </dialog>
        @if($findings->isNotEmpty())
            <ul class="room-inspection-findings" aria-label="Condition issues">
                @foreach($findings as $finding)
                    <li>{{ $finding['label'] }} · <strong class="missing-log-status">{{ ['attention' => 'Needs attention', 'missing' => 'Missing', 'broken' => 'Broken'][$finding['status']] }}</strong>
                        <a class="ops-link" href="{{ route('admin.room-operations', ['kind' => 'repair', 'room_id' => $room->id, 'notes' => $finding['label']]) }}#new-work-order">Create work order</a></li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@once
    <script defer src="{{ asset('js/room-assigned-quantity.js') }}?v={{ filemtime(public_path('js/room-assigned-quantity.js')) }}"></script>
@endonce
