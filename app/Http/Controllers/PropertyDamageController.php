<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Support\PropertyTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
    ];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'q' => 'nullable|string|max:120',
        ]);
        $status = $filters['status'] ?? null;
        $search = trim($filters['q'] ?? '');
        $query = DB::table('property_damage_reports as reports')->join('rooms', 'rooms.id', '=', 'reports.room_id')
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->whereLike('rooms.name', '%'.$search.'%')->orWhereLike('reports.item', '%'.$search.'%')
                ->orWhereLike('reports.description', '%'.$search.'%')));
        $counts = (clone $query)->groupBy('reports.status')->selectRaw('reports.status, COUNT(*) as total')->pluck('total', 'status');
        $reports = $query->when($status, fn ($query) => $query->where('reports.status', $status))
            ->orderByDesc('reports.reported_on')->orderByDesc('reports.id')
            ->select('reports.id', 'rooms.name as room', 'reports.reported_on', 'reports.item', 'reports.damage_type',
                'reports.description', 'reports.action_required', 'reports.estimated_cost', 'reports.status', 'reports.photo_type')
            ->paginate(15)->withQueryString();
        $rooms = Room::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'amenities']);
        $assigned = DB::table('room_inventory')->join('inventory_items', 'inventory_items.id', '=', 'room_inventory.inventory_item_id')
            ->whereIn('room_id', $rooms->modelKeys())->where('quantity', '>', 0)->get(['room_id', 'name'])->groupBy('room_id');
        $itemsByRoom = $rooms->mapWithKeys(fn ($room) => [$room->id => collect($room->amenities ?? [])
            ->merge($assigned->get($room->id, collect())->pluck('name'))->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()]);

        return view('admin.property-damage', compact('rooms', 'reports', 'counts', 'status', 'search', 'itemsByRoom') + [
            'types' => self::TYPES, 'actions' => self::ACTIONS, 'statuses' => self::STATUSES, 'today' => PropertyTime::today(),
        ]);
    }

    public function store(Request $request)
    {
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

    public function update(Request $request, int $report)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(self::STATUSES))]]);
        abort_unless(DB::table('property_damage_reports')->where('id', $report)->exists(), 404);
        DB::table('property_damage_reports')->where('id', $report)->update($data + ['updated_at' => now()]);

        return back()->with('success', 'Report status updated.');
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
