<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Buffers article views in the cache; a scheduled job flushes them to
 * post_views (daily aggregates) and posts.views_count. No DB write per hit.
 */
class ViewCounter
{
    public const INDEX_KEY = 'views:index';

    public function record(int $postId): void
    {
        $key = 'views:'.today()->toDateString().':'.$postId;
        if (! Cache::has($key)) {
            Cache::put($key, 0, now()->addDays(3));
            $index = Cache::get(self::INDEX_KEY, []);
            $index[$key] = true;
            Cache::put(self::INDEX_KEY, $index, now()->addDays(3));
        }
        Cache::increment($key);
    }

    public function flush(): int
    {
        $index = Cache::pull(self::INDEX_KEY, []);
        $flushed = 0;
        foreach (array_keys($index) as $key) {
            $count = (int) Cache::pull($key, 0);
            if ($count <= 0) {
                continue;
            }
            [, $date, $postId] = explode(':', $key);
            DB::table('post_views')->upsert(
                [['post_id' => (int) $postId, 'date' => $date, 'views' => $count]],
                ['post_id', 'date'],
                ['views' => DB::raw('views + '.$count)]
            );
            Post::withoutTimestamps(fn () => Post::whereKey($postId)->increment('views_count', $count));
            $flushed += $count;
        }

        return $flushed;
    }
}
