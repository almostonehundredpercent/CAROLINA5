<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\InventoryDamage;
use App\Support\AdminPermissions;
use App\Support\PropertyTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PropertyDamageController extends Controller
{
    private const TYPES = ['minor' => 'Minor Damage', 'major' => 'Major Damage', 'destroyed' => 'Completely Destroyed'];
    private const ACTIONS = ['repair' => 'Repair', 'replacement' => 'Replacement', 'inspection' => 'Inspection'];
    private const STATUSES = [
        'pending' => 'Pending',
        'repair' => 'For Repair',
        'repaired' => 'Repaired',
        'replaced' => 'Replaced',
        'unresolved' => 'Unresolved',
        'released' => 'Released',
        'disposed' => 'Disposed',
    ];

    public function index(Request $request, \App\Services\DamageWorkspace $workspace)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'q' => 'nullable|string|max:120',
        ]);
        $status = $filters['status'] ?? null;
        $search = trim($filters['q'] ?? '');
        $query = DB::table('property_damage_reports as reports')->leftJoin('rooms', 'rooms.id', '=', 'reports.room_id')
            ->leftJoin('users as reporter','reporter.id','=','reports.reported_by')
            ->when($request->integer('report'),fn($q,$id)=>$q->where('reports.id',$id))
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->whereLike('rooms.name', '%'.$search.'%')->orWhereLike('reports.item', '%'.$search.'%')
                ->orWhereLike('reports.description', '%'.$search.'%')));
        $counts = (clone $query)->groupBy('reports.status')->selectRaw('reports.status, COUNT(*) as total')->pluck('total', 'status');
        $reports = $query->when($status, fn ($query) => $query->where('reports.status', $status))
            ->orderByDesc('reports.reported_on')->orderByDesc('reports.id')
            ->select('reports.id', 'rooms.name as room', 'reports.reported_on', 'reports.item', 'reports.damage_type',
                'reports.description', 'reports.action_required', 'reports.estimated_cost', 'reports.actual_cost', 'reports.status', 'reports.photo_type', 'reports.inventory_condition',
                'reports.created_at','reporter.name as reporter','reports.workflow_version','reports.inventory_item_id','reports.quantity',
                'reports.source','reports.isolated_quantity','reports.disposed_quantity','reports.replacement_needed')
            ->paginate(15)->withQueryString();
        $rooms = Room::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'amenities']);
        $assigned = DB::table('room_inventory')->join('inventory_items', 'inventory_items.id', '=', 'room_inventory.inventory_item_id')
            ->whereIn('room_id', $rooms->modelKeys())->where('quantity', '>', 0)->get(['room_id', 'name'])->groupBy('room_id');
        $itemsByRoom = $rooms->mapWithKeys(fn ($room) => [$room->id => collect($room->amenities ?? [])
            ->merge($assigned->get($room->id, collect())->pluck('name'))->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()]);

        return view('admin.property-damage', compact('rooms', 'reports', 'counts', 'status', 'search', 'itemsByRoom') + [
            'canManage'=>AdminPermissions::allows($request->user(),'inventory'),
            'sites'=>$workspace->sources($rooms->pluck('name','id')),
            'decisions'=>$workspace->decisions($reports->pluck('id')),
            'types' => self::TYPES, 'actions' => self::ACTIONS, 'statuses' => self::STATUSES, 'today' => PropertyTime::today(),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->hasAny(['source', 'inventory_item_id', 'generation', 'assignment_id', 'quantity', 'request_key'])) {
            $request->validate(['photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096']);
            $photo = $request->file('photo');
            app(InventoryDamage::class)->file($request->user(), [
                'photo_type' => $photo?->getMimeType(),
                'photo_data' => $photo ? base64_encode($photo->getContent()) : null,
            ] + $request->except('photo'));

            return redirect()->route('admin.room-operations.damage')->with('success', 'Damage report saved.');
        }
        $data = $request->validate([
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->where('is_active', true)],
            'reported_on' => 'required|date_format:Y-m-d|before_or_equal:'.PropertyTime::today(),
            'item' => 'required|string|max:120',
            'damage_type' => ['required', Rule::in(array_keys(self::TYPES))],
            'description' => 'required|string|max:2000',
            'action_required' => ['required', Rule::in(array_keys(self::ACTIONS))],
            'estimated_cost' => 'nullable|numeric|decimal:0,2|min:0|max:99999999.99',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);
        $photo = $request->file('photo');
        unset($data['photo']);
        DB::table('property_damage_reports')->insert($data + [
            'reported_by' => $request->user()->id,
            'photo_type' => $photo?->getMimeType(),
            'photo_data' => $photo ? base64_encode($photo->getContent()) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.room-operations.damage')->with('success', 'Damage report saved.');
    }

    public function update(Request $request, int $report, InventoryOperationsController $inventory)
    {
        if ($request->hasAny(['operation_id', 'action', 'quantity'])) {
            app(InventoryDamage::class)->resolve($request->user(), $report, $request->all());

            return back()->with('success', 'Damage decision recorded.');
        }
        $data = $request->validate([
            'status' => ['required', Rule::in(array_diff(array_keys(self::STATUSES), ['disposed', 'released']))],
            'inventory_action' => 'nullable|in:damage,repair,restore,dispose,replace',
            'actual_cost' => 'nullable|numeric|decimal:0,2|min:0|max:99999999.99',
        ]);
        $action = $data['inventory_action'] ?? null;
        if ($action || in_array($data['status'], ['repair', 'repaired', 'replaced'], true)) {
            abort_unless(AdminPermissions::allows($request->user(), 'inventory'), 403);
        }

        DB::transaction(function () use ($request, $report, $inventory, $data, $action) {
            $query = DB::table('property_damage_reports')->where('id', $report);
            $record = $query->lockForUpdate()->first();
            abort_unless($record, 404);
            if ($record->workflow_version == 2) {
                throw ValidationException::withMessages(['action' => 'Select an inventory decision and quantity.']);
            }
            $updates = ['status' => $data['status'], 'updated_at' => now()];
            if (in_array($data['status'], ['repaired', 'replaced'], true)) {
                $updates['resolved_at'] = $record->resolved_at ?? now();
                $updates['actual_cost'] = $data['actual_cost'] ?? $record->actual_cost;
            } elseif (isset($data['actual_cost']) && (float) $data['actual_cost'] !== (float) $record->actual_cost) {
                throw ValidationException::withMessages(['actual_cost' => 'Select Repaired or Replaced before recording an actual cost.']);
            }
            if ($action) {
                $updates = $this->applyInventoryChange($request, $inventory, $record, $action, $data['status']) + $updates;
            }
            $query->update($updates);
        }, 3);

        return back()->with('success', $action ? 'Report and room inventory updated.' : 'Report status updated.');
    }

    private function applyInventoryChange(Request $request, InventoryOperationsController $inventory, object $report, string $action, string $status): array
    {
        $condition = $report->inventory_condition;
        if ($condition === $action) {
            return [];
        }
        $requiredStatus = ['repair' => 'repair', 'restore' => 'repaired', 'replace' => 'replaced'];
        if (isset($requiredStatus[$action]) && $status !== $requiredStatus[$action]) {
            throw ValidationException::withMessages(['inventory_action' => 'Select the matching report status for this inventory action.']);
        }
        if (($action === 'damage' && ($report->damage_type !== 'minor' || $condition !== null))
            || ($action === 'repair' && $report->damage_type !== 'major')
            || ($action === 'dispose' && $report->damage_type !== 'destroyed')
            || ($action === 'restore' && $condition !== 'repair')
            || $condition === 'replace' || ($condition === 'dispose' && $action !== 'replace')) {
            throw ValidationException::withMessages(['inventory_action' => 'This action is unavailable for the reported damage and current item condition.']);
        }

        $itemQuery = DB::table('inventory_items');
        if ($report->inventory_item_id) {
            $itemQuery->where('id', $report->inventory_item_id);
        } else {
            $itemQuery->whereRaw('LOWER(name) = ?', [mb_strtolower($report->item)])
                ->whereIn('id', DB::table('room_inventory')->where('room_id', $report->room_id)->where('quantity', '>', 0)->select('inventory_item_id'));
        }
        $matches = $itemQuery->orderBy('id')->limit(2)->lockForUpdate()->get();
        if ($matches->count() > 1) {
            throw ValidationException::withMessages(['inventory_action' => 'More than one inventory item matches this report. Use a unique item name in Inventory.']);
        }
        $item = $matches->first();
        $assignment = DB::table('room_inventory')->where('room_id', $report->room_id)->where('inventory_item_id', $item?->id);
        $roomItem = $assignment->lockForUpdate()->first();
        $flagged = DB::table('inventory_damage_flags')->where('assignment_id', $roomItem?->id)->where('source', 'room')->sum('quantity');
        if (!$item || !$roomItem || ($condition !== 'dispose'
            && $roomItem->quantity <= $roomItem->under_repair + $roomItem->damaged + $flagged
            && !in_array($condition, ['repair', 'damage'], true))) {
            throw ValidationException::withMessages(['inventory_action' => 'No matching unit is available in this room’s assigned inventory.']);
        }

        $wasUnderRepair = $condition === 'repair';
        $removeOriginal = in_array($action, ['dispose', 'replace'], true) && $condition !== 'dispose';
        $changes = [
            'quantity' => $roomItem->quantity - (int) $removeOriginal,
            'under_repair' => $roomItem->under_repair - (int) $wasUnderRepair + (int) ($action === 'repair'),
            'damaged' => $roomItem->damaged - (int) ($condition === 'damage') + (int) ($action === 'damage'),
        ];
        if ($removeOriginal) {
            $changes += ['observed' => null, 'broken' => null, 'notes' => null, 'inspected_at' => null, 'inspected_by' => null];
        }
        $assignment->update($changes);

        $reason = match ($action) {
            'damage' => 'Damaged, still usable',
            'repair' => 'Under repair',
            'restore' => 'Restored to usable',
            'dispose' => 'Disposed from room',
            'replace' => 'Removed damaged unit for replacement',
        };
        if ($action !== 'replace' || $removeOriginal) {
            $inventory->movement($request, $item->id, $report->room_id, 0, $reason.' (damage report #'.$report->id.')');
        }
        if ($action === 'replace') {
            $transfer = $request->duplicate(null, ['action' => 'assign', 'room_id' => $report->room_id, 'amount' => 1,
                'reason' => 'Replacement for damage report #'.$report->id]);
            $inventory->move($transfer, $item->id);
        }

        return ['inventory_item_id' => $item->id, 'inventory_condition' => $action];
    }

    public function photo(int $report)
    {
        $photo = DB::table('property_damage_reports')->where('id', $report)->first(['photo_type', 'photo_data']);
        abort_unless($photo?->photo_data, 404);

        return response(base64_decode($photo->photo_data), 200, [
            'Content-Type' => $photo->photo_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
