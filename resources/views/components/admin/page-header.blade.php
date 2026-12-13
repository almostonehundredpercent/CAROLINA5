@props(['title' => null, 'subtitle' => null, 'date' => null])
<header {{ $attributes->class('staff-page-header') }}>
    @if($title !== null)
    <div>
        <h1>{{ $title }}</h1>
        <p>{{ $subtitle }} @if($date)<span class="staff-header-date">· {{ $date }}</span>@endif</p>
        @isset($status)<p class="staff-header-status">{{ $status }}</p>@endisset
    </div>
    @isset($actions)<div class="staff-page-actions">{{ $actions }}</div>@endisset
    @else
        {{ $slot }}
    @endif
</header>
