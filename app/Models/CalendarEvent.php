<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CalendarEvent extends Model
{
    use LogsActivity;

    protected $table = 'calendar_events';

    protected $fillable = ['title_bn', 'title_en', 'event_type', 'starts_on', 'ends_on', 'link', 'description', 'is_active'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'is_active' => 'boolean'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function getTitleAttribute(): string
    {
        return tr_field($this, 'title') ?? '';
    }

    public const TYPES = [
        'exam' => 'পরীক্ষা',
        'admission' => 'ভর্তি',
        'result' => 'ফলাফল',
        'holiday' => 'ছুটি',
        'other' => 'অন্যান্য',
    ];

    public function scopeUpcoming(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($q) => $q->where('starts_on', '>=', today())->orWhere('ends_on', '>=', today()))
            ->orderBy('starts_on');
    }
}
