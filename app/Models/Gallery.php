<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Gallery extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;

    protected $table = 'galleries';

    protected $fillable = ['title_bn', 'title_en', 'slug', 'description', 'photographer', 'is_active', 'published_at'];

    protected $casts = ['is_active' => 'boolean', 'published_at' => 'datetime'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function getTitleAttribute(): string
    {
        return tr_field($this, 'title') ?? '';
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit(Fit::Crop, 480, 320)->format('webp')->nonQueued();
        $this->addMediaConversion('large')->width(1280)->format('webp')->nonQueued();
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true)->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function coverUrl(): string
    {
        return $this->getFirstMediaUrl('photos', 'thumb') ?: asset('images/placeholder.svg');
    }

    public function url(): string
    {
        return lroute('galleries.show', $this->slug);
    }
}
