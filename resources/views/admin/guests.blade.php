@extends('layouts.admin')

@section('pageTitle')
Guests
@endsection
@section('documentTitle')
Guests · Carolina
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-guests-view.css') }}?v={{ filemtime(public_path('css/admin-guests-view.css')) }}">
@endpush

@section('content')
        <x-admin.page-header class="admin-topbar">
            <div>

                <h1>Guests</h1>
                <p class="admin-subtitle">Search real booking records by guest name, email, or phone.</p>
            </div>
        </x-admin.page-header>
        @include('admin.partials.flash')
        <section class="panel guest-directory" aria-label="Guest directory">
            <form class="guest-filter" action="{{ route('admin.guests') }}" method="GET" role="search">
                @if($accountFilter !== 'all')
                    <input type="hidden" name="account" value="{{ $accountFilter }}">
                @endif
                <label class="guest-search-label" for="guest-search">Search guests</label>
                <input id="guest-search" type="search" name="search" value="{{ $search }}" placeholder="Name, email, or phone">
                <button type="submit">Search</button>
                @if($search !== '')
                    <a href="{{ route('admin.guests', $accountFilter !== 'all' ? ['account' => $accountFilter] : []) }}">Clear</a>
                @endif
            </form>
            <nav class="guest-account-filters" aria-label="Filter guests by account">
                @foreach(['all' => 'All guests', 'with' => 'With account', 'without' => 'Without account'] as $filter => $label)
                    <a href="{{ route('admin.guests', array_filter(['search' => $search, 'account' => $filter === 'all' ? '' : $filter], fn ($value) => $value !== '')) }}"
                       @if($accountFilter === $filter) aria-current="page" @endif>
                        <span>{{ $label }}</span>
                        <strong>{{ number_format($accountCounts[$filter]) }}</strong>
                    </a>
                @endforeach
            </nav>
            <p class="guest-account-help">Guests appear under With account when at least one booking is linked to an account.</p>
            <div class="admin-table-wrap">
                <table>
                    <thead>
                        <tr><th>Guest</th><th>Account</th><th>Phone</th><th>Bookings</th><th>Most recent stay</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse($guests as $guest)
                            <tr>
                                <td><b>{{ $guest->name }}</b><small>{{ $guest->email ?: 'No email' }}</small></td>
                                <td>
                                    <span class="guest-account-tag" data-account="{{ $guest->hasAccount ? 'with' : 'without' }}">
                                        {{ $guest->hasAccount ? 'With account' : 'Without account' }}
                                    </span>
                                </td>
                                <td>
                                    @if($guest->phone)
                                        <a class="admin-phone-link" href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $guest->phone) }}">{{ $guest->phone }}</a>
                                    @else
                                        No phone
                                    @endif
                                </td>
                                <td>{{ $guest->bookings }}</td>
                                <td>{{ $guest->latest->check_in->format('M j, Y') }} · {{ ucfirst($guest->latest->status) }}</td>
                                <td><a class="status-select" href="{{ route('admin.guests.show', $guest->token) }}">Open profile</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="no-bookings">{{ $search !== '' ? 'No guests match this search and account filter.' : 'No guests in this view.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $guests->links() }}
        </section>
@endsection
