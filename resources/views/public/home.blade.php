@extends('layouts.public')

@section('content')
    <h1 class="sr-only">{{ site_name() }} — {{ is_bn() ? setting('tagline_bn') : setting('tagline_en') }}</h1>

    @forelse ($sections as $i => $block)
        @php($section = $block['section'])
        @includeIf('public.sections.'.$section->type, ['section' => $section, 'data' => $block['data'], 'first' => $i === 0])
        @if ($section->setting('ad_after'))
            <div class="container my-6"><x-ad :position="$section->setting('ad_after')"/></div>
        @endif
    @empty
        <div class="container py-24 text-center text-ink-500">{{ t('হোমপেজে কোনো সেকশন যোগ করা হয়নি। অ্যাডমিন প্যানেল থেকে সেকশন যোগ করুন।', 'No homepage sections yet. Add sections from the admin panel.') }}</div>
    @endforelse
@endsection
