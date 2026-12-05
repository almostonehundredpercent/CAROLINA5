@push('styles')
<link rel="preload" as="image" href="{{ asset('images/hero/'.$lobbyImage.'.webp') }}" media="(min-width: 761px)" fetchpriority="high">
<link rel="preload" as="image" href="{{ asset('images/hero/'.$lobbyImage.'-mobile.webp') }}" media="(max-width: 760px)" fetchpriority="high">
<link rel="stylesheet" href="{{ asset('css/carolina-home-sections.css') }}?v={{ filemtime(public_path('css/carolina-home-sections.css')) }}">
<link rel="stylesheet" href="{{ asset('css/promo-campaign.css') }}?v={{ filemtime(public_path('css/promo-campaign.css')) }}">
<link rel="stylesheet" href="{{ asset('css/public-lobby.css') }}?v={{ filemtime(public_path('css/public-lobby.css')) }}">
<script type="module" src="{{ asset('js/public-lobby.js') }}?v={{ filemtime(public_path('js/public-lobby.js')) }}"></script>
<script type="module" src="{{ asset('js/lobby-voucher.js') }}?v={{ filemtime(public_path('js/lobby-voucher.js')) }}"></script>
@endpush
