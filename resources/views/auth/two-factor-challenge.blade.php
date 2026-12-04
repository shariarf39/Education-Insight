<x-guest-layout>
    <h1 class="mb-2 text-lg font-semibold">Two-factor authentication</h1>
    <p class="mb-4 text-sm text-gray-600">Enter the 6-digit code from your authenticator app.</p>
    <form method="POST" action="{{ route('two-factor.verify') }}">
        @csrf
        <x-input-label for="code" value="Authentication code" />
        <x-text-input id="code" class="mt-1 block w-full" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus />
        <x-input-error :messages="$errors->get('code')" class="mt-2" />
        <x-primary-button class="mt-4">Verify</x-primary-button>
    </form>
</x-guest-layout>
