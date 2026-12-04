<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    protected $table = 'menu_items';

    protected $fillable = ['menu_id', 'parent_id', 'title_bn', 'title_en', 'type', 'url', 'category_id', 'page_id', 'mega', 'new_tab', 'order'];

    protected $casts = ['mega' => 'boolean', 'new_tab' => 'boolean'];

    public function getTitleAttribute(): string
    {
        return tr_field($this, 'title') ?? '';
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('order');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function link(): string
    {
        return match ($this->type) {
            'category' => $this->category?->url() ?? '#',
            'page' => $this->page?->url() ?? '#',
            'home' => lroute('home'),
            default => site_url($this->url) ?: '#',
        };
    }
}
