<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Notifications · Carolina</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>
<div class="admin-shell">
    @include('admin.partials.sidebar')
    <main class="admin-main">
        <header class="admin-topbar">
            <div>
                <p class="admin-kicker">STAFF INBOX</p>
                <h1>Notifications</h1>
                <p class="admin-subtitle">Booking and room operations updates you have access to.</p>
            </div>
        </header>
        <section class="panel admin-notifications" aria-label="Notification inbox">
            @forelse($logs as $log)
                <article class="admin-notification">
                    <div>
                        <h2>{{ \Illuminate\Support\Str::headline($log->event) }}</h2>
                        <time datetime="{{ $log->created_at->toAtomString() }}">{{ $log->created_at->copy()->setTimezone('Asia/Manila')->format('M j, Y · g:i A') }}</time>
                        @if($log->booking)
                            <a href="{{ route('admin.bookings.show', $log->booking) }}">Booking {{ $log->booking->reference }} →</a>
                        @elseif(!$log->booking_id && \App\Support\AdminPermissions::allows(auth()->user(), 'room_operations'))
                            <a href="{{ route('admin.room-operations') }}#work-queue-title">Open work queue →</a>
                        @endif
                    </div>
                    @if($read->has($log->id))
                        <span>Read</span>
                    @else
                        <form method="POST" action="{{ route('admin.notifications.read', $log->id) }}">
                            @csrf
                            <button class="button secondary" type="submit" aria-label="Mark {{ \Illuminate\Support\Str::headline($log->event) }} notification as read">Mark as read</button>
                        </form>
                    @endif
                </article>
            @empty
                <p>No notifications yet.</p>
            @endforelse
            {{ $logs->links() }}
        </section>
    </main>
</div>
</body>
</html>
