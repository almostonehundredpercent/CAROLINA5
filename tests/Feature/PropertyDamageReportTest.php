<?php

use App\Models\Room;
use App\Models\User;
use App\Support\PropertyTime;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

test('staff can file a room damage report, filter it and update its status', function () {
    $staff = User::factory()->create(['is_admin' => true]);
    $this->actingAsStaff($staff);
    $room = Room::create([
        'name' => 'Damage Test Room', 'slug' => 'damage-test-room', 'room_type' => 'Fan room',
        'description' => 'Test', 'beds' => 1, 'guests' => 2, 'price_per_night' => 450,
        'is_active' => true, 'amenities' => ['Electric Fan'],
    ]);
    $url = route('admin.room-operations.damage');
    $this->get($url)->assertOk()->assertSee('No damage reports yet.')->assertSee('Electric Fan');

    $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jB/oAAAAASUVORK5CYII=');
    $this->from($url)->post(route('admin.room-operations.damage.store'), [
        'room_id' => $room->id, 'reported_on' => PropertyTime::today(), 'item' => 'Electric Fan',
        'damage_type' => 'destroyed', 'description' => 'Casing damaged', 'action_required' => 'replacement',
        'estimated_cost' => '1500.00', 'photo' => UploadedFile::fake()->createWithContent('damage.png', $image),
    ])->assertRedirect($url)->assertSessionHasNoErrors();
    $report = DB::table('property_damage_reports')->first();
    expect($report->reported_by)->toEqual($staff->id);

    $this->get(route('admin.room-operations.damage', ['status' => 'pending', 'q' => 'electric']))
        ->assertOk()->assertSee('Completely Destroyed')->assertSeeText('Pending 1');
    $this->get(route('admin.room-operations.damage', ['q' => 'unmatched']))
        ->assertOk()->assertSee('No matching reports.');
    $photo = route('admin.room-operations.damage.photo', $report->id);
    $this->get($photo)->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent($image);

    foreach (['pending' => 'Pending', 'repair' => 'For Repair', 'repaired' => 'Repaired', 'replaced' => 'Replaced', 'unresolved' => 'Unresolved'] as $status => $label) {
        $this->from($url)->patch(route('admin.room-operations.damage.update', $report->id), ['status' => $status])
            ->assertRedirect($url)->assertSessionHasNoErrors();
        $this->get(route('admin.room-operations.damage', ['status' => $status]))
            ->assertOk()->assertSeeText($label.' 1')->assertSee('is-'.$status, false);
    }

    $item = DB::table('inventory_items')->insertGetId(['name' => 'Electric Fan', 'category' => 'equipment', 'unit' => 'Piece', 'stock' => 1, 'minimum' => 0]);
    $assignment = ['room_id' => $room->id, 'inventory_item_id' => $item];
    DB::table('room_inventory')->insert($assignment + ['quantity' => 2]);
    $destroyed = route('admin.room-operations.damage.update', $report->id);
    $repairReport = DB::table('property_damage_reports')->insertGetId([
        'room_id' => $room->id, 'reported_on' => PropertyTime::today(), 'item' => 'Electric Fan',
        'damage_type' => 'major', 'action_required' => 'repair', 'description' => 'Needs repair',
    ]);
    $repair = route('admin.room-operations.damage.update', $repairReport);
    $this->from($url)->patch($repair, ['status' => 'repair', 'inventory_action' => 'repair'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_inventory', $assignment + ['quantity' => 2, 'under_repair' => 1]);
    $this->from($url)->patch($repair, ['status' => 'repaired', 'inventory_action' => 'restore', 'actual_cost' => '250.50'])->assertSessionHasNoErrors();
    $resolvedAt = DB::table('property_damage_reports')->where('id', $repairReport)->value('resolved_at');
    expect($resolvedAt)->not->toBeNull();
    $this->patch($repair, ['status' => 'repaired', 'actual_cost' => '275.00'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('property_damage_reports', ['id' => $repairReport, 'actual_cost' => 275, 'resolved_at' => $resolvedAt]);
    $this->assertDatabaseHas('room_inventory', $assignment + ['quantity' => 2, 'under_repair' => 0]);
    $this->from($url)->patch($destroyed, ['status' => 'unresolved', 'inventory_action' => 'dispose'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_inventory', $assignment + ['quantity' => 1]);
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 1]);
    foreach (range(1, 2) as $attempt) {
        $this->from($url)->patch($destroyed, ['status' => 'replaced', 'inventory_action' => 'replace'])->assertSessionHasNoErrors();
    }
    $this->assertDatabaseHas('room_inventory', $assignment + ['quantity' => 2]);
    $this->assertDatabaseHas('inventory_items', ['id' => $item, 'stock' => 0]);
    $this->assertDatabaseCount('inventory_movements', 4);
    $minorReport = DB::table('property_damage_reports')->insertGetId([
        'room_id' => $room->id, 'reported_on' => PropertyTime::today(), 'item' => 'Electric Fan',
        'damage_type' => 'minor', 'action_required' => 'inspection', 'description' => 'Cosmetic damage',
    ]);
    $this->from($url)->patch(route('admin.room-operations.damage.update', $minorReport), [
        'status' => 'pending', 'inventory_action' => 'damage',
    ])->assertSessionHasNoErrors();
    $this->from($url)->patch($repair, ['status' => 'repair', 'inventory_action' => 'repair'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('room_inventory', $assignment + ['quantity' => 2, 'damaged' => 1, 'under_repair' => 1]);
    $conditions = $this->get(route('admin.inventory'))->assertOk()->viewData('conditions');
    expect($conditions[$item])->toBe(['Available' => 0, 'Under Repair' => 1, 'Damaged' => 1, 'Disposed' => 1]);
    $this->app['auth']->logout();
    $this->flushSession();
    $this->get($photo)->assertRedirect();
});
