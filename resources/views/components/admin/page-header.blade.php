@props(['title' => null, 'subtitle' => null, 'date' => null, 'accent' => null])
@section('staffHeaderRendered', 'yes')
<div class="staff-header-card">
    @include('admin.partials.header')
    @if($title !== null || $slot->isNotEmpty())
        <div {{ $attributes->class('staff-page-header') }}>
        @if($title === null)<div class="staff-hero-eyebrow staff-hero-legacy-eyebrow">{{ $section ?? 'Front desk' }} · @yield('pageTitle')</div>@endif
        @if($title !== null)<div class="staff-hero-heading">
            <div class="staff-hero-eyebrow">{{ $section ?? 'Front desk' }} · @yield('pageTitle')</div>
            <div>
                <div class="staff-page-title">
                    <h1>{{ $title }}@if($accent) <em>{{ $accent }}</em>@endif</h1>
                    @isset($titleAction){{ $titleAction }}@endisset
                </div>
                <div class="staff-header-meta"><p data-page-subtitle>{{ $subtitle }} @if($date)<span class="staff-header-date">· {{ $date }}</span>@endif</p>
                @isset($status)<p class="staff-header-status">{{ $status }}</p>@endisset</div>
            </div>
        </div>
        @else
            {{ $slot }}
        @endif
        @isset($stats)<dl class="staff-hero-stats">{{ $stats }}</dl>@endisset
        @isset($actions)<div class="staff-page-actions">{{ $actions }}</div>@endisset
    </div>
    @endif
    <span class="staff-pin-marker" aria-hidden="true"></span>
</div>
