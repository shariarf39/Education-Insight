<?php

namespace App\Models;

use App\Support\Bangla;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Post extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_PENDING => 'Pending Review',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_SCHEDULED => 'Scheduled',
        self::STATUS_PUBLISHED => 'Published',
        self::STATUS_ARCHIVED => 'Archived',
    ];

    public const FLAGS = [
        'is_breaking' => 'Breaking',
        'is_featured' => 'Featured',
        'is_lead' => 'Lead',
        'is_trending' => 'Trending',
        'is_live' => 'Live blog',
        'hide_from_homepage' => 'Hide from homepage',
        'allow_comments' => 'Allow comments',
        'is_sponsored' => 'Sponsored',
    ];

    /** Fields captured in revisions. */
    public const REVISION_FIELDS = [
        'title_bn', 'title_en', 'shoulder_bn', 'shoulder_en', 'slug', 'excerpt_bn', 'excerpt_en', 'body_bn', 'body_en',
        'seo_title', 'seo_description', 'seo_keywords', 'image_caption', 'image_credit', 'location',
    ];

    /** Headline colour presets: key => [label, light-mode colour, dark-mode colour]. */
    public const TITLE_COLORS = [
        'red' => ['Red', '#C8102E', '#F87171'],
        'navy' => ['Navy', '#0E2A5C', '#93C5FD'],
        'blue' => ['Blue', '#1C78C8', '#60A5FA'],
        'green' => ['Green', '#1B7A3A', '#4ADE80'],
        'orange' => ['Orange', '#C2410C', '#FB923C'],
        'purple' => ['Purple', '#7E22CE', '#C084FC'],
        'gold' => ['Gold', '#9A7424', '#E3C27A'],
    ];

    protected $fillable = [
        'title_color',
        'title_bn', 'title_en', 'shoulder_bn', 'shoulder_en', 'slug', 'slug_en', 'excerpt_bn', 'excerpt_en', 'body_bn', 'body_en',
        'primary_category_id', 'featured_video_url', 'image_caption', 'image_credit', 'location', 'seo_title',
        'seo_description', 'seo_keywords', 'is_breaking', 'is_featured', 'is_lead', 'is_trending', 'is_live',
        'hide_from_homepage', 'allow_comments', 'is_sponsored', 'status', 'editor_notes', 'published_at',
        'author_id', 'approved_by', 'reading_time',
        'highlights', 'source_name', 'source_url', 'facebook_post_id', 'correction_note', 'corrected_at', 'related_ids',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'corrected_at' => 'datetime',
        'highlights' => 'array',
        'related_ids' => 'array',
        'locked_at' => 'datetime',
        'is_breaking' => 'boolean',
        'is_featured' => 'boolean',
        'is_lead' => 'boolean',
        'is_trending' => 'boolean',
        'is_live' => 'boolean',
        'hide_from_homepage' => 'boolean',
        'allow_comments' => 'boolean',
        'is_sponsored' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title_bn', 'status', 'slug', 'primary_category_id', 'published_at', 'is_breaking', 'is_lead'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured')->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
        $this->addMediaCollection('og')->singleFile();
        $this->addMediaCollection('attachments')
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Some shared hosts ship GD without WebP: fall back to JPEG there instead of failing the upload.
        $format = self::webpSupported() ? 'webp' : 'jpg';
        $this->addMediaConversion('thumb')->fit(Fit::Crop, 400, 225)->format($format)->performOnCollections('featured')->nonQueued();
        $this->addMediaConversion('medium')->fit(Fit::Crop, 800, 450)->format($format)->performOnCollections('featured')->nonQueued();
        $this->addMediaConversion('large')->width(1280)->format($format)->performOnCollections('featured')->nonQueued();
    }

    public static function webpSupported(): bool
    {
        if (config('media-library.image_driver', 'gd') === 'imagick') {
            return class_exists(\Imagick::class) && \Imagick::queryFormats('WEBP') !== [];
        }

        return function_exists('imagewebp') && (gd_info()['WebP Support'] ?? false);
    }

    /* ---------------- Relations ---------------- */

    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'primary_category_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function reporters(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_reporter')->withPivot('order')->orderByPivot('order');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PostRevision::class)->latest();
    }

    public function liveUpdates(): HasMany
    {
        return $this->hasMany(LiveUpdate::class)->orderByDesc('is_pinned')->latest();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(PostView::class);
    }

    /* ---------------- Scopes ---------------- */

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PUBLISHED)->where('published_at', '<=', now());
    }

    public function scopeForHomepage(Builder $q): Builder
    {
        return $q->published()->where('hide_from_homepage', false);
    }

    public function scopeInCategory(Builder $q, Category|array|int $category): Builder
    {
        $ids = $category instanceof Category ? $category->descendantIds() : (array) $category;

        return $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $ids));
    }

    public function scopeCard(Builder $q): Builder
    {
        return $q->select(['id', 'title_bn', 'title_en', 'title_color', 'shoulder_bn', 'slug', 'excerpt_bn', 'excerpt_en', 'primary_category_id',
            'published_at', 'is_live', 'is_breaking', 'featured_video_url', 'views_count', 'status'])
            ->with(['primaryCategory:id,name_bn,name_en,slug,parent_id,color', 'media']);
    }

    /* ---------------- Accessors / helpers ---------------- */

    public function getTitleAttribute(): string
    {
        return tr_field($this, 'title') ?? '';
    }

    public function getShoulderAttribute(): ?string
    {
        return tr_field($this, 'shoulder');
    }

    public function getExcerptAttribute(): string
    {
        $excerpt = tr_field($this, 'excerpt');

        return $excerpt ?: Str::limit(trim(html_entity_decode(strip_tags((string) tr_field($this, 'body')))), 180);
    }

    public function getBodyAttribute(): ?string
    {
        return tr_field($this, 'body');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED && $this->published_at && $this->published_at->lte(now());
    }

    public function hasEnglish(): bool
    {
        return filled($this->title_en) && filled($this->body_en);
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $category = $this->primaryCategory?->slug ?? 'news';
        if ($locale === 'en') {
            return route('en.article', [$category, $this->id, $this->slug_en ?: Bangla::transliterate($this->title_en ?: $this->title_bn) ?: 'news']);
        }

        return route('article', [$category, $this->id, $this->slug]);
    }

    public function path(): string
    {
        // Path relative to the application root (so redirects work in sub-folder installs too).
        $path = (string) parse_url($this->url('bn'), PHP_URL_PATH);
        $base = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');

        return $base !== '' && str_starts_with($path, $base.'/') ? substr($path, strlen($base)) : $path;
    }

    public function imageUrl(string $conversion = 'medium'): string
    {
        // getAvailableUrl() falls back to the next size / the original when a conversion was never generated.
        $url = $this->getFirstMedia('featured')?->getAvailableUrl([$conversion, 'medium', 'large', 'thumb']) ?? '';
        if (! $url &&$this->featured_video_url && ($id = Video::parseYoutubeId($this->featured_video_url))) {
            return "https://i.ytimg.com/vi/{$id}/hqdefault.jpg";
        }

        return $url ?: asset('images/placeholder.svg');
    }

    /** [light, dark] colours of the headline, or null for the theme default. */
    public function titleColors(): ?array
    {
        $value = (string) $this->title_color;
        if (isset(self::TITLE_COLORS[$value])) {
            return array_slice(self::TITLE_COLORS[$value], 1, 2);
        }

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? [$value, $value] : null;
    }

    /** CSS class for a coloured headline ('' when none). Use together with titleColorStyle(). */
    public function titleColorClass(): string
    {
        return $this->titleColors() ? 'tc' : '';
    }

    /** Inline style attribute carrying the headline colours (values are validated hex only). */
    public function titleColorStyle(): \Illuminate\Support\HtmlString
    {
        $colors = $this->titleColors();

        return new \Illuminate\Support\HtmlString($colors ? ' style="--tc:'.$colors[0].';--tc-dark:'.$colors[1].'"' : '');
    }

    public function imageSrcset(): string
    {
        $media = $this->getFirstMedia('featured');
        if (! $media) {
            return '';
        }

        return collect(['thumb' => 400, 'medium' => 800, 'large' => 1280])
            ->filter(fn ($w, $c) => $media->hasGeneratedConversion($c))
            ->map(fn ($w, $c) => $media->getUrl($c).' '.$w.'w')
            ->implode(', ');
    }

    public function imageAlt(): string
    {
        return $this->getFirstMedia('featured')?->getCustomProperty('alt') ?: $this->title;
    }

    public function ogImageUrl(): string
    {
        return $this->getFirstMediaUrl('og')
            ?: $this->getFirstMedia('featured')?->getAvailableUrl(['large', 'medium'])
            ?: asset('images/og-default.png');
    }

    public function metaTitle(): string
    {
        return $this->seo_title ?: $this->title;
    }

    public function metaDescription(): string
    {
        return $this->seo_description ?: Str::limit($this->excerpt, 160);
    }
}
