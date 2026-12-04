<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class BreakingNews extends Model
{
    use LogsActivity;

    protected $table = 'breaking_news';

    protected $fillable = ['title_bn', 'title_en', 'url', 'post_id', 'expires_at', 'is_active', 'order'];

    protected $casts = ['expires_at' => 'datetime', 'is_active' => 'boolean'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function getTitleAttribute(): string
    {
        return tr_field($this, 'title') ?? '';
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderBy('order')->latest();
    }

    public function link(): ?string
    {
        return $this->post?->url() ?? site_url($this->url);
    }
}
