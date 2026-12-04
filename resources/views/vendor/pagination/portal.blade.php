@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex justify-center">
        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="icon-btn cursor-not-allowed opacity-40" aria-disabled="true"><x-ui-icon name="chevron-left"/></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="icon-btn ring-1 ring-ink-200 dark:ring-slate-700" aria-label="Previous"><x-ui-icon name="chevron-left"/></a>
                @endif
            </li>
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="px-2 text-ink-500">…</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex h-11 min-w-[44px] items-center justify-center rounded-full bg-brand px-3 font-semibold text-white">{{ bn($page) }}</span>
                            @else
                                <a href="{{ $url }}" class="inline-flex h-11 min-w-[44px] items-center justify-center rounded-full px-3 ring-1 ring-ink-200 hover:bg-brand-50 dark:ring-slate-700 dark:hover:bg-slate-800">{{ bn($page) }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="icon-btn ring-1 ring-ink-200 dark:ring-slate-700" aria-label="Next"><x-ui-icon name="chevron-right"/></a>
                @else
                    <span class="icon-btn cursor-not-allowed opacity-40" aria-disabled="true"><x-ui-icon name="chevron-right"/></span>
                @endif
            </li>
        </ul>
    </nav>
@endif
