<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Imports posts from the newsroom's own Facebook page through the official Graph API.
 *
 * Each Facebook post becomes a news post (draft by default) with:
 * headline = first line / sentence, body = the rest, featured image = the post photo,
 * source = the Facebook permalink. A post is never imported twice (posts.facebook_post_id).
 */
class FacebookImporter
{
    protected const FIELDS = 'id,message,created_time,permalink_url,full_picture,status_type,attachments{media_type,type,url,unshimmed_url,title}';

    public function isConfigured(): bool
    {
        return filled(config('services.facebook.page_id')) && filled(config('services.facebook.page_token'));
    }

    /**
     * @return array{imported:int, existing:int, empty:int, failed:int, posts:array<int,int>}
     */
    public function import(int $limit = 25, ?bool $publish = null, ?int $categoryId = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException(__('Facebook is not connected yet. Add FACEBOOK_PAGE_ID and FACEBOOK_PAGE_TOKEN to the .env file.'));
        }

        $publish ??= setting('facebook_import_status', 'draft') === 'published';
        $categoryId ??= (int) setting('facebook_import_category_id') ?: null;
        $category = ($categoryId ? Category::find($categoryId) : null)
            ?? Category::whereNull('parent_id')->orderBy('order')->orderBy('id')->first();
        $author = $this->author();

        $result = ['imported' => 0, 'existing' => 0, 'empty' => 0, 'failed' => 0, 'posts' => []];

        foreach ($this->fetch($limit) as $item) {
            $fbId = (string) ($item['id'] ?? '');
            if ($fbId === '') {
                continue;
            }
            if (Post::withTrashed()->where('facebook_post_id', $fbId)->exists()) {
                $result['existing']++;

                continue;
            }
            $message = trim((string) ($item['message'] ?? ''));
            if ($message === '') {
                $result['empty']++;   // photo-only / shared posts without text have no headline to use

                continue;
            }

            try {
                $post = $this->createPost($item, $message, $publish, $category?->id, $author?->id);
                $result['imported']++;
                $result['posts'][] = $post->id;
            } catch (\Throwable $e) {
                $result['failed']++;
                Log::warning('Facebook import failed for '.$fbId.': '.$e->getMessage());
            }
        }

