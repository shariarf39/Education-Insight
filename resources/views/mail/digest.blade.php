<!DOCTYPE html>
<html lang="bn">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#F8FAFC;font-family:'Hind Siliguri','Nirmala UI',Arial,sans-serif;color:#0F172A">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F8FAFC;padding:24px 0">
<tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff;border-radius:12px;overflow:hidden">
    <tr><td style="background:#0B3C7D;padding:20px 24px;color:#fff">
        <div style="font-size:22px;font-weight:700">{{ setting('site_name_bn') }}</div>
        <div style="font-size:13px;opacity:.85">{{ setting('tagline_bn') }} · {{ \App\Support\Bangla::date(now()) }}</div>
    </td></tr>
    @foreach ($posts as $post)
    <tr><td style="padding:18px 24px;border-bottom:1px solid #E2E8F0">
        @if ($loop->first && $post->getFirstMedia('featured')?->getAvailableUrl(['medium']))
            <a href="{{ $post->url('bn') }}"><img src="{{ $post->getFirstMedia('featured')?->getAvailableUrl(['medium']) }}" alt="" width="552" style="width:100%;border-radius:8px;margin-bottom:12px"></a>
        @endif
        @if ($post->primaryCategory)<div style="font-size:12px;color:#0F9D8A;font-weight:600">{{ $post->primaryCategory->name_bn }}</div>@endif
        <a href="{{ $post->url('bn') }}" style="font-size:{{ $loop->first ? 22 : 17 }}px;font-weight:700;color:#0F172A;text-decoration:none;line-height:1.4">{{ $post->title_bn }}</a>
        <p style="margin:6px 0 0;font-size:14px;color:#64748B;line-height:1.6">{{ \Illuminate\Support\Str::limit($post->excerpt, 160) }}</p>
    </td></tr>
    @endforeach
    <tr><td style="padding:18px 24px;font-size:12px;color:#64748B">
        {{ setting('address') }}<br>
        <a href="{{ route('newsletter.unsubscribe', $subscriber->token) }}" style="color:#64748B">আনসাবস্ক্রাইব করুন / Unsubscribe</a>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
