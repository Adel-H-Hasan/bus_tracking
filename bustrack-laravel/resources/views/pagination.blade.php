@if($paginator->hasPages())
<nav class="pagination" aria-label="{{ __('Pagination') }}">
    @if($paginator->onFirstPage()) <span aria-disabled="true">{{ __('Previous') }}</span>
    @else <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('Previous') }}</a> @endif
    <span class="pagination-progress">
        <bdi>{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</bdi>
        @if($paginator instanceof \Illuminate\Pagination\LengthAwarePaginator && $paginator->firstItem() !== null)
            <small>{{ __(':from–:to out of :total', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</small>
        @endif
    </span>
    @if($paginator->hasMorePages()) <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Next') }}</a>
    @else <span aria-disabled="true">{{ __('Next') }}</span> @endif
</nav>
@endif
