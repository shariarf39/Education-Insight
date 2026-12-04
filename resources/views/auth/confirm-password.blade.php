<x-guest-layout :title="t('পাসওয়ার্ড নিশ্চিত করুন', 'Confirm password')">
    <h1 class="text-2xl font-bold text-ink dark:text-white">{{ t('পাসওয়ার্ড নিশ্চিত করুন', 'Confirm your password') }}</h1>
    <p class="mt-1 text-sm text-ink-500">{{ t('এটি একটি সুরক্ষিত অংশ। চালিয়ে যেতে পাসওয়ার্ড দিন।', 'This is a secure area. Please confirm your password to continue.') }}</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <x-input-label for="password" :value="t('পাসওয়ার্ড', 'Password')" />
            <x-text-input id="password" class="mt-1.5 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <x-primary-button class="w-full">{{ t('নিশ্চিত করুন', 'Confirm') }}</x-primary-button>
    </form>
</x-guest-layout>