        return $result;
    }

    /** Pull up to $limit posts (newest first), following Graph API paging. */
    public function fetch(int $limit = 25): array
    {
        $limit = max(1, min($limit, 200));
        $version = config('services.facebook.graph_version', 'v21.0');
        $url = "https://graph.facebook.com/{$version}/".rawurlencode((string) config('services.facebook.page_id')).'/posts';
        $query = [
            'fields' => self::FIELDS,
            'limit' => min($limit, 50),
            'access_token' => config('services.facebook.page_token'),
        ];

        $items = [];
        while ($url && count($items) < $limit) {
            $response = Http::timeout(30)->retry(2, 1000, throw: false)->get($url, $query);
            $json = $response->json() ?? [];
            if ($response->failed() || isset($json['error'])) {
                $msg = $json['error']['message'] ?? ('HTTP '.$response->status());
                throw new RuntimeException(__('Facebook returned an error: :message', ['message' => $msg]));
            }
            array_push($items, ...($json['data'] ?? []));
            $url = $json['paging']['next'] ?? null;
            $query = [];   // the "next" URL already carries every parameter
        }

        return array_slice($items, 0, $limit);
    }

    protected function createPost(array $item, string $message, bool $publish, ?int $categoryId, ?int $authorId): Post
    {
        [$title, $rest] = $this->splitHeadline($message);
        $bodyText = $rest !== '' ? $rest : $message;
        $createdAt = isset($item['created_time']) ? Carbon::parse($item['created_time'])->timezone(config('app.timezone')) : now();
        $attachment = $item['attachments']['data'][0] ?? [];
        $type = $attachment['media_type'] ?? $attachment['type'] ?? null;

        $body = $this->paragraphs($bodyText);
        $link = $attachment['unshimmed_url'] ?? $attachment['url'] ?? null;
        if ($type === 'link' && $link && ! str_contains($link, 'facebook.com')) {
            $label = e($attachment['title'] ?? $link);
            $body .= '<p><strong>'.e(__('Source')).':</strong> <a href="'.e($link).'" target="_blank" rel="noopener nofollow">'.$label.'</a></p>';
        }

        $post = new Post([
            'title_bn' => $title,
            'excerpt_bn' => Str::limit(preg_replace('/\s+/u', ' ', $bodyText), 220),
            'body_bn' => $body,
            'primary_category_id' => $categoryId,
            'author_id' => $authorId,
            'status' => $publish ? Post::STATUS_PUBLISHED : Post::STATUS_DRAFT,
            'published_at' => $publish ? $createdAt : null,
            'source_name' => 'Facebook',
            'source_url' => $item['permalink_url'] ?? null,
            'facebook_post_id' => (string) $item['id'],
            'featured_video_url' => $type === 'video' ? ($item['permalink_url'] ?? $link) : null,
            'allow_comments' => true,
            'image_credit' => filled($item['full_picture'] ?? null) ? 'Facebook' : null,
            'editor_notes' => __('Imported from Facebook on :date. Check the headline, category and image before publishing.', ['date' => now()->format('d M Y H:i')]),
        ]);
        $post->save();

        if ($categoryId) {
            $post->categories()->syncWithoutDetaching([$categoryId]);
        }

        if ($picture = $item['full_picture'] ?? null) {
            rescue(fn () => $post->addMediaFromUrl($picture)
                ->usingFileName('facebook-'.Str::slug(str_replace('_', '-', (string) $item['id'])).'.jpg')
                ->toMediaCollection('featured'), report: false);
        }

        return $post;
    }

    /**
     * Headline = the first line (or first sentence when the line is long); body = everything after it.
     *
     * @return array{0:string,1:string}
     */
    public function splitHeadline(string $message): array
    {
        $message = str_replace(["\r\n", "\r"], "\n", trim($message));
        $lines = preg_split('/\n+/u', $message);
        $first = trim($lines[0]);
        $rest = trim(implode("\n", array_slice($lines, 1)));

        if (mb_strlen($first) <= 120) {
            return [$this->cleanTitle($first), $rest];
        }

        // Long first line: use its first sentence (Bangla dari "।", ".", "!" or "?") if that fits…
        if (preg_match('/^(.{20,120}?[।.!?])\s+(.+)$/us', $first, $m)) {
            return [$this->cleanTitle($m[1]), trim($m[2]."\n".$rest)];
        }

        // …otherwise shorten the headline and keep the whole text as the body.
        return [$this->cleanTitle(Str::limit($first, 110, '')).'…', $message];
    }

    /** Trim trailing punctuation/space (multibyte-safe; rtrim() would split Bangla bytes). */
    protected function cleanTitle(string $title): string
    {
        return preg_replace('/[\s।.,;:\-]+$/u', '', trim($title));
    }

    /** Plain Facebook text → safe HTML paragraphs with clickable links. */
    public function paragraphs(string $text): string
    {
        $html = '';
        foreach (preg_split('/\n\s*\n|\n/u', trim($text)) as $para) {
            $para = trim($para);
            if ($para === '') {
                continue;
            }
            $safe = e($para);
            $safe = preg_replace('~(https?://[^\s<]+)~u', '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>', $safe);
            $html .= '<p>'.$safe.'</p>';
        }

        return $html;
    }

    protected function author(): ?User
    {
        if ($id = (int) setting('facebook_import_author_id')) {
            if ($user = User::find($id)) {
                return $user;
            }
        }

        return User::role(['Super Admin', 'Admin', 'Editor'])->orderBy('id')->first() ?? User::orderBy('id')->first();
    }
}
