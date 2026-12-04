<x-guest-layout :title="t('নতুন পাসওয়ার্ড', 'New password')">
    <h1 class="text-2xl font-bold text-ink dark:text-white">{{ t('নতুন পাসওয়ার্ড দিন', 'Set a new password') }}</h1>

    <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <x-input-label for="email" :value="t('ইমেইল', 'Email')" />
            <x-text-input id="email" class="mt-1.5 block w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" :value="t('নতুন পাসওয়ার্ড', 'New password')" />
            <x-text-input id="password" class="mt-1.5 block w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" :value="t('পাসওয়ার্ড নিশ্চিত করুন', 'Confirm password')" />
            <x-text-input id="password_confirmation" class="mt-1.5 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        <x-primary-button class="w-full">{{ t('পাসওয়ার্ড রিসেট করুন', 'Reset password') }}</x-primary-button>
    </form>
</x-guest-layout>
