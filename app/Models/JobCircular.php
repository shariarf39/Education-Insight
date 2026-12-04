<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class JobCircular extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;

    protected $table = 'job_circulars';

    protected $fillable = ['title_bn', 'title_en', 'slug', 'organisation', 'job_type', 'vacancies', 'application_start', 'deadline', 'official_link', 'apply_link', 'body', 'is_active'];

    protected $casts = ['application_start' => 'date', 'deadline' => 'date', 'is_active' => 'boolean'];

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
        'govt' => 'সরকারি চাকরি',
        'bank' => 'ব্যাংক',
        'ngo' => 'এনজিও',
        'bcs' => 'বিসিএস',
        'ntrca' => 'শিক্ষক নিয়োগ (NTRCA)',
        'private' => 'বেসরকারি',
        'defence' => 'প্রতিরক্ষা',
    ];

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->where(fn ($q) => $q->whereNull('deadline')->orWhere('deadline', '>=', today()));
    }

    public function daysLeft(): ?int
    {
        return $this->deadline ? (int) today()->diffInDays($this->deadline, false) : null;
    }

    public function url(): string
    {
        return lroute('jobs.show', $this->slug);
    }
}
