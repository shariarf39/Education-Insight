<section class="container mt-10">
    <div class="grid gap-6 lg:grid-cols-2">
        @if ($poll = $data['poll'])
            @include('public.partials.poll', ['poll' => $poll])
        @endif

        <div class="card p-5">
            <x-section-heading :title="t('শিক্ষা ক্যালেন্ডার', 'Education Calendar')" :url="lroute('calendar')"/>
            <ul class="space-y-3">
                @forelse ($data['events'] as $event)
                    @include('public.partials.calendar-row', ['event' => $event])
                @empty
                    <li class="text-sm text-ink-500">{{ t('আসন্ন কোনো ইভেন্ট নেই।', 'No upcoming events.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</section>
