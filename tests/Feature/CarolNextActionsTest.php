<?php

use App\Models\Booking;
use App\Models\GuestIssueThread;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

function nextActionRoom(string $slug): Room
{
    return Room::create([
        'name' => ucfirst(str_replace('-', ' ', $slug)), 'slug' => $slug,
        'room_type' => 'Fan room', 'description' => 'Test room', 'beds' => 1,
        'guests' => 2, 'price_per_night' => 450, 'is_active' => true,
    ]);
}

function nextActionBooking(Room $room, string $start, string $end, array $attributes = []): Booking
{
    $startsAt = Carbon::parse($start, 'UTC');
    $endsAt = Carbon::parse($end, 'UTC');

    return Booking::create(array_replace([
        'room_id' => $room->id, 'guest_name' => 'Test guest', 'guest_email' => 'guest@example.test',
        'check_in' => $startsAt->toDateString(), 'check_out' => $endsAt->toDateString(),
        'check_in_at' => $startsAt, 'check_out_at' => $endsAt,
        'guests' => 1, 'nights' => 0, 'total_amount' => 450, 'status' => 'confirmed',
        'payment_method' => 'cash', 'payment_status' => 'pending',
    ], $attributes));
}

test('Today ranks actionable work by guest impact and time and keeps one action for a blocked arrival', function () {
    $this->travelTo(Carbon::parse('2026-12-03 13:40', 'Asia/Manila'));
    $staff = User::factory()->create(['staff_role' => 'front_desk']);
    $repairRoom = nextActionRoom('repair-room');
    $repair = DB::table('room_work_orders')->insertGetId([
        'room_id' => $repairRoom->id, 'kind' => 'repair', 'status' => 'pending',
        'priority' => 'urgent', 'problem' => 'Door lock failed', 'notes' => 'Staff marked urgent.', 'created_at' => now(),
    ]);
    DB::table('room_work_orders')->insert([
        'room_id' => nextActionRoom('future-repair')->id, 'kind' => 'repair', 'status' => 'pending',
        'priority' => 'urgent', 'problem' => 'Scheduled later', 'notes' => 'Scheduled later.',
        'starts_at' => '2026-12-03 18:00:00', 'ends_at' => '2026-12-03 19:00:00', 'created_at' => now(),
    ]);
    $arrivalRoom = nextActionRoom('arrival-room');
    $occupant = nextActionBooking($arrivalRoom, '2026-12-03 08:00', '2026-12-03 11:00', ['checked_in_at' => '2026-12-03 08:00']);
    $arrival = nextActionBooking($arrivalRoom, '2026-12-03 13:15', '2026-12-03 19:15');
    $chatRoom = nextActionRoom('chat-room');
    $stay = nextActionBooking($chatRoom, '2026-12-03 10:00', '2026-12-03 18:00', ['checked_in_at' => '2026-12-03 10:02']);
    $thread = GuestIssueThread::create(['room_id' => $chatRoom->id, 'booking_id' => $stay->id, 'status' => 'open', 'last_message_at' => now()->subMinutes(35)]);
    $thread->messages()->create(['sender_type' => 'guest', 'message' => 'Guest details should stay in the chat', 'read_by_staff_at' => now()])
        ->forceFill(['created_at' => now()->subMinutes(35)])->save();
    nextActionBooking(nextActionRoom('ordinary-arrival'), '2026-12-03 13:30', '2026-12-03 19:30');

    $response = $this->actingAsStaff($staff)->get(route('admin.frontdesk'))->assertOk()
        ->assertSee('What to do next')->assertDontSee('Guest details should stay in the chat');
    $items = $response->viewData('carolNextActions');

    expect($items->pluck('key')->all())->toBe(['repair:'.$repair, 'arrival:'.$arrival->id, 'guest-reply:'.$thread->id])
        ->and($items[0]['action_url'])->toContain('queue_work='.$repair)
        ->and($items[1]['action_url'])->toBe(route('admin.bookings', ['search' => $occupant->reference], false))
        ->and($items[2]['thread_id'])->toBe($thread->id);

    $workQueue = $this->get($items[0]['action_url'])->assertOk()->viewData('jobsByStatus');
    expect($workQueue->get('pending')['jobs']->pluck('id')->all())->toBe([$repair]);
});

