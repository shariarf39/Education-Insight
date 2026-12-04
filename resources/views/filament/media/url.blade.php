<div class="space-y-3">
    @if (str_starts_with($media->mime_type, 'image/'))
        <img src="{{ $media->getUrl() }}" alt="" class="max-h-72 rounded-lg">
    @endif
    <div>
        <p class="text-sm font-medium">Original</p>
        <input readonly value="{{ $media->getUrl() }}" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900" onclick="this.select()">
    </div>
    @foreach (['thumb', 'medium', 'large'] as $conversion)
        @if ($media->hasGeneratedConversion($conversion))
            <div>
                <p class="text-sm font-medium">{{ ucfirst($conversion) }} (WebP)</p>
                <input readonly value="{{ $media->getUrl($conversion) }}" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900" onclick="this.select()">
            </div>
        @endif
    @endforeach
</div>
