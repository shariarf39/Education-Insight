<x-filament-panels::page>
    <x-filament::section description="Nightly backups run at 01:30 (scheduler). Requires mysqldump on the server; on XAMPP set DB_DUMP_BINARY_PATH in .env if needed.">
        <table class="w-full text-left text-sm">
            <thead class="text-gray-500"><tr><th class="p-2">File</th><th class="p-2">Size</th><th class="p-2">Created</th><th class="p-2"></th></tr></thead>
            <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                @forelse ($this->backups() as $b)
                    <tr>
                        <td class="p-2 font-mono">{{ $b['name'] }}</td>
                        <td class="p-2">{{ number_format($b['size'] / 1048576, 2) }} MB</td>
                        <td class="p-2">{{ \Illuminate\Support\Carbon::createFromTimestamp($b['date'])->timezone(config('app.timezone'))->format('d M Y, h:i A') }}</td>
                        <td class="p-2 text-right space-x-2">
                            <x-filament::button size="xs" wire:click="download('{{ $b['path'] }}')" icon="heroicon-o-arrow-down-tray">Download</x-filament::button>
                            <x-filament::button size="xs" color="danger" wire:click="delete('{{ $b['path'] }}')" wire:confirm="Delete this backup?">Delete</x-filament::button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-gray-500">No backups yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-filament::section>
</x-filament-panels::page>
