<x-guest-layout :title="t('লগইন', 'Log in')">
    <h1 class="text-2xl font-bold text-ink dark:text-white">{{ t('আবার স্বাগতম!', 'Welcome back!') }}</h1>
    <p class="mt-1 text-sm text-ink-500">{{ t('আপনার পাঠক অ্যাকাউন্টে লগইন করুন।', 'Sign in to your reader account.') }}</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    @include('auth.partials.social')

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <x-input-label for="email" :value="t('ইমেইল', 'Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="you@example.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div x-data="{ show: false }">
            <div class="flex items-center justify-between">
                <x-input-label for="password" :value="t('পাসওয়ার্ড', 'Password')" />
                @if (Route::has('password.request'))
                    <a class="text-xs font-semibold text-teal hover:underline" href="{{ route('password.request') }}">{{ t('পাসওয়ার্ড ভুলে গেছেন?', 'Forgot password?') }}</a>
                @endif
            </div>
            <div class="relative mt-1.5">
                <x-text-input id="password" class="block w-full pr-12" ::type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" />
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-ink-500 hover:text-brand" :aria-label="show ? 'Hide password' : 'Show password'">
                    <x-ui-icon name="eye" class="h-5 w-5"/>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="inline-flex min-h-[44px] cursor-pointer items-center gap-2">
            <input id="remember_me" type="checkbox" class="h-5 w-5 rounded border-ink-200 text-teal focus:ring-teal dark:border-slate-600 dark:bg-slate-950" name="remember">
            <span class="text-sm text-ink-700 dark:text-slate-300">{{ t('আমাকে মনে রাখুন', 'Remember me') }}</span>
        </label>

        <x-primary-button class="w-full">{{ t('লগইন', 'Log in') }}</x-primary-button>
    </form>

    @if (Route::has('register'))
        <p class="mt-6 text-center text-sm text-ink-500">
            {{ t('অ্যাকাউন্ট নেই?', "Don't have an account?") }}
            <a href="{{ route('register') }}" class="font-semibold text-brand hover:underline dark:text-gold">{{ t('বিনা মূল্যে নিবন্ধন করুন', 'Register for free') }}</a>
        </p>
    @endif
</x-guest-layout>
