@extends('layouts.public')

@section('content')
<div class="container mt-8" x-data="{ tab: 'bookmarks' }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold">{{ t('আমার অ্যাকাউন্ট', 'My account') }}</h1>
            <p class="text-ink-500">{{ $user->name }} · {{ $user->email }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('profile.edit') }}" class="btn-ghost ring-1 ring-ink-200">{{ t('প্রোফাইল', 'Profile') }}</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn-ghost ring-1 ring-ink-200">{{ t('লগআউট', 'Log out') }}</button></form>
        </div>
    </div>

    <div class="mt-6 flex gap-1 border-b border-ink-200 dark:border-slate-800" role="tablist">
        @foreach (['bookmarks' => t('বুকমার্ক', 'Bookmarks'), 'follow' => t('অনুসরণ', 'Following'), 'comments' => t('মন্তব্য', 'Comments')] as $key => $label)
            <button role="tab" @click="tab = '{{ $key }}'" class="min-h-[44px] border-b-2 px-4 font-semibold" :class="tab === '{{ $key }}' ? 'border-brand text-brand' : 'border-transparent text-ink-500'">{{ $label }}</button>
        @endforeach
    </div>

    <div x-show="tab === 'bookmarks'" class="mt-6">
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @forelse ($bookmarks as $post)<x-post-card :post="$post"/>@empty<p class="text-ink-500">{{ t('কোনো বুকমার্ক নেই।', 'No bookmarks yet.') }}</p>@endforelse
        </div>
        <div class="mt-6">{{ $bookmarks->links() }}</div>
    </div>

    <div x-show="tab === 'follow'" x-cloak class="mt-6 space-y-8">
        <div class="flex flex-wrap gap-2">
            @foreach ($categories as $cat)
                @php($following = $followed->contains('id', $cat->id))
                <button x-data="{ on: {{ $following ? 'true' : 'false' }} }"
                        @click="fetch('{{ route('follow.toggle', $cat->id) }}', {method:'POST', headers:{'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept:'application/json'}}).then(r => r.json()).then(d => on = d.following)"
                        class="min-h-[44px] rounded-full px-4 text-sm font-semibold ring-1" :class="on ? 'bg-brand text-white ring-brand' : 'ring-ink-200'">
                    <span x-text="on ? '✓ ' : '+ '"></span>{{ $cat->name }}
                </button>
            @endforeach
        </div>
        @if ($feed->isNotEmpty())
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">@foreach ($feed as $post)<x-post-card :post="$post"/>@endforeach</div>
        @endif
    </div>

    <div x-show="tab === 'comments'" x-cloak class="mt-6">
        <ul class="card divide-y divide-ink-200 px-5 dark:divide-slate-800">
            @forelse ($comments as $comment)
                <li class="py-3">
                    <p class="text-sm">{{ $comment->body }}</p>
                    <p class="mt-1 text-xs text-ink-500">@if($comment->post)<a href="{{ $comment->post->url() }}" class="text-brand">{{ $comment->post->title }}</a> · @endif{{ ago($comment->created_at) }} · {{ \App\Models\Comment::STATUSES[$comment->status] ?? $comment->status }}</p>
                </li>
            @empty
                <li class="py-6 text-ink-500">{{ t('কোনো মন্তব্য নেই।', 'No comments yet.') }}</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
