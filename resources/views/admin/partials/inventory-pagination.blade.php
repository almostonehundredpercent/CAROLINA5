@if($pages->hasPages())
    <nav class="ops-nav" aria-label="Pagination" style="margin-top: 12px">
        @if($pages->previousPageUrl())<a class="ops-link" href="{{ $pages->previousPageUrl() }}" rel="prev">Previous</a>@endif
        <span>Page {{ $pages->currentPage() }} of {{ $pages->lastPage() }}</span>
        @if($pages->nextPageUrl())<a class="ops-link" href="{{ $pages->nextPageUrl() }}" rel="next">Next</a>@endif
    </nav>
@endif
