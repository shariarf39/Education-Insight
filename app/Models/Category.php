<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Category extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes;

    protected $fillable = [
        'parent_id', 'name_bn', 'name_en', 'slug', 'icon', 'color', 'description_bn', 'description_en',
        'seo_title', 'seo_description', 'order', 'show_in_menu', 'show_on_homepage', 'is_active',
    ];

    protected $casts = [
        'show_in_menu' => 'boolean',
        'show_on_homepage' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('thumbnail')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit(Fit::Crop, 320, 180)->format(\App\Models\Post::webpSupported() ? 'webp' : 'jpg')->nonQueued();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->where('is_active', true)->orderBy('order');
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }

    public function primaryPosts(): HasMany
    {
        return $this->hasMany(Post::class, 'primary_category_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function getNameAttribute(): string
    {
        return tr_field($this, 'name') ?? '';
    }

    public function getDescriptionAttribute(): ?string
    {
        return tr_field($this, 'description');
    }

    /** IDs of this category and all descendants. */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        $level = [$this->id];
        while ($level) {
            $level = static::whereIn('parent_id', $level)->pluck('id')->all();
            $ids = array_merge($ids, $level);
        }

        return $ids;
    }

    protected static ?array $slugMap = null;

    /** id => [slug, parent_id] for every category, cached (avoids N+1 when building URLs). */
    public static function slugMap(): array
    {
        return static::$slugMap ??= \App\Services\ContentCache::remember('category_slug_map', 3600,
            fn () => static::withTrashed()->get(['id', 'slug', 'parent_id'])->mapWithKeys(fn ($c) => [$c->id => [$c->slug, $c->parent_id]])->all());
    }

    public static function flushSlugMap(): void
    {
        static::$slugMap = null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::flushSlugMap());
    }

    public function parentSlug(): ?string
    {
        if (! $this->parent_id) {
            return null;
        }
        if ($this->relationLoaded('parent')) {
            return $this->parent?->slug;
        }

        return static::slugMap()[$this->parent_id][0] ?? null;
    }

    public function path(): string
    {
        return ($p = $this->parentSlug()) ? $p.'/'.$this->slug : $this->slug;
    }

    public function url(): string
    {
        return ($p = $this->parentSlug())
            ? lroute('subcategory', [$p, $this->slug])
            : lroute('category', $this->slug);
    }

    public function thumbUrl(): ?string
    {
        return $this->getFirstMedia('thumbnail')?->getAvailableUrl(['thumb']) ?: null;
    }
}
