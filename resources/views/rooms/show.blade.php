@extends('layouts.app')
@php
    $mobileGallerySrcset = static fn (?string $srcset): string => collect(explode(', ', $srcset ?? ''))
        ->reject(fn ($candidate) => $candidate === '' || str_ends_with($candidate, ' 1200w'))->implode(', ');
@endphp
@push('home-image-preloads')
@if($detailPreloadSrcset = $room->responsiveWebpSrcset())
@if($detailMobileSrcset = $mobileGallerySrcset($detailPreloadSrcset))
<link rel="preload" as="image" imagesrcset="{{ $detailMobileSrcset }}" imagesizes="100vw" media="(max-width: 767px)" type="image/webp" fetchpriority="high">
@endif
<link rel="preload" as="image" imagesrcset="{{ $detailPreloadSrcset }}" imagesizes="(max-width: 800px) 100vw, 50vw" @if($detailMobileSrcset) media="(min-width: 768px)" @endif type="image/webp" fetchpriority="high">
@else
<link rel="preload" as="image" href="{{ $room->versionedImageUrl() }}" fetchpriority="high">
@endif
@endpush
@push('styles')
<link rel="stylesheet" href="{{ asset('css/room-detail-transition.css') }}?v={{ filemtime(public_path('css/room-detail-transition.css')) }}">
<style>
@media (prefers-reduced-motion: no-preference) {
    .room-detail-photo { view-transition-name: room-photo-{{ $room->id }}; }
    .room-detail-copy h1 { view-transition-name: room-title-{{ $room->id }}; }
}
</style>
<link rel="stylesheet" href="{{ asset('css/promo-campaign.css') }}?v={{ filemtime(public_path('css/promo-campaign.css')) }}">
<link rel="stylesheet" href="{{ asset('css/room-gallery.css') }}?v={{ filemtime(public_path('css/room-gallery.css')) }}">
<link rel="stylesheet" href="{{ asset('css/room-detail.css') }}?v={{ filemtime(public_path('css/room-detail.css')) }}">
<link rel="stylesheet" href="{{ asset('css/carolina-home-sections.css') }}?v={{ filemtime(public_path('css/carolina-home-sections.css')) }}">
<link rel="stylesheet" href="{{ asset('css/room-detail-lobby.css') }}?v={{ filemtime(public_path('css/room-detail-lobby.css')) }}">
<script type="module" src="{{ asset('js/room-detail-lobby.js') }}?v={{ filemtime(public_path('js/room-detail-lobby.js')) }}"></script>
<script type="module" src="{{ asset('js/lobby-voucher.js') }}?v={{ filemtime(public_path('js/lobby-voucher.js')) }}"></script>
@endpush
<style>.room-unavailable{display:grid;gap:5px;margin:20px 0;padding:14px 16px;border:1px solid #f0c5bd;border-radius:8px;background:#fff1ee;color:#973e32}.room-unavailable span{font-size:.88rem;line-height:1.45}.room-unavailable .room-next-opening{margin:5px 0;padding:10px 12px;border-radius:7px;background:#fffaf7;color:#622d22}.room-next-opening strong{display:block;font-size:.83rem}.dark-mode .room-unavailable{background:#43231e;border-color:#9a5143;color:#ffd5c9}.dark-mode .room-unavailable .room-next-opening{background:#2b1b18;color:#ffe8d8}.room-promo{margin:18px 0;padding:14px 16px;border:1px solid #efc47d;border-radius:9px;background:#fff8ec;color:#6b3b05}.room-promo b,.room-promo small{display:block}.room-promo code{display:inline-block;margin-top:7px;color:#a05200;font-weight:800}.dark-mode .room-promo{background:#30251f;border-color:#76552e;color:#ffd391}</style>
@section('content')
<section class="room-detail room-detail-lobby">
    <x-site-back-link :href="route('rooms.index', request()->query())" label="Back to previous page" :history="true" class="room-detail-back" />
    <picture class="room-detail-photo" data-room-type="{{ $room->room_type }}">@if($roomWebpSrcset = $room->responsiveWebpSrcset())@if($detailMobileSrcset = $mobileGallerySrcset($roomWebpSrcset))<source media="(max-width: 767px)" type="image/webp" srcset="{{ $detailMobileSrcset }}" sizes="100vw">@endif<source type="image/webp" srcset="{{ $roomWebpSrcset }}" sizes="(max-width: 800px) 100vw, 50vw">@endif<img src="{{ $room->versionedImageUrl() }}" alt="{{ $room->name }}" fetchpriority="high" decoding="async"></picture>
    <div class="room-detail-copy">
        <span class="eyebrow">{{ $room->room_type }}</span>
        <h1>@if(preg_match('/^(.*?)(\d+)$/u', $room->name, $roomTitleParts)){{ $roomTitleParts[1] }}<em>{{ $roomTitleParts[2] }}</em>@else{{ $room->name }}@endif</h1>
        <p class="lead">{{ $room->description }}</p>
        <div class="facts"><span><svg class="detail-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 17v-6h18v6M5 11V7h6a3 3 0 0 1 3 3v1M3 17v3M21 17v3"/></svg>{{ $room->beds }} bed{{ $room->beds > 1 ? 's' : '' }}</span><span><svg class="detail-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0M16 5.5a3 3 0 0 1 0 5M18.5 20a5 5 0 0 0-3-4.6"/></svg>Up to {{ $room->booking_guest_limit }} guests</span></div>
        <div class="room-rating">@if($room->approved_reviews_count)<span class="review-stars">★ {{ number_format($room->approved_reviews_avg_rating, 1) }}</span><small>from {{ $room->approved_reviews_count }} verified {{ Str::plural('stay', $room->approved_reviews_count) }}</small>@else<small>No verified reviews yet</small>@endif</div>
        <h2 class="room-detail-price"><span>₱{{ number_format(\App\Support\StayPricing::startingPrice($room)) }}</span> <small>Starting price · {{ \App\Support\StayPricing::startingPackageLabel($room) }}</small></h2>
        <div class="room-promo room-breakfast"><b>Free breakfast is package-specific.</b><small>It is included only with the 22-hour package at ₱850 for up to 2 guests. Other packages do not include breakfast.</small></div>
        @foreach($room->promoCodes as $promo)<div class="room-promo ber-promo lobby-voucher lobby-voucher--compact room-detail-voucher"><div class="ber-promo-layout"><div class="ber-promo-copy"><b>{{ $promo->name }}</b><small>{{ $promo->description }}</small></div><button class="room-code-copy" type="button" data-room-code="{{ $promo->code }}" aria-label="Copy code {{ $promo->code }}"><code>Use {{ $promo->code }}</code></button></div></div>@endforeach
        <section class="room-inclusions" aria-label="Room amenities and equipment">
            @if($room->listing_checklist_set)
                @php
                    $inRoomItems = collect();
                    $includedSupplies = collect();
                @endphp
            @endif
            <h3>Amenities &amp; equipment</h3>
            <div class="amenities">@foreach($room->listingInclusions() as $amenity)<span><svg class="detail-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="m8.5 12 2.3 2.3 4.8-5"/></svg>{{ $amenity }}</span>@endforeach</div>
            @if($inRoomItems->isNotEmpty())
                <h4>In this room</h4>
                <div class="amenities">@foreach($inRoomItems as $item)<span>{{ $item->name }} · {{ $item->observed - $item->broken }}</span>@endforeach</div>
            @endif
            @if($includedSupplies->isNotEmpty())
                <h4>Included per guest</h4>
                <div class="amenities">@foreach($includedSupplies as $item)<span>{{ $item->name }} · {{ $item->per_guest }}</span>@endforeach</div>
            @endif
        </section>
        @if($room->availability_reason)
            <div class="room-unavailable"><b>{{ isset($bookingSearch['check_in']) ? 'Unavailable for this stay' : 'Unavailable right now' }}</b><span>{{ $room->availability_reason === 'Booked' ? 'This room is booked for the selected time.' : ($room->availability_reason === 'Maintenance' ? 'This room is under maintenance for the selected time.' : 'This room is unavailable for '.$room->availability_reason.'.') }}</span>@if($nextAvailableAt)<span class="room-next-opening"><strong>Next available for a {{ $stayHours === 24 ? '1-night' : $stayHours.'-hour' }} stay</strong>{{ $nextAvailableAt->format('M j, Y') }} at {{ $nextAvailableAt->format('g:i A') }}</span>@else<span>Next available time has not been scheduled.</span>@endif<span>Choose another date or time to check availability.</span></div>
            @if($nextBookingUrl)
                <div class="reservation-actions room-future-actions room-mobile-action">
                    <a class="button" href="{{ $nextBookingUrl }}">{{ $nextBookingMode === 'hourly' ? 'Book next available time' : 'Choose another date' }}</a>
                    <a class="button button-outline" href="{{ route('rooms.index') }}">Explore other rooms</a>
                </div>
            @else
                <a class="text-link room-mobile-action" href="{{ route('rooms.index') }}">Explore other rooms and dates →</a>
            @endif
        @elseif(auth()->check())
            <a class="button room-detail-reserve room-mobile-action" href="{{ route('bookings.create', ['room' => $room] + $bookingSearch) }}">Reserve this room</a>
        @else
            <div class="reservation-actions room-mobile-action"><a class="button" href="{{ route('bookings.create', ['room' => $room, 'guest' => 1] + $bookingSearch) }}">Continue as guest</a><a class="button button-outline" href="{{ route('login', ['room' => $room->slug] + $bookingSearch) }}">Sign in to reserve</a></div>
        @endif
    </div>
</section>
<section class="section compact reviews-section"><div class="section-heading"><div><span class="eyebrow">GUEST REVIEWS</span><h2>Verified stays at <em>{{ $room->name }}</em></h2></div>@if($room->approved_reviews_count)<span class="review-summary"><b>★ {{ number_format($room->approved_reviews_avg_rating, 1) }}</b> · {{ $room->approved_reviews_count }} {{ Str::plural('review', $room->approved_reviews_count) }}</span>@endif</div><div class="review-list">@forelse($room->approvedReviews as $review)<article class="public-review"><div><b>{{ $review->guest_name }}</b><small>Verified stay · {{ $review->approved_at?->format('M Y') }}</small></div><span class="review-stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>@if($review->comment)<p>{{ $review->comment }}</p>@endif @if($review->cleanliness_rating || $review->comfort_rating || $review->value_rating)<small class="review-detail">Cleanliness {{ $review->cleanliness_rating ?? '—' }}/5 · Comfort {{ $review->comfort_rating ?? '—' }}/5 · Value {{ $review->value_rating ?? '—' }}/5</small>@endif</article>@empty<p class="empty-review">Reviews from completed stays will appear here.</p>@endforelse</div></section>
@php
    $roomGalleryImages = match ($room->slug) {
        'air-conditioned-room-couple' => [
            asset('images/rooms/room-2-angle-3.jpg'),
            asset('images/rooms/room-2-angle-1.jpg'),
            asset('images/rooms/room-2-angle-2.jpg'),
        ],
        'fan-room-couple' => [
            asset('images/rooms/room-3-angle-1.jpg'),
            asset('images/rooms/room-3-angle-2.jpg'),
            asset('images/rooms/room-3-angle-3.jpg'),
        ],
        'air-conditioned-day-stay' => [
            asset('images/rooms/room-4-angle-1.jpg'),
            asset('images/rooms/room-4-angle-3.jpg'),
        ],
        'whole-house-panal-10-guests' => [
            asset('images/rooms/room-5-angle-1.jpg'),
            asset('images/rooms/room-5-angle-2.jpg'),
            asset('images/rooms/room-5-angle-3.jpg'),
        ],
        'carolina-room-7' => [
            asset('images/rooms/room-7-angle-4.jpg'),
            asset('images/rooms/room-7-angle-1.jpg'),
            asset('images/rooms/room-7-angle-2.jpg'),
            asset('images/rooms/room-7-angle-3.jpg'),
        ],
        'carolina-room-10' => [
            asset('images/rooms/room-10-angle-3.jpg'),
            asset('images/rooms/room-10-angle-1.jpg'),
            asset('images/rooms/room-10-angle-2.jpg'),
        ],
        'carolina-room-11' => [
            asset('images/rooms/room-11-angle-3.jpg'),
            asset('images/rooms/room-11-angle-1.jpg'),
            asset('images/rooms/room-11-angle-2.jpg'),
        ],
        'carolina-room-13' => [
            $room->versionedImageUrl(asset('images/rooms/room-13-angle-2.jpg')),
            $room->versionedImageUrl(asset('images/rooms/room-13-angle-1.jpg')),
        ],
        default => $room->image_url ? [$room->versionedImageUrl()] : [],
    };
@endphp
@if (count($roomGalleryImages) > 0)
    <script id="room-gallery-data" type="application/json">@json(['room' => $room->name, 'images' => $roomGalleryImages, 'mobileSources' => collect($roomGalleryImages)->map(fn ($image) => $mobileGallerySrcset($room->responsiveWebpSrcset($image)))->values()])</script>
    <script src="{{ asset('js/room-gallery.js') }}?v={{ filemtime(public_path('js/room-gallery.js')) }}" defer></script>
@endif
@include('rooms.partials.refresh-on-property-day-change')
@endsection
