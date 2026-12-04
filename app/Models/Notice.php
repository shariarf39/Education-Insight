<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Notice extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;

    protected $fillable = ['title_bn', 'title_en', 'slug', 'organisation', 'notice_type', 'notice_date', 'deadline', 'official_link', 'body', 'is_active'];

    protected $casts = ['notice_date' => 'date', 'deadline' => 'date', 'is_active' => 'boolean'];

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
        $this->addMediaCollection('attachments')->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);
    }

    public function pdfUrl(): ?string
    {
        return $this->getFirstMediaUrl('attachments') ?: null;
    }

    public const TYPES = [
        'ministry' => 'শিক্ষা মন্ত্রণালয়',
        'board' => 'শিক্ষা বোর্ড',
        'ugc' => 'ইউজিসি',
        'dshe' => 'মাউশি (DSHE)',
        'university' => 'বিশ্ববিদ্যালয়',
        'ntrca' => 'এনটিআরসিএ',
        'other' => 'অন্যান্য',
    ];

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function url(): string
    {
        return lroute('notices.show', $this->slug);
    }
}
