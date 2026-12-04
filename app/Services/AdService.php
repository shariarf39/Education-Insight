<?php

namespace App\Services;

use App\Models\Ad;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdService
{
    /** Running ads for a position, cached for 5 minutes. */
    public function forPosition(string $key): \Illuminate\Support\Collection
    {
        return ContentCache::remember('ads:'.$key, 300, function () use ($key) {
            return Ad::running()
                ->whereHas('position', fn ($q) => $q->where('key', $key)->where('is_active', true))
                ->with('media')
                ->orderByDesc('priority')
                ->get();
        });
    }

    /** Picks one ad (weighted by priority) for a slot. */
    public function pick(string $key): ?Ad
    {
        $ads = $this->forPosition($key);

        return $ads->isEmpty() ? null : $ads->random();
    }

    public function impression(int $adId): void
    {
        $key = 'adimp:'.today()->toDateString().':'.$adId;
        Cache::add($key, 0, now()->addDays(2));
        Cache::increment($key);
        $index = Cache::get('adimp:index', []);
        $index[$key] = true;
        Cache::put('adimp:index', $index, now()->addDays(2));
    }

    public function click(Ad $ad): void
    {
        $ad->increment('clicks');
        DB::table('ad_stats')->upsert(
            [['ad_id' => $ad->id, 'date' => today()->toDateString(), 'clicks' => 1, 'impressions' => 0]],
            ['ad_id', 'date'],
            ['clicks' => DB::raw('clicks + 1')]
        );
    }

    public function flushImpressions(): void
    {
        foreach (array_keys(Cache::pull('adimp:index', [])) as $key) {
            $count = (int) Cache::pull($key, 0);
            if (! $count) {
                continue;
            }
            [, $date, $adId] = explode(':', $key);
            DB::table('ad_stats')->upsert(
                [['ad_id' => (int) $adId, 'date' => $date, 'impressions' => $count, 'clicks' => 0]],
                ['ad_id', 'date'],
                ['impressions' => DB::raw('impressions + '.$count)]
            );
            Ad::whereKey($adId)->increment('impressions', $count);
        }
    }
}
