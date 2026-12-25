@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pages">
        @if ($paginator->onFirstPage())<span class="inactif">Précédent</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev">Précédent</a>@endif
        <span>Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant</a>@else<span class="inactif">Suivant</span>@endif
    </nav>
@endif
