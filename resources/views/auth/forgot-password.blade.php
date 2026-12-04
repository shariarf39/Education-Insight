<x-guest-layout :title="t('পাসওয়ার্ড পুনরুদ্ধার', 'Reset password')">
    <h1 class="text-2xl font-bold text-ink dark:text-white">{{ t('পাসওয়ার্ড ভুলে গেছেন?', 'Forgot your password?') }}</h1>
    <p class="mt-1 text-sm text-ink-500">{{ t('আপনার ইমেইল দিন — পাসওয়ার্ড রিসেট করার লিংক পাঠিয়ে দেব।', "Enter your email and we'll send you a reset link.") }}</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <x-input-label for="email" :value="t('ইমেইল', 'Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <x-primary-button class="w-full">{{ t('রিসেট লিংক পাঠান', 'Email reset link') }}</x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-brand hover:underline dark:text-gold">← {{ t('লগইনে ফিরুন', 'Back to log in') }}</a></p>
</x-guest-layout>
