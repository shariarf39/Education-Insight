<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class HomepageSection extends Model
{
    use LogsActivity;

    protected $table = 'homepage_sections';

    protected $fillable = ['title_bn', 'title_en', 'type', 'category_id', 'limit', 'layout', 'settings', 'order', 'is_active'];

    protected $casts = ['settings' => 'array', 'is_active' => 'boolean'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function getTitleAttribute(): string
    {
        return tr_field($this, 'title') ?? '';
    }

    public const TYPES = [
        'lead' => 'Lead / featured block (1 big + 4 small)',
        'latest_popular' => 'Latest news + Most read tabs',
        'category' => 'Category block',
        'results' => 'Exam & Result Corner',
        'jobs' => 'Job Circulars',
        'notices' => 'Notice Board',
        'routines' => 'Class / Exam Routines',
        'videos' => 'Video carousel',
        'gallery' => 'Photo gallery',
        'opinion' => 'Opinion / Column / Interview',
        'poll_calendar' => 'Online poll + Education calendar',
        'newsletter' => 'Newsletter subscribe band',
        'ad' => 'Ad slot',
    ];

    public const LAYOUTS = [
        'grid' => 'Grid (cards)',
        'list' => 'List',
        'feature' => '1 big + list',
        'carousel' => 'Carousel',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }
}
