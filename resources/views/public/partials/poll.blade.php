@php($voted = request()->hasCookie('poll_'.$poll->id) || ! $poll->isOpen())
<div class="card p-5" x-data="poll({{ $poll->id }}, {{ $voted ? 'true' : 'false' }}, '{{ route('polls.vote', $poll) }}')">
    <x-section-heading :title="t('অনলাইন জরিপ', 'Online Poll')" :url="lroute('polls.index')"/>
    <p class="mb-4 text-lg font-semibold leading-snug">{{ $poll->question }}</p>

    <form x-show="!voted" @submit.prevent="vote()" class="space-y-2">
        @foreach ($poll->options as $option)
            <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg px-3 ring-1 ring-ink-200 hover:bg-ink-50 dark:ring-slate-700 dark:hover:bg-slate-800">
                <input type="radio" name="option" value="{{ $option->id }}" x-model="selected" class="text-brand focus:ring-brand"> {{ $option->label }}
            </label>
        @endforeach
        <button type="submit" class="btn-primary mt-2 w-full" :disabled="!selected">{{ t('ভোট দিন', 'Vote') }}</button>
    </form>

    <div x-show="voted" x-cloak class="space-y-3">
        @foreach ($poll->options as $option)
            <div>
                <div class="mb-1 flex justify-between text-sm"><span>{{ $option->label }}</span><span class="font-semibold" x-text="digits(pct({{ $option->id }}, {{ $option->percent($poll->total_votes) }})) + '%'"></span></div>
                <div class="h-2.5 overflow-hidden rounded-full bg-ink-200 dark:bg-slate-800"><div class="h-full rounded-full bg-brand transition-all duration-700" :style="`width: ${pct({{ $option->id }}, {{ $option->percent($poll->total_votes) }})}%`"></div></div>
            </div>
        @endforeach
        <p class="text-xs text-ink-500">{{ t('মোট ভোট', 'Total votes') }}: <span x-text="digits(total ?? {{ $poll->total_votes }})"></span></p>
    </div>
    <p x-show="message" x-text="message" x-cloak class="mt-3 text-sm font-medium text-teal" role="status"></p>
</div>
