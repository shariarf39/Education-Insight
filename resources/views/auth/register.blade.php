<x-guest-layout :title="t('নিবন্ধন', 'Register')">
    <h1 class="text-2xl font-bold text-ink dark:text-white">{{ t('নতুন অ্যাকাউন্ট খুলুন', 'Create your account') }}</h1>
    <p class="mt-1 text-sm text-ink-500">{{ t('বুকমার্ক, পছন্দের বিভাগ ও মন্তব্যের জন্য বিনা মূল্যে নিবন্ধন করুন।', 'Free account for bookmarks, followed sections and comments.') }}</p>

    @include('auth.partials.social')

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <x-input-label for="name" :value="t('নাম', 'Name')" />
            <x-text-input id="name" class="mt-1.5 block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="email" :value="t('ইমেইল', 'Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" :value="t('পাসওয়ার্ড', 'Password')" />
            <x-text-input id="password" class="mt-1.5 block w-full" type="password" name="password" required autocomplete="new-password" />
            <p class="mt-1 text-xs text-ink-500">{{ t('কমপক্ষে ৮ অক্ষর।', 'At least 8 characters.') }}</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" :value="t('পাসওয়ার্ড নিশ্চিত করুন', 'Confirm password')" />
            <x-text-input id="password_confirmation" class="mt-1.5 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">{{ t('নিবন্ধন করুন', 'Register') }}</x-primary-button>
        <p class="text-center text-xs text-ink-500">
            {{ t('নিবন্ধনের মাধ্যমে আপনি আমাদের', 'By registering you agree to our') }}
            <a href="{{ lroute('page', 'terms') }}" class="underline">{{ t('শর্তাবলি', 'terms') }}</a> {{ t('ও', '&') }}
            <a href="{{ lroute('page', 'privacy-policy') }}" class="underline">{{ t('গোপনীয়তা নীতি', 'privacy policy') }}</a>{{ t(' মেনে নিচ্ছেন।', '.') }}
        </p>
    </form>

    <p class="mt-6 text-center text-sm text-ink-500">
        {{ t('ইতিমধ্যে অ্যাকাউন্ট আছে?', 'Already registered?') }}
        <a href="{{ route('login') }}" class="font-semibold text-brand hover:underline dark:text-gold">{{ t('লগইন করুন', 'Log in') }}</a>
    </p>
</x-guest-layout>
