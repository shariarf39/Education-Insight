<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Video extends Model
{
    use LogsActivity;

    protected $fillable = ['title_bn', 'title_en', 'slug', 'youtube_url', 'youtube_id', 'description', 'category_id', 'is_featured', 'is_active', 'published_at'];

    protected $casts = ['is_featured' => 'boolean', 'is_active' => 'boolean', 'published_at' => 'datetime'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function getTitleAttribute(): string
    {
        return tr_field($this, 'title') ?? '';
    }

    protected static function booted(): void
    {
        static::saving(function (self $v) {
            $v->youtube_id = self::parseYoutubeId($v->youtube_url) ?? $v->youtube_id;
        });
    }

    public static function parseYoutubeId(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', $url, $m);

        return $m[1] ?? (preg_match('/^[A-Za-z0-9_-]{11}$/', $url) ? $url : null);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true)->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function thumbnail(): string
    {
        return "https://i.ytimg.com/vi/{$this->youtube_id}/hqdefault.jpg";
    }

    public function embedUrl(): string
    {
        return "https://www.youtube-nocookie.com/embed/{$this->youtube_id}";
    }

    public function url(): string
    {
        return lroute('videos.show', $this->slug);
    }
}
