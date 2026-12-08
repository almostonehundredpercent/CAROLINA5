<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Plan technician visit - Carolina Admin</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-maintenance-visit.css') }}?v={{ filemtime(public_path('css/admin-maintenance-visit.css')) }}">
</head>
<body>
<div class="admin-shell">
    @include('admin.partials.sidebar')
    <main class="admin-main maintenance-visit">
        <header class="admin-topbar visit-header">
            <div>
                <p class="admin-kicker">ROOM OPERATIONS</p>
                <h1>Plan technician visit</h1>
                <p class="visit-help">Find back-to-back service times for one technician across several rooms.</p>
            </div>
            <a class="visit-back" href="{{ route('admin.room-operations') }}#work-queue-title">Back to Work Queue</a>
        </header>

        @php
            $oldRooms = old('room_ids', $form['room_ids']);
            $selectedRooms = is_array($oldRooms)
                ? array_map('strval', array_filter($oldRooms, fn ($id) => is_int($id) || is_string($id)))
                : [];
            $roomError = $errors->first('room_ids') ?: $errors->first('room_ids.*');
            $visitFields = [
                'starts_on' => ['First date', 'date'],
                'ends_on' => ['Last date', 'date'],
                'available_from' => ['Available from', 'time'],
                'available_until' => ['Available until', 'time'],
                'duration_minutes' => ['Minutes per room', 'number'],
            ];
        @endphp

        <div class="visit-layout">
            <section class="visit-card" aria-labelledby="visit-details-title">
                <h2 id="visit-details-title">Visit details</h2>
                @if($errors->any())
                    <p class="visit-error" role="alert">Check the highlighted fields and try again.</p>
                @endif
                <form class="visit-form" method="POST" action="{{ route('admin.room-operations.maintenance-visit') }}#visit-result">
                    @csrf
                    <fieldset class="visit-rooms" aria-describedby="visit-room-help{{ $roomError ? ' visit-room-error' : '' }}">
                        <legend>Rooms to service</legend>
                        <p class="visit-help" id="visit-room-help">Select 2 to {{ $maxRooms }} rooms for the same visit.</p>
                        @if($roomError)
                            <p class="visit-error" id="visit-room-error">{{ $roomError }}</p>
                        @endif
                        @if($rooms->count() < 2)
                            <p class="visit-help">At least two rooms must be available to select before you can plan a visit.</p>
                        @endif
                        <div class="visit-room-list">
                            @foreach($rooms as $room)
                                <label class="visit-room">
                                    <input type="checkbox" name="room_ids[]" value="{{ $room->id }}"
                                        @checked(in_array((string) $room->id, $selectedRooms, true))>
                                    {{ $room->name }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="visit-window" aria-describedby="visit-window-help">
                        <legend>Visit window</legend>
                        <p class="visit-help" id="visit-window-help">Choose up to {{ $maxDays }} days, including both dates. All times are Manila time.</p>
                        <div class="visit-fields">
                            @foreach($visitFields as $name => [$label, $type])
                                @php
                                    $value = old($name, $form[$name]);
                                    $fieldError = $errors->first($name);
                                    $description = trim(($type === 'number' ? 'visit-duration-help ' : '').($fieldError ? "visit-$name-error" : ''));
                                @endphp
                                <div class="visit-field">
                                    <label for="visit-{{ $name }}">{{ $label }}</label>
                                    <input id="visit-{{ $name }}" name="{{ $name }}" type="{{ $type }}"
                                        value="{{ is_string($value) || is_int($value) ? $value : '' }}"
                                        @if($type === 'date') min="{{ $today }}" @endif
                                        @if($type === 'number') min="30" max="720" step="30" @endif
                                        @if($description !== '') aria-describedby="{{ $description }}" @endif
                                        @if($fieldError) aria-invalid="true" @endif
                                        required>
                                    @if($type === 'number')
                                        <p class="visit-help" id="visit-duration-help">Include service and room reset time in 30-minute increments.</p>
                                    @endif
                                    @if($fieldError)
                                        <p class="visit-error" id="visit-{{ $name }}-error">{{ $fieldError }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </fieldset>

                    <button class="visit-button" type="submit" @disabled($rooms->count() < 2)>Find a visit</button>
                </form>
            </section>

            @if($plan)
                <section class="visit-card visit-result" id="visit-result" aria-labelledby="visit-result-title" tabindex="-1">
                    <p class="visit-kicker">CAROL · Maintenance planning</p>
                    <h2 id="visit-result-title">Service {{ count($plan['jobs']) }} rooms in one visit</h2>
                    <p class="visit-help">1 technician · {{ $form['duration_minutes'] }} minutes per room, including room reset</p>

                    <div class="visit-summary">
                        <div>
                            <h3><time datetime="{{ $plan['starts_at']->toDateString() }}">{{ $plan['starts_at']->format('l, F j, Y') }}</time></h3>
                            <p class="visit-help">Proposed visit ·
                                <time datetime="{{ $plan['starts_at']->toIso8601String() }}">{{ $plan['starts_at']->format('g:i A') }}</time>–<time datetime="{{ $plan['ends_at']->toIso8601String() }}">{{ $plan['ends_at']->format('g:i A') }}</time> Manila time
                            </p>
                        </div>
                        <span class="visit-status">{{ count($plan['jobs']) }} rooms · No gaps between jobs</span>
                    </div>

                    <table class="visit-table">
                        <caption class="visit-visually-hidden">Proposed room service order</caption>
                        <thead>
                            <tr><th scope="col">Time</th><th scope="col">Room</th></tr>
                        </thead>
                        <tbody>
                            @foreach($plan['jobs'] as $job)
                                <tr>
                                    <th scope="row">
                                        <time datetime="{{ $job['starts_at']->toIso8601String() }}">{{ $job['starts_at']->format('g:i A') }}</time>–<time datetime="{{ $job['ends_at']->toIso8601String() }}">{{ $job['ends_at']->format('g:i A') }}</time>
                                    </th>
                                    <td><span>{{ $job['room_name'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <details class="visit-evidence">
                        <summary class="visit-button">Why this order works</summary>
                        <ul>
                            @foreach($plan['jobs'] as $job)
                                <li>
                                    <strong>{{ $job['room_name'] }}</strong> is available
                                    <time datetime="{{ $job['available_from']->toIso8601String() }}">{{ $job['available_from']->format('g:i A') }}</time>–<time datetime="{{ $job['available_until']->toIso8601String() }}">{{ $job['available_until']->format('g:i A') }}</time>.
                                </li>
                            @endforeach
                        </ul>
                    </details>
                    <p class="visit-help visit-next-step">Confirm the proposed times with the technician before scheduling work.</p>
                </section>
            @elseif($searched)
                <section class="visit-card visit-result" id="visit-result" aria-labelledby="visit-result-title" tabindex="-1">
                    <p class="visit-kicker">CAROL · Maintenance planning</p>
                    <h2 id="visit-result-title">No back-to-back visit fits</h2>
                    <p class="visit-help">The selected rooms could not all be serviced back-to-back within the dates and technician hours you entered. Widen the date range or the technician’s daily hours and try again.</p>
                </section>
            @endif
        </div>
    </main>
</div>
</body>
</html>
