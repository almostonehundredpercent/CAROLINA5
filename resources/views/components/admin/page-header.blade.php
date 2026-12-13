@props(['title' => null, 'subtitle' => null, 'date' => null])
@section('staffHeaderRendered', 'yes')
<div class="staff-header-card">
    @include('admin.partials.header')
    @if($title !== null || $slot->isNotEmpty())
        <div {{ $attributes->class('staff-page-header') }}>
        @if($title !== null)
            <div>
                <div class="staff-page-title">
                    <h1>{{ $title }}</h1>
                    @isset($titleAction){{ $titleAction }}@endisset
                </div>
                <div class="staff-header-meta"><p data-page-subtitle>{{ $subtitle }} @if($date)<span class="staff-header-date">· {{ $date }}</span>@endif</p>
                @isset($status)<p class="staff-header-status">{{ $status }}</p>@endisset</div>
            </div>
        @isset($actions)<div class="staff-page-actions">{{ $actions }}</div>@endisset
        @else
                {{ $slot }}
        @endif
    </div>
    @endif
    <span class="staff-pin-marker" aria-hidden="true"></span>
</div>
