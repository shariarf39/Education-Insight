<x-filament-panels::page>
    <div class="flex flex-wrap items-end gap-4">
        <label class="text-sm">From<br><input type="date" wire:model.live="from" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"></label>
        <label class="text-sm">To<br><input type="date" wire:model.live="to" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900"></label>
        <x-filament::tabs>
            @foreach (['posts' => 'Posts', 'categories' => 'Categories', 'reporters' => 'Reporters'] as $key => $label)
                <x-filament::tabs.item :active="$tab === $key" wire:click="$set('tab', '{{ $key }}')">{{ $label }}</x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>
    </div>

    @php($rows = $this->rows())
    <x-filament::section>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-gray-500">
                    <tr>
                        @if ($tab === 'posts')<th class="p-2">Headline</th><th class="p-2">Category</th><th class="p-2">Published</th>
                        @elseif ($tab === 'categories')<th class="p-2">Category</th><th class="p-2">Posts viewed</th>
                        @else<th class="p-2">Reporter</th><th class="p-2">Posts published</th>@endif
                        <th class="p-2 text-right">Views</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                    @forelse ($rows as $row)
                        <tr>
                            @if ($tab === 'posts')
                                <td class="p-2 font-medium">{{ $row->title }}</td><td class="p-2">{{ $row->category }}</td><td class="p-2">{{ \Illuminate\Support\Carbon::parse($row->published_at)->format('d M Y') }}</td>
                            @elseif ($tab === 'categories')
                                <td class="p-2 font-medium">{{ $row->name }}</td><td class="p-2">{{ $row->posts }}</td>
                            @else
                                <td class="p-2 font-medium">{{ $row->name }}</td><td class="p-2">{{ $row->posts }}</td>
                            @endif
                            <td class="p-2 text-right font-semibold">{{ number_format($row->views) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-6 text-center text-gray-500">No data for this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