test('read guest messages stay actionable until staff replies and the refresh reflects the change', function () {
    $this->travelTo(Carbon::parse('2026-12-03 13:40', 'Asia/Manila'));
    $room = nextActionRoom('followed-up-room');
    $staff = User::factory()->create(['staff_role' => 'front_desk']);
    $stay = nextActionBooking($room, '2026-12-03 10:00', '2026-12-03 18:00', ['checked_in_at' => '2026-12-03 10:00']);
    $thread = GuestIssueThread::create(['room_id' => $room->id, 'booking_id' => $stay->id, 'status' => 'open', 'last_message_at' => now()]);
    $thread->messages()->create(['sender_type' => 'guest', 'message' => 'Can someone check the room?', 'read_by_staff_at' => now()]);
    $refresh = route('admin.frontdesk.room-readiness', ['with_next_actions' => 1]);

    $this->getJson($refresh)->assertUnauthorized();
    $before = $this->actingAsStaff($staff)->getJson($refresh)->assertOk()
        ->assertHeader('X-Carolina-Room-Readiness', '1')->assertJsonStructure(['readiness_html', 'next_actions_html']);
    expect($before->json('next_actions_html'))->toContain('Reply to guest');

    $thread->messages()->create(['sender_type' => 'staff', 'sender_id' => $staff->id, 'message' => 'I will check it.']);
    $after = $this->getJson($refresh)->assertOk();
    expect($after->json('next_actions_html'))->not->toContain('Reply to guest')->toContain('No priority actions right now.');
});

test('expired unpaid holds and completed repairs do not become recommendations', function () {
    $this->travelTo(Carbon::parse('2026-12-03 13:40', 'Asia/Manila'));
    $room = nextActionRoom('old-hold-room');
    nextActionBooking($room, '2026-12-03 14:00', '2026-12-03 20:00', [
        'status' => 'pending', 'hold_expires_at' => now()->subMinute(),
    ]);
    DB::table('room_work_orders')->insert([
        'room_id' => $room->id, 'kind' => 'repair', 'status' => 'complete',
        'priority' => 'urgent', 'problem' => 'Repaired lock', 'notes' => 'Completed.', 'completed_at' => now(),
    ]);
    $readyForReview = nextActionBooking(nextActionRoom('payment-review-room'), '2026-12-03 14:30', '2026-12-03 20:30', [
        'status' => 'pending', 'payment_status' => 'paid', 'paid_at' => now(),
    ]);
    $staff = User::factory()->create(['staff_role' => 'front_desk']);
    $response = $this->actingAsStaff($staff)->get(route('admin.frontdesk'))->assertOk();

    expect($response->viewData('carolNextActions')->pluck('key')->all())->toBe(['booking-review:'.$readyForReview->id]);
});

test('a selected guest chat can be opened even when older than the default chat list', function () {
    $this->travelTo(Carbon::parse('2026-12-03 13:40', 'Asia/Manila'));
    $activeRoom = nextActionRoom('active-stay-room');
    $stay = nextActionBooking($activeRoom, '2026-12-03 10:00', '2026-12-03 18:00', ['checked_in_at' => '2026-12-03 10:00']);
    $thread = GuestIssueThread::create([
        'room_id' => $activeRoom->id, 'booking_id' => $stay->id, 'status' => 'open', 'last_message_at' => now()->subHour(),
    ]);
    $thread->messages()->create(['sender_type' => 'guest', 'message' => 'Please check the room.']);
    $pastRoom = nextActionRoom('past-stays-room');
    foreach (range(1, 25) as $_) {
        $past = nextActionBooking($pastRoom, '2026-12-02 10:00', '2026-12-02 18:00', [
            'checked_in_at' => '2026-12-02 10:00', 'checked_out_at' => '2026-12-02 18:00',
        ]);
        GuestIssueThread::create([
            'room_id' => $pastRoom->id, 'booking_id' => $past->id, 'status' => 'open', 'last_message_at' => now()->subMinutes(5),
        ])->messages()->create(['sender_type' => 'guest', 'message' => 'Older stay follow-up']);
    }
    $this->actingAsStaff(User::factory()->create(['staff_role' => 'front_desk']));

    $today = $this->get(route('admin.frontdesk'))->assertOk();
    expect($today->viewData('carolNextActions')->pluck('key')->all())->toBe(['guest-reply:'.$thread->id]);
    $this->getJson(route('admin.today.guest-issues.index'))->assertJsonMissing(['id' => $thread->id], exact: true);
    $this->getJson(route('admin.today.guest-issues.index', ['thread' => $thread->id]))
        ->assertOk()->assertJsonPath('threads.0.id', $thread->id);
});
