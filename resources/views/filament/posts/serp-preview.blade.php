<div class="ei-serp">
    <div class="u">{{ parse_url(url('/'), PHP_URL_HOST) }} › … › {{ \Illuminate\Support\Str::limit($slug ?: '…', 40) }}</div>
    <div class="t">{{ \Illuminate\Support\Str::limit(($title ?: '—').' | '.setting('site_name_bn'), 70) }}</div>
    <div class="d">{{ \Illuminate\Support\Str::limit($description ?: '—', 160) }}</div>
</div>
