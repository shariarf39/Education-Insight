<nav aria-label="Breadcrumb" class="text-sm text-ink-500">
    <ol class="flex flex-wrap items-center gap-1">
        @foreach ($crumbs as $crumb)
            <li class="flex items-center gap-1">
                @if (! $loop->last)
                    <a href="{{ $crumb['url'] }}" class="hover:text-brand">{{ $crumb['name'] }}</a>
                    <x-ui-icon name="chevron-right" class="h-3.5 w-3.5"/>
                @else
                    <span aria-current="page" class="font-medium text-ink-700 dark:text-slate-300">{{ $crumb['name'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
