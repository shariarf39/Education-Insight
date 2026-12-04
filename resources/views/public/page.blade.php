@extends('layouts.public')

@section('content')
<div class="container mt-8 max-w-4xl">
    <h1 class="text-3xl font-bold md:text-4xl">{{ $page->title }}</h1>
    <div class="article-body mt-6 !font-sans">{!! clean($page->body, 'news') !!}</div>

    @if ($page->template === 'contact')
        <div class="mt-10 grid gap-8 md:grid-cols-5">
            <div class="space-y-3 md:col-span-2">
                <p class="flex gap-2"><x-ui-icon name="map-pin" class="shrink-0"/>{{ setting('address') }}</p>
                <p class="flex gap-2"><x-ui-icon name="phone" class="shrink-0"/>{{ bn(setting('phone')) }}</p>
                <p class="flex gap-2"><x-ui-icon name="mail" class="shrink-0"/>{{ setting('email') }}</p>
            </div>
            <form method="post" action="{{ route('contact.submit') }}" class="card space-y-3 p-5 md:col-span-3">
                @csrf
                @if (session('contact_status'))<div class="rounded bg-teal/10 p-3 text-sm text-teal" role="status">{{ session('contact_status') }}</div>@endif
                <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="mb-1 block text-sm font-medium" for="cn">{{ t('নাম', 'Name') }} *</label><input id="cn" name="name" required class="input" value="{{ old('name') }}"></div>
                    <div><label class="mb-1 block text-sm font-medium" for="ce">{{ t('ইমেইল', 'Email') }} *</label><input id="ce" type="email" name="email" required class="input" value="{{ old('email') }}"></div>
                    <div><label class="mb-1 block text-sm font-medium" for="cp">{{ t('ফোন', 'Phone') }}</label><input id="cp" name="phone" class="input" value="{{ old('phone') }}"></div>
                    <div><label class="mb-1 block text-sm font-medium" for="cs">{{ t('বিষয়', 'Subject') }}</label><input id="cs" name="subject" class="input" value="{{ old('subject') }}"></div>
                </div>
                <div><label class="mb-1 block text-sm font-medium" for="cm">{{ t('বার্তা', 'Message') }} *</label><textarea id="cm" name="message" rows="5" required class="input">{{ old('message') }}</textarea></div>
                @if (\App\Rules\Turnstile::enabled())
                    <div class="cf-turnstile" data-sitekey="{{ config('portal.turnstile.site_key') }}"></div>
                    @push('scripts')<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endpush
                @endif
                @if ($errors->any())<p class="text-sm text-accent">{{ $errors->first() }}</p>@endif
                <button class="btn-primary">{{ t('পাঠান', 'Send') }}</button>
            </form>
        </div>
    @elseif ($page->template === 'advertise')
        @if (setting('advertise_rate_card'))
            <div class="article-body mt-8 !font-sans">{!! clean(setting('advertise_rate_card'), 'news') !!}</div>
        @endif
        <p class="mt-6">{{ t('বিজ্ঞাপনের জন্য যোগাযোগ', 'For advertising contact') }}: <a href="mailto:{{ setting('ads_email') }}" class="font-semibold text-brand">{{ setting('ads_email') }}</a></p>
    @elseif ($page->template === 'team')
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($team as $member)
                <a href="{{ $member->url() }}" class="card flex items-center gap-4 p-4 hover:ring-brand">
                    <img src="{{ $member->avatarUrl() }}" alt="{{ $member->displayName() }}" class="h-16 w-16 rounded-full object-cover" loading="lazy">
                    <span><span class="block font-semibold">{{ $member->displayName() }}</span><span class="text-sm text-ink-500">{{ $member->designation ?: $member->roles->first()?->name }}</span></span>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
