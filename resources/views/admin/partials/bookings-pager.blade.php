@php
    $pager = $individualBookings;
    $pages = collect([1, $pager->currentPage()-1, $pager->currentPage(), $pager->currentPage()+1, $pager->lastPage()])->filter(fn ($page) => $page >= 1 && $page <= $pager->lastPage())->unique()->sort()->values();
@endphp
<div class="bk-pager">
    <span @if($position === 'bottom') aria-live="polite" @endif>Showing {{ $pager->firstItem() ?? 0 }}–{{ $pager->lastItem() ?? 0 }} of {{ number_format($pager->total()) }}</span>
    @if($pager->hasPages())
        <nav aria-label="{{ ucfirst($position) }} booking pages">
            @if($pager->previousPageUrl())<a class="bk-button" data-bk-nav href="{{ $pager->previousPageUrl() }}">Previous</a>@endif
            @foreach($pages as $page)
                @if($loop->index > 0 && $page - $pages[$loop->index - 1] > 1)<span aria-hidden="true">…</span>@endif
                <a class="bk-button" data-bk-nav href="{{ $pager->url($page) }}" @if($page === $pager->currentPage()) aria-current="page" @endif>{{ $page }}</a>
            @endforeach
            @if($pager->nextPageUrl())<a class="bk-button" data-bk-nav href="{{ $pager->nextPageUrl() }}">Next</a>@endif
        </nav>
    @endif
    @if($position === 'bottom')
        <label>Rows per page <select class="bk-select" data-bk-page-size>@foreach([10,25,50,100] as $size)<option @selected($pager->perPage() === $size)>{{ $size }}</option>@endforeach</select></label>
    @endif
</div>
