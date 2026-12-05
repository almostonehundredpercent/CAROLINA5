@extends('layouts.app')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/rooms-premium.css') }}?v={{ filemtime(public_path('css/rooms-premium.css')) }}">
<link rel="stylesheet" href="{{ asset('css/promo-campaign.css') }}?v={{ filemtime(public_path('css/promo-campaign.css')) }}">
<link rel="stylesheet" href="{{ asset('css/carolina-home-sections.css') }}?v={{ filemtime(public_path('css/carolina-home-sections.css')) }}">
<link rel="stylesheet" href="{{ asset('css/rooms-catalogue.css') }}?v={{ filemtime(public_path('css/rooms-catalogue.css')) }}">
<script type="module" src="{{ asset('js/lobby-voucher.js') }}?v={{ filemtime(public_path('js/lobby-voucher.js')) }}"></script>
<script type="module" src="{{ asset('js/rooms-motion.js') }}?v={{ filemtime(public_path('js/rooms-motion.js')) }}"></script>
@if($bookingMode)
<link rel="stylesheet" href="{{ asset('css/book-rooms.css') }}?v={{ filemtime(public_path('css/book-rooms.css')) }}">
<script type="module" src="{{ asset('js/book-rooms.js') }}?v={{ filemtime(public_path('js/book-rooms.js')) }}"></script>
<link rel="preload" as="image" href="{{ asset('images/hero/book-header.webp') }}" media="(min-width:768px)" fetchpriority="high">
<link rel="preload" as="image" href="{{ asset('images/hero/book-header-mobile.webp') }}" media="(max-width:767px)" fetchpriority="high">
@endif
@endpush
@section('content')
<style>.room-promo-badge{display:inline-flex;margin:8px 0 0;padding:6px 9px;border-radius:999px;background:#fff0d8;color:#a05200;font-size:.72rem;font-weight:800}.dark-mode .room-promo-badge{background:#4a3220;color:#ffd391}</style>
<section class="page-hero rooms-hero rooms-catalogue{{ $bookingMode ? ' book-hero' : '' }}"><div>
    @unless($bookingMode)
        <nav class="rooms-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a> <span aria-hidden="true">/</span> <span aria-current="page">Rooms</span></nav>
    @endunless
    <h1>@if($bookingMode)<span>Choose a room</span> <em>to book</em>@else<span>Our</span> <em>rooms</em>@endif</h1><p>{{ $bookingMode ? 'Choose a room to continue straight to booking.' : 'Compare room details, amenities, and rates.' }}</p>
</div></section>
<section class="section compact rooms-results">
    @if($bookingMode)
    @php
        $bookSearchKeys = ['check_in', 'stay', 'check_in_time', 'guests', 'sort'];
        $bookSearchOpen = request()->anyFilled($bookSearchKeys) || $errors->hasAny($bookSearchKeys);
        foreach ($bookSearchKeys as $bookSearchKey) {
            $bookSearchOpen = $bookSearchOpen || filled(old($bookSearchKey));
        }
    @endphp
    <div class="book-search-dock{{ $bookSearchOpen ? ' is-open' : '' }}">
        <button class="book-search-summary" type="button" aria-expanded="{{ $bookSearchOpen ? 'true' : 'false' }}" aria-controls="book-search-panel">Check availability</button>
        <div class="book-search-panel" id="book-search-panel"><div class="book-search-inner">
    <form class="filter-bar rooms-search" method="GET" action="{{ route('booking.start') }}">
        <input id="rooms-check-in" type="hidden" name="check_in" value="{{ $filters['check_in'] ?? '' }}">
        <div class="rooms-date-control" id="rooms-date-control"><button class="rooms-date-trigger" id="rooms-check-in-trigger" type="button" aria-expanded="false" aria-controls="rooms-search-calendar"><svg class="rooms-mobile-icon" data-room-icon="calendar" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path></svg><span class="rooms-date-copy"><span>Check-in date</span><b>Choose date</b></span></button>
        <section class="rooms-search-calendar" id="rooms-search-calendar" hidden aria-label="Choose check-in date"><div class="rooms-calendar-head"><button type="button" id="rooms-calendar-prev" aria-label="Previous month">‹</button><b id="rooms-calendar-month"></b><button type="button" id="rooms-calendar-next" aria-label="Next month">›</button></div><div class="rooms-calendar-week"><span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span></div><div class="rooms-calendar-days" id="rooms-calendar-days"></div><p class="rooms-calendar-note" id="rooms-calendar-note" aria-live="polite">Choose your check-in date and time. Your stay length sets the check-out automatically.</p></section></div>
        <div class="rooms-choice" id="rooms-stay-choice"><span class="rooms-field-label"><svg class="rooms-mobile-icon" data-room-icon="stay" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3h8M9 3v5l-4.5 8.2A3.2 3.2 0 0 0 7.3 21h9.4a3.2 3.2 0 0 0 2.8-4.8L15 8V3M8 14h8"></path></svg><span>Stay length</span></span><input id="rooms-stay" type="hidden" name="stay" value="{{ $filters['stay'] ?? '3' }}"><button id="rooms-stay-trigger" type="button" aria-expanded="false">3 hours</button><div class="rooms-choice-menu" id="rooms-stay-menu" hidden>@foreach([3 => '3 hours', 6 => '6 hours', 8 => '8 hours', 12 => '12 hours', 22 => '22 hours · Fan ₱450 / AC ₱850', 'month' => '1 month'] as $hours => $label)<button type="button" data-stay="{{ $hours }}">{{ $label }}</button>@endforeach</div></div>
        <div class="rooms-time-field" id="rooms-time-field" hidden>
            <span class="rooms-field-label"><svg class="rooms-mobile-icon" data-room-icon="time" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3.5 2"></path></svg><span>Check-in time</span></span>
            <input id="rooms-check-in-time" name="check_in_time" type="hidden" value="{{ $filters['check_in_time'] ?? '12:00' }}">
            <button id="rooms-time-trigger" type="button" aria-expanded="false">Choose time</button>
            <div class="rooms-time-menu" id="rooms-time-menu" hidden>@for($hour = 6; $hour < 24; $hour++)<button type="button" data-time="{{ str_pad($hour, 2, '0', STR_PAD_LEFT) }}:00">{{ \Carbon\Carbon::createFromTime($hour)->format('g A') }}</button>@endfor</div>
        </div>
        <div class="rooms-choice" id="rooms-guests-choice"><span class="rooms-field-label"><svg class="rooms-mobile-icon" data-room-icon="guests" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 8v6M23 11h-6"></path></svg><span>Guests</span></span><input id="rooms-guests" type="hidden" name="guests" value="{{ $filters['guests'] ?? '' }}"><button id="rooms-guests-trigger" type="button" aria-expanded="false">Any guests</button><div class="rooms-choice-menu" id="rooms-guests-menu" hidden><button type="button" data-guests="">Any guests</button>@foreach([1,2,3,4,5,6] as $number)<button type="button" data-guests="{{ $number }}">{{ $number }}+ guests</button>@endforeach</div></div>
        @php($roomSort = $filters['sort'] ?? 'recommended')
        <div class="rooms-sort-control" id="rooms-sort-control"><span class="rooms-field-label" id="rooms-sort-label"><svg class="rooms-mobile-icon" data-room-icon="sort" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"></path></svg><span>Sort by price</span></span><input id="rooms-sort" type="hidden" name="sort" value="{{ $roomSort }}"><button id="rooms-sort-trigger" type="button" aria-labelledby="rooms-sort-label rooms-sort-current" aria-expanded="false" aria-controls="rooms-sort-menu"><span id="rooms-sort-current">{{ ['recommended' => 'Recommended', 'price_asc' => 'Lowest first', 'price_desc' => 'Highest first'][$roomSort] ?? 'Recommended' }}</span></button><div class="rooms-sort-menu" id="rooms-sort-menu" role="group" aria-label="Sort by price" hidden>@foreach(['recommended' => ['Recommended', 'Best overall match'], 'price_asc' => ['Lowest first', 'Lower starting price to higher'], 'price_desc' => ['Highest first', 'Higher starting price to lower']] as $sortValue => [$sortLabel, $sortDescription])<button type="button" data-sort="{{ $sortValue }}" aria-pressed="{{ $roomSort === $sortValue ? 'true' : 'false' }}"><span>{{ $sortLabel }}</span><small>{{ $sortDescription }}</small><b class="rooms-sort-check" aria-hidden="true">✓</b></button>@endforeach</div></div>
        <button class="button">Check availability<svg class="rooms-action-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"></circle><path d="m16 16 4.5 4.5M8 10.5h5M10.5 8v5"></path></svg></button>
    </form>
        </div></div>
    </div>
@endif

    @include('rooms.partials.promo-banner')
    @if($bookingMode)
        <p class="result-count"><strong>{{ $rooms->count() }}</strong> room{{ $rooms->count() === 1 ? '' : 's' }} listed. Availability is shown for {{ isset($filters['check_in']) ? 'your selected stay' : 'right now' }}; unavailable rooms remain visible so you can choose another stay.</p>
    @else
        <p class="result-count">Browse details and rates for <strong>{{ $rooms->count() }}</strong> room options.</p>
    @endif
    @php($roomPages = $rooms->chunk(6)->values())
    <div class="rooms-carousel" id="rooms-carousel">
        <div class="rooms-page-track" id="rooms-page-track">
            @forelse($roomPages as $pageIndex => $roomPage)
                <div class="rooms-page" role="group" data-room-page="{{ $pageIndex + 1 }}" aria-label="Rooms {{ $pageIndex * 6 + 1 }} to {{ min(($pageIndex + 1) * 6, $rooms->count()) }}">
                    <div class="room-grid">
                        @foreach($roomPage as $room)
                            <article class="room-card rooms-card" style="--room-card: room-card-{{ $room->id }}; --room-photo: room-photo-{{ $room->id }}; --room-title: room-title-{{ $room->id }}">
                                <picture>@if($roomWebpSrcset = $room->responsiveWebpSrcset())<source type="image/webp" srcset="{{ $roomWebpSrcset }}" sizes="(max-width: 650px) 82vw, (max-width: 900px) 45vw, 30vw">@endif<img src="{{ $room->versionedImageUrl() }}" alt="{{ $room->name }}" @if($room->slug === 'whole-house-panal-10-guests') onerror="this.onerror=null; const picture=this.closest('picture'); picture?.querySelectorAll('source').forEach(source=>source.remove()); this.removeAttribute('srcset'); this.src='{{ asset('images/rooms/room-5-angle-1.jpg') }}';" @endif @if($roomSrcset = $room->responsiveImageSrcset()) srcset="{{ $roomSrcset }}" sizes="(max-width: 650px) 82vw, (max-width: 900px) 45vw, 30vw" @endif @if(($pageIndex * 6 + $loop->index) > 2) loading="lazy" @endif decoding="async"></picture>
                                <div class="room-card-body">
                                    <span>{{ $room->room_type }} · {{ $room->beds }} bed{{ $room->beds > 1 ? 's' : '' }} · {{ $room->booking_guest_limit }} guests</span>
                                    <h3>{{ $room->name }}</h3>
                                    @php($hasStaySearch = isset($filters['check_in']))
                                    @if($bookingMode)
                                        <div class="room-availability-line"><span class="room-availability-badge {{ $room->availability_reason ? 'is-unavailable' : 'is-available' }}">{{ $room->availability_reason ? ($hasStaySearch ? 'Unavailable for stay' : 'Unavailable now') : ($hasStaySearch ? 'Available for stay' : 'Available now') }}</span>@if($room->availability_reason)<small>{{ $room->availability_reason === 'Maintenance' ? '(Maintenance)' : $room->availability_reason }}</small>@endif</div>
                                        <section class="room-card-availability" data-availability-url="{{ route('rooms.availability', $room) }}">
                                        <button class="room-availability-toggle" type="button" aria-expanded="false" aria-controls="room-availability-{{ $room->id }}">
                                            <span><b>View booked dates</b><small>Unavailable dates are marked in red.</small></span><span aria-hidden="true">＋</span>
                                        </button>
                                        <div class="room-availability-panel" id="room-availability-{{ $room->id }}" hidden>
                                            <div class="room-availability-calendar" role="group" aria-label="Availability for {{ $room->name }}">
                                                <div class="room-availability-head"><button type="button" data-month-prev aria-label="Previous month">‹</button><b data-month-label></b><button type="button" data-month-next aria-label="Next month">›</button></div>
                                                <div class="room-availability-week" aria-hidden="true"><span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span></div>
                                                <div class="room-availability-days" data-calendar-days></div>
                                                <div class="room-availability-detail" aria-live="polite">Choose a date to see its booked times.</div>
                                                <p class="room-availability-legend"><i aria-hidden="true"></i>Booked or unavailable</p>
                                            </div>
                                        </div>
                                        </section>
                                    @else
                                        @if($items = $room->listingInclusions())<div class="room-info-amenities">@foreach($items as $amenity)<span>{{ $amenity }}</span>@endforeach</div>@endif
                                    @endif
                                    <div class="room-card-social">
                                        @if($room->promoCodes->isNotEmpty())<small class="room-promo-badge">{{ $room->promoCodes->first()->name }} · {{ $room->promoCodes->first()->code }}</small>@endif
                                        @include('rooms.partials.card-rating', ['room' => $room])
                                    </div>
                                    <p>{{ $room->description }}</p>
                                    @php($roomActionUrl = $bookingMode ? route('bookings.create', ['room' => $room] + $filters + (auth()->guest() ? ['guest' => 1] : [])) : route('rooms.show', ['room' => $room] + $filters))
                                    @php($roomActionLabel = $bookingMode ? ($room->availability_reason ? 'View other stay options' : 'Book this room') : 'View room details')
                                    <div class="rooms-card-footer"><strong><span>₱{{ number_format(\App\Support\StayPricing::startingPrice($room)) }}</span><small>Starting price · {{ \App\Support\StayPricing::startingPackageLabel($room) }}</small></strong><a class="button small" href="{{ $roomActionUrl }}">{{ $roomActionLabel }} <span aria-hidden="true">→</span></a></div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="room-grid"><div class="empty-state"><h2>{{ $bookingMode ? 'No rooms available' : 'Room information is coming soon' }}</h2><p>{{ $bookingMode ? 'Try a different date or stay length, or choose a smaller group.' : 'Room details will appear here when the catalogue is ready.' }}</p><a class="text-link" href="{{ route($bookingMode ? 'booking.start' : 'rooms.index') }}">{{ $bookingMode ? 'Clear search' : 'Browse rooms' }}</a></div></div>
            @endforelse
        </div>
        <nav class="rooms-pagination" aria-label="Room pages" @if($roomPages->count() < 2) hidden @endif>
            <p class="rooms-page-summary" id="rooms-page-summary" aria-live="polite"><span class="rooms-page-range" id="rooms-page-range"></span><span class="rooms-page-separator" aria-hidden="true"> · </span><span class="rooms-page-position" id="rooms-page-position"></span></p>
            <div class="rooms-pagination-controls">
                <button class="rooms-pagination-step" type="button" id="rooms-page-previous" aria-label="Show previous page of rooms" aria-controls="rooms-page-track">Previous</button>
                <div class="rooms-page-numbers" id="rooms-page-numbers" aria-label="Choose a page"></div>
                <button class="rooms-pagination-step" type="button" id="rooms-page-next" aria-label="Show next page of rooms" aria-controls="rooms-page-track">Next</button>
            </div>
        </nav>
    </div>
</section>
@if($bookingMode)
<script>
document.addEventListener('DOMContentLoaded', () => {
    const calendar=document.getElementById('rooms-search-calendar'),days=document.getElementById('rooms-calendar-days'),month=document.getElementById('rooms-calendar-month'),note=document.getElementById('rooms-calendar-note'),checkIn=document.getElementById('rooms-check-in'),trigger=document.getElementById('rooms-check-in-trigger'),stay=document.getElementById('rooms-stay'),stayChoice=document.getElementById('rooms-stay-choice'),stayTrigger=document.getElementById('rooms-stay-trigger'),stayMenu=document.getElementById('rooms-stay-menu'),guests=document.getElementById('rooms-guests'),guestsChoice=document.getElementById('rooms-guests-choice'),guestsTrigger=document.getElementById('rooms-guests-trigger'),guestsMenu=document.getElementById('rooms-guests-menu'),timeField=document.getElementById('rooms-time-field'),timeValue=document.getElementById('rooms-check-in-time'),timeTrigger=document.getElementById('rooms-time-trigger'),timeMenu=document.getElementById('rooms-time-menu'),sortControl=document.getElementById('rooms-sort-control'),sortTrigger=document.getElementById('rooms-sort-trigger'),sortMenu=document.getElementById('rooms-sort-menu'),sortValue=document.getElementById('rooms-sort'),sortCurrent=document.getElementById('rooms-sort-current');
    const today=new Date(); today.setHours(0,0,0,0); let cursor=new Date(today.getFullYear(),today.getMonth(),1);
    const iso=d=>`${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
    const pretty=v=>v?new Date(`${v}T00:00:00`).toLocaleDateString('en-PH',{month:'short',day:'numeric',year:'numeric'}):'Choose date';
    const prettyTime=value=>new Date(`2000-01-01T${value}`).toLocaleTimeString('en-PH',{hour:'numeric',minute:'2-digit'});
    const stayLabel=value=>Number(value)===720||value==='month'?'1 month':Number(value)===22?'22h · Fan ₱450 / AC ₱850':String(value)+' hours';
    const sync=()=>{trigger.querySelector('b').textContent=pretty(checkIn.value);stayTrigger.textContent=stayLabel(stay.value);guestsTrigger.textContent=guests.value?`${guests.value}+ guests`:'Any guests';timeField.hidden=false;timeTrigger.textContent=prettyTime(timeValue.value);note.textContent='Choose your check-in date and time. Your stay length sets the check-out automatically.'};
    const render=()=>{days.innerHTML='';month.textContent=cursor.toLocaleDateString('en-PH',{month:'long',year:'numeric'});const first=new Date(cursor.getFullYear(),cursor.getMonth(),1),last=new Date(cursor.getFullYear(),cursor.getMonth()+1,0);for(let i=0;i<first.getDay();i++)days.insertAdjacentHTML('beforeend','<span class="rooms-calendar-blank"></span>');for(let n=1;n<=last.getDate();n++){const d=new Date(cursor.getFullYear(),cursor.getMonth(),n),v=iso(d);days.insertAdjacentHTML('beforeend',`<button type="button" class="rooms-calendar-day${v===checkIn.value?' selected start':''}${d<today?' past':''}" data-date="${v}" ${d<today?'disabled':''}>${n}</button>`)}days.querySelectorAll('.rooms-calendar-day:not([disabled])').forEach(b=>b.addEventListener('click',()=>{checkIn.value=b.dataset.date;closeCalendar();sync();render()}));};
    const menus=[{menu:stayMenu,button:stayTrigger,owner:stayChoice},{menu:guestsMenu,button:guestsTrigger,owner:guestsChoice},{menu:timeMenu,button:timeTrigger,owner:timeField},{menu:sortMenu,button:sortTrigger,owner:sortControl}];
    const closeMenus=()=>menus.forEach(({menu,button,owner})=>{menu.hidden=true;button.setAttribute('aria-expanded','false');owner.classList.remove('is-open')});
    const dateControl=document.getElementById('rooms-date-control');
    const closeCalendar=()=>{calendar.hidden=true;trigger.setAttribute('aria-expanded','false');dateControl.classList.remove('is-open')};
    const closeAll=()=>{closeMenus();closeCalendar()};
    const toggleMenu=(menu,button,owner)=>{const opening=menu.hidden;closeMenus();closeCalendar();if(opening){menu.hidden=false;button.setAttribute('aria-expanded','true');owner.classList.add('is-open')}};
    trigger.addEventListener('click',()=>{const opening=calendar.hidden;closeMenus();closeCalendar();if(opening){calendar.hidden=false;trigger.setAttribute('aria-expanded','true');dateControl.classList.add('is-open');render()}});
    stayTrigger.addEventListener('click',()=>toggleMenu(stayMenu,stayTrigger,stayChoice));
    guestsTrigger.addEventListener('click',()=>toggleMenu(guestsMenu,guestsTrigger,guestsChoice));
    stayMenu.querySelectorAll('[data-stay]').forEach(button=>button.addEventListener('click',()=>{stay.value=button.dataset.stay;closeMenus();sync()}));
    guestsMenu.querySelectorAll('[data-guests]').forEach(button=>button.addEventListener('click',()=>{guests.value=button.dataset.guests;closeMenus();sync()}));
    timeTrigger.addEventListener('click',()=>toggleMenu(timeMenu,timeTrigger,timeField));
    timeMenu.querySelectorAll('[data-time]').forEach(button=>button.addEventListener('click',event=>{event.preventDefault();timeValue.value=button.dataset.time;closeMenus();sync()}));
    sortTrigger.addEventListener('click',()=>toggleMenu(sortMenu,sortTrigger,sortControl));
    sortMenu.querySelectorAll('[data-sort]').forEach(button=>button.addEventListener('click',()=>{sortValue.value=button.dataset.sort;sortCurrent.textContent=button.querySelector('span').textContent;sortMenu.querySelectorAll('[data-sort]').forEach(option=>option.setAttribute('aria-pressed',String(option===button)));closeMenus();sortTrigger.form.requestSubmit()}));
    document.getElementById('rooms-calendar-prev').addEventListener('click',()=>{const p=new Date(cursor.getFullYear(),cursor.getMonth()-1,1);if(p>=new Date(today.getFullYear(),today.getMonth(),1)){cursor=p;render()}});
    document.getElementById('rooms-calendar-next').addEventListener('click',()=>{cursor=new Date(cursor.getFullYear(),cursor.getMonth()+1,1);render()});
    document.addEventListener('click',event=>{if(!calendar.hidden&&!calendar.contains(event.target)&&!trigger.contains(event.target))closeCalendar();if(!menus.some(({owner})=>owner.contains(event.target)))closeMenus()});
    document.addEventListener('keydown',event=>{if(event.key!=='Escape')return;const openMenu=menus.find(({menu})=>!menu.hidden);if(calendar.hidden&&!openMenu)return;const returnFocus=openMenu?.button||(calendar.hidden?null:trigger);closeAll();returnFocus?.focus()});
    sync();
});
</script>
@endif
<script>
document.addEventListener('DOMContentLoaded', () => {
    const carousel = document.getElementById('rooms-carousel');
    const pages = [...(carousel?.querySelectorAll('[data-room-page]') || [])];
    const previous = document.getElementById('rooms-page-previous');
    const next = document.getElementById('rooms-page-next');
    const rangeSummary = document.getElementById('rooms-page-range');
    const pagePosition = document.getElementById('rooms-page-position');
    const pageNumbers = document.getElementById('rooms-page-numbers');
    if (pages.length < 2) return;

    let currentPage = 1;
    pages.forEach((_, index) => {
        const pageNumber = index + 1;
        const button = document.createElement('button');
        button.className = 'rooms-page-number';
        button.type = 'button';
        button.textContent = String(pageNumber);
        button.setAttribute('aria-label', `Show page ${pageNumber} of ${pages.length}`);
        button.addEventListener('click', () => showPage(pageNumber));
        pageNumbers.append(button);
    });

    const updatePage = page => {
        currentPage = Math.max(1, Math.min(pages.length, page));
        pages.forEach((element, index) => { element.hidden = index + 1 !== currentPage; });
        const firstRoom = (currentPage - 1) * 6 + 1;
        const lastRoom = Math.min(currentPage * 6, {{ $rooms->count() }});
        rangeSummary.textContent = `Showing rooms ${firstRoom}–${lastRoom} of {{ $rooms->count() }}`;
        pagePosition.textContent = `Page ${currentPage} of ${pages.length}`;
        pageNumbers.querySelectorAll('button').forEach((button, index) => {
            if (index + 1 === currentPage) button.setAttribute('aria-current', 'page');
            else button.removeAttribute('aria-current');
        });
        previous.disabled = currentPage === 1;
        next.disabled = currentPage === pages.length;
    };
    const catalogue = document.querySelector('.rooms-catalogue');
    const track = document.getElementById('rooms-page-track');
    let swap;
    const showPage = page => {
        if (page === currentPage) return;
        if (!catalogue || !document.startViewTransition || matchMedia('(prefers-reduced-motion: reduce)').matches) {
            updatePage(page);
            return;
        }
        swap?.skipTransition();
        track.style.minHeight = `${track.offsetHeight}px`;
        document.documentElement.classList.add('rooms-page-swapping');
        const transition = document.startViewTransition(() => updatePage(page));
        swap = transition;
        const cleanup = () => {
            if (swap !== transition) return;
            swap = undefined;
            track.style.removeProperty('min-height');
            document.documentElement.classList.remove('rooms-page-swapping');
        };
        transition.finished.then(cleanup, cleanup);
    };
    previous.addEventListener('click', () => showPage(currentPage - 1));
    next.addEventListener('click', () => showPage(currentPage + 1));
    updatePage(currentPage);
});
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const iso = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    const nextDate = value => { const date = new Date(`${value}T00:00:00Z`); date.setUTCDate(date.getUTCDate() + 1); return date.toISOString().slice(0, 10); };
    const wallStamp = value => String(value).replace(' ', 'T').slice(0, 19);
    const labelTime = value => new Date(`${wallStamp(value)}Z`).toLocaleTimeString('en-PH', { timeZone: 'UTC', hour: 'numeric', minute: '2-digit' });
    const labelDate = value => new Date(`${value}T00:00:00`).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' });

    const mobileViewport = window.matchMedia('(max-width: 767px)');
    const roomCards = [...document.querySelectorAll('.room-card-availability')];
    const closeCalendar = card => {
        const panel = card.querySelector('.room-availability-panel');
        if (panel.hidden) return;
        panel.hidden = true;
        const toggle = card.querySelector('.room-availability-toggle');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.lastElementChild.textContent = '＋';
    };
    const closeOtherCalendars = activeCard => {
        if (!mobileViewport.matches) return;
        roomCards.forEach(card => { if (card !== activeCard) closeCalendar(card); });
    };
    const limitOpenCalendarsOnMobile = () => {
        if (!mobileViewport.matches) return;
        let keptOpenCalendar = false;
        roomCards.forEach(card => {
            const panel = card.querySelector('.room-availability-panel');
            if (panel.hidden) return;
            if (keptOpenCalendar) closeCalendar(card);
            else keptOpenCalendar = true;
        });
    };
    mobileViewport.addEventListener('change', limitOpenCalendarsOnMobile);
    if (document.querySelector('.page-book')) {
        document.addEventListener('click', event => {
            if (mobileViewport.matches) return;
            roomCards.forEach(card => { if (!card.contains(event.target)) closeCalendar(card); });
        });
        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            const openCards = roomCards.filter(card => !card.querySelector('.room-availability-panel').hidden);
            const active = openCards.find(card => card.contains(document.activeElement)) || openCards.at(-1);
            if (!active) return;
            closeCalendar(active);
            active.querySelector('.room-availability-toggle').focus({ preventScroll:true });
        });
    }

    roomCards.forEach(card => {
        const toggle = card.querySelector('.room-availability-toggle');
        const panel = card.querySelector('.room-availability-panel');
        const days = card.querySelector('[data-calendar-days]');
        const monthLabel = card.querySelector('[data-month-label]');
        const detail = card.querySelector('.room-availability-detail');
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        let cursor = new Date(today.getFullYear(), today.getMonth(), 1);
        let ranges = [], slots = [], loaded = false, selectedDate = '';
        const forDate = value => {
            const start = `${value}T00:00:00`;
            const end = `${nextDate(value)}T00:00:00`;
            return slots.filter(slot => wallStamp(slot.start) < end && wallStamp(slot.end) > start);
        };
        const renderDetail = value => {
            selectedDate = value;
            const bookings = forDate(value);
            detail.textContent = '';
            const heading = document.createElement('strong');
            heading.textContent = labelDate(value);
            detail.append(heading);
            if (!bookings.length) {
                const free = document.createElement('span');
                free.textContent = 'No booked time recorded for this date.';
                detail.append(free);
                return;
            }
            bookings.forEach(slot => {
                const dateStart = `${value}T00:00:00`;
                const dateEnd = `${nextDate(value)}T00:00:00`;
                const slotStart = wallStamp(slot.start), slotEnd = wallStamp(slot.end);
                const overlapStart = slotStart > dateStart ? slotStart : dateStart;
                const overlapEnd = slotEnd < dateEnd ? slotEnd : dateEnd;
                const allDay = overlapStart === dateStart && overlapEnd === dateEnd;
                const row = document.createElement('span');
                row.className = 'room-availability-booked';
                row.textContent = allDay ? 'Unavailable · all day' : `Unavailable · ${labelTime(overlapStart)}–${labelTime(overlapEnd)}`;
                detail.append(row);
            });
        };
        const render = () => {
            days.innerHTML = '';
            monthLabel.textContent = cursor.toLocaleDateString('en-PH', { month: 'long', year: 'numeric' });
            const first = new Date(cursor.getFullYear(), cursor.getMonth(), 1);
            const last = new Date(cursor.getFullYear(), cursor.getMonth() + 1, 0);
            for (let blank = 0; blank < first.getDay(); blank++) days.insertAdjacentHTML('beforeend', '<span class="room-availability-blank"></span>');
            for (let number = 1; number <= last.getDate(); number++) {
                const date = new Date(cursor.getFullYear(), cursor.getMonth(), number);
                const value = iso(date);
                const booked = ranges.some(range => value >= range.start && value < range.end) || forDate(value).length > 0;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = `room-availability-day${booked ? ' booked' : ''}${selectedDate === value ? ' selected' : ''}`;
                button.dataset.date = value;
                if (value === iso(today)) button.setAttribute('aria-current', 'date');
                button.textContent = String(number);
                button.setAttribute('aria-label', `${labelDate(value)}${booked ? ', unavailable' : ', no booking recorded'}`);
                if (booked) button.title = 'Unavailable — reservation or room operation recorded';
                button.addEventListener('click', () => { renderDetail(value); render(); });
                days.append(button);
            }
        };
        let loading = false;
        const load = async () => {
            if (loaded || loading) return;
            loading = true;
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 45000);
            const slow = setTimeout(() => { detail.textContent = 'Still waiting for the room schedule…'; }, 4000);
            detail.textContent = 'Loading this room’s schedule…';
            try {
                const response = await fetch(card.dataset.availabilityUrl, { headers: { Accept: 'application/json' }, cache: 'no-store', signal: controller.signal });
                if (response.status === 429) throw new Error('rate-limited');
                if (!response.ok) throw new Error('Availability unavailable');
                const data = await response.json();
                ranges = Array.isArray(data.ranges) ? data.ranges : [];
                slots = Array.isArray(data.slots) ? data.slots : [];
                loaded = true;
                render();
                renderDetail(selectedDate || iso(today));
            } catch (error) {
                detail.textContent = error.message === 'rate-limited'
                    ? 'Too many availability checks. Please wait a minute and try again.'
                    : 'This room’s availability could not be loaded. Please try again.';
                const retry = document.createElement('button');
                retry.type = 'button';
                retry.textContent = 'Try again';
                retry.addEventListener('click', load);
                detail.append(retry);
            } finally {
                clearTimeout(timeout);
                clearTimeout(slow);
                loading = false;
            }
        };
        toggle.addEventListener('click', () => {
            if (panel.hidden) closeOtherCalendars(card);
            panel.hidden = !panel.hidden;
            toggle.setAttribute('aria-expanded', String(!panel.hidden));
            toggle.lastElementChild.textContent = panel.hidden ? '＋' : '−';
            if (!panel.hidden) load();
        });
        card.querySelector('[data-month-prev]').addEventListener('click', () => {
            const previous = new Date(cursor.getFullYear(), cursor.getMonth() - 1, 1);
            if (previous >= new Date(today.getFullYear(), today.getMonth(), 1)) { cursor = previous; render(); }
        });
        card.querySelector('[data-month-next]').addEventListener('click', () => { cursor = new Date(cursor.getFullYear(), cursor.getMonth() + 1, 1); render(); });
    });
});
</script>
@include('rooms.partials.refresh-on-property-day-change')
@endsection
