@if($pages->hasPages())
    <nav class="admin-window-pager" aria-label="Pagination">
        @if($pages->previousPageUrl())<a class="btn btn-secondary btn-sm" href="{{ $pages->previousPageUrl() }}" rel="prev">Previous</a>@endif
        <span>Page {{ $pages->currentPage() }} of {{ $pages->lastPage() }}</span>
        @foreach(range(max(1, $pages->currentPage() - 1), min($pages->lastPage(), $pages->currentPage() + 1)) as $page)
            <a class="btn btn-sm {{ $page === $pages->currentPage() ? 'btn-primary' : 'btn-ghost' }}" href="{{ $pages->url($page) }}" @if($page === $pages->currentPage()) aria-current="page" @endif aria-label="Page {{ $page }}">{{ $page }}</a>
        @endforeach
        @if($pages->nextPageUrl())<a class="btn btn-secondary btn-sm" href="{{ $pages->nextPageUrl() }}" rel="next">Next</a>@endif
    </nav>
@endif
