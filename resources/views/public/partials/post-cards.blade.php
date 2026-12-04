@foreach ($posts as $post)
    @if (($layout ?? 'grid') === 'list')
        <x-post-card :post="$post" variant="list" excerpt/>
    @else
        <x-post-card :post="$post" excerpt/>
    @endif
@endforeach
