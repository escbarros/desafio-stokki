@props(['paginator', 'route', 'page', 'total', 'query' => []])

@php
    $perPage = $paginator->perPage();
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $previous = $paginator->previousCursor();
    $next = $paginator->hasMorePages() ? $paginator->nextCursor() : null;
    $query = array_filter($query, fn ($value) => $value !== null && $value !== '');
@endphp

<div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2" data-table-pagination>
    <span class="text-secondary small">{{ __('pagination.per_page', ['count' => $perPage]) }}</span>
    <span class="text-secondary small" data-pagination-page>{{ __('pagination.page_of', ['page' => number_format($page, 0, ',', '.'), 'pages' => number_format($pages, 0, ',', '.')]) }}</span>
    <nav aria-label="{{ __('pagination.label') }}" class="btn-group btn-group-sm">
        @if ($previous)
            <a href="{{ route($route, $query) }}" class="btn btn-outline-secondary" data-pagination-first>{{ __('pagination.first') }}</a>
            <a href="{{ route($route, [...$query, 'cursor' => $previous->encode(), 'page' => max(1, $page - 1)]) }}" class="btn btn-outline-secondary" data-pagination-previous>{{ __('pagination.previous') }}</a>
        @else
            <span class="btn btn-outline-secondary disabled" data-pagination-first>{{ __('pagination.first') }}</span>
            <span class="btn btn-outline-secondary disabled" data-pagination-previous>{{ __('pagination.previous') }}</span>
        @endif
        @if ($next)
            <a href="{{ route($route, [...$query, 'cursor' => $next->encode(), 'page' => $page + 1]) }}" class="btn btn-outline-secondary" data-pagination-next>{{ __('pagination.next') }}</a>
        @else
            <span class="btn btn-outline-secondary disabled" data-pagination-next>{{ __('pagination.next') }}</span>
        @endif
    </nav>
</div>
