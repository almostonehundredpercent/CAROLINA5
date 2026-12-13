<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\MaintenanceVisitAvailability;
use App\Services\MaintenanceVisitPlanner;
use App\Support\PropertyTime;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MaintenanceVisitController extends Controller
{
    private const MAX_ROOMS = 20;

    private const MAX_DAYS = 30;

    public function __invoke(
        Request $request,
        MaintenanceVisitAvailability $availability,
        MaintenanceVisitPlanner $planner,
    ): View {
        $day = PropertyTime::now()->startOfDay();
        $today = $day->toDateString();
        $rooms = Room::where('is_active', true)->orderBy('id')->get()
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
        $form = [
            'room_ids' => [],
            'starts_on' => $today,
            'ends_on' => $day->copy()->addDays(6)->toDateString(),
            'available_from' => '08:00',
            'available_until' => '17:00',
            'duration_minutes' => 60,
        ];
        $searched = $request->isMethod('POST');
        $plan = null;

        if ($searched) {
            $form = $request->validate([
                'room_ids' => ['required', 'array', 'min:2', 'max:'.self::MAX_ROOMS],
                'room_ids.*' => ['bail', 'required', 'integer', 'distinct', Rule::in($rooms->modelKeys())],
                'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
                'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
                'available_from' => ['required', 'date_format:H:i'],
                'available_until' => ['required', 'date_format:H:i'],
                'duration_minutes' => ['required', 'integer', 'min:'.MaintenanceVisitPlanner::SLOT_MINUTES,
                    'max:720', 'multiple_of:'.MaintenanceVisitPlanner::SLOT_MINUTES],
            ], [
                'room_ids.required' => 'Choose at least two rooms.',
                'room_ids.min' => 'Choose at least two rooms.',
                'room_ids.*.in' => 'Choose rooms that are active.',
                'duration_minutes.multiple_of' => 'Enter a duration in 30-minute increments.',
            ], [
                'starts_on' => 'first search date',
                'ends_on' => 'last search date',
                'available_from' => 'start of technician availability',
                'available_until' => 'end of technician availability',
                'duration_minutes' => 'minutes per room',
            ]);
            $form['room_ids'] = array_values(array_map('intval', $form['room_ids']));
            $form['duration_minutes'] = (int) $form['duration_minutes'];
            $firstDay = Carbon::parse($form['starts_on'], 'UTC')->startOfDay();
            $lastDay = Carbon::parse($form['ends_on'], 'UTC')->startOfDay();
            if ($lastDay->gt($firstDay->copy()->addDays(self::MAX_DAYS - 1))) {
                throw ValidationException::withMessages(['ends_on' => 'Search up to '.self::MAX_DAYS.' days at a time.']);
            }
            if ($form['available_until'] <= $form['available_from']) {
                throw ValidationException::withMessages([
                    'available_until' => 'The technician’s end time must be after their start time on the same day.',
                ]);
            }
            $availableFrom = Carbon::createFromFormat('!H:i', $form['available_from'], 'UTC');
            $availableUntil = Carbon::createFromFormat('!H:i', $form['available_until'], 'UTC');
            $requiredMinutes = count($form['room_ids']) * $form['duration_minutes'];
            if ($availableFrom->diffInMinutes($availableUntil) < $requiredMinutes) {
                throw ValidationException::withMessages([
                    'available_until' => 'These rooms need '.$requiredMinutes.' minutes in one visit. Choose a longer daily technician window.',
                ]);
            }

            $selectedRooms = $rooms->whereIn('id', $form['room_ids']);
            $windows = $availability->forRooms(
                $selectedRooms, $firstDay, $lastDay, $form['available_from'], $form['available_until'],
            );
            $result = $planner->find($windows, $form['duration_minutes']);
            if ($result !== null) {
                $plan = $this->present($result, $selectedRooms->keyBy('id'));
            }
        }

        return view('admin.maintenance-visit', [
            'rooms' => $rooms,
            'form' => $form,
            'today' => $today,
            'searched' => $searched,
            'plan' => $plan,
            'maxRooms' => self::MAX_ROOMS,
            'maxDays' => self::MAX_DAYS,
        ]);
    }

    private function present(array $result, Collection $roomsById): array
    {
        $wallClock = static fn (int $timestamp) => Carbon::createFromTimestamp($timestamp, 'UTC')->shiftTimezone('Asia/Manila');

        return [
            'date' => $wallClock($result['starts_at'])->startOfDay(),
            'starts_at' => $wallClock($result['starts_at']),
            'ends_at' => $wallClock($result['ends_at']),
            'jobs' => array_map(static fn (array $job) => [
                'room_name' => $roomsById->get($job['room_id'])->name,
                'starts_at' => $wallClock($job['starts_at']),
                'ends_at' => $wallClock($job['ends_at']),
                'available_from' => $wallClock($job['available_from']),
                'available_until' => $wallClock($job['available_until']),
            ], $result['jobs']),
        ];
    }
}
