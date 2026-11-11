{{-- Minimal, accessible pagination: disabled links are plain text, not ARIA-labelled spans. --}}
@props(['paginator'])

@if ($paginator->hasPages())
    <nav aria-label="Pagination" {{ $attributes->merge(['class' => 'flex items-center justify-between gap-4 text-sm']) }}>
        @if ($paginator->onFirstPage())
            <span class="text-slate-600">← Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-secondary">← Previous</a>
        @endif

        <span class="text-slate-700">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }} · {{ $paginator->total() }} total</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-secondary">Next →</a>
        @else
            <span class="text-slate-600">Next →</span>
        @endif
    </nav>
@endif
