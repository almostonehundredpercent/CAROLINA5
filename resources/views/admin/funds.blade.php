<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Funds · Carolina Admin</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-inventory.css') }}?v={{ filemtime(public_path('css/admin-inventory.css')) }}">
</head>
<body><div class="admin-shell">@include('admin.partials.sidebar')
<main class="admin-main funds-page">
    <header class="admin-topbar"><div><p class="admin-kicker">INVENTORY &amp; OPERATIONS</p><h1>Business funds</h1><p class="admin-subtitle">Set opening balances and track repair costs and recorded inventory purchases by source.</p></div></header>
    @if(session('success'))<div class="admin-flash" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<section class="ops-validation-alert" role="alert"><strong>Check the fund details</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    <nav class="funds-page-nav"><a class="ops-link" href="{{ route('admin.inventory') }}">← Back to Inventory</a></nav>
    <section class="funds-overview" aria-label="Fund balances">
        @foreach($accounts as $account)
            <article class="panel fund-account-card">
                <div class="fund-account-heading"><div><p class="admin-kicker">PURCHASE SOURCE</p><h2>{{ $account->source }}</h2></div>
                    @if($account->current_balance !== null)<strong class="fund-current-balance {{ $account->current_balance < 0 ? 'is-negative' : '' }}">₱{{ number_format($account->current_balance, 2) }}</strong>@else<strong class="fund-current-balance is-unset">Not set</strong>@endif
                </div>
                @if($account->current_balance !== null)<p class="fund-balance-caption">Current balance</p>@else<p class="fund-balance-caption">Enter the opening amount and start date to calculate a current balance.</p>@endif
                <form class="ops-form fund-opening-form" method="POST" action="{{ route('admin.inventory.funds.update', $account->id) }}">@csrf @method('PATCH')
                    <label>Opening balance (₱)<input name="opening_balance" type="number" min="0" max="999999999999.99" step="0.01" value="{{ old('opening_balance', $account->opening_balance) }}" required></label>
                    <label>Balance as of<input name="opening_date" type="date" max="{{ \App\Support\PropertyTime::today() }}" value="{{ old('opening_date', $account->opening_date?->format('Y-m-d')) }}" required></label>
                    <button type="submit">Save opening balance</button>
                </form>
                @if($account->opening_date)<small>Expenses dated {{ $account->opening_date->format('M j, Y') }} onward reduce this balance. Earlier expenses remain in history as part of the opening amount.</small>@endif
            </article>
        @endforeach
    </section>

    <section class="panel funds-history-panel">
        <div class="panel-heading"><div><p class="admin-kicker">AUDIT TRAIL</p><h2>Fund activity</h2></div></div>
        <p class="funds-history-note">Repair costs are recorded once when a work order is completed. Stock purchases use their recorded purchase source and cost.</p>
        <div class="funds-history-scroll" role="region" aria-label="Fund transaction history" tabindex="0">
            <table class="funds-history-table">
                <thead><tr><th scope="col">Date</th><th scope="col">Source</th><th scope="col">Activity</th><th scope="col">Room / Work order</th><th scope="col">Recorded by</th><th scope="col">Amount</th></tr></thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($transaction['date'])->format('M j, Y') }}</td>
                            <td>{{ $transaction['source'] }}</td>
                            <td><strong>{{ $transaction['type'] }}</strong><small>{{ $transaction['description'] }}</small>
                                @if($transaction['supplier'])<small>Supplier: {{ $transaction['supplier'] }}</small>@endif
                                @if($transaction['receipt_number'])<small>Receipt: {{ $transaction['receipt_number'] }}</small>@endif
                                @if($transaction['recommendation'])<small>CAROL: {{ $transaction['recommendation'] }}</small>@endif
                                @if($transaction['included_in_opening'])<small class="fund-history-included">Included in opening balance; not deducted again.</small>@endif
                            </td>
                            <td>{{ $transaction['room'] ?: 'Stockroom' }}@if($transaction['work_order_id'])<small>Work order #{{ $transaction['work_order_id'] }}</small>@endif</td>
                            <td>{{ $transaction['staff'] ?: 'Staff account unavailable' }}</td>
                            <td class="fund-history-amount">{{ $transaction['amount'] !== null ? '₱'.number_format($transaction['amount'], 2) : 'Not recorded' }}</td>
                        </tr>
                    @empty<tr><td colspan="6">No fund activity has been recorded yet.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
    </section>
</main></div></body></html>
