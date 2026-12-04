<x-filament-panels::page>
    <x-filament::section>
        @if (auth()->user()->hasTwoFactorEnabled())
            <p class="mb-4">✅ Two-factor authentication is <strong>enabled</strong> since {{ auth()->user()->two_factor_confirmed_at->format('d M Y') }}.</p>
            <x-filament::button color="danger" wire:click="disable" wire:confirm="Disable two-factor authentication?">Disable 2FA</x-filament::button>
        @elseif ($pendingSecret)
            <p class="mb-3">Scan this QR code with Google Authenticator, Microsoft Authenticator or Authy, then enter the 6-digit code.</p>
            <div class="mb-3 inline-block rounded-lg bg-white p-3">{!! $this->qrSvg() !!}</div>
            <p class="mb-4 text-sm text-gray-500">Manual key: <code class="font-mono">{{ $pendingSecret }}</code></p>
            <form wire:submit="confirm" class="flex max-w-sm items-start gap-2">
                <div class="flex-1">
                    <x-filament::input.wrapper><x-filament::input type="text" wire:model="code" inputmode="numeric" maxlength="6" placeholder="123456"/></x-filament::input.wrapper>
                    @error('code')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <x-filament::button type="submit">Confirm</x-filament::button>
            </form>
        @else
            <p class="mb-4">Protect your admin account with a one-time code from an authenticator app. Strongly recommended for all editors and administrators.</p>
            <x-filament::button wire:click="enable" icon="heroicon-o-lock-closed">Enable 2FA</x-filament::button>
        @endif
    </x-filament::section>
</x-filament-panels::page>
