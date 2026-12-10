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
    <main class="admin-main admin-inbox">
        <header class="admin-topbar">
            <div>
                <p class="admin-kicker">STAFF INBOX</p>
                <h1>Notifications</h1>
                <p class="admin-subtitle">Booking and room operations updates you have access to.</p>
            </div>
        </header>
        <section class="panel admin-notifications" aria-label="Notification inbox">
            <div class="admin-inbox-toolbar">
                <h2>Inbox</h2>
                <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                    @csrf
                    <button class="admin-inbox-button is-primary" type="submit" @disabled(!$unreadNotifications)>Mark all as read</button>
                </form>
            </div>
            @forelse($logs as $log)
                <article id="notification-{{ $log->id }}" class="admin-notification @unless($read->has($log->id)) is-unread @endunless">
                    <div>
                        <h3>
                            {{ \Illuminate\Support\Str::headline($log->event) }}
                            @if($log->booking?->room)
                                <span class="admin-notification-room">{{ $log->booking->room->name }}</span>
                            @endif
                        </h3>
                        <time datetime="{{ $log->created_at->toAtomString() }}">{{ $log->created_at->copy()->setTimezone('Asia/Manila')->format('M j, Y · g:i A') }}</time>
                        @if($log->booking)
                            <a href="{{ route('admin.bookings.show', $log->booking) }}">Booking {{ $log->booking->reference }} →</a>
                        @elseif(!$log->booking_id && \App\Support\AdminPermissions::allows(auth()->user(), 'room_operations'))
                            <a href="{{ route('admin.room-operations') }}#work-queue-title">Open work queue →</a>
                        @endif
                    </div>
                    @if($read->has($log->id))
                        <span class="admin-inbox-read">Read</span>
                    @else
                        <form method="POST" action="{{ route('admin.notifications.read', $log->id) }}">
                            @csrf
                            <button class="admin-inbox-button" type="submit" aria-label="Mark {{ \Illuminate\Support\Str::headline($log->event) }} notification as read">Mark as read</button>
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
