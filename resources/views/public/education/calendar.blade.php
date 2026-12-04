@extends('layouts.public')

@section('content')
<div class="container mt-8 max-w-4xl">
    <h1 class="section-title text-3xl">{{ t('শিক্ষা ক্যালেন্ডার', 'Education calendar') }}</h1>
    <div class="mt-4 flex flex-wrap gap-3 text-xs">
        @foreach (['exam' => 'bg-brand', 'admission' => 'bg-teal', 'result' => 'bg-accent', 'holiday' => 'bg-amber-500', 'other' => 'bg-ink-500'] as $type => $color)
            <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded {{ $color }}"></span>{{ \App\Models\CalendarEvent::TYPES[$type] }}</span>
        @endforeach
    </div>
    @forelse ($events as $month => $items)
        @php($m = \Illuminate\Support\Carbon::parse($month.'-01'))
        <section class="mt-8">
            <h2 class="mb-3 text-xl font-bold">{{ is_bn() ? \App\Support\Bangla::MONTHS[$m->month - 1].' '.bn($m->year) : $m->format('F Y') }}</h2>
            <ul class="card space-y-4 p-5">
                @foreach ($items as $event)@include('public.partials.calendar-row', ['event' => $event])@endforeach
            </ul>
        </section>
    @empty
        <p class="py-16 text-center text-ink-500">{{ t('কোনো ইভেন্ট নেই।', 'No events.') }}</p>
    @endforelse
</div>
@endsection
