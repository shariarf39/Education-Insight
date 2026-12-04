<x-guest-layout :title="t('ইমেইল যাচাই', 'Verify email')">
    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-teal/10 text-teal"><x-ui-icon name="mail" class="h-7 w-7"/></div>
    <h1 class="mt-4 text-2xl font-bold text-ink dark:text-white">{{ t('ইমেইল যাচাই করুন', 'Verify your email') }}</h1>
    <p class="mt-2 text-sm text-ink-500">{{ t('নিবন্ধনের জন্য ধন্যবাদ! আপনার ইমেইলে পাঠানো লিংকে ক্লিক করে ঠিকানাটি যাচাই করুন। ইমেইল না পেলে আবার পাঠাতে পারেন।', 'Thanks for signing up! Please click the link we emailed you. Didn\'t get it? We can send another.') }}</p>

    @if (session('status') == 'verification-link-sent')
        <div class="mt-4 rounded-lg bg-teal/10 p-3 text-sm font-medium text-teal">{{ t('নতুন যাচাই লিংক পাঠানো হয়েছে।', 'A new verification link has been sent.') }}</div>
    @endif

    <div class="mt-6 flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>{{ t('আবার পাঠান', 'Resend email') }}</x-primary-button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="min-h-[44px] text-sm font-semibold text-ink-500 hover:text-brand">{{ t('লগআউট', 'Log out') }}</button>
        </form>
    </div>
</x-guest-layout>
