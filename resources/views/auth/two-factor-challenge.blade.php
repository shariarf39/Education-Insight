<x-guest-layout :title="t('দুই ধাপের যাচাই', 'Two-factor authentication')">
    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-brand/10 text-brand dark:text-gold"><x-ui-icon name="bolt" class="h-7 w-7"/></div>
    <h1 class="mt-4 text-2xl font-bold text-ink dark:text-white">{{ t('দুই ধাপের যাচাই', 'Two-factor authentication') }}</h1>
    <p class="mt-1 text-sm text-ink-500">{{ t('অথেনটিকেটর অ্যাপে দেখানো ৬ অঙ্কের কোডটি লিখুন।', 'Enter the 6-digit code from your authenticator app.') }}</p>

    <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <x-input-label for="code" :value="t('যাচাই কোড', 'Authentication code')" />
            <x-text-input id="code" class="mt-1.5 block w-full text-center font-en text-2xl tracking-[0.5em]" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>
        <x-primary-button class="w-full">{{ t('যাচাই করুন', 'Verify') }}</x-primary-button>
    </form>
</x-guest-layout>
