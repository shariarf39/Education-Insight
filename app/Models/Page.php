<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Page extends Model
{
    use LogsActivity;

    protected $fillable = ['title_bn', 'title_en', 'slug', 'body_bn', 'body_en', 'template', 'seo_title', 'seo_description', 'show_in_footer', 'is_active', 'order'];

    protected $casts = ['show_in_footer' => 'boolean', 'is_active' => 'boolean'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function getTitleAttribute(): string
    {
        return tr_field($this, 'title') ?? '';
    }

    public function getBodyAttribute(): ?string
    {
        return tr_field($this, 'body');
    }

    public function url(): string
    {
        return lroute('page', $this->slug);
    }
}
