@if ($paginator->hasPages())
    @once
        <style>
            .pager { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-size: 13px; color: #64748b; }
            .pager-links { display: flex; gap: 4px; flex-wrap: wrap; }
            .pager-links a, .pager-links span { min-width: 34px; height: 34px; padding: 0 10px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #e2e8f0; border-radius: 8px; color: #475569; text-decoration: none; background: #ffffff; font-size: 13px; }
            .pager-links a:hover { border-color: #2563eb; color: #2563eb; }
            .pager-links .current { background: #1e40af; border-color: #1e40af; color: #ffffff; font-weight: 600; }
            .pager-links .disabled { color: #cbd5e1; background: #f1f5f9; }
        </style>
    @endonce
    <nav class="pager" role="navigation" aria-label="Pagination">
        <div>
            Showing <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong> of <strong>{{ $paginator->total() }}</strong>
        </div>
        <div class="pager-links">
            @if ($paginator->onFirstPage())
                <span class="disabled" aria-disabled="true" aria-label="Previous">‹</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous">‹</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="disabled" aria-disabled="true">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="current" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next">›</a>
            @else
                <span class="disabled" aria-disabled="true" aria-label="Next">›</span>
            @endif
        </div>
    </nav>
@endif
