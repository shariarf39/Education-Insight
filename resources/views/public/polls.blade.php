@extends('layouts.public')

@section('content')
<div class="container mt-8">
    <h1 class="section-title text-3xl">{{ t('অনলাইন জরিপ', 'Online polls') }}</h1>
    <div class="mt-6 grid gap-6 md:grid-cols-2">
        @foreach ($polls as $poll)
            <div>
                @include('public.partials.poll', ['poll' => $poll])
                <p class="mt-1 px-1 text-xs text-ink-500">{{ local_date($poll->created_at) }} · {{ $poll->isOpen() ? t('চলমান', 'Open') : t('সমাপ্ত', 'Closed') }}</p>
            </div>
        @endforeach
    </div>
    <div class="mt-8">{{ $polls->links() }}</div>
</div>
@endsection
