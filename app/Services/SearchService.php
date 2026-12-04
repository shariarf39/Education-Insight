<?php

namespace App\Services;

use App\Models\Post;
use App\Support\Bangla;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * MySQL full-text search with a Bangla-aware LIKE fallback.
 * Swap the body of query() for Laravel Scout + Meilisearch later.
 */
class SearchService
{
    public function query(?string $term, array $filters = []): Builder
    {
        $q = Post::published()->card();
        $term = trim((string) $term);

        if ($term !== '') {
            $words = preg_split('/\s+/u', $term, -1, PREG_SPLIT_NO_EMPTY);
            $isAscii = ! preg_match('/[^\x00-\x7F]/', $term);

            if ($isAscii && mb_strlen($term) >= 3) {
                $boolean = collect($words)->map(fn ($w) => '+'.preg_replace('/[+\-><()~*"@]+/', '', $w).'*')->implode(' ');
                $q->whereFullText(['title_bn', 'title_en', 'excerpt_bn', 'body_bn'], $boolean, ['mode' => 'boolean']);
            } else {
                // InnoDB full-text tokenisation is unreliable for Bangla (combining marks),
                // so match every word with LIKE, ranking title hits first.
                foreach ($words as $word) {
                    $like = '%'.addcslashes($word, '%_\\').'%';
                    $q->where(fn ($w) => $w->where('title_bn', 'like', $like)
                        ->orWhere('title_en', 'like', $like)
                        ->orWhere('excerpt_bn', 'like', $like)
                        ->orWhere('body_bn', 'like', $like));
                }
                $q->orderByRaw('CASE WHEN title_bn LIKE ? THEN 0 ELSE 1 END', ['%'.addcslashes($words[0], '%_\\').'%']);
            }
        }

        if (! empty($filters['category'])) {
            $q->inCategory((int) $filters['category']);
        }
        if (! empty($filters['reporter'])) {
            $q->whereHas('reporters', fn ($r) => $r->where('users.id', $filters['reporter']));
        }
        if (! empty($filters['from'])) {
            $q->whereDate('published_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $q->whereDate('published_at', '<=', $filters['to']);
        }

        return $q->latest('published_at');
    }

    public function search(?string $term, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        return $this->query($term, $filters)->paginate($perPage)->withQueryString();
    }

    /** Live suggestions for the search overlay. */
    public function suggest(string $term, int $limit = 6): array
    {
        if (mb_strlen(trim($term)) < 2) {
            return [];
        }

        return $this->query($term)->limit($limit)->get()
            ->map(fn (Post $p) => [
                'title' => $p->title,
                'url' => $p->url(),
                'image' => $p->imageUrl('thumb'),
                'date' => Bangla::ago($p->published_at),
                'category' => $p->primaryCategory?->name,
            ])->all();
    }
}
