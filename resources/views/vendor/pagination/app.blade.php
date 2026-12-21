@if ($paginator->hasPages())
    @once
        <style>
            .app-pagination {
                --ap-accent: #0b163f;
                --ap-accent-soft: rgba(11, 22, 63, 0.12);
                --ap-surface: #ffffff;
                --ap-border: #e2e8f0;
                --ap-text: #334155;
                --ap-muted: #94a3b8;
            }

            body.shop-turkway .app-pagination,
            body.shop-turkway .blog-pagination-wrap .app-pagination {
                --ap-accent: #f8805f;
                --ap-accent-soft: rgba(248, 128, 95, 0.18);
            }

            .app-pagination__list {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: center;
                gap: 0.5rem;
                list-style: none;
                margin: 0;
                padding: 0;
            }

            .app-pagination__list > li > a,
            .app-pagination__list > li > span {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 2.5rem;
                min-height: 2.5rem;
                padding: 0 0.65rem;
                font-size: 0.875rem;
                font-weight: 600;
                line-height: 1.25rem;
                border-radius: 0.75rem;
                border: 1px solid var(--ap-border);
                background: var(--ap-surface);
                color: var(--ap-text);
                text-decoration: none;
                box-sizing: border-box;
                transition:
                    color 0.2s ease,
                    border-color 0.2s ease,
                    background 0.2s ease,
                    box-shadow 0.2s ease;
            }

            .app-pagination__list > li:not(.disabled):not(.active) > a:hover {
                border-color: var(--ap-accent);
                color: var(--ap-accent);
                box-shadow: 0 0 0 1px var(--ap-accent-soft);
            }

            .app-pagination__list > li.active > span {
                background: var(--ap-accent);
                border-color: var(--ap-accent);
                color: #fff;
            }

            .app-pagination__list > li.disabled > span {
                opacity: 0.45;
                cursor: not-allowed;
                color: var(--ap-muted);
            }

            .app-pagination__list > li.app-pagination__dots > span {
                border-color: transparent;
                background: transparent;
                color: var(--ap-muted);
                min-width: auto;
                font-weight: 500;
            }
        </style>
    @endonce

    <nav class="app-pagination wow fadeInUp" role="navigation" aria-label="Pagination Navigation">
        <ul class="app-pagination__list">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <li class="disabled" aria-disabled="true" aria-label="@lang('pagination.previous')">
                    <span aria-hidden="true">&lsaquo;</span>
                </li>
            @else
                <li>
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="@lang('pagination.previous')">
                        <span aria-hidden="true">&lsaquo;</span>
                    </a>
                </li>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <li class="disabled app-pagination__dots" aria-disabled="true">
                        <span>{{ $element }}</span>
                    </li>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="active" aria-current="page">
                                <span>{{ $page }}</span>
                            </li>
                        @else
                            <li>
                                <a href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="@lang('pagination.next')">
                        <span aria-hidden="true">&rsaquo;</span>
                    </a>
                </li>
            @else
                <li class="disabled" aria-disabled="true" aria-label="@lang('pagination.next')">
                    <span aria-hidden="true">&rsaquo;</span>
                </li>
            @endif
        </ul>
    </nav>
@endif
