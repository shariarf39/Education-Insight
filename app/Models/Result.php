<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Result extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;

    protected $fillable = ['title_bn', 'title_en', 'slug', 'exam', 'year', 'result_date', 'pass_rate', 'gpa5_count', 'official_link', 'body', 'is_active'];

    protected $casts = ['result_date' => 'date', 'is_active' => 'boolean', 'pass_rate' => 'decimal:2'];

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

    public const EXAMS = [
        'ssc' => 'এসএসসি',
        'hsc' => 'এইচএসসি',
        'jsc' => 'জেএসসি/জেডিসি',
        'dakhil' => 'দাখিল',
        'alim' => 'আলিম',
        'university' => 'বিশ্ববিদ্যালয়',
        'nu' => 'জাতীয় বিশ্ববিদ্যালয়',
        'bcs' => 'বিসিএস',
        'ntrca' => 'এনটিআরসিএ',
        'other' => 'অন্যান্য',
    ];

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function url(): string
    {
        return lroute('results.show', $this->slug);
    }
}
