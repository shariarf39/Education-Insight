<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Routine extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;

    protected $fillable = ['title_bn', 'title_en', 'slug', 'routine_type', 'exam', 'year', 'published_date', 'is_active'];

    protected $casts = ['published_date' => 'date', 'is_active' => 'boolean'];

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
        $this->addMediaCollection('file')->singleFile()->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);
    }

    public function pdfUrl(): ?string
    {
        return $this->getFirstMediaUrl('file') ?: null;
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }
}
