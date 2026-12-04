@php($posts = $data['posts'] ?? collect())
@if ($posts->isNotEmpty())
<section class="container mt-10">
    <x-section-heading :title="tr_field($section, 'title') ?: $data['category']->name" :url="$data['category']->url()"/>
    @if ($data['category']->children->isNotEmpty())
        <div class="-mt-2 mb-4 flex gap-2 overflow-x-auto pb-1">
            @foreach ($data['category']->children as $child)
                <a href="{{ $child->url() }}" class="shrink-0 rounded-full bg-white px-3 py-1.5 text-sm ring-1 ring-ink-200 hover:text-brand dark:bg-slate-900 dark:ring-slate-700">{{ $child->name }}</a>
            @endforeach
        </div>
    @endif

    @switch($section->layout)
        @case('feature')
            <div class="grid gap-6 lg:grid-cols-12">
                <div class="lg:col-span-6"><x-post-card :post="$posts->first()" variant="lead" excerpt/></div>
                <div class="divide-y divide-ink-200 lg:col-span-6 dark:divide-slate-800">
                    @foreach ($posts->skip(1)->take(4) as $post)<x-post-card :post="$post" variant="list"/>@endforeach
                </div>
            </div>
            @break
        @case('list')
            <div class="card divide-y divide-ink-200 px-5 dark:divide-slate-800">
                @foreach ($posts as $post)<x-post-card :post="$post" variant="list" excerpt/>@endforeach
            </div>
            @break
        @case('carousel')
            <div x-data="carousel" class="relative">
                <div x-ref="track" class="flex snap-x snap-mandatory gap-5 overflow-x-auto scroll-smooth pb-2 [scrollbar-width:none]">
                    @foreach ($posts as $post)<div class="w-72 shrink-0 snap-start"><x-post-card :post="$post" variant="overlay"/></div>@endforeach
                </div>
                <button @click="scroll(-1)" class="icon-btn absolute -left-3 top-1/3 hidden bg-white shadow md:inline-flex dark:bg-slate-800" aria-label="Previous"><x-ui-icon name="chevron-left"/></button>
                <button @click="scroll(1)" class="icon-btn absolute -right-3 top-1/3 hidden bg-white shadow md:inline-flex dark:bg-slate-800" aria-label="Next"><x-ui-icon name="chevron-right"/></button>
            </div>
            @break
        @default
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($posts as $post)<x-post-card :post="$post"/>@endforeach
            </div>
    @endswitch
</section>
@endif
