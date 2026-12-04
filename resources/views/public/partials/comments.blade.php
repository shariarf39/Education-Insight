@if (session('comment_status'))
    <div class="mb-4 rounded-lg bg-teal/10 p-3 text-sm text-teal" role="status">{{ session('comment_status') }}</div>
@endif

<form method="post" action="{{ route('comments.store') }}" class="card space-y-3 p-5" x-data="{ parent: null }" @reply.window="parent = $event.detail; $el.scrollIntoView({behavior:'smooth'})">
    @csrf
    <input type="hidden" name="post_id" value="{{ $post->id }}">
    <input type="hidden" name="parent_id" :value="parent">
    <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
    <p x-show="parent" x-cloak class="text-sm text-brand">{{ t('উত্তর দিচ্ছেন', 'Replying') }} · <button type="button" class="underline" @click="parent = null">{{ t('বাতিল', 'Cancel') }}</button></p>
    @guest
        <div class="grid gap-3 sm:grid-cols-2">
            <div><label for="c-name" class="sr-only">{{ t('নাম', 'Name') }}</label><input id="c-name" name="name" required maxlength="80" class="input" placeholder="{{ t('আপনার নাম', 'Your name') }}" value="{{ old('name') }}"></div>
            <div><label for="c-email" class="sr-only">Email</label><input id="c-email" type="email" name="email" maxlength="120" class="input" placeholder="{{ t('ইমেইল (প্রকাশ করা হবে না)', 'Email (not published)') }}" value="{{ old('email') }}"></div>
        </div>
    @endguest
    <label for="c-body" class="sr-only">{{ t('মন্তব্য', 'Comment') }}</label>
    <textarea id="c-body" name="body" required minlength="2" maxlength="2000" rows="4" class="input" placeholder="{{ t('আপনার মন্তব্য লিখুন…', 'Write your comment…') }}">{{ old('body') }}</textarea>
    @if (\App\Rules\Turnstile::enabled())
        <div class="cf-turnstile" data-sitekey="{{ config('portal.turnstile.site_key') }}"></div>
        @once @push('scripts')<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endpush @endonce
    @endif
    @if ($errors->any())<p class="text-sm text-accent">{{ $errors->first() }}</p>@endif
    <button class="btn-primary">{{ t('মন্তব্য পাঠান', 'Post comment') }}</button>
</form>

<ul class="mt-6 space-y-5">
    @forelse ($comments as $comment)
        <li class="flex gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 font-bold text-brand dark:bg-slate-800">{{ mb_substr($comment->name, 0, 1) }}</span>
            <div class="flex-1">
                <p class="text-sm"><span class="font-semibold">{{ $comment->name }}</span> <span class="text-xs text-ink-500">· {{ ago($comment->created_at) }}</span></p>
                <p class="mt-1 whitespace-pre-line text-ink-700 dark:text-slate-300">{{ $comment->body }}</p>
                <button class="mt-1 text-xs font-semibold text-brand" @click="$dispatch('reply', {{ $comment->id }})">{{ t('উত্তর দিন', 'Reply') }}</button>
                @foreach ($comment->replies as $reply)
                    <div class="mt-3 border-l-2 border-ink-200 pl-4 dark:border-slate-700">
                        <p class="text-sm"><span class="font-semibold">{{ $reply->name }}</span> <span class="text-xs text-ink-500">· {{ ago($reply->created_at) }}</span></p>
                        <p class="mt-1 whitespace-pre-line text-sm">{{ $reply->body }}</p>
                    </div>
                @endforeach
            </div>
        </li>
    @empty
        <li class="text-sm text-ink-500">{{ t('এখনো কোনো মন্তব্য নেই। প্রথম মন্তব্যটি আপনিই করুন।', 'No comments yet. Be the first to comment.') }}</li>
    @endforelse
</ul>
